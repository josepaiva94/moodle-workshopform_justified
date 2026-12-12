<?php
// SPDX-FileCopyrightText: 2026 José Carlos Paiva
// SPDX-License-Identifier: MIT OR GPL-3.0-or-later
namespace workshopform_justified;

final class strategy_test extends \advanced_testcase {
    /** Exercise the editor, both validation layers, resubmission and the inherited grading calculation. */
    public function test_mixed_criteria_and_resubmission(): void {
        global $CFG, $DB, $PAGE;
        require_once($CFG->dirroot . '/mod/workshop/locallib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $instance = $gen->create_module('workshop', ['course' => $course->id, 'strategy' => 'justified']);
        $cm = get_fast_modinfo($course)->instances['workshop'][$instance->id];
        $PAGE->set_context(\context_module::instance($cm->id));
        $workshop = new \workshop($instance, $cm, $course);
        $strategy = $workshop->grading_strategy_instance();
        $definition = (object)['norepeats' => 2];
        foreach (['Evidence', 'Clarity'] as $i => $label) {
            $definition->{'description__idx_' . $i . '_editor'} = ['text' => $label, 'format' => FORMAT_HTML, 'itemid' => 0];
            $definition->{'dimensionid__idx_' . $i} = 0;
            $definition->{'grade__idx_' . $i} = 10;
            $definition->{'weight__idx_' . $i} = 1;
            $definition->{'requirecomment__idx_' . $i} = $i === 0;
        }
        $strategy->save_edit_strategy_form($definition);
        $ids = array_keys($DB->get_records('workshopform_justified', ['workshopid' => $instance->id], 'sort', 'id'));
        $modulegen = $gen->get_plugin_generator('mod_workshop');
        $sid = $modulegen->create_submission($instance->id, $gen->create_user()->id);
        $aid = $modulegen->create_assessment($sid, $gen->create_user()->id);
        $assessment = $DB->get_record('workshop_assessments', ['id' => $aid]);
        $data = (object)['nodims' => 2, 'dimensionid__idx_0' => $ids[0], 'dimensionid__idx_1' => $ids[1],
            'grade__idx_0' => 6, 'grade__idx_1' => 8, 'peercomment__idx_0' => " \t", 'peercomment__idx_1' => ''];
        $form = $strategy->get_assessment_form(null, 'assessment', $assessment);
        $this->assertArrayHasKey('peercomment__idx_0', $form->validation((array)$data, []));
        $this->assertArrayNotHasKey('peercomment__idx_1', $form->validation((array)$data, []));
        try {
            $strategy->save_assessment($assessment, $data);
            $this->fail('A blank required justification was accepted');
        } catch (\moodle_exception $e) {
            $this->assertSame('missingjustification', $e->errorcode);
        }
        $this->assertFalse($DB->record_exists('workshop_grades', ['assessmentid' => $aid]));
        $data->peercomment__idx_0 = 'The submission cites two studies.';
        $this->assertSame([], $form->validation((array)$data, []));
        $this->assertEquals(70, $strategy->save_assessment($assessment, $data));
        $data->grade__idx_1 = 10;
        $this->assertEquals(80, $strategy->save_assessment($assessment, $data));
        $this->assertEquals(2, $DB->count_records('workshop_grades', ['assessmentid' => $aid]));
        $definition->dimensionid__idx_0 = $ids[0];
        $definition->dimensionid__idx_1 = $ids[1];
        $definition->requirecomment__idx_0 = 0;
        $definition->requirecomment__idx_1 = 1;
        $strategy->save_edit_strategy_form($definition);
        $reopened = $strategy->get_assessment_form(null, 'assessment', $assessment);
        $this->assertArrayHasKey('peercomment__idx_1', $reopened->validation((array)$data, []));

        $copy = \core_courseformat\formatactions::cm($course->id)->duplicate(cmid: $cm->id);
        $flags = $DB->get_records_menu('workshopform_justified', ['workshopid' => $copy->instance], 'sort', 'sort, requirecomment');
        $this->assertSame([1 => 0, 2 => 1], array_map('intval', $flags));
    }
}
