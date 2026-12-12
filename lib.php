<?php
// SPDX-FileCopyrightText: 2026 José Carlos Paiva (modifications to Moodle Workshop accumulative grading)
// SPDX-License-Identifier: GPL-3.0-or-later

// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * This file defines a class with justified grading strategy logic
 *
 * @package    workshopform_justified
 * @copyright  2009 David Mudrak <david.mudrak@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use workshopform_justified\criterion;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../accumulative/lib.php');
require_once($CFG->libdir . '/gradelib.php');           // to handle float vs decimal issues

/**
 * Server workshop files
 *
 * @category files
 * @param stdClass $course course object
 * @param stdClass $cm course module object
 * @param stdClass $context context object
 * @param string $filearea file area
 * @param array $args extra arguments
 * @param bool $forcedownload whether or not force download
 * @param array $options additional options affecting the file serving
 * @return bool
 */
function workshopform_justified_pluginfile($course, $cm, $context, $filearea, array $args, $forcedownload, array $options=array()) {
    global $DB;

    if ($context->contextlevel != CONTEXT_MODULE) {
        return false;
    }

    require_login($course, true, $cm);

    if ($filearea !== 'description') {
        return false;
    }

    $itemid = (int)array_shift($args); // the id of the assessment form dimension
    if (!$workshop = $DB->get_record('workshop', array('id' => $cm->instance))) {
        send_file_not_found();
    }

    if (!$dimension = $DB->get_record('workshopform_justified', array('id' => $itemid ,'workshopid' => $workshop->id))) {
        send_file_not_found();
    }

    require_capability('mod/workshop:view', $context);
    $fs = get_file_storage();
    $relativepath = implode('/', $args);
    $fullpath = "/$context->id/workshopform_justified/$filearea/$itemid/$relativepath";
    if (!$file = $fs->get_file_by_hash(sha1($fullpath)) or $file->is_directory()) {
        return false;
    }

    // finally send the file
    send_stored_file($file, 0, 0, $forcedownload, $options);
}

/**
 * Accumulative grades with per-criterion justification requirements.
 */
class workshop_justified_strategy extends workshop_accumulative_strategy {

    /**
     * Factory method returning an instance of an assessment form editor class
     *
     * @param $actionurl URL of form handler, defaults to auto detect the current url
     */
    public function get_edit_strategy_form($actionurl=null) {
        global $CFG;    // needed because the included files use it
        global $PAGE;

        require_once(__DIR__ . '/edit_form.php');

        $fields             = $this->prepare_form_fields($this->dimensions);
        $nodimensions       = count($this->dimensions);
        $norepeatsdefault   = max($nodimensions + self::ADDDIMS, self::MINDIMS);
        $norepeats          = optional_param('norepeats', $norepeatsdefault, PARAM_INT);    // number of dimensions
        $noadddims          = optional_param('noadddims', '', PARAM_ALPHA);                 // shall we add more?
        if ($noadddims) {
            $norepeats += self::ADDDIMS;
        }

        // Append editor context to editor options, giving preference to existing context.
        $this->descriptionopts = array_merge(array('context' => $PAGE->context), $this->descriptionopts);

        // prepare the embeded files
        for ($i = 0; $i < $nodimensions; $i++) {
            // prepare all editor elements
            $fields = file_prepare_standard_editor($fields, 'description__idx_'.$i, $this->descriptionopts,
                $PAGE->context, 'workshopform_justified', 'description', $fields->{'dimensionid__idx_'.$i});
        }

        $customdata = array();
        $customdata['workshop'] = $this->workshop;
        $customdata['strategy'] = $this;
        $customdata['norepeats'] = $norepeats;
        $customdata['descriptionopts'] = $this->descriptionopts;
        $customdata['current']  = $fields;
        $attributes = array('class' => 'editstrategyform wj-editor');

        return new workshop_edit_justified_strategy_form($actionurl, $customdata, 'post', '', $attributes);
    }

