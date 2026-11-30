@mod @mod_annotatepdfseminars @javascript
Feature: Highlight passages and comment on them
  In order to discuss a reading before the seminar
  As a student or teacher
  I need to highlight a passage of a Document and comment on it, for everyone in the activity to see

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

  Scenario: A student highlights a passage and everyone sees it
    Given I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    When I select "Week three reading" in the Document
    And I press "Annotate"
    Then the "Save annotation" "button" should be disabled
    And I set the field "Comment" to "Why does the author start here?"
    And I press "Save annotation"
    And I should see "Why does the author start here?" in the ".mod_annotatepdfseminars-sidebar" "css_element"
    And I should see "Sam Student" in the ".mod_annotatepdfseminars-sidebar" "css_element"
    And I should see "Week three reading" in the ".mod_annotatepdfseminars-sidebar" "css_element"
    And ".mod_annotatepdfseminars-mark" "css_element" should exist
    And I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student2
    And I should see "Why does the author start here?" in the ".mod_annotatepdfseminars-sidebar" "css_element"
    And I should see "Sam Student" in the ".mod_annotatepdfseminars-sidebar" "css_element"
    And ".mod_annotatepdfseminars-mark" "css_element" should exist
    And I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as teacher1
    And I should see "Why does the author start here?" in the ".mod_annotatepdfseminars-sidebar" "css_element"

  Scenario: A teacher's annotation carries the Teacher badge
    Given I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as teacher1
    And I select "Week three reading" in the Document
    And I press "Annotate"
    And I set the field "Comment" to "Read this paragraph twice."
    And I press "Save annotation"
    And I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    And I select "page one" in the Document
    And I press "Annotate"
    And I set the field "Comment" to "I did."
    And I press "Save annotation"
    When I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student2
    Then I should see "Teacher" in the "Terry Jones" "mod_annotatepdfseminars > Annotation"
    And I should not see "Teacher" in the "Sam Student" "mod_annotatepdfseminars > Annotation"
