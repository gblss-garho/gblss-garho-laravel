<?php

namespace App\Support;

/**
 * Turns pasted text into questions. Blocks are separated by a blank line:
 *
 *   Q1. What is the formula of water?
 *   a) H2O
 *   b) CO2
 *   c) O2
 *   d) NaCl
 *   Ans: a
 *
 * A block with no options is a written (short/long) question; an optional "Ans:" line is its model answer.
 */
class QuestionImporter
{
    /** @return array{items: array<int, array<string, mixed>>, errors: array<int, string>} */
    public static function parse(string $raw): array
    {
        $items = [];
        $errors = [];
        $raw = trim($raw);
        $blocks = $raw === '' ? [] : (preg_split('/\R\s*\R/', $raw) ?: []);

        foreach ($blocks as $i => $block) {
            $n = $i + 1;
            $text = [];
            $options = [];
            $ans = null;

            foreach (preg_split('/\R/', trim($block)) as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                if (preg_match('/^(?:ans(?:wer)?)\s*[:\-]\s*(.+)$/iu', $line, $m)) {
                    $ans = trim($m[1]);
                } elseif (preg_match('/^\(?([a-dA-D])[\)\.\:]\s*(.+)$/u', $line, $m) && ($text || $options)) {
                    $options[strtolower($m[1])] = trim($m[2]);
                } elseif ($options) {
                    $errors[] = "Sawal {$n}: option ke baad ye line samajh nahi aayi: ".mb_substr($line, 0, 40);
                    continue 2;
                } else {
                    $text[] = preg_replace('/^(?:Q\s*\d*\s*[:.\)\-]|\d+\s*[.\)])\s*/iu', '', $line);
                }
            }

            $q = trim(implode(' ', $text));
            if ($q === '') {
                $errors[] = "Sawal {$n}: sawal ka matan nahi mila.";
                continue;
            }

            if ($options) {
                $letters = array_keys($options);
                if (count($options) < 2 || $letters !== array_slice(['a', 'b', 'c', 'd'], 0, count($options))) {
                    $errors[] = "Sawal {$n}: options a, b, c, d ki tarteeb mein hon (kam az kam 2).";
                    continue;
                }
                $correct = $ans !== null ? array_search(strtolower(mb_substr($ans, 0, 1)), $letters, true) : false;
                if ($correct === false) {
                    $errors[] = "Sawal {$n}: MCQ ka sahi jawab 'Ans: a' ki tarah likhein.";
                    continue;
                }
                $items[] = ['text' => $q, 'options' => array_values($options), 'correct' => (int) $correct, 'answer' => null];
            } else {
                $items[] = ['text' => $q, 'options' => null, 'correct' => null, 'answer' => $ans];
            }
        }

        return ['items' => $items, 'errors' => $errors];
    }
}