    /**
     * Save the assessment dimensions into database
     *
     * Saves data into the main strategy form table. If the record->id is null or zero,
     * new record is created. If the record->id is not empty, the existing record is updated. Records with
     * empty 'description' field are removed from database.
     * The passed data object are the raw data returned by the get_data().
     *
     * @uses $DB
     * @param stdClass $data Raw data returned by the dimension editor form
     * @return void
     */
    public function save_edit_strategy_form(stdclass $data) {
        global $DB, $PAGE;

        $transaction = $DB->start_delegated_transaction();
        $norepeats  = $data->norepeats;

        $data       = $this->prepare_database_fields($data);
        $records    = $data->accumulative;
        $todelete   = array();              // dimension ids to be deleted

        for ($i=0; $i < $norepeats; $i++) {
            $record = $records[$i];
            if (!empty($record->id) && !isset($this->dimensions[$record->id])) {
                throw new invalid_parameter_exception('Unknown workshop criterion');
            }
            if (0 == strlen(trim($record->description_editor['text']))) {
                if ($record->id && $DB->record_exists('workshop_grades', ['dimensionid' => $record->id, 'strategy' => 'justified'])) {
                    throw new moodle_exception('inuse', 'workshopform_justified');
                }
                if (!empty($record->id)) {
                    // existing record with empty description - to be deleted
                    $todelete[] = $record->id;
                }
                continue;
            }
            if (empty($record->id)) {
                // new field
                $record->id         = $DB->insert_record('workshopform_justified', $record);
            } else {
                // exiting field
                $DB->update_record('workshopform_justified', $record);
            }
            // re-save with correct path to embeded media files
            $record = file_postupdate_standard_editor($record, 'description', $this->descriptionopts,
                                                      $PAGE->context, 'workshopform_justified', 'description', $record->id);
            $DB->update_record('workshopform_justified', $record);
        }
        $this->delete_dimensions($todelete);
        $transaction->allow_commit();
        $this->dimensions = $this->load_fields();
    }

    /**
     * Factory method returning an instance of an assessment form
     *
     * @param moodle_url $actionurl URL of form handler, defaults to auto detect the current url
     * @param string $mode          Mode to open the form in: preview/assessment
     * @param stdClass $assessment  The current assessment
     * @param bool $editable
     * @param array $options
     */
    public function get_assessment_form(?moodle_url $actionurl=null, $mode='preview', ?stdclass $assessment=null, $editable=true, $options=array()) {
        global $CFG;    // needed because the included files use it
        global $PAGE;
        global $DB;
        require_once(__DIR__ . '/assessment_form.php');

        if ($editable) {
            $PAGE->requires->js('/mod/workshop/form/justified/feedback.js');
        }
        $fields         = $this->prepare_form_fields($this->dimensions);
        $nodimensions   = count($this->dimensions);

        // rewrite URLs to the embeded files
        for ($i = 0; $i < $nodimensions; $i++) {
            $fields->{'description__idx_'.$i} = file_rewrite_pluginfile_urls($fields->{'description__idx_'.$i},
                'pluginfile.php', $PAGE->context->id, 'workshopform_justified', 'description', $fields->{'dimensionid__idx_'.$i});
        }

        if ('assessment' === $mode and !empty($assessment)) {
            // load the previously saved assessment data
            $grades = $this->get_current_assessment_data($assessment);
            $current = new stdclass();
            for ($i = 0; $i < $nodimensions; $i++) {
                $dimid = $fields->{'dimensionid__idx_'.$i};
                if (isset($grades[$dimid])) {
                    $current->{'gradeid__idx_'.$i}      = $grades[$dimid]->id;
                    $current->{'grade__idx_'.$i}        = (int)$grades[$dimid]->grade;
                    criterion::restore($this->dimensions[$dimid], $i, (string)$grades[$dimid]->peercomment, $current);
                }
            }
        }

        // set up the required custom data common for all strategies
        $customdata['strategy'] = $this;
        $customdata['workshop'] = $this->workshop;
        $customdata['mode']     = $mode;
        $customdata['options']  = $options;

        // set up strategy-specific custom data
        $customdata['nodims']   = $nodimensions;
        $customdata['dimensions'] = array_values($this->dimensions);
        $customdata['fields']   = $fields;
        $customdata['current']  = isset($current) ? $current : null;
        $attributes = array('class' => 'assessmentform justified');

        return new workshop_justified_assessment_form($actionurl, $customdata, 'post', '', $attributes, $editable);
    }

