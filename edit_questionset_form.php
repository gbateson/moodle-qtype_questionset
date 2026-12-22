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
 * Editing form for the question set question type.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/multianswer/edit_multianswer_form.php');

/**
 * Form for editing question sets.
 */
class qtype_questionset_edit_form extends qtype_multianswer_edit_form {
    #[\Override]
    protected function definition_inner($mform) {
        parent::definition_inner($mform);
        $help = $mform->createElement(
            'static',
            'numbercodes',
            get_string('numbercodes', 'qtype_questionset'),
            get_string('numbercodes_desc', 'qtype_questionset'),
        );
        $mform->insertElementBefore($help, 'analyzequestion');
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $extracted = qtype_multianswer_extract_question($data['questiontext']);
        $count = qtype_questionset::count_subquestions($extracted->questiontext);
        preg_match_all('/\[\[Q(\d+)\]\]/', $extracted->questiontext['text'], $matches);
        foreach ($matches[1] as $index) {
            if ($index < 1 || $index > $count) {
                $error = get_string('invalidnumbercode', 'qtype_questionset', ['code' => "[[Q{$index}]]", 'count' => $count]);
                $errors['questiontext'] = isset($errors['questiontext']) ? $errors['questiontext'] . ' ' . $error : $error;
                break;
            }
        }
        return $errors;
    }

    #[\Override]
    public function qtype() {
        return 'questionset';
    }
}
