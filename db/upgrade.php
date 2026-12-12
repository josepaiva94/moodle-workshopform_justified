<?php
// SPDX-FileCopyrightText: 2026 José Carlos Paiva
// SPDX-License-Identifier: MIT OR GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

function xmldb_workshopform_justified_upgrade($oldversion) {
    global $DB;
    if ($oldversion < 2026121200) {
        $manager = $DB->get_manager();
        $table = new xmldb_table('workshopform_justified');
        $field = new xmldb_field('settings', XMLDB_TYPE_TEXT, null, null, null, null, null, 'requirecomment');
        if (!$manager->field_exists($table, $field)) {
            $manager->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026121200, 'workshopform', 'justified');
    }
    return true;
}
