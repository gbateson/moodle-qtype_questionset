@qtype @qtype_questionset
Feature: Answer an ordering question that is embedded in a question set
  In order to answer different types of question about one stimulus
  As a student
  I need to put items in order inside a question set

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
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype       | name | template     |
      | Test questions   | questionset | Set  | withordering |
    And quiz "Quiz 1" contains the main question "Set" on page "1"

  @javascript
  Scenario: Items can be moved by dragging and with the buttons, and are marked
    Given I am on the "Quiz 1" "quiz activity" page logged in as "student"
    When I press "Attempt quiz"
    # In Behat, the items always start in the reverse of the correct order.
    And I drag "Alpha" to space "1" in the ordering question
    And I click on "Move down" "button" in the "Gamma" "list_item"
    And I follow "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    Then I should see "Mark 3.00 out of 3.00" in the ".questionset-embedded" "css_element"
    And I should not see "ORDERING"
