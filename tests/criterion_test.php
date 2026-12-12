<?php
// SPDX-FileCopyrightText: 2026 José Carlos Paiva
// SPDX-License-Identifier: MIT OR GPL-3.0-or-later
namespace workshopform_justified;

final class criterion_test extends \advanced_testcase {
    public function test_conditions_levels_prompts_and_round_trip(): void {
        global $CFG, $DB, $PAGE;
        require_once($CFG->dirroot . '/mod/workshop/locallib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $w = $gen->create_module('workshop', ['course' => $course->id, 'strategy' => 'justified']);
        $cm = get_fast_modinfo($course)->instances['workshop'][$w->id];
        $PAGE->set_context($cm->context);
        $config = ['description' => 'Clareza', 'grade' => 10, 'weight' => 1, 'required' => 0,
            'condition' => 'below', 'threshold' => 6, 'minwords' => 3, 'guidance' => 'Explique',
            'questions' => "* Ponto forte\nSugestão", 'levels' => "0: Não\n5: Parcial\n10: Sim"];
        $text = ['description' => 'Observações', 'grade' => 0, 'weight' => 1, 'required' => 1] + criterion::DEFAULTS;
        library::append($w->id, library::prepare([$config, $text], $course->id));
        $this->assertEquals(['Clareza', 'Observações'], array_column(library::rows($w->id), 'description'));
        $dims = array_values($DB->get_records('workshopform_justified', ['workshopid' => $w->id], 'sort'));
        $wg = $gen->get_plugin_generator('mod_workshop');
        $sid = $wg->create_submission($w->id, $gen->create_user()->id);
        $aid = $wg->create_assessment($sid, $gen->create_user()->id);
        $assessment = $DB->get_record('workshop_assessments', ['id' => $aid]);
        $strategy = (new \workshop($w, $cm, $course))->grading_strategy_instance();
        $form = $strategy->get_assessment_form(null, 'assessment', $assessment);
        $input = ['nodims' => 2, 'dimensionid__idx_0' => $dims[0]->id, 'dimensionid__idx_1' => $dims[1]->id,
            'grade__idx_0' => 5, 'peercomment__idx_0' => 'Bom.', 'peercomment__idx_1' => 'Continue.'];
        $errors = $form->validation($input, []);
        $this->assertArrayHasKey('peercomment__idx_0', $errors);
        $this->assertArrayHasKey('answer0__idx_0', $errors);
        $input['grade__idx_0'] = 7;
        $this->assertArrayHasKey('grade__idx_0', $form->validation($input, []));
        $input['grade__idx_0'] = 10;
        $input['peercomment__idx_0'] = '';
        $input['answer0__idx_0'] = "Primeiro parágrafo\nSegundo parágrafo";
        $this->assertSame([], $form->validation($input, []));
        $input['grade__idx_0'] = 5;
        try {
            $strategy->save_assessment($assessment, (object)$input);
            $this->fail('A missing conditional comment was accepted');
        } catch (\moodle_exception $e) {
            $this->assertSame('missingjustification', $e->errorcode);
        }
        $input['peercomment__idx_0'] = 'Há três argumentos.';
        $this->assertEquals(50, $strategy->save_assessment($assessment, (object)$input));
        $this->assertFalse(library::can_append($w->id));
        $comment = $DB->get_field('workshop_grades', 'peercomment', ['assessmentid' => $aid, 'dimensionid' => $dims[0]->id]);
        $restored = new \stdClass();
        criterion::restore($dims[0], 0, $comment, $restored);
        $this->assertSame($input['answer0__idx_0'], $restored->answer0__idx_0);
        $this->assertSame($input['peercomment__idx_0'], $restored->peercomment__idx_0);
        $this->assertSame('', $restored->answer1__idx_0);
        $this->assertSame(3, criterion::words("O guarda-chuva azul."));
        $copy = \core_courseformat\formatactions::cm($course->id)->duplicate(cmid: $cm->id);
        $this->assertSame($config['questions'], library::rows($copy->instance)[0]['questions']);
    }

    public function test_qualitative_form_records_completion_without_a_dimension_score(): void {
        global $CFG, $DB, $PAGE;
        require_once($CFG->dirroot . '/mod/workshop/locallib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $w = $gen->create_module('workshop', ['course' => $course->id, 'strategy' => 'justified']);
        $cm = get_fast_modinfo($course)->instances['workshop'][$w->id];
        $PAGE->set_context($cm->context);
        $criterion = ['description' => 'Suggestions', 'grade' => 0, 'weight' => 1, 'required' => 1] + criterion::DEFAULTS;
        library::append($w->id, library::prepare([$criterion], $course->id));
        $id = $DB->get_field('workshopform_justified', 'id', ['workshopid' => $w->id], MUST_EXIST);
        $wg = $gen->get_plugin_generator('mod_workshop');
        $sid = $wg->create_submission($w->id, $gen->create_user()->id);
        $aid = $wg->create_assessment($sid, $gen->create_user()->id);
        $assessment = $DB->get_record('workshop_assessments', ['id' => $aid]);
        $strategy = (new \workshop($w, $cm, $course))->grading_strategy_instance();
        $data = (object)['nodims' => 1, 'dimensionid__idx_0' => $id, 'peercomment__idx_0' => 'Cite the survey.'];
        $this->assertEquals(100, $strategy->save_assessment($assessment, $data));
        $this->assertNull($DB->get_field('workshop_grades', 'grade', ['assessmentid' => $aid], MUST_EXIST));
        $this->assertEquals(0, $strategy->get_dimensions_info()[$id]->weight);
    }

    public function test_import_both_formats_and_invalid_definition(): void {
        global $CFG;
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/mod/workshop/locallib.php');
        require_once($CFG->libdir . '/excellib.class.php');
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->fromArray([library::COLUMNS, ['Evidence', 10, 2, 0, 'above', 8, 3, 'Why?', '', '']], null, 'A1', true);
        $dir = make_request_directory();
        foreach (['xlsx' => 'Xlsx', 'csv' => 'Csv'] as $ext => $type) {
            $path = "$dir/form.$ext";
            \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($book, $type)->save($path);
            $lines = library::upload($path, $ext);
            $row = library::prepare($lines, SITEID)[0];
            $this->assertSame('Evidence', $row->description);
            $this->assertArrayHasKey('peercomment__idx_0', criterion::errors($row, 0, ['grade__idx_0' => 9]));
            $this->assertSame([], criterion::errors($row, 0, ['grade__idx_0' => 8]));
        }
        $lines[0]['levels'] = "5: first\n5: duplicate";
        $this->expectException(\moodle_exception::class);
        library::prepare($lines, SITEID);
    }
}
