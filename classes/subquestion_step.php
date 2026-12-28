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

namespace qtype_questionset;

use question_attempt_step_subquestion_adapter;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');

/**
 * Makes one step of an attempt at a question set look like a step of an attempt at one of its sub-questions.
 *
 * The core class does this for most responses, but not for those that contain files.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class subquestion_step extends question_attempt_step_subquestion_adapter {
    #[\Override]
    public function get_id() {
        return $this->realstep->get_id();
    }

    #[\Override]
    public function get_qt_files($name, $contextid) {
        return $this->realstep->get_qt_files($this->add_prefix($name), $contextid);
    }

    #[\Override]
    public function prepare_response_files_draft_itemid($name, $contextid) {
        return $this->realstep->prepare_response_files_draft_itemid($this->add_prefix($name), $contextid);
    }

    #[\Override]
    public function prepare_response_files_draft_itemid_with_text($name, $contextid, $text) {
        return $this->realstep->prepare_response_files_draft_itemid_with_text($this->add_prefix($name), $contextid, $text);
    }

    #[\Override]
    public function rewrite_response_pluginfile_urls($text, $contextid, $name, $extras) {
        return $this->realstep->rewrite_response_pluginfile_urls($text, $contextid, $this->add_prefix($name), $extras);
    }
}
