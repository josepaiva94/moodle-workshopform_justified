<?php
// SPDX-FileCopyrightText: 2026 José Carlos Paiva
// SPDX-License-Identifier: MIT OR GPL-3.0-or-later
use workshopform_justified\library;

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/workshop/locallib.php');
$id = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($id, 'workshop');
require_login($course, false, $cm);
require_capability('mod/workshop:editdimensions', $cm->context);
$component = 'workshopform_justified';
$url = new moodle_url('/mod/workshop/form/justified/library.php', ['id' => $id]);
$back = new moodle_url('/mod/workshop/editform.php', ['cmid' => $id]);
$PAGE->set_url($url);
$PAGE->set_cm($cm, $course);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('forms', $component));
$PAGE->set_heading($course->fullname);
$export = optional_param('export', '', PARAM_ALPHA);
if ($export) {
    $rows = $export === 'sample' ? [[get_string('criterion', $component, 1), 10, 1, 0, 'below', 5, 6, '', '', '']]
        : library::rows($cm->instance);
    \core\dataformat::download_data('workshop-form', 'csv', library::COLUMNS, $rows);
    exit;
}
$available = library::can_append($cm->instance);
$sources = $available ? library::sources($id) : [];
$error = '';
$records = [];
if ($available && data_submitted()) {
    require_sesskey();
    $token = optional_param('token', '', PARAM_ALPHANUM);
    if ($token) {
        $pending = $SESSION->wjimport[$id] ?? null;
        if (!$pending || !hash_equals($pending->token, $token)) {
            throw new moodle_exception('invalidfile', $component);
        }
        library::append($cm->instance, $pending->records);
        unset($SESSION->wjimport[$id]);
        redirect($back, get_string('imported', $component), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    $source = optional_param('source', 0, PARAM_INT);
    $upload = $_FILES['grid'] ?? [];
    try {
        $file = !empty($upload['tmp_name']) && is_uploaded_file($upload['tmp_name']);
        if ($file === isset($sources[$source])) {
            throw new moodle_exception('chooseone', $component);
        }
        if ($file) {
            $ext = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
            if ($upload['error'] || $upload['size'] > 1048576 || !in_array($ext, ['csv', 'xlsx'])) {
                throw new moodle_exception('invalidfile', $component);
            }
            \core\antivirus\manager::scan_file($upload['tmp_name'], $upload['name'], false);
            $lines = library::upload($upload['tmp_name'], $ext);
        } else {
            $other = get_coursemodule_from_id('workshop', $source, 0, false, MUST_EXIST);
            $lines = library::rows($other->instance);
        }
        $records = library::prepare($lines, $course->id);
        $token = random_string(32);
        $SESSION->wjimport[$id] = (object)['records' => $records, 'token' => $token];
    } catch (Throwable $e) {
        $error = $e instanceof moodle_exception && $e->module === $component
            ? $e->getMessage() : get_string('invalidfile', $component);
    }
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('forms', $component));
echo html_writer::link($back, get_string('returntoform', $component));
if ($error) {
    echo $OUTPUT->notification($error);
}
$choices = [];
foreach ($sources as $key => $label) {
    $choices[] = ['id' => $key, 'label' => $label];
}
foreach ($records as $record) {
    $record->rules = \workshopform_justified\criterion::settings($record);
    $record->rule = \workshopform_justified\criterion::message($record->rules, (bool)$record->requirecomment, true);
    $record->grading = match (true) {
        $record->grade === 0 => get_string('qualitative', $component),
        $record->grade < 0 => get_string('scalehint', $component) . ' · ' . get_scales_menu($course->id)[-$record->grade],
        default => get_string('grade', $component) . ' 0–' . $record->grade,
    };
}
echo $OUTPUT->render_from_template('workshopform_justified/library', [
    'action' => $url->out(false), 'sesskey' => sesskey(), 'sources' => $choices, 'available' => $available,
    'sample' => (new moodle_url($url, ['export' => 'sample']))->out(false),
    'download' => (new moodle_url($url, ['export' => 'current']))->out(false),
    'records' => $records, 'token' => $token ?? '', 'preview' => !empty($records),
]);
echo $OUTPUT->footer();
