<?php
// SPDX-FileCopyrightText: 2026 José Carlos Paiva
// SPDX-License-Identifier: MIT OR GPL-3.0-or-later
use workshopform_justified\criterion;

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/../accumulative/assessment_form.php');

class workshop_justified_assessment_form extends workshop_accumulative_assessment_form {
    protected function definition_inner(&$mform) {
        $component = 'workshopform_justified';
        $fields = $this->_customdata['fields'];
        $mform->addElement('hidden', 'nodims', $this->_customdata['nodims']);
        $mform->setType('nodims', PARAM_INT);
        foreach ($this->_customdata['dimensions'] as $i => $dimension) {
            $settings = criterion::settings($dimension);
            $suffix = "__idx_$i";
            $mform->addElement('header', 'dimensionhdr' . $suffix, get_string('criterion', $component, $i + 1));
            foreach (['dimensionid' => $dimension->id, 'gradeid' => 0] as $key => $value) {
                $mform->addElement('hidden', $key . $suffix, $value);
                $mform->setType($key . $suffix, PARAM_INT);
            }
            $description = format_text($fields->{'description' . $suffix}, $dimension->descriptionformat);
            $mform->addElement('html', html_writer::div($description, 'wj-criterion'));
            if ($dimension->grade) {
                $options = [-1 => get_string('choosedots')] + criterion::choices($dimension);
                $mform->addElement('select', 'grade' . $suffix, get_string('grade', $component), $options);
            }
            $rule = $dimension->requirecomment ? 'required' : 'optional';
            if ($settings['condition'] !== 'never') {
                $rule = 'if' . $settings['condition'];
            }
            $help = criterion::message($settings, (bool)$dimension->requirecomment);
            if (!$dimension->grade) {
                $help = get_string('qualitative', $component) . ' · ' . $help;
            }
            $attributes = ['data-index' => $i, 'data-condition' => $settings['condition'],
                'data-threshold' => $settings['threshold'], 'data-minimum' => $settings['minwords'],
                'data-words' => get_string('words', $component), 'data-required' => get_string('nowrequired', $component)];
            $mform->addElement('html', html_writer::div(s($help), 'wj-meta wj-' . $rule, $attributes));
            $field = 'peercomment' . $suffix;
            $label = $settings['guidance'] ?: get_string('comment', $component);
            $mform->addElement('textarea', $field, s($label), ['rows' => 3, 'cols' => 56]);
            $mform->setType($field, PARAM_RAW);
            if ($dimension->requirecomment) {
                $mform->addRule($field, get_string('missingjustification', $component, $i + 1), 'required', null, 'client');
            }
            foreach (criterion::questions($settings) as $j => $question) {
                $key = "answer$j" . $suffix;
                $mform->addElement('textarea', $key, s($question['label']), ['rows' => 3, 'cols' => 56]);
                $mform->setType($key, PARAM_RAW);
                if ($question['required']) {
                    $mform->addRule($key, get_string('missinganswer', $component, $j + 1), 'required', null, 'client');
                }
            }
        }
        $this->set_data($this->_customdata['current']);
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        foreach ($this->_customdata['dimensions'] as $i => $dimension) {
            foreach (criterion::errors($dimension, $i, $data) as $field => [$key, $arg]) {
                $errors[$field] = get_string($key, 'workshopform_justified', $arg);
            }
        }
        return $errors;
    }
}
