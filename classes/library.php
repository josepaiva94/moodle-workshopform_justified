<?php
// SPDX-FileCopyrightText: 2026 José Carlos Paiva
// SPDX-License-Identifier: MIT OR GPL-3.0-or-later
namespace workshopform_justified;

use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Reader\Csv;

/** Reusable, portable text-only form definitions. */
final class library {
    public const COLUMNS = ['description', 'grade', 'weight', 'required', 'condition', 'threshold',
        'minwords', 'guidance', 'questions', 'levels'];

    public static function sources(int $except): array {
        global $DB;
        $sources = [];
        $courses = get_user_capability_course('mod/workshop:editdimensions', null, false, 'fullname');
        foreach ($courses as $course) {
            foreach (get_fast_modinfo($course)->get_instances_of('workshop') as $cm) {
                if ($cm->id != $except && $cm->uservisible && has_capability('mod/workshop:editdimensions', $cm->context)
                        && $DB->record_exists('workshopform_justified', ['workshopid' => $cm->instance])) {
                    $sources[$cm->id] = $course->fullname . ' / ' . $cm->name;
                }
            }
        }
        return $sources;
    }

    public static function rows(int $workshopid): array {
        global $DB;
        $rows = [];
        foreach ($DB->get_records('workshopform_justified', ['workshopid' => $workshopid], 'sort, id') as $record) {
            $rows[] = ['description' => content_to_text($record->description, $record->descriptionformat),
                'grade' => $record->grade, 'weight' => $record->weight, 'required' => $record->requirecomment]
                + criterion::settings($record);
        }
        return $rows;
    }

    public static function upload(string $path, string $ext): array {
        global $CFG;
        require_once($CFG->libdir . '/excellib.class.php');
        if ($ext === 'xlsx') {
            $zip = new \ZipArchive();
            if ($zip->open($path) !== true) {
                throw new \moodle_exception('invalidfile', 'workshopform_justified');
            }
            $size = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $size += $zip->statIndex($i)['size'];
            }
            $zip->close();
            if ($size > 8 * 1024 * 1024) {
                throw new \moodle_exception('invalidfile', 'workshopform_justified');
            }
            $reader = new Xlsx();
        } else {
            $reader = new Csv();
        }
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);
        $sheet = $book->getSheet(0);
        if ($sheet->getHighestDataRow() > 101 || $sheet->getHighestDataColumn() !== 'J') {
            throw new \moodle_exception('invalidfile', 'workshopform_justified');
        }
        $lines = $sheet->rangeToArray('A1:J' . $sheet->getHighestDataRow(), '', false, false);
        if (array_shift($lines) !== self::COLUMNS) {
            throw new \moodle_exception('invalidfile', 'workshopform_justified');
        }
        return array_map(fn($line) => array_combine(self::COLUMNS, $line), $lines);
    }

    public static function prepare(array $rows, int $courseid): array {
        global $CFG;
        if (!$rows || count($rows) > 100) {
            throw new \moodle_exception('invalidfile', 'workshopform_justified');
        }
        $records = [];
        foreach ($rows as $i => $line) {
            $line = array_map(fn($v) => trim((string)$v), $line);
            $settings = array_intersect_key($line, criterion::DEFAULTS);
            foreach (criterion::DEFAULTS as $field => $default) {
                if (($settings[$field] ?? '') === '') {
                    $settings[$field] = $default;
                }
            }
            $grade = (int)$line['grade'];
            if ($line['description'] === '' || (string)$grade !== $line['grade'] ||
                    $grade > ($CFG->gradepointmax ?? 100) ||
                    ($grade < 0 && !isset(get_scales_menu($courseid)[-$grade])) ||
                    !isset(\workshop::available_dimension_weights_list()[$line['weight']]) ||
                    !in_array($line['required'], ['0', '1', ''], true) ||
                    ($line['required'] && $settings['condition'] !== 'never') ||
                    criterion::validate($settings, $grade)) {
                throw new \moodle_exception('rowerror', 'workshopform_justified', '', $i + 2);
            }
            $records[] = (object)['description' => $line['description'], 'descriptionformat' => FORMAT_PLAIN,
                'weight' => (int)$line['weight'], 'grade' => $grade, 'requirecomment' => (int)$line['required'],
                'settings' => json_encode($settings, JSON_THROW_ON_ERROR)];
        }
        return $records;
    }

    public static function can_append(int $workshopid): bool {
        global $DB;
        return $DB->record_exists('workshop', ['id' => $workshopid, 'strategy' => 'justified', 'phase' => \workshop::PHASE_SETUP])
            && !$DB->record_exists_sql('SELECT 1 FROM {workshop_assessments} a JOIN {workshop_submissions} s
                ON s.id = a.submissionid WHERE s.workshopid = ? AND a.grade IS NOT NULL', [$workshopid]);
    }

    public static function append(int $workshopid, array $records): void {
        global $DB;
        $lock = \core\lock\lock_config::get_lock_factory('workshopform_justified')->get_lock("form:$workshopid", 5);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            if (!self::can_append($workshopid)) {
                throw new \moodle_exception('closed', 'workshopform_justified');
            }
            $transaction = $DB->start_delegated_transaction();
            $sort = $DB->get_field_sql('SELECT MAX(sort) FROM {workshopform_justified} WHERE workshopid = ?', [$workshopid]);
            foreach ($records as $record) {
                $record->workshopid = $workshopid;
                $record->sort = ++$sort;
                $DB->insert_record('workshopform_justified', $record);
            }
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }
    }
}
