<?php
// SPDX-FileCopyrightText: 2026 José Carlos Paiva (modifications to Moodle Workshop accumulative grading)
// SPDX-License-Identifier: GPL-3.0-or-later
use workshopform_justified\criterion;

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/../../lib.php');
require_once(__DIR__ . '/../edit_form.php');

class workshop_edit_justified_strategy_form extends workshop_edit_strategy_form {
    protected function definition_inner(&$mform) {
        $current = $this->_customdata['current'];
        $count = $this->_customdata['norepeats'];
        $component = 'workshopform_justified';
        $url = new moodle_url('/mod/workshop/form/justified/library.php', ['id' => $this->workshop->cm->id]);
        $mform->addElement('html', html_writer::div(html_writer::span(get_string('edithelp', $component)) .
            html_writer::link($url, get_string('forms', $component), ['class' => 'btn btn-outline-primary']), 'wj-intro'));
        $mform->addElement('hidden', 'norepeats', $count);
        $mform->setType('norepeats', PARAM_INT);
        $mform->setConstants(['norepeats' => $count]);
        $conditions = [];
        foreach (['never', 'below', 'above'] as $rule) {
            $conditions[$rule] = get_string($rule, $component);
        }
        for ($i = 0; $i < $count; $i++) {
            $suffix = "__idx_$i";
            $name = $current->{'description' . $suffix} ?? '';
            $title = $name ? shorten_text(content_to_text($name, $current->{'description' . $suffix . 'format'}), 60)
                : get_string('newcriterion', $component);
            $heading = get_string('criterion', $component, $i + 1) . ' · ' . s($title);
            if ($name) {
                $values = criterion::read((array)$current, $i);
                $grade = $current->{'grade' . $suffix};
                if (!$grade || $values['levels']) {
                    $heading .= ' · ' . get_string($grade ? 'rubric' : 'qualitative', $component);
                }
            }
            $mform->addElement('header', 'dimension' . $i, $heading);
            $mform->addElement('hidden', 'dimensionid' . $suffix, 0);
            $mform->setType('dimensionid' . $suffix, PARAM_INT);
            if ($name) {
                $summary = get_string('rulesummary', $component) . ' · ' . criterion::message($values, !empty($current->{'requirecomment' . $suffix}), true);
                $mform->addElement('html', html_writer::div(s($summary), 'wj-meta wj-editor-summary'));
            }
            $mform->addElement('editor', 'description' . $suffix . '_editor', get_string('description', $component),
                ['rows' => 4], $this->_customdata['descriptionopts']);
            $mform->addElement('modgrade', 'grade' . $suffix, get_string('pointscale', $component));
            $mform->setDefault('grade' . $suffix, 10);
            $mform->addElement('static', 'qualitativehint' . $suffix, '', get_string('commentonlyhint', $component));
            $mform->hideIf('qualitativehint' . $suffix, 'grade' . $suffix . '[modgrade_type]', 'neq', 'none');
            $mform->addElement('select', 'weight' . $suffix, get_string('weight', $component),
                workshop::available_dimension_weights_list());
            $mform->setDefault('weight' . $suffix, 1);
            $mform->addElement('advcheckbox', 'requirecomment' . $suffix, get_string('requirecomment', $component));
            $mform->addElement('text', 'guidance' . $suffix, get_string('guidance', $component), ['size' => 50]);
            $mform->setType('guidance' . $suffix, PARAM_TEXT);
            $mform->addElement('select', 'condition' . $suffix, get_string('condition', $component), $conditions);
            $mform->hideIf('condition' . $suffix, 'requirecomment' . $suffix, 'checked');
            foreach (['threshold', 'minwords'] as $key) {
                $mform->addElement('text', $key . $suffix, get_string($key, $component), ['size' => 6]);
                $mform->setType($key . $suffix, PARAM_TEXT);
                $mform->setDefault($key . $suffix, 0);
            }
            $mform->hideIf('threshold' . $suffix, 'condition' . $suffix, 'eq', 'never');
            $mform->hideIf('threshold' . $suffix, 'requirecomment' . $suffix, 'checked');
            foreach (['questions' => 'question', 'levels' => 'level'] as $key => $prefix) {
                $placeholder = str_replace('\n', "\n", get_string($prefix . 'placeholder', $component));
                $mform->addElement('textarea', $key . $suffix, get_string($key, $component),
                    ['rows' => 3, 'cols' => 48, 'placeholder' => $placeholder]);
                $mform->setType($key . $suffix, PARAM_RAW_TRIMMED);
                $mform->addElement('static', $prefix . 'hint' . $suffix, '', get_string($prefix . 'hint', $component));
            }
            foreach (['condition', 'threshold', 'minwords', 'questions', 'levels', 'levelhint', 'questionhint'] as $field) {
                $mform->setAdvanced($field . $suffix);
            }
        }
        $mform->registerNoSubmitButton('noadddims');
        $mform->addElement('submit', 'noadddims', get_string('addmoredimensions', 'workshopform_accumulative',
            workshop_justified_strategy::ADDDIMS));
        $mform->closeHeaderBefore('noadddims');
        $this->set_data($current);
    }

    protected function validation_inner($data, $files) {
        $errors = [];
        for ($i = 0; $i < $this->_customdata['norepeats']; $i++) {
            if (trim($data["description__idx_{$i}_editor"]['text'] ?? '') === '') {
                continue;
            }
            foreach (criterion::validate(criterion::read($data, $i), (int)$data["grade__idx_$i"]) as $field => $key) {
                $errors["{$field}__idx_$i"] = get_string($key, 'workshopform_justified');
            }
        }
        return $errors;
    }
}
