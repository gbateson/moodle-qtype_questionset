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
 * English strings for the question set question type.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['customnumber'] = '{$a->number} ({$a->index})';
$string['duplicateitems'] = 'Two items have the same text. Each item must be different.';
$string['embeddedtypes'] = 'Other question types';
$string['embeddedtypes_desc'] = 'As well as the standard Cloze codes, you can use these question types:';
$string['invalidnumbercode'] = 'The code {$a->code} does not match a sub-question. This question set has {$a->count} sub-question(s).';
$string['notenoughanswers'] = 'This type of question needs at least {$a} items.';
$string['numbercodes'] = 'Number codes';
$string['numbercodes_desc'] = 'Use [[Q1]], [[Q2]] and so on in the question text to show the number of each sub-question. Use [[range]] to show the range of numbers, for example in "Questions [[range]] refer to the following notice." If you do not use [[range]], a heading like "Questions 4–6" is added for you.';
$string['numberrange'] = '{$a->first}–{$a->last}';
$string['partx'] = 'Part {$a}';
$string['pluginname'] = 'Question set';
$string['pluginname_help'] = 'A question set is a stimulus, such as an image, a recording or a passage, followed by several questions about it. It is written with the same codes as an Embedded answers (Cloze) question, but takes up one question number for each sub-question.';
$string['pluginnameadding'] = 'Adding a question set';
$string['pluginnameediting'] = 'Editing a question set';
$string['pluginnamesummary'] = 'An image, recording or passage with several questions about it. The set stays together as one block, but each sub-question has its own number.';
$string['privacy:metadata'] = 'The Question set question type plugin does not store any personal data.';
$string['questionsx'] = 'Questions {$a}';
