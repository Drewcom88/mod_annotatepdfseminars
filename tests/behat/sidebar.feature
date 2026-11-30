@mod @mod_annotatepdfseminars @javascript
Feature: Find annotations from the sidebar
  In order to follow the discussion while reading
  As a student or teacher
  I need the sidebar to follow the page I am reading, to show the newest annotations, and to take me to any annotation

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

    And the following "mod_annotatepdfseminars > annotations" exist:
      | document     | user     | page | x   | y   | comment               |
      | Chapter four | student2 | 1    | 0.1 | 0.2 | Page one, top         |
      | Chapter four | student2 | 1    | 0.5 | 0.6 | Page one, lower right |
      | Chapter four | teacher1 | 2    | 0.1 | 0.1 | Page two, top         |

  Scenario: The sidebar lists annotations by page and follows the page being read
    When I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    Then "Page one, top" "text" should appear before "Page one, lower right" "text"
    And "Page one, lower right" "text" should appear before "Page two, top" "text"
    And I should see "Current page" in the "Page 1" "mod_annotatepdfseminars > Page group"
    And I should not see "Current page" in the "Page 2" "mod_annotatepdfseminars > Page group"
    And I press "Next page"
    And I should see "Current page" in the "Page 2" "mod_annotatepdfseminars > Page group"
    And I should not see "Current page" in the "Page 1" "mod_annotatepdfseminars > Page group"

  Scenario: Newest first lists the most recent annotations at the top
    When I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    And I set the field "Newest first" to "1"
    Then "Page two, top" "text" should appear before "Page one, lower right" "text"
    And "Page one, lower right" "text" should appear before "Page one, top" "text"
    And I set the field "Newest first" to "0"
    And "Page one, top" "text" should appear before "Page one, lower right" "text"

  Scenario: Choosing an annotation on another page turns to it and points out its mark
    When I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    And I click on "Show on page 2" "button" in the "Terry Jones" "mod_annotatepdfseminars > Annotation"
    Then I should see "Page 2 of 2"
    And ".mod_annotatepdfseminars-mark-selected" "css_element" should exist
