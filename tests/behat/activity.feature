@mod @mod_annotatepdfseminars
Feature: Set up a Seminar reading
  In order to prepare students for a seminar
  As a teacher
  I need to add a Seminar reading with an optional closing date

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Teacher  |
      | student1 | Sam       | Student  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |

  Scenario: A student sees when annotations close
    Given the following "activities" exist:
      | activity            | course | name   | intro             | timeclose            |
      | annotatepdfseminars | C1     | Week 3 | Read chapter four | ##1 January 2040 12:00## |
    When I am on the "Week 3" "annotatepdfseminars activity" page logged in as student1
    Then I should see "Read chapter four"
    And I should see "Annotations close on"

  Scenario: A teacher adds a Seminar reading, completed manually by default
    Given I log in as "teacher1"
    And I add a annotatepdfseminars activity to course "Course 1" section "1" and I fill the form with:
      | Name | Week 4 |
    When I am on the "Week 4" "annotatepdfseminars activity" page
    Then I should see "Week 4"
    And I should not see "Annotations close on"
    And I am on the "Week 4" "annotatepdfseminars activity editing" page
    And the field "Students must manually mark the activity as done" matches value "1"
