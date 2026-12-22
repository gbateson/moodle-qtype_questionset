@qtype @qtype_questionset
Feature: Show the range of numbers for question sets in a quiz
  In order to know which questions are in a question set
  As a student
  I need the quiz to show a range of numbers for the set

  Background:
    Given the following "users" exist:
      | username |
      | student  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    And the following "activities" exist:
      | activity | name   | course | idnumber | questionsperpage |
      | quiz     | Quiz 1 | C1     | quiz1    | 0                |
      | qbank    | Bank 1 | C1     | bank1    |                  |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | bank1     | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype       | name   | template |
      | Test questions   | truefalse   | First  |          |
      | Test questions   | questionset | Set    | three    |
      | Test questions   | truefalse   | Last   |          |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | First    | 1    |
      | Set      | 2    |
      | Last     | 3    |

  @javascript
  Scenario: The navigation button, information box and summary table show the range
    Given I am on the "Quiz 1" "quiz activity" page logged in as "student"
    When I press "Attempt quiz"
    # The question set is not on this page, but it is in the navigation block.
    Then I should see "2–4" in the "#quiznavbutton2" "css_element"
    And I should see "5" in the "#quiznavbutton3" "css_element"
    And I press "Next page"
    And I should see "2–4" in the ".que.questionset .info .qno" "css_element"
    And I should see "Questions 2–4" in the ".que.questionset .questionset-range" "css_element"
    And I follow "Finish attempt ..."
    And I should see "2–4" in the ".quizsummary2" "css_element"
    And I should see "5" in the ".quizsummary3" "css_element"
