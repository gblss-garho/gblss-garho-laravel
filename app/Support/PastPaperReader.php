<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use ZipArchive;

/**
 * Reads an old question paper (.docx or .txt, or pasted text) and splits it into questions by its section headings
 * (MCQ / Fill in the blanks / True-False / Short / Long). Wrong guesses are fixed by the teacher in the question bank.
 */
class PastPaperReader
{
    public const MARKS = ['mcq' => 1, 'fill_blank' => 1, 'true_false' => 1, 'short' => 2, 'long' => 5];

    /** Plain text of an uploaded .txt or .docx; null when the file cannot be read. */
    public static function textFrom(UploadedFile $file): ?string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext === 'txt') {
            $t = (string) file_get_contents($file->getRealPath());

            return mb_check_encoding($t, 'UTF-8') ? $t : mb_convert_encoding($t, 'UTF-8', 'Windows-1252');
        }
        if ($ext !== 'docx') {
            return null;
        }
        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath()) !== true) {
            return null;
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if (! is_string($xml)) {
            return null;
        }
        $xml = preg_replace('#</w:p>|<w:br\s*/>|</w:tc>#', "\n", $xml);
        $xml = preg_replace('#<w:tab\s*/>#', ' ', $xml);

        return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** "Time: 2 Hours" style line -> "2 Hours", else null. */
    public static function duration(string $text): ?string
    {
        return preg_match('/\b(?:time(?:\s+allowed)?|duration)\s*[:\-]\s*([0-9][^\n]{0,24}?)(?=\s{2,}|\s+marks|\s*$|\s*[,;|])/im', $text, $m) ? trim($m[1]) : null;
    }

    private static function headingType(string $line): ?string
    {
        if (mb_strlen($line) > 110 || str_ends_with($line, '?') || str_contains($line, '___')) {
            return null;
        }
        if (preg_match('/multiple\s*choice|\bmcqs?\b|choose the (?:correct|right)/i', $line)) {
            return 'mcq';
        }
        if (preg_match('/fill\s*in|blanks?\b/i', $line)) {
            return 'fill_blank';
        }
        if (preg_match('/true\s*(?:or|\/|and|&)?\s*false|tick\s*\(?.?\)?\s*(?:the\s*)?(?:true|correct)/i', $line)) {
            return 'true_false';
        }
        if (preg_match('/long\s*(?:answer|question)|in\s+detail|detailed|essay/i', $line)) {
            return 'long';
        }
        if (preg_match('/short\s*(?:answer|question)|answer the following|brief(?:ly)?\b|write short/i', $line)) {
            return 'short';
        }

        return null;
    }

    /**
     * Reads a paper. Papers written as "Q1: ... Q2: ..." come back as groups (instruction, passage, word box,
     * "attempt any N", answer lines) plus their questions; plain papers come back as flat questions.
     *
     * @return array{items: array, groups: array, meta: array, errors: string[]}
     */
    public static function parse(string $raw): array
    {
        $norm = str_replace("\u{00A0}", ' ', $raw);
        // two Word paragraphs run together: "[40 Marks]Q5:" or "...]Section C:"
        $norm = preg_replace('/(?<=[\]\)\.\?])[ \t]*(?=Q\.?\s*\d{1,2}\s*:)/u', "\n", $norm);
        $norm = preg_replace('/(?<=\])[ \t]*(?=Section\s+[A-D]\s*:)/iu', "\n", $norm);
        if (preg_match_all('/^\s*Q(?:uestion)?\.?\s*\d{1,2}\s*[:\-]/imu', $norm) >= 2) {
            $r = self::parseGroups($norm);
            if ($r['items'] || $r['groups']) {
                return $r;
            }
        }

        return self::parseFlat($raw);
    }

    private static function headerComplete(string $t): bool
    {
        return (bool) preg_match('/[\(\[]\s*\d+(?:\.\d+)?\s*marks?[^\)\]]*[\)\]]/i', $t);
    }

    private static function numberOf(string $w): int
    {
        $w = strtolower($w);

        return ctype_digit($w) ? (int) $w : (PaperLayout::NUMBER_WORDS[$w] ?? 0);
    }

    private static function meta(string $text): array
    {
        $m = ['scheme' => 'classic'];
        $pre = preg_split('/^\s*(?:Q(?:uestion)?\.?\s*\d{1,2}\s*[:\-]|Section\s+[A-D]\s*[:\-])/imu', $text, 2)[0];
        foreach (preg_split('/\R/u', $pre) as $l) {
            $l = trim($l);
            if ($l !== '' && preg_match('/\b(test|exam|examination|assessment|paper)\b/i', $l) && ! preg_match('/school|\bsemis\b|:/i', $l)) {
                $m['title'] = mb_substr($l, 0, 150);
                break;
            }
        }
        if (preg_match('/\bclass\s*[:\-]\s*([IVX]+|\d+)\b/i', $pre, $x)) {
            $m['class_name'] = strtoupper($x[1]);
        }
        if (preg_match('/\bsubject\s*[:\-]\s*([^\n]+?)\s*$/im', $pre, $x)) {
            $m['subject'] = trim($x[1]);
        }
        if (preg_match('/total\s*marks?\s*[:\-]\s*(\d+(?:\.\d+)?)/i', $pre, $x)) {
            $m['total'] = (float) $x[1];
        }
        if (preg_match('/\bdate\s*[:\-]\s*([^\n]+?)\s*$/im', $pre, $x)) {
            $d = preg_replace('/(\d)(?:st|nd|rd|th)\b/i', '$1', $x[1]);
            $ts = strtotime(trim($d));
            if ($ts) {
                $m['date'] = date('Y-m-d', $ts);
            }
        }
        $f = [];
        foreach ([['student', '/(full|student)?\s*name\s*:\s*_/i'], ['father', '/father/i'], ['surname', '/surname\s*:/i'], ['section', '/\bsection\s*:\s*_/i'], ['roll', '/roll/i'], ['gr', '/g\.?\s?r\.?\s*(no|number)/i'], ['seat', '/seat/i']] as [$k, $re]) {
            if (preg_match($re, $pre)) {
                $f[] = $k;
            }
        }
        if ($f) {
            $m['fields'] = $f;
        }

        return $m;
    }

    private static function parseGroups(string $raw): array
    {
        $meta = self::meta($raw);
        $secMap = ['A' => 'objective', 'B' => 'short', 'C' => 'long'];
        $groups = [];
        $items = [];
        $sec = null;
        $g = null;     // working group
        $cur = null;   // working question
        $curItems = [];
        $headLines = 0;

        $flushItem = function () use (&$cur, &$curItems) {
            if ($cur && trim($cur['text']) !== '') {
                $cur['text'] = trim(preg_replace('/\s+/u', ' ', $cur['text']));
                $curItems[] = $cur;
            }
            $cur = null;
        };
        $finishGroup = function () use (&$g, &$groups, &$items, &$curItems, &$sec, &$flushItem, &$cur) {
            $flushItem();
            if (! $g) {
                return;
            }
            $head = trim(preg_replace('/\s+/u', ' ', $g['head']));
            $each = null;
            $marks = null;
            if (preg_match_all('/[\(\[]\s*(\d+(?:\.\d+)?)\s*marks?\s*(each)?\s*[\)\]]/i', $head, $mm, PREG_SET_ORDER)) {
                foreach ($mm as $one) {
                    if (! empty($one[2])) {
                        $each = (float) $one[1];
                    } else {
                        $marks = (float) $one[1];
                    }
                    $head = str_replace($one[0], ' ', $head);
                }
            }
            $words = $g['words'];
            if (preg_match('/\(([^()]*,[^()]*)\)/u', $head, $wm) && count(PaperLayout::words($wm[1])) >= 3) {
                $words = $words ?: PaperLayout::words($wm[1]);
                $head = str_replace($wm[0], ' ', $head);
            }
            $head = trim(preg_replace('/\s+/u', ' ', $head), " \t:.-");
            $attempt = null;
            if (preg_match('/\bany\s+(one|two|three|four|five|six|seven|eight|nine|ten|\d+)\b/i', $head, $am)) {
                $attempt = self::numberOf($am[1]) ?: null;
            }
            if ($g['choice'] && ! $attempt) {
                $attempt = 1;
            }
            $hasMcq = collect($curItems)->contains(fn ($i) => count($i['options']) >= 2);
            $blob = $head.' '.implode(' ', array_column($curItems, 'text'));
            $type = $hasMcq ? 'mcq'
                : (preg_match('/fill\s*in|blanks?\b/i', $head) ? 'fill_blank'
                : (preg_match('/true\s*(?:or|\/|and|&)?\s*false/i', $head) ? 'true_false'
                : (preg_match('/essay|application|letter|dialogue|paragraph|story|\blong\b|in detail|detailed/i', $blob) ? 'long' : 'short')));
            $gi = count($groups);
            $n = count($curItems);
            $given = collect($curItems)->filter(fn ($i) => $i['marks'] !== null)->count();
            foreach ($curItems as $ci) {
                $isMcq = count($ci['options']) >= 2;
                $t = $isMcq ? 'mcq' : ($type === 'mcq' ? 'short' : $type);
                $m = $ci['marks'];
                if ($m === null) {
                    $m = $each ?? ($marks ? $marks / max(1, $attempt ?: $n) : (float) self::MARKS[$t]);
                }
                $items[] = ['type' => $t, 'text' => $ci['text'], 'options' => $isMcq ? array_values($ci['options']) : null, 'marks' => (float) $m, 'group' => $gi];
            }
            $groups[] = [
                'key' => 'g'.($gi + 1), 'section' => $g['section'] ?? PaperLayout::sectionOfType($type), 'type' => $type, 'heading' => $head,
                'instruction' => '', 'passage' => trim(preg_replace('/[ \t]+/u', ' ', $g['passage']), " \t\n\"'“”‘’"),
                'words' => $words, 'attempt' => $attempt, 'choice' => (bool) $g['choice'], 'marks' => $marks, 'lines' => $g['lines'],
            ];
            $curItems = [];
            $g = null;
        };

        foreach (preg_split('/\R/u', $raw) as $line) {
            $line = trim(preg_replace('/\s+/u', ' ', $line));
            if ($line === '' || preg_match('/^[_\-\.=\s]{4,}$/u', $line)) {
                continue;
            }
            if (preg_match('/^section\s+([A-D])\s*[:\-\.]\s*(.*)$/iu', $line, $m)) {
                $finishGroup();
                $sec = $secMap[strtoupper($m[1])];
                if (preg_match('/\b(CRQs?|ERQs?)\b|constructed|extended/i', $m[2])) {
                    $meta['scheme'] = 'board';
                }
                continue;
            }
            if (preg_match('/^Q(?:uestion)?\.?\s*(\d{1,2})\s*[:\.\)\-]\s*(.*)$/iu', $line, $m)) {
                $finishGroup();
                $g = ['head' => $m[2], 'passage' => '', 'words' => [], 'choice' => false, 'lines' => 0, 'section' => $sec];
                $headLines = 0;
                continue;
            }
            if (! $g) {
                continue;
            }
            $isItemStart = preg_match('/^(?:\d{1,2}[\.\)]|words?\s*[:\-]|OR$)/iu', $line);
            if (! self::headerComplete($g['head']) && ! $curItems && ! $cur && ! $isItemStart && $headLines < 2) {
                $g['head'] .= ' '.$line;
                $headLines++;

                continue;
            }
            if (preg_match('/^words?\s*[:\-]\s*(.+)$/iu', $line, $m)) {
                $g['words'] = PaperLayout::words($m[1]);

                continue;
            }
            if (preg_match('/^OR$/iu', $line)) {
                $g['choice'] = true;

                continue;
            }
            // several numbered topics on one line: "1. My School 2. Pollution 3. My Introduction"
            if (preg_match('/^\d/u', $line) && preg_match_all('/(?:^|\s)\d{1,2}[\.\)]\s+\S/u', $line) >= 2 && ! ($cur && $cur['options'])) {
                $flushItem();
                foreach (preg_split('/(?:^|\s)\d{1,2}[\.\)]\s+/u', $line, -1, PREG_SPLIT_NO_EMPTY) as $topic) {
                    $curItems[] = ['text' => trim($topic), 'options' => [], 'marks' => null];
                }

                continue;
            }
            if (preg_match('/^(?:\d{1,2}[\.\)]|(?:ii|iii|iv|vi{0,3}|ix|x)[\.\)])\s*(.*)$/iu', $line, $m) && ! preg_match('/^[a-dA-D][\.\)]/u', $line)) {
                $flushItem();
                if (trim($m[1]) === '') {
                    $g['lines']++;

                    continue;
                }
                $cur = ['text' => $m[1], 'options' => [], 'marks' => null];
                if (preg_match('/[\(\[]\s*(\d+(?:\.\d+)?)\s*marks?\s*[\)\]]/i', $cur['text'], $mk)) {
                    $cur['marks'] = (float) $mk[1];
                    $cur['text'] = str_replace($mk[0], ' ', $cur['text']);
                }

                continue;
            }
            // A. ... OR B. ...: lettered choices (capital letters, when the instruction says "attempt / any")
            if (preg_match('/^([A-D])[\.\)]\s+(.+)$/u', $line, $m) && ($g['choice'] || preg_match('/attempt|\bany\b/i', $g['head'])) && ! ($cur && $cur['options'])) {
                $flushItem();
                $g['choice'] = true;
                $cur = ['text' => $m[2], 'options' => [], 'marks' => null];

                continue;
            }
            if ($cur && preg_match_all('/(?:^|\s)\(?([a-dA-D])[\)\.]\s/u', ' '.$line.' ', $mm) >= 2 && preg_match('/^\(?[a-dA-D][\)\.]\s/u', $line)) {
                foreach (preg_split('/(?:^|\s)\(?[a-dA-D][\)\.]\s+/u', $line, -1, PREG_SPLIT_NO_EMPTY) as $p) {
                    $cur['options'][] = trim($p);
                }

                continue;
            }
            if ($cur && preg_match('/^\(?([a-dA-D])[\)\.\:]\s*(.+)$/u', $line, $m)) {
                $cur['options'][] = trim($m[2]);

                continue;
            }
            if ($cur && ! $cur['options']) {
                $cur['text'] .= ' '.$line;
            } elseif (! $cur && ! $curItems) {
                $g['passage'] .= ($g['passage'] === '' ? '' : ' ').$line;
            }
        }
        $finishGroup();

        return ['items' => $items, 'groups' => $groups, 'meta' => $meta, 'errors' => ($items || $groups) ? [] : ['Is paper mein se sawal nahi pehchane.']];
    }

    /** Old flat parser: questions under section headings, no Q1/Q2 groups. */
    private static function parseFlat(string $raw): array
    {
        $items = [];
        $cur = null;
        $section = null;
        $flush = function () use (&$items, &$cur, &$section) {
            if ($cur && trim($cur['text']) !== '') {
                $opts = $cur['options'];
                $type = count($opts) >= 2 ? 'mcq' : ($cur['type'] === 'mcq' ? 'short' : $cur['type']);
                $text = trim(preg_replace('/\s+/u', ' ', $cur['text']));
                $marks = (float) self::MARKS[$type];
                // "(4 Marks)" / "Marks: 05" written inside the question: use it as the marks and drop it from the text.
                if (preg_match('/\(?\s*(?:marks?\s*[:\-]\s*(\d{1,2})|(\d{1,2})\s*marks?)\s*\)?/i', $text, $mk)) {
                    $n = (float) ($mk[1] !== '' ? $mk[1] : $mk[2]);
                    if ($n > 0 && $n <= 50) {
                        $marks = $n;
                        $clean = trim(preg_replace('/\s+/u', ' ', str_replace($mk[0], ' ', $text)));
                        $text = $clean !== '' ? $clean : $text;
                    }
                }
                $items[] = [
                    'type' => $type, 'text' => $text,
                    'options' => $type === 'mcq' ? array_values($opts) : null, 'marks' => $marks,
                ];
            }
            $cur = null;
        };

        foreach (preg_split('/\R/u', $raw) as $line) {
            $line = trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $line)));
            if ($line === '') {
                continue;
            }
            $head = self::headingType($line);
            $isBoundary = $head !== null || preg_match('/^(?:section\b|time\b|marks\b|total\b|note\b|name\b|roll\b|class\b|date\b|subject\b)/i', $line);
            if ($isBoundary && ! preg_match('/^(?:Q\.?\s*)?\(?\d{1,3}[\.\)]\s*\S/i', $line) || $head !== null) {
                $flush();
                if ($head !== null) {
                    $section = $head;
                }
                continue;
            }
            // several options on one line: "a) x  b) y  c) z  d) w"
            if ($cur && preg_match_all('/(?:^|\s)\(?([a-dA-D])[\)\.]\s/u', ' '.$line.' ', $mm) >= 3 && ! preg_match('/^\d/', $line)) {
                $parts = preg_split('/(?:^|\s)\(?[a-dA-D][\)\.]\s+/u', $line, -1, PREG_SPLIT_NO_EMPTY);
                foreach ($parts as $p) {
                    $cur['options'][] = trim($p);
                }
                continue;
            }
            if ($cur && preg_match('/^\(?([a-dA-D])[\)\.\:]\s*(.+)$/u', $line, $m)) {
                $cur['options'][] = trim($m[2]);
                continue;
            }
            if (preg_match('/^(?:Q\.?\s*)?\(?(?:\d{1,3}|[ivx]{1,4})[\.\)\:\-]\s*(.+)$/iu', $line, $m)) {
                $flush();
                $cur = ['type' => $section ?? 'short', 'text' => $m[1], 'options' => []];
                continue;
            }
            if ($cur && ! $cur['options']) {
                $cur['text'] .= ' '.$line;
            }
        }
        $flush();

        return ['items' => $items, 'groups' => [], 'meta' => [], 'errors' => $items ? [] : ['Is paper mein se sawal nahi pehchane. Sawal 1. 2. 3. ke number se likhe hon aur section ke naam (jaise "Short Questions") maujood hon.']];
    }
}
