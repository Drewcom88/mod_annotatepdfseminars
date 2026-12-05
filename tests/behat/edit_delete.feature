@mod @mod_annotatepdfseminars @javascript
Feature: Edit and delete annotations and replies
  In order to correct what I wrote, or keep the discussion appropriate
  As an author or teacher
  I need to edit my own posts, delete my own posts, and as a teacher delete anyone's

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
    And the following "mod_annotatepdfseminars > replies" exist:
      | annotation      | user     | comment               |
      | Why start here? | student1 | Because of the title. |

  Scenario: An author edits their annotation and others see it was edited
    Given I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student2
    When I click on "Edit" "button" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And I set the field "Edit your comment" to "Why does the author start here?"
    And I press "Save changes"
    Then I should see "Why does the author start here?" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    And I should see "Why does the author start here?" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And I should see "edited" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"

  Scenario: An author deletes an annotation with replies, which stay beneath a placeholder
    Given I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student2
    When I click on "Delete" "button" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And I click on "Delete" "button" in the "Delete annotation" "dialogue"
    Then I should see "This annotation was deleted."
    And I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    And I should see "This annotation was deleted."
    And I should not see "Why start here?"
    And I should see "Because of the title." in the "Sam Student" "mod_annotatepdfseminars > Reply"

  Scenario: A teacher deletes a student's reply
    Given I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as teacher1
    When I click on "Delete" "button" in the "Sam Student" "mod_annotatepdfseminars > Reply"
    And I click on "Delete" "button" in the "Delete reply" "dialogue"
    Then I should not see "Because of the title."
    And I should see "Why start here?" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"

  Scenario: Students can change only their own posts
    When I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    Then "Edit" "button" should not exist in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And "Delete" "button" should not exist in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And "Edit" "button" should exist in the "Sam Student" "mod_annotatepdfseminars > Reply"
    And "Delete" "button" should exist in the "Sam Student" "mod_annotatepdfseminars > Reply"