    /**
     * Saves the filled assessment
     *
     * This method processes data submitted using the form returned by {@link get_assessment_form()}
     *
     * @param stdClass $assessment Assessment being filled
     * @param stdClass $data       Raw data as returned by the assessment form
     * @return float|null          Raw grade (0.00000 to 100.00000) for submission as suggested by the peer
     */
    public function save_assessment(stdclass $assessment, stdclass $data) {
        global $DB;

        // Use the saved rubric and existing grade IDs, including on resubmission.
        $dimensions = array_values($this->load_fields());
        if (count($dimensions) !== (int)($data->nodims ?? -1)) {
            throw new invalid_parameter_exception('The assessment form has changed');
        }
        $this->dimensions = array_column($dimensions, null, 'id');
        $current = $this->get_current_assessment_data($assessment);
        $records = [];
        foreach ($dimensions as $i => $dimension) {
            if ((int)($data->{'dimensionid__idx_' . $i} ?? 0) !== (int)$dimension->id) {
                throw new invalid_parameter_exception('The assessment criterion has changed');
            }
            foreach (criterion::errors($dimension, $i, (array)$data) as [$key, $arg]) {
                throw new moodle_exception($key, 'workshopform_justified', '', $arg);
            }
            $score = $data->{'grade__idx_' . $i} ?? null;
            $comment = criterion::compose($dimension, $i, (array)$data);
            $record = (object)[
                'assessmentid' => $assessment->id,
                'dimensionid' => $dimension->id,
                'strategy' => 'justified',
                'grade' => $dimension->grade ? $score : null,
                'peercomment' => $comment,
                'peercommentformat' => FORMAT_PLAIN,
            ];
            $record->id = $current[$dimension->id]->id ?? null;
            $records[] = $record;
        }
        $transaction = $DB->start_delegated_transaction();
        foreach ($records as $record) {
            if ($record->id) {
                $DB->update_record('workshop_grades', $record);
            } else {
                $DB->insert_record('workshop_grades', $record);
            }
        }
        $grade = $this->update_peer_grade($assessment);
        $transaction->allow_commit();
        return $grade;
    }

    /** Match Workshop Comments for an entirely qualitative assessment. */
    protected function calculate_peer_grade(array $grades) {
        if ($grades && !array_filter($this->dimensions, fn($d) => (int)$d->grade !== 0)) {
            return 100.0;
        }
        return parent::calculate_peer_grade($grades);
    }

    /** A justification must contain at least one visible character. */
    public static function has_justification(string $value): bool {
        return preg_match('/[^\s\p{Z}\p{Cf}]/u', $value) === 1;
    }

    /**
     * @see parent::get_dimensions_info()
     */
    public function get_dimensions_info() {
        global $DB;

        $sql = 'SELECT d.id, d.grade, d.weight, s.scale
                  FROM {workshopform_justified} d
             LEFT JOIN {scale} s ON (d.grade < 0 AND -d.grade = s.id)
                 WHERE d.workshopid = :workshopid';
        $params = array('workshopid' => $this->workshop->id);
        $dimrecords = $DB->get_records_sql($sql, $params);
        $diminfo = array();
        foreach ($dimrecords as $dimid => $dimrecord) {
            $diminfo[$dimid] = new stdclass();
            $diminfo[$dimid]->id = $dimid;
            $diminfo[$dimid]->weight = $dimrecord->grade ? $dimrecord->weight : 0;
            if ($dimrecord->grade < 0) {
                // the dimension uses a scale
                $diminfo[$dimid]->min = 1;
                $diminfo[$dimid]->max = count(explode(',', $dimrecord->scale));
                $diminfo[$dimid]->scale = $dimrecord->scale;
            } else {
                // the dimension uses points
                $diminfo[$dimid]->min = 0;
                $diminfo[$dimid]->max = grade_floatval($dimrecord->grade);
            }
        }
        return $diminfo;
    }

    /**
     * Is a given scale used by the instance of workshop?
     *
     * @param int $scaleid id of the scale to check
     * @param int|null $workshopid id of workshop instance to check, checks all in case of null
     * @return bool
     */
    public static function scale_used($scaleid, $workshopid=null) {
        global $DB;

        $conditions['grade'] = -$scaleid;
        if (!is_null($workshopid)) {
            $conditions['workshopid'] = $workshopid;
        }
        return $DB->record_exists('workshopform_justified', $conditions);
    }

