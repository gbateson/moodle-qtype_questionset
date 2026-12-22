<?php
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
 * Upgrade code for the question set question type.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the question set question type.
 *
 * @param int $oldversion the version that is being upgraded.
 * @return bool
 */
function xmldb_qtype_questionset_upgrade($oldversion) {
    global $DB;

    // Add or update this plugin's prompt and output format in the library of the AI bridge, if it is installed.
    if ($DB->get_manager()->table_exists('tool_aibridge_templates')) {
        \tool_aibridge\library::sync_component('qtype_questionset');
    }

    return true;
}
