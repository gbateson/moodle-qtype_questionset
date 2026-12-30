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
 * Tests for the prompt and output format that this plugin adds to the AI bridge.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_questionset;

/**
 * Tests for the prompt and output format that this plugin adds to the AI bridge.
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class aibridge_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        if (!\core_component::get_component_directory('tool_aibridge')) {
            $this->markTestSkipped('The AI bridge is not installed.');
        }
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    public function test_prompt(): void {
        global $USER;
        $rendering = \tool_aibridge\library::render(
            'qtype_questionset:toeic-part3',
            \context_system::instance(),
            $USER->id,
            ['vocabulary-item' => 'deadline', 'number-of-questions' => 2],
            'questionset',
        );
        $this->assertTrue($rendering->is_valid(), implode(' ', $rendering->get_errors()));
        $this->assertSame('multianswer', $rendering->get_qformat());
        $text = $rendering->get_text();
        $this->assertStringContainsString('Create 2 question sets', $text);
        $this->assertStringContainsString('"deadline"', $text);
        foreach (['### question-set-name', '[[range]]', '[[Q3]]', '{1:MCVS:=correct-answer-3', '### Late delivery'] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }
        // Nothing is left to fill in.
        $this->assertStringNotContainsString('{{', $text);
    }

    public function test_example_is_a_valid_question_set(): void {
        global $CFG;
        require_once($CFG->dirroot . '/question/type/questionset/questiontype.php');
        $format = \tool_aibridge\library\template::find('qtype_questionset:conversation-format')->get_record();

        [$name, $text] = explode("\n", $format->examples, 2);
        $this->assertStringStartsWith('### ', $name);
        $question = qtype_multianswer_extract_question(['text' => $text, 'format' => FORMAT_HTML, 'itemid' => 0]);
        $this->assertSame([], qtype_multianswer_validate_question($question));
        $this->assertEquals(3, \qtype_questionset::count_subquestions($question->questiontext));
        $this->assertEquals(3, $question->defaultmark);
        foreach ($question->options->questions as $subquestion) {
            $this->assertCount(4, $subquestion->answer);
            $this->assertSame(['1', '0', '0', '0'], array_map(fn($fraction) => (string) (int) $fraction, $subquestion->fraction));
        }

        // The bridge can read the conversation, and tell the speakers apart.
        $audio = \tool_aibridge\library\parser::find_media($text);
        $this->assertCount(4, $audio);
        $this->assertTrue(\tool_aibridge\dialogue::is_dialogue($audio[0]['text']));

        // Each question is also read aloud, by one voice, and in the same words.
        preg_match_all('/<b>\[\[Q\d\]\]\.<\/b> (.*?)<\/p>/', $text, $matches);
        $this->assertSame($matches[1], array_column(array_slice($audio, 1), 'text'));
        $this->assertFalse(\tool_aibridge\dialogue::is_dialogue($audio[1]['text']));
    }
}
