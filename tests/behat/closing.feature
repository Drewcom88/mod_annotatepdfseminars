@mod @mod_annotatepdfseminars @javascript
Feature: Close the discussion
  In order to end the discussion when the seminar begins
  As a teacher
  I need the activity to become read-only after its closing date, while I can still remove unsuitable posts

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
      | activity            | course | name   | timeclose                 |
      | annotatepdfseminars | C1     | Week 3 | ##yesterday##             |
    And the following "mod_annotatepdfseminars > documents" exist:
      | activity | title        |
      | Week 3   | Chapter four |

    And the following "mod_annotatepdfseminars > annotations" exist:
      | document     | user     | page | comment         |
      | Chapter four | student2 | 1    | Why start here? |
    And the following "mod_annotatepdfseminars > replies" exist:
      | annotation      | user     | comment               |
      | Why start here? | student1 | Because of the title. |
    And the following "mod_annotatepdfseminars > reactions" exist:
      | annotation      | user     | reaction |
      | Why start here? | student1 | heart    |

  Scenario: After the closing date students can read everything but change nothing
    When I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    Then I should see "closed on"
    And I should see "Why start here?" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And I should see "Because of the title." in the "Sam Student" "mod_annotatepdfseminars > Reply"
    And "Heart: 1" "button" should exist in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And "Annotate" "button" should not exist in the "[data-region='viewer']" "css_element"
    And "Mark an area" "button" should not exist in the "[data-region='viewer']" "css_element"
    And "Reply" "button" should not exist in the "[data-region='viewer']" "css_element"
    And "Edit" "button" should not exist in the "[data-region='viewer']" "css_element"
    And "Delete" "button" should not exist in the "[data-region='viewer']" "css_element"
    And "Add reaction" "button" should not exist in the "[data-region='viewer']" "css_element"

  Scenario: After the closing date teachers can still delete posts
    When I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as teacher1
    Then "Reply" "button" should not exist in the "[data-region='viewer']" "css_element"
    And I click on "Delete" "button" in the "Sam Student" "mod_annotatepdfseminars > Reply"
    And I click on "Delete" "button" in the "Delete reply" "dialogue"
    And I should not see "Because of the title."
