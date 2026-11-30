@mod @mod_annotatepdfseminars @javascript
Feature: Reply to annotations and to each other
  In order to discuss a passage before the seminar
  As a student or teacher
  I need to reply to annotations and to other replies, in threads everyone can follow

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
      | document     | user     | page | comment         |
      | Chapter four | student2 | 1    | Why start here? |

  Scenario: Replies to an annotation and to a reply form a thread everyone sees
    Given I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    When I click on "Reply" "button" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    Then the "Post reply" "button" should be disabled
    And I set the field "Your reply" to "Because of the title."
    And I press "Post reply"
    And I should see "Because of the title." in the "Sam Student" "mod_annotatepdfseminars > Reply"
    And I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as teacher1
    And I click on "Reply" "button" in the "Sam Student" "mod_annotatepdfseminars > Reply"
    And I set the field "Your reply" to "Which title?"
    And I press "Post reply"
    And I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student2
    And I should see "Because of the title." in the "Sam Student" "mod_annotatepdfseminars > Reply"
    And I should see "Which title?" in the "Terry Jones" "mod_annotatepdfseminars > Reply"
    And I should see "Teacher" in the "Terry Jones" "mod_annotatepdfseminars > Reply"
    And I should not see "Teacher" in the "Sam Student" "mod_annotatepdfseminars > Reply"
    And "Which title?" "text" should appear after "Because of the title." "text"
    And ".mod_annotatepdfseminars-reply[data-depth='2']" "css_element" should exist
