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

use qtype_questionset\embeddable_manager;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/multianswer/edit_multianswer_form.php');

/**
 * Form for editing question sets.
 */
class qtype_questionset_edit_form extends qtype_multianswer_edit_form {
    #[\Override]
    protected function definition_inner($mform) {
        // This replaces the method in the parent class, which only knows the standard Cloze sub-questions.
        $mform->addElement('hidden', 'reload', 1);
        $mform->setType('reload', PARAM_INT);

        // The mark is the total of the marks of the sub-questions.
        $mform->removeElement('defaultmark');
        $this->confirm = optional_param('confirm', false, PARAM_BOOL);

        // When the form is submitted, show the sub-questions in the submitted text.
        $this->questiondisplay = '';
        $subquestions = [];
        $questiontext = optional_param_array('questiontext', false, PARAM_RAW);
        if ($this->reload && $questiontext) {
            $this->questiondisplay = qtype_questionset::extract_question($questiontext);
            $subquestions = $this->questiondisplay->options->questions;
            foreach ($subquestions as $subquestion) {
                $this->prepare_for_display($subquestion);
            }
        }
        $savedsubquestions = array_filter($this->savedquestiondisplay->options->questions ?? []);

        $mform->addElement(
            'static',
            'numbercodes',
            get_string('numbercodes', 'qtype_questionset'),
            get_string('numbercodes_desc', 'qtype_questionset'),
        );
        $examples = [];
        foreach (embeddable_manager::get_all() as $qtype => $embeddable) {
            $examples[] = s(question_bank::get_qtype_name($qtype) . ': ' . $embeddable->get_example());
        }
        if ($examples) {
            $mform->addElement(
                'static',
                'embeddedtypes',
                get_string('embeddedtypes', 'qtype_questionset'),
                get_string('embeddedtypes_desc', 'qtype_questionset') . html_writer::alist($examples),
            );
        }

        $mform->addElement('submit', 'analyzequestion', get_string('decodeverifyquestiontext', 'qtype_multianswer'));
        $mform->registerNoSubmitButton('analyzequestion');

        if ($this->reload) {
            foreach ($subquestions as $index => $subquestion) {
                $this->add_subquestion_elements($mform, $index, $subquestion, $savedsubquestions[$index]->qtype ?? null);
            }
            $this->negativediff = count($savedsubquestions) - count($subquestions);
        }
        $this->add_warning_elements($mform);
        $this->add_interactive_settings(true, true);
    }

    /**
     * Give an embedded question the fields that the parent class displays for each sub-question.
     *
     * @param stdClass $subquestion the sub-question. This is changed, unless it is one of the standard Cloze types.
     */
    protected function prepare_for_display(stdClass $subquestion): void {
        $embeddable = embeddable_manager::get($subquestion->qtype);
        if ($embeddable) {
            $subquestion->answer = $embeddable->get_preview($subquestion) ?: [''];
            // Only the answers are displayed. The parent class needs the rest, or else it reports mistakes.
            $subquestion->fraction = array_fill(0, count($subquestion->answer), '1');
            $subquestion->feedback = [];
        }
    }

