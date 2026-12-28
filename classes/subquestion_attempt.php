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

use question_attempt;
use question_automatically_gradable;
use question_usage_null_observer;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/lib.php');

/**
 * Makes one sub-question of a question set look like a question attempt of its own.
 *
 * This lets the ordinary renderer of a question type display a sub-question. The names of the fields get the
 * prefix sub1_, sub2_ and so on, and only the responses to this sub-question are visible. The state is that of the
 * whole set. This is only for reading the attempt, so do not use it to change the attempt.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class subquestion_attempt extends question_attempt {
    /** @var string the prefix for the names of the fields. */
    protected string $subprefix;

    /** @var question_attempt the attempt at the whole question set. */
    protected question_attempt $setqa;

    /**
     * Create the object.
     *
     * @param question_attempt $qa the attempt at the whole question set.
     * @param int $subquestionindex the key of the sub-question.
     * @param question_automatically_gradable $subq the sub-question. This is not changed.
     */
    public function __construct(
        question_attempt $qa,
        /** @var int the key of the sub-question. */
        protected int $subquestionindex,
        question_automatically_gradable $subq,
    ) {
        $question = clone($subq);
        // This is the code that the teacher typed, which contains the right answer, so never display it.
        $question->questiontext = '';

        parent::__construct($question, $qa->usageid, new question_usage_null_observer(), $subq->defaultmark);
        $this->setqa = $qa;
        $this->subprefix = 'sub' . $subquestionindex . '_';
        $this->id = $qa->id;
        $this->slot = $qa->slot;
        $this->behaviour = $qa->behaviour;
        $this->steps = array_map(
            fn($step) => new subquestion_step($step, $this->subprefix),
            $qa->steps,
        );
        // The sub-question was initialised with the whole set.
        $this->questioninitialised = $qa->questioninitialised;
    }

    /**
     * Create the object from the attempt at the whole question set.
     *
     * @param question_attempt $qa the attempt at a question.
     * @param int $index the key of the sub-question.
     * @return self|null null if this is not a question set, or if there is no such sub-question.
     */
    public static function create(question_attempt $qa, int $index): ?self {
        $question = $qa->get_question();
        if (!($question instanceof \qtype_questionset_question) || !isset($question->subquestions[$index])) {
            return null;
        }
        return new self($qa, $index, $question->subquestions[$index]);
    }

    /**
     * Get the key of the sub-question, for example 2 for the second one in the question text.
     *
     * @return int
     */
    public function get_subquestion_index(): int {
        return $this->subquestionindex;
    }

    /**
     * Get the text of the whole question set, for example to tell an AI provider what the question was.
     *
     * The codes for sub-questions, which contain the right answers, are replaced by blanks.
     *
     * @return string HTML.
     */
    public function get_set_text(): string {
        $question = $this->setqa->get_question();
        return preg_replace('/\{#\d+\}/', '_____', $question->replace_number_codes($question->questiontext));
    }

    #[\Override]
    public function get_field_prefix() {
        return parent::get_field_prefix() . $this->subprefix;
    }

    #[\Override]
    public function get_outer_question_div_unique_id() {
        return parent::get_outer_question_div_unique_id() . '-' . rtrim($this->subprefix, '_');
    }
}
