@mod @mod_annotatepdfseminars @core_completion @javascript
Feature: Complete a Seminar reading by writing replies
  In order to make sure students take part in the discussion
  As a teacher
  I need to require a number of replies for the activity to be complete

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Terry     | Jones    |
      | student1 | Sam       | Student  |
      | student2 | Bea       | Brown    |
    And the following "courses" exist:
      | fullname | shortname | enablecompletion |
      | Course 1 | C1        | 1                |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | teacher1 | C1     | editingteacher |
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

  Scenario: A student completes the activity by writing the replies required
    Given I am on the "Week 3" "annotatepdfseminars activity editing" page logged in as teacher1
    And I expand all fieldsets
    And I set the field "Add requirements" to "1"
    And I set the field "Students must write replies" to "1"
    And the field "Replies required" matches value "2"
    And I press "Save and return to course"
    When I am on the "Week 3" "annotatepdfseminars activity" page logged in as student1
    Then the "Write replies: 2" completion condition of "Week 3" is displayed as "todo"
    And I am on the "Chapter four" "mod_annotatepdfseminars > Document" page
    And I click on "Reply" "button" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And I set the field "Your reply" to "Because of the title."
    And I press "Post reply"
    And I click on "Reply" "button" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And I set the field "Your reply" to "And the first sentence."
    And I press "Post reply"
    And I am on the "Week 3" "annotatepdfseminars activity" page
    And the "Write replies: 2" completion condition of "Week 3" is displayed as "done"
