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
        return preg_match('/\btime(?:\s+allowed)?\s*[:\-]\s*([0-9][^\n]{0,24}?)(?=\s{2,}|\s+marks|\s*$|\s*[,;|])/im', $text, $m) ? trim($m[1]) : null;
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

    /** @return array{items: array<int, array{type:string,text:string,options:?array,marks:float}>, errors: string[]} */
    public static function parse(string $raw): array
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

        return ['items' => $items, 'errors' => $items ? [] : ['Is paper mein se sawal nahi pehchane. Sawal 1. 2. 3. ke number se likhe hon aur section ke naam (jaise "Short Questions") maujood hon.']];
    }
}
