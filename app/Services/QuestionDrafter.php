<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Asks Claude to draft exam questions for a teacher to review. Nothing is saved here: the result is
 * returned as plain text in the bulk-import format so the teacher can edit it before saving to the bank.
 */
class QuestionDrafter
{
    public const SYSTEM = <<<'TXT'
You help teachers of a Pakistani government lower-secondary school (classes VI-VIII, Sindh syllabus) prepare exam questions.
Write clear, age-appropriate, factually correct questions based ONLY on the topic or text the teacher gives you.
Write in the language the teacher asks for (English, Sindhi, or Urdu). Keep wording simple. Do not repeat questions.
Reply with ONLY a JSON array and nothing else. Each element is an object:
  {"type":"mcq","text":"...","options":["...","...","...","..."],"correct":0}   (correct = index 0-3 of the right option; exactly 4 options)
  {"type":"written","text":"...","answer":"short model answer"}
Do not use Markdown. Do not add commentary.
TXT;

    /**
     * @return array{text: string, count: int, skipped: int}
     *
     * @throws \RuntimeException with a message that is safe to show the teacher
     */
    public function draft(string $class, string $subject, string $material, int $mcq, int $written, string $writtenKind, string $difficulty, string $language): array
    {
        $cfg = config('ai_tutor');
        if (! $cfg['api_key']) {
            throw new \RuntimeException('AI abhi configure nahi hua: admin ko server par ANTHROPIC_API_KEY set karni hogi.');
        }

        $kind = ['short' => 'short-answer questions', 'long' => 'long (descriptive) questions', 'fill_blank' => 'fill-in-the-blank questions (use ____ for the blank)', 'true_false' => 'true/false statements (answer is True or False)'][$writtenKind] ?? 'short-answer questions';
        $ask = "Class $class, subject $subject, difficulty $difficulty, language $language.\n"
            ."Write exactly $mcq multiple-choice questions and exactly $written $kind (type \"written\").\n"
            ."Topic / source text:\n".mb_substr(trim($material), 0, 6000);

        try {
            $resp = Http::withHeaders(['x-api-key' => $cfg['api_key'], 'anthropic-version' => '2023-06-01'])
                ->timeout(90)->acceptJson()
                ->post('https://api.anthropic.com/v1/messages', [
                    'model' => $cfg['model'],
                    'max_tokens' => (int) ($cfg['draft_max_tokens'] ?? 3500),
                    'system' => self::SYSTEM,
                    'messages' => [['role' => 'user', 'content' => $ask]],
                ]);
        } catch (\Throwable $e) {
            report($e);
            throw new \RuntimeException('AI se connect nahi ho saka. Thodi der baad koshish karein.');
        }
        if (! $resp->successful()) {
            \Log::warning('AI draft API error', ['status' => $resp->status()]);
            throw new \RuntimeException('AI abhi jawab nahi de saka. Thodi der baad koshish karein.');
        }

        $raw = trim(collect($resp->json('content', []))->where('type', 'text')->pluck('text')->implode("\n"));

        return self::toImportText($raw);
    }

    /** Turn the model's JSON into the bulk-import text format, dropping any malformed item. */
    public static function toImportText(string $raw): array
    {
        $start = strpos($raw, '[');
        $end = strrpos($raw, ']');
        $items = ($start !== false && $end !== false && $end > $start)
            ? json_decode(substr($raw, $start, $end - $start + 1), true) : null;
        if (! is_array($items)) {
            throw new \RuntimeException('AI ka jawab samajh nahi aaya. Dobara koshish karein.');
        }

        $blocks = [];
        $skipped = 0;
        foreach ($items as $it) {
            $text = is_array($it) ? trim((string) ($it['text'] ?? '')) : '';
            $text = preg_replace('/\s*\R\s*/u', ' ', $text);
            if ($text === '') {
                $skipped++;

                continue;
            }
            if (($it['type'] ?? '') === 'mcq') {
                $opts = array_values(array_filter(array_map(fn ($o) => trim(preg_replace('/\s*\R\s*/u', ' ', (string) $o)), (array) ($it['options'] ?? [])), fn ($o) => $o !== ''));
                $c = $it['correct'] ?? null;
                if (count($opts) !== 4 || ! is_int($c) || $c < 0 || $c > 3) {
                    $skipped++;

                    continue;
                }
                $lines = [$text];
                foreach ($opts as $i => $o) {
                    $lines[] = chr(97 + $i).') '.$o;
                }
                $lines[] = 'Ans: '.chr(97 + $c);
                $blocks[] = implode("\n", $lines);
            } else {
                $ans = trim(preg_replace('/\s*\R\s*/u', ' ', (string) ($it['answer'] ?? '')));
                $blocks[] = $text.($ans !== '' ? "\nAns: ".$ans : '');
            }
        }

        if (! $blocks) {
            throw new \RuntimeException('AI se koi theek sawal nahi mila. Dobara koshish karein.');
        }

        return ['text' => implode("\n\n", $blocks), 'count' => count($blocks), 'skipped' => $skipped];
    }
}
