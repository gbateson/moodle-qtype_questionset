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
 * A prompt and an output format that this plugin adds to the library of the AI bridge (tool_aibridge),
 * so that AI can write question sets, e.g. with the question bank tool of the Vocabulary activity.
 *
 * The prompt links the format to the "questionset" question type, which is how a question type
 * offers itself to tools that generate questions. The AI bridge is optional.
 *
 * After changing them, increase the plugin version, so that the upgrade updates the library.
 *
 * @package   qtype_questionset
 * @copyright 2026 Gordon Bateson
 * @author    Gordon Bateson <gordon.bateson@gmail.com>
 * @see       https://github.com/gbateson
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// The templates are text for an AI, in which line breaks matter, so their lines are long.
// phpcs:disable moodle.Files.LineLength

$templates = [
    'conversation-format' => [
        'type' => 'format',
        'name' => 'Question set: Conversation with three questions',
        'description' => 'A recorded conversation with three multiple-choice questions, for the Question set question type.',
        'qformat' => 'multianswer',
        'body' => <<<'EOD'
### question-set-name
<div style="max-width: 640px;"><div class="border rounded my-2 p-2" style="background-color: #f8fff8;"><p><b>Questions [[range]] refer to the following conversation.</b></p>
<p class="my-0">[[AUDIO class="nomediaplugin" conversation-audio]]</p>
<p class="my-0"><small>playback-hint</small></p></div>
<div class="border rounded mt-4 p-2" style="background-color: #f8fff8;"><p class="my-0"><b>[[Q1]].</b> question-text-1</p>
<p class="my-0">[[AUDIO class="nomediaplugin" question-text-1]]</p>
<div>{1:MCVS:=correct-answer-1 #feedback-for-correct-answer-1
~wrong-answer-1.1 #feedback-for-wrong-answer-1.1
~wrong-answer-1.2 #feedback-for-wrong-answer-1.2
~wrong-answer-1.3 #feedback-for-wrong-answer-1.3}</div></div>
<div class="border rounded mt-4 p-2" style="background-color: #f8fff8;"><p class="my-0"><b>[[Q2]].</b> question-text-2</p>
<p class="my-0">[[AUDIO class="nomediaplugin" question-text-2]]</p>
<div>{1:MCVS:=correct-answer-2 #feedback-for-correct-answer-2
~wrong-answer-2.1 #feedback-for-wrong-answer-2.1
~wrong-answer-2.2 #feedback-for-wrong-answer-2.2
~wrong-answer-2.3 #feedback-for-wrong-answer-2.3}</div></div>
<div class="border rounded mt-4 p-2" style="background-color: #f8fff8;"><p class="my-0"><b>[[Q3]].</b> question-text-3</p>
<p class="my-0">[[AUDIO class="nomediaplugin" question-text-3]]</p>
<div>{1:MCVS:=correct-answer-3 #feedback-for-correct-answer-3
~wrong-answer-3.1 #feedback-for-wrong-answer-3.1
~wrong-answer-3.2 #feedback-for-wrong-answer-3.2
~wrong-answer-3.3 #feedback-for-wrong-answer-3.3}</div></div></div>
EOD
,
        'instructions' => <<<'EOD'
Each question set starts with a line that contains three sharp signs and the "question-set-name", which is a short, unique title for the conversation. This line is part of the format, not markdown, so it must be kept. Do not use three sharp signs anywhere else.

Copy the codes [[range]], [[Q1]], [[Q2]] and [[Q3]] exactly as they are. Moodle replaces them with the question numbers. Do not write any question numbers yourself.

Copy the HTML tags, with their classes and styles, exactly as they are.

The "conversation-audio" item is turned into speech. It is made up of a header and a series of utterances. The header has one line for each speaker, with a letter, and the gender and role of the speaker, e.g. A=woman (office manager). The utterances follow, each on its own line, starting with the letter of the speaker, e.g. A: Good morning. Write only the words that are spoken, without sound effects or stage directions.

The items called "question-text-1", "question-text-2" and "question-text-3" are each a question about the conversation. They are in the same order as the information in the conversation. Write each one twice, with exactly the same words: once as text, and once in its AUDIO item, which is turned into speech.

The "playback-hint" item says "Press the playback button to hear the audio.", in the same languages as the feedback.

The items whose names begin with "correct-answer" or "wrong-answer" are the answer choices. The four choices for each question have a similar length and the same grammatical form. Only the first one, after the equals sign, is correct.

The items whose names begin with "feedback-for-correct-answer" explain why the answer is correct. The items whose names begin with "feedback-for-wrong-answer" explain why the answer is wrong, and give a hint about the correct answer.
{{include:tool_aibridge:multilang-feedback}}

In the answer choices and the feedback, put a backslash before any of the characters } ~ # that are part of the text.
EOD
,
        'examples' => <<<'EOD'
### Late delivery for a client meeting
<div style="max-width: 640px;"><div class="border rounded my-2 p-2" style="background-color: #f8fff8;"><p><b>Questions [[range]] refer to the following conversation.</b></p>
<p class="my-0">[[AUDIO class="nomediaplugin"
A=woman (office assistant)
B=man (sales manager)
A: Hi, David. I just heard from the caterer about the meeting with our clients on Friday. They can't deliver the food until one o'clock.
B: But our meeting breaks at twelve. We can't keep the clients waiting for an hour.
A: I know. I could call the Italian restaurant across the street, and ask if they have a private room available.
B: Good idea. There will be fourteen of us, so make sure the room is big enough.
A: Of course. And could you let the clients know about the change?
B: Sure. I'll send everyone an e-mail as soon as you confirm the reservation.
]]</p>
<p class="my-0"><small><span lang="en" class="multilang">Press the playback button to hear the audio.</span><span lang="ja" class="multilang">再生ボタンを押すと音声が流れます。</span></small></p></div>
<div class="border rounded mt-4 p-2" style="background-color: #f8fff8;"><p class="my-0"><b>[[Q1]].</b> What problem does the woman mention?</p>
<p class="my-0">[[AUDIO class="nomediaplugin" What problem does the woman mention?]]</p>
<div>{1:MCVS:=A delivery will arrive late. #<span lang="en" class="multilang">Correct! The caterer can't deliver the food until one o'clock.</span><span lang="ja" class="multilang">正解です！仕出し業者は1時まで料理を届けられません。</span>
~A room is too small. #<span lang="en" class="multilang">Not quite. The man mentions the size of a room, but it is not the problem. Listen to what the caterer said.</span><span lang="ja" class="multilang">残念、不正解です。男性は部屋の広さに触れていますが、それは問題ではありません。仕出し業者が言ったことを聞いてください。</span>
~A meeting was canceled. #<span lang="en" class="multilang">Not quite. The meeting will still take place. Listen to what the caterer said.</span><span lang="ja" class="multilang">残念、不正解です。会議は予定どおり行われます。仕出し業者が言ったことを聞いてください。</span>
~A menu is incorrect. #<span lang="en" class="multilang">Not quite. Nobody mentions a menu. Listen for a time.</span><span lang="ja" class="multilang">残念、不正解です。メニューの話は出てきません。時刻に注意して聞いてください。</span>}</div></div>
<div class="border rounded mt-4 p-2" style="background-color: #f8fff8;"><p class="my-0"><b>[[Q2]].</b> What does the woman offer to do?</p>
<p class="my-0">[[AUDIO class="nomediaplugin" What does the woman offer to do?]]</p>
<div>{1:MCVS:=Contact a restaurant #<span lang="en" class="multilang">Correct! She could call the Italian restaurant across the street.</span><span lang="ja" class="multilang">正解です！女性は向かいのイタリア料理店に電話できると言っています。</span>
~Postpone a meeting #<span lang="en" class="multilang">Not quite. Nobody suggests a new time for the meeting. Listen for "I could".</span><span lang="ja" class="multilang">残念、不正解です。会議の時間を変える話は出てきません。「I could」に注意して聞いてください。</span>
~Pick up some food #<span lang="en" class="multilang">Not quite. She suggests eating somewhere else. Listen for "I could".</span><span lang="ja" class="multilang">残念、不正解です。女性は別の場所で食べることを提案しています。「I could」に注意して聞いてください。</span>
~Speak to the clients #<span lang="en" class="multilang">Not quite. She asks the man to do this. Listen for "I could".</span><span lang="ja" class="multilang">残念、不正解です。それは女性が男性に頼んでいることです。「I could」に注意して聞いてください。</span>}</div></div>
<div class="border rounded mt-4 p-2" style="background-color: #f8fff8;"><p class="my-0"><b>[[Q3]].</b> What will the man do after the reservation is confirmed?</p>
<p class="my-0">[[AUDIO class="nomediaplugin" What will the man do after the reservation is confirmed?]]</p>
<div>{1:MCVS:=Send an e-mail #<span lang="en" class="multilang">Correct! He will send everyone an e-mail.</span><span lang="ja" class="multilang">正解です！男性は全員にメールを送ります。</span>
~Visit a restaurant #<span lang="en" class="multilang">Not quite. Nobody plans to visit it first. Listen to the last line.</span><span lang="ja" class="multilang">残念、不正解です。事前に店を訪れる予定はありません。最後の発言を聞いてください。</span>
~Call the caterer #<span lang="en" class="multilang">Not quite. The woman has already heard from the caterer. Listen to the last line.</span><span lang="ja" class="multilang">残念、不正解です。女性はすでに業者から連絡を受けています。最後の発言を聞いてください。</span>
~Prepare a meeting room #<span lang="en" class="multilang">Not quite. The room is at the restaurant. Listen to the last line.</span><span lang="ja" class="multilang">残念、不正解です。部屋というのはレストランの部屋のことです。最後の発言を聞いてください。</span>}</div></div></div>
EOD
,
    ],
    'toeic-part3' => [
        'type' => 'prompt',
        'name' => 'TOEIC R&L (Part 3): Conversations as question sets',
        'description' => 'Conversations with three questions each, for the Question set question type. Each question has its own number in a quiz.',
        'extends' => 'tool_aibridge:generate-questions',
        'body' => '{{block:task}}' . <<<'EOD'
Create {{number-of-questions}} question sets that check students' understanding of the vocabulary item "{{vocabulary-item}}". Each question set is one conversation with three questions about it.
Use only CEFR level {{level-of-questions}} {{target-language}}.
EOD . '{{endblock}}' .
            '{{block:description}}' . <<<'EOD'
Each question set is like those in Part 3 of the TOEIC Listening and Reading test: students listen to a short conversation, and then answer three multiple-choice questions, each with four answer choices. Write original conversations. Do not copy them from real tests.

The conversation is between two people, or sometimes three, and has four to eight utterances. It is about everyday work or life, e.g. planning a meeting, solving a problem with an order, or making travel plans. The vocabulary item is used naturally in the conversation, and at least one of the questions can only be answered by a student who understands it. The conversations are different from each other in their topics, places and speakers.

The three questions ask about different things, e.g. the topic, the purpose or the place of the conversation; a detail, such as a time, a reason or a problem; and what a speaker suggests, offers or will probably do next. Each question can be understood without reading the other two.

The correct answer usually says what is in the conversation in different words. The wrong answers are plausible, but do not match the conversation. Some of them use words from the conversation in a misleading way.
EOD . '{{endblock}}',
        'formatlinks' => ['questionset' => 'conversation-format'],
    ],
];
