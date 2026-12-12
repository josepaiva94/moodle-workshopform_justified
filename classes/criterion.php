<?php
// SPDX-FileCopyrightText: 2026 José Carlos Paiva
// SPDX-License-Identifier: MIT OR GPL-3.0-or-later
namespace workshopform_justified;

/** One set of rules for the editor, import, student form and direct saves. */
final class criterion {
    public const DEFAULTS = [
        'condition' => 'never', 'threshold' => 0, 'minwords' => 0,
        'guidance' => '', 'questions' => '', 'levels' => '',
    ];

    public static function settings(\stdClass $row): array {
        return json_decode($row->settings ?? '{}', true, 16, JSON_THROW_ON_ERROR) + self::DEFAULTS;
    }

    public static function read(array $data, int $i): array {
        $values = [];
        foreach (self::DEFAULTS as $field => $default) {
            $values[$field] = trim((string)($data[$field . '__idx_' . $i] ?? $default));
        }
        if ($values['minwords'] === '') {
            $values['minwords'] = 0;
        }
        $values['threshold'] = str_replace(',', '.', $values['threshold']);
        if (!empty($data["requirecomment__idx_$i"])) {
            $values['condition'] = 'never';
        }
        return $values;
    }

    /** Levels are entered as one score and descriptor per line. */
    public static function levels(string $text): array {
        $levels = [];
        foreach (preg_split('/\R/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) as $line) {
            if (!preg_match('/^\s*(0|[1-9][0-9]{0,2})\s*[:|]\s*(\S.*)$/u', $line, $match)
                    || isset($levels[$match[1]])) {
                return [];
            }
            $levels[(int)$match[1]] = $match[2];
        }
        ksort($levels);
        return $levels;
    }

    public static function validate(array $values, int $grade): array {
        $errors = [];
        if ($values['levels'] !== '') {
            $levels = self::levels($values['levels']);
            if (count($levels) < 2 || !isset($levels[0]) || $grade <= 0 || max(array_keys($levels)) !== $grade) {
                $errors['levels'] = 'badlevels';
            }
        }
        if (!in_array($values['condition'], ['never', 'below', 'above'], true)) {
            $errors['condition'] = 'badcondition';
        } else if ($values['condition'] !== 'never') {
            $threshold = $values['threshold'];
            $max = $grade < 0 ? count(make_grades_menu($grade)) : $grade;
            $min = $grade < 0 ? 1 : 0;
            if (!is_numeric($threshold) || $threshold < $min || $threshold > $max ||
                    ($values['condition'] === 'below' && $threshold == $min) ||
                    ($values['condition'] === 'above' && $threshold == $max)) {
                $errors['threshold'] = 'badthreshold';
            }
        }
        if (!preg_match('/^\d{1,4}$/D', (string)$values['minwords'])) {
            $errors['minwords'] = 'badminimum';
        }
        $questions = self::questions($values);
        if (count($questions) > 10 || in_array('', array_column($questions, 'label'), true)) {
            $errors['questions'] = 'badquestions';
        }
        return $errors;
    }

    public static function questions(array $values): array {
        $questions = [];
        foreach (preg_split('/\R/u', $values['questions']) as $line) {
            $line = trim($line);
            if ($line !== '') {
                $questions[] = ['label' => trim(ltrim($line, '*')), 'required' => str_starts_with($line, '*')];
            }
        }
        return $questions;
    }

    /** One consistent explanation in the editor, import preview and reviewer form. */
    public static function message(array $settings, bool $required, bool $short = false): string {
        $key = $required ? 'required' : 'optional';
        if ($settings['condition'] !== 'never') {
            $key = 'if' . $settings['condition'];
        }
        $help = get_string($key, 'workshopform_justified', $settings['threshold']);
        if ($settings['minwords']) {
            $help .= ' · ' . get_string($short ? 'mincount' : 'wordlimit', 'workshopform_justified', $settings['minwords']);
        }
        return $help;
    }

    public static function choices(\stdClass $row): array {
        $levels = self::levels(self::settings($row)['levels']);
        if (!$levels) {
            return $row->grade ? make_grades_menu($row->grade) : [];
        }
        foreach ($levels as $score => $label) {
            $levels[$score] = $score . ' — ' . $label;
        }
        return $levels;
    }

    public static function errors(\stdClass $row, int $i, array $data): array {
        $values = self::settings($row);
        $score = $data["grade__idx_$i"] ?? null;
        $errors = [];
        if ($row->grade && (!is_numeric($score) || !array_key_exists((string)$score, self::choices($row)))) {
            $errors["grade__idx_$i"] = ['pickscore', $i + 1];
        }
        $required = $row->requirecomment || (is_numeric($score) && match ($values['condition']) {
            'below' => $score < $values['threshold'],
            'above' => $score > $values['threshold'],
            default => false,
        });
        $field = "peercomment__idx_$i";
        $comment = (string)($data[$field] ?? '');
        $filled = \workshop_justified_strategy::has_justification($comment);
        if ($required && !$filled) {
            $errors[$field] = ['missingjustification', $i + 1];
        } else if ($filled && $values['minwords'] && self::words($comment) < $values['minwords']) {
            $errors[$field] = ['wordlimit', $values['minwords']];
        }
        foreach (self::questions($values) as $j => $question) {
            $key = "answer{$j}__idx_$i";
            if ($question['required'] && !\workshop_justified_strategy::has_justification($data[$key] ?? '')) {
                $errors[$key] = ['missinganswer', $j + 1];
            }
        }
        return $errors;
    }

    public static function words(string $text): int {
        return preg_match_all("/[\p{L}\p{N}]+(?:[-’'][\p{L}\p{N}]+)*/u", $text);
    }

    // Keep responses readable in native backups, privacy exports and third-party reports.
    public static function compose(\stdClass $row, int $i, array $data): string {
        $text = (string)($data["peercomment__idx_$i"] ?? '');
        foreach (self::questions(self::settings($row)) as $j => $question) {
            $answer = (string)($data["answer{$j}__idx_$i"] ?? '');
            $text .= "\n\n[" . $question['label'] . "]\n" . str_replace("\n", "\n ", $answer);
        }
        return $text;
    }

    /** Omit unanswered questions and count only the reviewer's own words for moderation. */
    public static function present(\stdClass $row, string $text, bool $labels = true): string {
        $current = new \stdClass();
        self::restore($row, 0, $text, $current);
        $parts = [trim($current->peercomment__idx_0)];
        foreach (self::questions(self::settings($row)) as $j => $question) {
            $answer = trim($current->{"answer{$j}__idx_0"} ?? '');
            if ($answer !== '') {
                $parts[] = ($labels ? $question['label'] . "\n" : '') . $answer;
            }
        }
        return implode("\n\n", array_filter($parts, 'strlen'));
    }

    public static function restore(\stdClass $row, int $i, string $text, \stdClass $current): void {
        $answers = [];
        foreach (array_reverse(self::questions(self::settings($row)), true) as $j => $question) {
            $separator = "\n\n[" . $question['label'] . "]\n";
            $pos = strrpos($text, $separator);
            if ($pos === false) {
                break;
            }
            $answers["answer{$j}__idx_$i"] = str_replace("\n ", "\n", substr($text, $pos + strlen($separator)));
            $text = substr($text, 0, $pos);
        }
        $current->{"peercomment__idx_$i"} = $text;
        foreach ($answers as $key => $answer) {
            $current->$key = $answer;
        }
    }
}
