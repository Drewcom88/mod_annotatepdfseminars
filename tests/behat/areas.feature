@mod @mod_annotatepdfseminars @javascript
Feature: Mark areas of a page and comment on them
  In order to discuss figures, tables and scanned pages
  As a student or teacher
  I need to draw a box on a page, with the mouse or the keyboard, and comment on it

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Jones    |
      | student1 | Sam       | Student  |
      | student2 | Bea       | Brown    |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | teacher1 | C1     | teacher |
      | student1 | C1     | student |
      | student2 | C1     | student |
    And the following "activities" exist:
      | activity            | course | name   |
      | annotatepdfseminars | C1     | Week 3 |
    And the following "mod_annotatepdfseminars > documents" exist:
      | activity | title        |
      | Week 3   | Chapter four |

  Scenario: A student draws an Area with the mouse and everyone sees it
    Given I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    When I press "Mark an area"
    And I draw an Area from "10% 40%" to "50% 70%" on the page
    And I set the field "Comment" to "What does this figure show?"
    And I press "Save annotation"
    Then I should see "What does this figure show?" in the "Sam Student" "mod_annotatepdfseminars > Annotation"
    And I should see "Area" in the "Sam Student" "mod_annotatepdfseminars > Annotation"
    And ".mod_annotatepdfseminars-mark-area" "css_element" should exist
    And I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student2
    And I should see "What does this figure show?" in the "Sam Student" "mod_annotatepdfseminars > Annotation"
    And ".mod_annotatepdfseminars-mark-area" "css_element" should exist

  Scenario: A student draws an Area with the keyboard alone
    Given I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    When I press "Mark an area"
    And I press the right key
    And I press the shift down key
    And I press the enter key
    And I set the field "Comment" to "Marked without a mouse."
    And I press "Save annotation"
    Then I should see "Marked without a mouse." in the "Sam Student" "mod_annotatepdfseminars > Annotation"
    And ".mod_annotatepdfseminars-mark-area" "css_element" should exist

  Scenario: Escape cancels drawing an Area
    Given I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    When I press "Mark an area"
    And I press the escape key
    Then ".mod_annotatepdfseminars-areadraft" "css_element" should not exist
    And "Save annotation" "button" should not be visible