    /**
     * Add the elements that display one sub-question. The parent class fills them in, in set_data().
     *
     * @param MoodleQuickForm $mform the form.
     * @param int $index the number of the sub-question.
     * @param stdClass $subquestion the sub-question.
     * @param string|null $savedqtype the type of the sub-question that is in the database now, if there is one.
     */
    protected function add_subquestion_elements($mform, int $index, stdClass $subquestion, ?string $savedqtype): void {
        $prefix = 'sub_' . $index . '_';
        $qtype = $subquestion->qtype;
        $this->editas[$index] = $qtype;

        $heading = get_string('questionno', 'question', '{#' . $index . '}') . '&nbsp;' . question_bank::get_qtype_name($qtype);
        if ($savedqtype !== null && $savedqtype !== $qtype && $savedqtype !== 'subquestion_replacement') {
            $this->qtypechange = true;
            $message = get_string('storedqtype', 'qtype_multianswer', question_bank::get_qtype_name($savedqtype));
            $heading .= ' ' . html_writer::span($message, 'error');
        }
        $mform->addElement('header', 'subhdr' . $index, $heading);

        $mform->addElement('static', $prefix . 'questiontext', get_string('questiondefinition', 'qtype_multianswer'));
        $mform->setDefault($prefix . 'questiontext', $subquestion->questiontext['text']);
        $mform->addElement('static', $prefix . 'defaultmark', get_string('defaultmark', 'question'));
        $mform->setDefault($prefix . 'defaultmark', $subquestion->defaultmark);

        if ($qtype === 'shortanswer') {
            $mform->addElement('static', $prefix . 'usecase', get_string('casesensitive', 'qtype_shortanswer'));
        } else if ($qtype === 'multichoice') {
            $mform->addElement('static', $prefix . 'layout', get_string('layout', 'qtype_multianswer'));
            $mform->addElement('static', $prefix . 'shuffleanswers', get_string('shuffleanswers', 'qtype_multichoice'));
        }

        $embedded = (bool) embeddable_manager::get($qtype);
        foreach (array_keys($subquestion->answer) as $key) {
            $mform->addElement('static', $prefix . "answer[{$key}]", get_string('answer', 'question'));
            if ($embedded) {
                continue;
            }
            if ($qtype === 'numerical' && $key == 0) {
                $mform->addElement('static', $prefix . "tolerance[{$key}]", get_string('acceptederror', 'qtype_numerical'));
            }
            $mform->addElement('static', $prefix . "fraction[{$key}]", get_string('gradenoun'));
            $mform->addElement('static', $prefix . "feedback[{$key}]", get_string('feedback', 'question'));
        }
    }

    /**
     * Add the warnings about changes to the sub-questions, and the box to confirm them.
     *
     * @param MoodleQuickForm $mform the form.
     */
    protected function add_warning_elements($mform): void {
        $changed = $this->negativediff > 0 || $this->qtypechange || ($this->usedinquiz && $this->negativediff != 0);
        if ($this->reload && $changed) {
            $mform->addElement('header', 'additemhdr', get_string('warningquestionmodified', 'qtype_multianswer'));
            $warnings = [];
            if ($this->negativediff > 0) {
                $warnings['questiondeleted'] = get_string('questionsless', 'qtype_multianswer', $this->negativediff);
            } else if ($this->usedinquiz && $this->negativediff < 0) {
                $warnings['questionsadded'] = get_string('questionsmore', 'qtype_multianswer', -$this->negativediff);
            }
            if ($this->qtypechange) {
                $warnings['questiontypechanged'] = get_string('questiontypechangedcomment', 'qtype_multianswer');
            }
            foreach ($warnings as $name => $warning) {
                $label = html_writer::tag('strong', get_string($name, 'qtype_multianswer'));
                $mform->addElement('static', 'alert' . $name, $label, $warning);
            }
        }
        if ($this->usedinquiz) {
            $mform->addElement('header', 'additemhdr2', get_string('questionusedinquiz', 'qtype_multianswer', (object) [
                'nb_of_quiz' => $this->nbofquiz,
                'nb_of_attempts' => $this->nbofattempts,
            ]));
            $mform->addElement('static', 'alertas', get_string('youshouldnot', 'qtype_multianswer'));
        }
        if ($this->reload && $this->needs_confirmation()) {
            $mform->addElement('header', 'confirmhdr', get_string('questionsaveasedited', 'qtype_multianswer'));
            $mform->addElement('checkbox', 'confirm', '', get_string('confirmquestionsaveasedited', 'qtype_multianswer'));
            $mform->setDefault('confirm', 0);
        } else {
            $mform->addElement('hidden', 'confirm', 0);
            $mform->setType('confirm', PARAM_BOOL);
        }
    }

    /**
     * Find out if the teacher has to confirm the changes to the sub-questions. The rules are the same as for Cloze.
     *
     * @return bool
     */
    protected function needs_confirmation(): bool {
        return $this->negativediff > 0 || ($this->usedinquiz && ($this->negativediff < 0 || $this->qtypechange));
    }

    #[\Override]
    public function validation($data, $files) {
        // Deliberately skip the parent class, which only knows the standard Cloze sub-questions.
        $errors = question_edit_form::validation($data, $files);

        $extracted = qtype_questionset::extract_question($data['questiontext']);
        $errors = array_merge($errors, qtype_questionset::validate_question($extracted));
        if ($this->needs_confirmation() && !$this->confirm) {
            $errors['confirm'] = get_string('confirmsave', 'qtype_multianswer', $this->negativediff);
        }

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
