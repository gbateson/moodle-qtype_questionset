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
 * Restore support for the question set question type.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/multianswer/backup/moodle2/restore_qtype_multianswer_plugin.class.php');

/**
 * Provides the information to restore question sets.
 */
class restore_qtype_questionset_plugin extends restore_qtype_multianswer_plugin {
    #[\Override]
    protected function define_question_plugin_structure() {
        $paths = [];
        $this->add_question_question_answers($paths);
        $paths[] = new restore_path_element('questionset', $this->get_pathfor('/questionset'));
        return $paths;
    }

    /**
     * Process the qtype/questionset element.
     *
     * @param array $data the data from the backup file.
     */
    public function process_questionset($data) {
        $this->process_multianswer($data);
    }

    #[\Override]
    public function after_execute_question() {
        // Do nothing. The Cloze restore plugin always runs too, and it updates the sequence column for every
        // question_multianswer row created by the restore, including ours. Doing that twice would break the sequence.
    }
}