    /**
     * Delete all data related to a given workshop module instance
     *
     * @see workshop_delete_instance()
     * @param int $workshopid id of the workshop module instance being deleted
     * @return void
     */
    public static function delete_instance($workshopid) {
        global $DB;

        $DB->delete_records('workshopform_justified', array('workshopid' => $workshopid));
    }

    ////////////////////////////////////////////////////////////////////////////////
    // Internal methods                                                           //
    ////////////////////////////////////////////////////////////////////////////////

    /**
     * Loads the fields of the assessment form currently used in this workshop
     *
     * @return array definition of assessment dimensions
     */
    protected function load_fields() {
        global $DB;

        $sql = 'SELECT *
                  FROM {workshopform_justified}
                 WHERE workshopid = :workshopid
                 ORDER BY sort';
        $params = array('workshopid' => $this->workshop->id);

        return $DB->get_records_sql($sql, $params);
    }

    /**
     * Maps the dimension data from DB to the form fields
     *
     * @param array $raw Array of raw dimension records as returned by {@link load_fields()}
     * @return array Array of fields data to be used by the mform set_data
     */
    protected function prepare_form_fields(array $raw) {

        $formdata = parent::prepare_form_fields($raw);
        foreach (array_values($raw) as $index => $dimension) {
            foreach (criterion::settings($dimension) as $field => $value) {
                $formdata->{$field . '__idx_' . $index} = $value;
            }
            $formdata->{'requirecomment__idx_' . $index} = $dimension->requirecomment;
        }
        return $formdata;
    }

    /**
     * Deletes dimensions and removes embedded media from its descriptions
     *
     * @param array $masterids
     * @return void
     */
    protected function delete_dimensions(array $ids) {
        global $DB, $PAGE;

        $fs = get_file_storage();
        foreach ($ids as $id) {
            if (!empty($id)) {   // to prevent accidental removal of all files in the area
                $fs->delete_area_files($PAGE->context->id, 'workshopform_justified', 'description', $id);
            }
        }
        $DB->delete_records_list('workshopform_justified', 'id', $ids);
    }

    /**
     * Prepares data returned by {@link workshop_edit_justified_strategy_form} so they can be saved into database
     *
     * It automatically adds some columns into every record. The sorting is
     * done by the order of the returned array and starts with 1.
     * Called internally from {@link save_edit_strategy_form()} only. Could be private but
     * keeping protected for unit testing purposes.
     *
     * @param stdClass $raw Raw data returned by mform
     * @return array Array of objects to be inserted/updated in DB
     */
    protected function prepare_database_fields(stdclass $raw) {
        $cook = parent::prepare_database_fields($raw);
        foreach ($cook->accumulative as $i => $dimension) {
            $values = criterion::read((array)$raw, $i);
            if (trim($dimension->description_editor['text']) !== '') {
                foreach (criterion::validate($values, (int)$dimension->grade) as $error) {
                    throw new moodle_exception($error, 'workshopform_justified');
                }
            }
            $dimension->settings = json_encode($values, JSON_THROW_ON_ERROR);
            $dimension->requirecomment = empty($raw->{'requirecomment__idx_' . $i}) ? 0 : 1;
        }
        return $cook;
    }

    /**
     * Returns the list of current grades filled by the reviewer indexed by dimensionid
     *
     * @param stdClass $assessment Assessment record
     * @return array [int dimensionid] => stdclass workshop_grades record
     */
    protected function get_current_assessment_data(stdclass $assessment) {
        global $DB;

        if (empty($this->dimensions)) {
            return array();
        }
        list($dimsql, $dimparams) = $DB->get_in_or_equal(array_keys($this->dimensions), SQL_PARAMS_NAMED);
        // beware! the caller may rely on the returned array is indexed by dimensionid
        $sql = "SELECT dimensionid, wg.*
                  FROM {workshop_grades} wg
                 WHERE assessmentid = :assessmentid AND strategy= :strategy AND dimensionid $dimsql";
        $params = array('assessmentid' => $assessment->id, 'strategy' => 'justified');
        $params = array_merge($params, $dimparams);

        return $DB->get_records_sql($sql, $params);
    }

}
