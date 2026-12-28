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
 * Tests for the question set question type.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_questionset;

use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use question_bank;
use question_display_options;
use question_engine;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/questionset/questiontype.php');
require_once($CFG->dirroot . '/question/type/questionset/question.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Tests for the question set question type.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_questionset::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_questionset_question::class)]
final class questionset_test extends \advanced_testcase {
    /** @var stdClass a course. */
    protected $course;

    /** @var stdClass a question category in a question bank in that course. */
    protected $category;

    /** @var \core_question_generator the question generator. */
    protected $questiongenerator;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $this->questiongenerator = $generator->get_plugin_generator('core_question');
        $this->course = $generator->create_course();
        if (\core_component::get_component_directory('mod_qbank')) {
            $qbank = $generator->create_module('qbank', ['course' => $this->course->id]);
            $context = \context_module::instance($qbank->cmid);
        } else {
            // Before Moodle 5.0, questions are kept in the course.
            $context = \context_course::instance($this->course->id);
        }
        $this->category = $this->questiongenerator->create_question_category(['contextid' => $context->id]);
    }

    /**
     * Create a question set.
     *
     * @param string $which which example from the test helper.
     * @return stdClass the question.
     */
    protected function create_set(string $which = 'three'): stdClass {
        return $this->questiongenerator->create_question('questionset', $which, ['category' => $this->category->id]);
    }

    /**
     * Import a Moodle XML string.
     *
     * @param string $xml the XML.
     * @return array with elements bool success, string output.
     */
    protected function import(string $xml): array {
        $file = make_request_directory() . '/import.xml';
        file_put_contents($file, $xml);
        $format = new \qformat_xml();
        $format->setCategory($this->category);
        $format->setContexts([\context::instance_by_id($this->category->contextid)]);
        $format->setCourse($this->course);
        $format->setFilename($file);
        $format->setCatfromfile(false);
        $format->setContextfromfile(false);
        $format->setStoponerror(true);
        ob_start();
        $success = $format->importpreprocess() && $format->importprocess() && $format->importpostprocess();
        return [$success, ob_get_clean()];
    }

    /**
     * Render a question with a given question number.
     *
     * @param int $questionid the question.
     * @param string|null $number the question number.
     * @param array $response optional response to process first.
     * @return string HTML.
     */
    protected function render(int $questionid, ?string $number, array $response = []): string {
        $quba = question_engine::make_questions_usage_by_activity('core_question', \context_system::instance());
        $quba->set_preferred_behaviour('deferredfeedback');
        $slot = $quba->add_question(question_bank::load_question($questionid));
        $quba->start_question($slot);
        if ($response) {
            $quba->process_action($slot, $response);
        }
        return $quba->render_question($slot, new question_display_options(), $number);
    }

    public function test_save_sets_type_length_and_mark(): void {
        global $DB;
        $question = $this->create_set();

        $record = $DB->get_record('question', ['id' => $question->id]);
        $this->assertEquals('questionset', $record->qtype);
        $this->assertEquals(3, $record->length);
        $this->assertEquals(3, $record->defaultmark);
        $this->assertEquals(3, $DB->count_records('question', ['parent' => $question->id, 'length' => 1]));
        $this->assertInstanceOf(\qtype_questionset_question::class, question_bank::load_question($question->id));
    }

    public function test_editing_updates_length(): void {
        global $DB;
        $question = $this->create_set();
        $new = $this->questiongenerator->update_question(
            question_bank::load_question_data($question->id),
            'three',
            ['questiontext' => ['text' => '{1:MCV:=A~B} {1:MCV:=C~D}', 'format' => FORMAT_HTML]],
        );
        $this->assertNotEquals($question->id, $new->id);
        $this->assertEquals('questionset', $DB->get_field('question', 'qtype', ['id' => $new->id]));
        $this->assertEquals(2, $DB->get_field('question', 'length', ['id' => $new->id]));
        // The old version is not changed.
        $this->assertEquals(3, $DB->get_field('question', 'length', ['id' => $question->id]));
    }

    public function test_delete(): void {
        global $DB;
        $before = $DB->count_records('question');
        $question = $this->create_set();
        question_delete_question($question->id);
        $this->assertEquals($before, $DB->count_records('question'));
        $this->assertFalse($DB->record_exists('question_multianswer', ['question' => $question->id]));
    }

    public function test_numbers(): void {
        $question = question_bank::load_question($this->create_set()->id);
        $this->assertEquals('4–6', $question->get_number_range('4'));
        $this->assertEquals('1–3', $question->get_number_range());
        $this->assertEquals('6', $question->get_subquestion_number(3, '4'));
        $this->assertEquals('2a', $question->get_number_range('2a'));
        $this->assertEquals('2a (3)', $question->get_subquestion_number(3, '2a'));
        $this->assertEquals('2, [[Q4]], [[Q0]], 1–3', $question->replace_number_codes('[[Q2]], [[Q4]], [[Q0]], [[range]]'));

        $quba = question_engine::make_questions_usage_by_activity('core_question', \context_system::instance());
        $quba->set_preferred_behaviour('deferredfeedback');
        $slot = $quba->add_question($question);
        $quba->start_question($slot);
        $this->assertStringContainsString('2. Second', $quba->get_question_summary($slot));
    }

    public function test_render_numbers(): void {
        $question = $this->create_set();
        $html = $this->render($question->id, '32');
        $this->assertStringContainsString('<div class="questionset-range">Questions 32–34</div>', $html);
        foreach (['32. First', '33. Second', '34. Third'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringContainsString('Multiple choice 1 Question 34', $html);
        $this->assertStringNotContainsString('[[', $html);

        // Without a number, count from 1.
        $this->assertStringContainsString('2. Second', $this->render($question->id, null));
        // With a custom number.
        $html = $this->render($question->id, 'A & B');
        $this->assertStringContainsString('Questions A &amp; B</div>', $html);
        $this->assertStringContainsString('A &amp; B (2). Second', $html);
    }

    public function test_render_does_not_change_responses(): void {
        $question = $this->create_set('withrange');
        $html = $this->render($question->id, '5', ['sub1_answer' => '[[Q1]]']);
        $this->assertStringContainsString('Questions 5–6 refer to this.', $html);
        $this->assertStringNotContainsString('questionset-range', $html);
        $this->assertStringContainsString('value="[[Q1]]"', $html);
        $this->assertStringContainsString('[[Q9]]', $html);
    }

    public function test_xml_round_trip(): void {
        global $DB;
        $question = $this->create_set();
        get_file_storage()->create_file_from_string([
            'contextid' => $this->category->contextid, 'component' => 'question', 'filearea' => 'questiontext',
            'itemid' => $question->id, 'filepath' => '/', 'filename' => 'plan.txt',
        ], 'Floor plan');

        $data = question_bank::load_question_data($question->id);
        $exporter = new \qformat_xml();
        $xml = '<?xml version="1.0" encoding="UTF-8"?><quiz>' . $exporter->writequestion($data) . '</quiz>';
        $this->assertStringContainsString('<question type="questionset">', $xml);
        $this->assertStringContainsString('<subquestion index="3">', $xml);

        [$success, $output] = $this->import($xml);
        $this->assertTrue($success, $output);
        $newid = $DB->get_field_sql("SELECT MAX(id) FROM {question} WHERE qtype = 'questionset'");
        $this->assertNotEquals($question->id, $newid);
        $new = question_bank::load_question_data($newid);
        $this->assertEquals(3, $new->length);
        $this->assertEquals(3, $new->defaultmark);
        $this->assertEquals($data->questiontext, $new->questiontext);
        $this->assertEquals($data->generalfeedback, $new->generalfeedback);
        $this->assertCount(1, $new->hints);
        foreach ($data->options->questions as $index => $subquestion) {
            $this->assertEquals($subquestion->questiontext, $new->options->questions[$index]->questiontext);
        }
        $this->assertTrue(get_file_storage()->file_exists(
            $this->category->contextid,
            'question',
            'questiontext',
            $newid,
            '/',
            'plan.txt',
        ));
    }

    public function test_import_with_codes_in_question_text(): void {
        global $DB;
        $xml = '<?xml version="1.0" encoding="UTF-8"?><quiz><question type="%s"><name><text>Set</text></name>' .
            '<questiontext format="html"><text>[[Q1]] {1:MCV:=A~B} [[Q2]] {2:MCV:=C~D}</text></questiontext></question></quiz>';
        [$success, $output] = $this->import(sprintf($xml, 'questionset'));
        $this->assertTrue($success, $output);
        $question = $DB->get_record('question', ['qtype' => 'questionset'], '*', MUST_EXIST);
        $this->assertEquals(2, $question->length);
        $this->assertEquals(3, $question->defaultmark);

        // Ordinary Cloze questions are not affected.
        [$success, $output] = $this->import(sprintf($xml, 'cloze'));
        $this->assertTrue($success, $output);
        $this->assertEquals(1, $DB->get_field('question', 'length', ['qtype' => 'multianswer'], MUST_EXIST));
    }

    public function test_import_without_subquestions_fails(): void {
        global $DB;
        [$success] = $this->import('<?xml version="1.0" encoding="UTF-8"?><quiz><question type="questionset">' .
            '<name><text>Set</text></name><questiontext format="html"><text>Nothing</text></questiontext></question></quiz>');
        $this->assertFalse($success);
        $this->assertFalse($DB->record_exists('question', ['qtype' => 'questionset']));
    }

    /**
     * Create a quiz with a true/false question, a question set (perhaps at random), and another true/false question.
     *
     * @param bool $random whether the set should be picked at random.
     * @return stdClass the quiz.
     */
    protected function create_quiz(bool $random): stdClass {
        $set = $this->create_set();
        $quiz = $this->getDataGenerator()->create_module('quiz', [
            'course' => $this->course->id, 'grade' => 10, 'questionsperpage' => 0, 'preferredbehaviour' => 'deferredfeedback',
        ]);
        $othercategory = $this->questiongenerator->create_question_category(['contextid' => $this->category->contextid]);
        $first = $this->questiongenerator->create_question('truefalse', null, ['category' => $othercategory->id]);
        $last = $this->questiongenerator->create_question('truefalse', null, ['category' => $othercategory->id]);
        quiz_add_quiz_question($first->id, $quiz);
        if ($random) {
            quiz_settings::create($quiz->id)->get_structure()->add_random_questions(1, 1, ['filter' => ['category' => [
                'jointype' => \core_question\local\bank\condition::JOINTYPE_DEFAULT,
                'values' => [$this->category->id],
                'filteroptions' => ['includesubcategories' => false],
            ]]]);
        } else {
            quiz_add_quiz_question($set->id, $quiz);
        }
        quiz_add_quiz_question($last->id, $quiz);
        quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        return $quiz;
    }

    /**
     * Data provider.
     *
     * @return array
     */
    public static function random_provider(): array {
        return ['fixed' => [false, 2.0], 'random' => [true, 2 / 3]];
    }

    /**
     * Test numbering and marking in a quiz.
     *
     * @dataProvider random_provider
     * @param bool $random whether the set should be picked at random.
     * @param float $expectedmark the expected mark. Random slots are worth 1 mark by default.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('random_provider')]
    public function test_quiz_attempt(bool $random, float $expectedmark): void {
        $quiz = $this->create_quiz($random);
        $user = $this->getDataGenerator()->create_and_enrol($this->course);
        $this->setUser($user);
        $attempt = quiz_prepare_and_start_new_attempt(quiz_settings::create($quiz->id, $user->id), 1, null);
        $attemptobj = quiz_attempt::create($attempt->id);
        $numbers = array_map(fn($slot) => $attemptobj->get_question_number($slot), array_values($attemptobj->get_slots()));
        $this->assertEquals(['1', '2', '5'], $numbers);

        $response = $attemptobj->get_question_usage()->get_correct_response(2);
        // Get the last sub-question wrong.
        $response['sub3_answer'] = 1 - $response['sub3_answer'];
        $quba = $attemptobj->get_question_usage();
        $quba->process_action(2, $response);
        $quba->finish_question(2);
        $this->assertEqualsWithDelta($expectedmark, $quba->get_question_mark(2), 0.00001);
        $this->assertStringContainsString('part 3: Wrong3', $quba->get_response_summary(2));
    }

    /**
     * Test that the navigation script is added to quiz attempt pages, and only there.
     *
     * @dataProvider random_provider
     * @param bool $random whether the set should be picked at random.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('random_provider')]
    public function test_navigation_hook(bool $random): void {
        global $PAGE;
        $quiz = $this->create_quiz($random);
        $attempt = quiz_prepare_and_start_new_attempt(quiz_settings::create($quiz->id), 1, null);
        $this->assertSame([['slot' => 2, 'length' => 3]], hook_callbacks::get_set_lengths($attempt->id));
        $this->assertSame([], hook_callbacks::get_set_lengths(0));

        $_GET['attempt'] = $attempt->id;
        $pagetypes = ['mod-quiz-attempt' => true, 'mod-quiz-reviewquestion' => true, 'mod-quiz-view' => false];
        foreach ($pagetypes as $pagetype => $expected) {
            $PAGE = new \moodle_page();
            $PAGE->set_url('/');
            $PAGE->set_context(\context_module::instance($quiz->cmid));
            $PAGE->set_pagetype($pagetype);
            $hook = new \core\hook\output\before_footer_html_generation($PAGE->get_renderer('core'));
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
            $this->assertSame($expected, str_contains($PAGE->requires->get_end_code(), 'qtype_questionset/navigation'));
        }
    }

    public function test_backup_and_restore_to_new_course(): void {
        global $DB, $USER;
        $set = $this->create_set();
        $cloze = $this->questiongenerator->create_question('multianswer', 'twosubq', ['category' => $this->category->id]);

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $this->course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        // Delete the originals, so the restore has to create new ones.
        question_delete_question($set->id);
        question_delete_question($cloze->id);
        $this->assertEquals(0, $DB->count_records('question_multianswer'));

        $newcourseid = \restore_dbops::create_new_course('Restored', 'restored', $this->course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_NEW_COURSE,
        );
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();

        foreach (['questionset' => 3, 'multianswer' => 2] as $qtype => $count) {
            $question = $DB->get_record('question', ['qtype' => $qtype], '*', MUST_EXIST);
            $this->assertEquals($qtype === 'questionset' ? 3 : 1, $question->length);
            $data = question_bank::load_question_data($question->id);
            $this->assertCount($count, $data->options->questions);
            foreach ($data->options->questions as $subquestion) {
                $this->assertEquals($question->id, $subquestion->parent);
            }
        }
        $restored = question_bank::load_question($DB->get_field('question', 'id', ['qtype' => 'questionset']));
        $this->assertStringContainsString('part 1: Right1; part 2: Right2; part 3: Right3', $this->right_answer($restored));
    }

    /**
     * Get the summary of the right answer to a question.
     *
     * @param \question_definition $question the question.
     * @return string the summary.
     */
    protected function right_answer(\question_definition $question): string {
        $quba = question_engine::make_questions_usage_by_activity('core_question', \context_system::instance());
        $quba->set_preferred_behaviour('deferredfeedback');
        $slot = $quba->add_question($question);
        $quba->start_question($slot);
        return $quba->get_right_answer_summary($slot);
    }

    public function test_duplicate_quiz_reuses_question(): void {
        global $DB;
        $quiz = $this->create_quiz(false);
        $before = $DB->count_records('question');
        $actions = \core_courseformat\formatactions::cm($this->course);
        if (method_exists($actions, 'duplicate')) {
            $actions->duplicate($quiz->cmid);
        } else {
            // Before Moodle 5.3.
            duplicate_module($this->course, get_fast_modinfo($this->course)->get_cm($quiz->cmid));
        }
        $this->assertEquals($before, $DB->count_records('question'));
    }

    public function test_form_validation(): void {
        global $PAGE;
        $PAGE->set_url('/question/bank/editquestion/question.php');
        $question = question_bank::load_question_data($this->create_set()->id);
        $question->beingcopied = false;
        $question->formoptions = (object) [
            'canedit' => true, 'canmove' => false, 'cansaveasnew' => false, 'repeatelements' => true,
        ];
        $contexts = new \core_question\local\bank\question_edit_contexts(
            \context::instance_by_id($this->category->contextid),
        );
        $form = question_bank::get_qtype('questionset')->create_editing_form(
            'question.php',
            $question,
            $this->category,
            $contexts,
            true,
        );
        $this->assertInstanceOf(\qtype_questionset_edit_form::class, $form);
        $data = [
            'name' => 'Set', 'category' => $this->category->id . ',' . $this->category->contextid, 'idnumber' => '',
            'questiontext' => ['text' => '[[Q1]] {1:MCV:=A~B}', 'format' => FORMAT_HTML],
        ];
        $this->assertArrayNotHasKey('questiontext', $form->validation($data, []));
        $data['questiontext']['text'] .= ' [[Q2]]';
        $this->assertStringContainsString('[[Q2]]', $form->validation($data, [])['questiontext']);
    }

    public function test_extract_embedded_questions(): void {
        $extract = fn($text) => \qtype_questionset::extract_question(['text' => $text, 'format' => FORMAT_HTML]);

        $question = $extract('{2:ORD:A~B} {1:SA:=x} {:ORDERING_H:C &amp; D~E\~F~<b>G</b>} {1:SA:=x} {1:NOSUCH:a~b}');
        $this->assertEquals('{#1} {#2} {#3} {#4} {1:NOSUCH:a~b}', $question->questiontext['text']);
        $this->assertEquals(5, $question->defaultmark);
        $subquestions = $question->options->questions;
        $this->assertEquals([1, 2, 3, 4], array_keys($subquestions));
        $this->assertEquals(
            ['ordering', 'shortanswer', 'ordering', 'shortanswer'],
            array_column($subquestions, 'qtype'),
        );
        $this->assertEquals('{2:ORD:A~B}', $subquestions[1]->questiontext['text']);
        $this->assertEquals(['C & D', 'E~F', '<b>G</b>'], array_column($subquestions[3]->answer, 'text'));
        $this->assertEquals([], \qtype_questionset::validate_question($question));

        // Embedded codes inside a standard code are part of its answer.
        $question = $extract('{1:SA:=see {1:ORD:A}');
        $this->assertEquals(['shortanswer'], array_column($question->options->questions, 'qtype'));

        // Errors are reported for the correct sub-question.
        $errors = \qtype_questionset::validate_question($extract('{1:SA:=x} {1:ORD:A} {1:SA:x} {1:ORD:A~A} {1:ORD:}'));
        $this->assertEquals(
            ['sub_2_answer[0]', 'sub_3_fraction[0]', 'sub_4_answer[0]', 'sub_5_answer[0]'],
            array_keys($errors),
        );
        $this->assertEquals(['questiontext'], array_keys(\qtype_questionset::validate_question($extract('Nothing'))));
    }

    public function test_embeddable_manager(): void {
        $this->assertInstanceOf(embeddable\ordering::class, embeddable_manager::get('ordering'));
        $this->assertNull(embeddable_manager::get('shortanswer'));
        $this->assertNull(embeddable_manager::get('essay'));
        $this->assertEquals('ordering', embeddable_manager::get_codes()['ORD']);
    }

    public function test_embedded_ordering_attempt(): void {
        $question = question_bank::load_question($this->create_set('withordering')->id);
        $this->assertCount(3, $question->subquestions);
        $this->assertInstanceOf(\qtype_ordering_question::class, $question->subquestions[2]);
        $ids = array_keys($question->subquestions[2]->answers);
        $keys = array_column($question->subquestions[2]->answers, 'md5key');
        $fieldname = 'sub2_response_' . $question->subquestions[2]->id;

        $quba = question_engine::make_questions_usage_by_activity('core_question', \context_system::instance());
        $quba->set_preferred_behaviour('deferredfeedback');
        $slot = $quba->add_question($question);
        $quba->start_question($slot);
        $summary = $quba->get_question_summary($slot);
        $this->assertStringContainsString('Beta } ~ B', $summary);
        $this->assertStringNotContainsString('ERR', $summary);
        $this->assertStringNotContainsString('ORDERING', $summary);

        $correct = $quba->get_correct_response($slot);
        $this->assertEquals(implode(',', $keys), $correct[$fieldname]);

        // During the attempt, the page must not give away the right answer.
        $options = new question_display_options();
        $options->hide_all_feedback();
        $html = $quba->render_question($slot, $options, '4');
        $this->assertStringContainsString('name="' . $quba->get_field_prefix($slot) . $fieldname . '"', $html);
        $this->assertStringContainsString('class="que ordering questionset-embedded"', $html);
        $this->assertStringNotContainsString('ORDERING:', $html);
        $this->assertStringNotContainsString('questionset-mark', $html);
        $this->assertStringNotContainsString(implode(',', $ids), $html);

        // Two items are swapped, so one of three is in the correct position.
        $response = [$fieldname => implode(',', [$keys[1], $keys[0], $keys[2]])] + $correct;
        $quba->process_action($slot, $response);
        // The order that was submitted is the one that is displayed.
        $this->assertStringContainsString('value="' . $response[$fieldname] . '"', $quba->render_question($slot, $options));
        $quba->finish_question($slot);
        $this->assertEqualsWithDelta(3, $quba->get_question_mark($slot), 0.00001);
        $this->assertStringContainsString('part 2: Beta', $quba->get_response_summary($slot));

        $html = $quba->render_question($slot, new question_display_options(), '4');
        $this->assertStringContainsString('<div class="questionset-mark">Mark 1.00 out of 3.00</div>', $html);
        $this->assertStringContainsString('correctorder', $html);
    }

    public function test_embedded_ordering_is_not_cleared(): void {
        $question = question_bank::load_question($this->create_set('withordering')->id);
        $quba = question_engine::make_questions_usage_by_activity('core_question', \context_system::instance());
        $quba->set_preferred_behaviour('interactive');
        $slot = $quba->add_question($question);
        $quba->start_question($slot);
        $response = $quba->get_correct_response($slot);
        $fieldname = 'sub2_response_' . $question->subquestions[2]->id;
        $response[$fieldname] = implode(',', array_reverse(explode(',', $response[$fieldname])));
        $response['sub1_answer'] = 'toad';
        $cleared = $question->clear_wrong_from_response($response);
        $this->assertSame('', $cleared['sub1_answer']);
        $this->assertSame($response[$fieldname], $cleared[$fieldname]);
        $this->assertEquals($response['sub3_answer'], $cleared['sub3_answer']);
    }

    public function test_embedded_ordering_xml_round_trip(): void {
        global $DB;
        $question = $this->create_set('withordering');
        $exporter = new \qformat_xml();
        $data = question_bank::load_question_data($question->id);
        $xml = '<?xml version="1.0" encoding="UTF-8"?><quiz>' . $exporter->writequestion($data) . '</quiz>';
        [$success, $output] = $this->import($xml);
        $this->assertTrue($success, $output);
        $newid = $DB->get_field_sql("SELECT MAX(id) FROM {question} WHERE qtype = 'questionset'");
        $this->assertNotEquals($question->id, $newid);
        $new = question_bank::load_question_data($newid);
        $this->assertEquals([3, 5], [$new->length, $new->defaultmark]);
        $getanswers = fn($data) => array_column($data->options->questions[2]->options->answers, 'answer');
        $this->assertEquals(['Alpha', 'Beta } ~ B', 'Gamma'], $getanswers($new));
        $this->assertEquals($getanswers($data), $getanswers($new));
    }

    public function test_embedded_ordering_editing_and_deleting(): void {
        global $DB;
        $before = $DB->count_records('question');
        $question = $this->create_set('withordering');
        $new = $this->questiongenerator->update_question(
            question_bank::load_question_data($question->id),
            'withordering',
            ['questiontext' => ['text' => '{1:ORDH:One~Two}', 'format' => FORMAT_HTML]],
        );
        $data = question_bank::load_question_data($new->id);
        $this->assertEquals(1, $data->length);
        $this->assertEquals('ordering', $data->options->questions[1]->qtype);
        $this->assertEquals(1, $data->options->questions[1]->options->layouttype);

        question_delete_question($new->id);
        question_delete_question($question->id);
        $this->assertEquals($before, $DB->count_records('question'));
        $this->assertEquals(0, $DB->count_records('qtype_ordering_options'));
    }

    public function test_form_displays_embedded_questions(): void {
        global $PAGE;
        $PAGE->set_url('/question/bank/editquestion/question.php');
        $question = question_bank::load_question_data($this->create_set('withordering')->id);
        $question->beingcopied = false;
        $question->formoptions = (object) [
            'canedit' => true, 'canmove' => false, 'cansaveasnew' => false, 'repeatelements' => true,
        ];
        $contexts = new \core_question\local\bank\question_edit_contexts(
            \context::instance_by_id($this->category->contextid),
        );
        $getform = function () use ($question, $contexts) {
            $data = fullclone($question);
            $form = question_bank::get_qtype('questionset')
                ->create_editing_form('question.php', $data, $this->category, $contexts, true);
            $form->set_data($data);
            return $form;
        };

        // The first time, the codes are put back into the text.
        $html = $getform()->render();
        $this->assertStringContainsString('ORDERING:Alpha~Beta', $html);
        $this->assertStringContainsString('Ordering: {1:ORDERING:First~Second~Third}', $html);

        // After "Decode and verify".
        $_POST['reload'] = 1;
        $_POST['questiontext'] = ['text' => '{1:ORD:Un~Deux} {1:SA:=x}', 'format' => FORMAT_HTML, 'itemid' => 0];
        $form = $getform();
        $html = $form->render();
        $this->assertStringContainsString('Deux', $html);
        $this->assertStringContainsString('{#2}', $html);
        // One sub-question was removed, so this has to be confirmed.
        $this->assertSame(1, $form->negativediff);
        $data = ['name' => 'Set', 'category' => $this->category->id . ',' . $this->category->contextid, 'idnumber' => ''];
        $errors = $form->validation($data + ['questiontext' => $_POST['questiontext']], []);
        $this->assertEquals(['confirm'], array_keys($errors));
        unset($_POST['reload'], $_POST['questiontext']);
    }

    public function test_embedded_ordering_backup_and_restore(): void {
        global $DB, $USER;
        $set = $this->create_set('withordering');
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $this->course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();
        question_delete_question($set->id);

        $newcourseid = \restore_dbops::create_new_course('Restored', 'restored', $this->course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_NEW_COURSE,
        );
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();

        $restored = question_bank::load_question($DB->get_field('question', 'id', ['qtype' => 'questionset'], MUST_EXIST));
        $this->assertStringContainsString('part 2: Alpha; Beta', $this->right_answer($restored));
    }
}
