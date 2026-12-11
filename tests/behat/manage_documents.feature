@mod @mod_annotatepdfseminars
Feature: Manage Documents
  In order to keep the reading list right
  As a teacher
  I need to rename, reorder and hide Documents, and replace a PDF until it has been annotated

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
    And the following "activities" exist:
      | activity            | course | name   |
      | annotatepdfseminars | C1     | Week 3 |

    And the following "mod_annotatepdfseminars > documents" exist:
      | activity | title        |
      | Week 3   | Chapter four |
      | Week 3   | Chapter five |

  Scenario: A teacher renames, reorders and hides Documents
    Given I am on the "Week 3" "annotatepdfseminars activity" page logged in as teacher1
    When I click on "Edit" "link" in the "Chapter five" "mod_annotatepdfseminars > Document in the list"
    And I set the field "Title" to "Chapter five: the argument"
    And I press "Save changes"
    And I click on "Move up" "button" in the "Chapter five: the argument" "mod_annotatepdfseminars > Document in the list"
    Then "Chapter five: the argument" "text" should appear before "Chapter four" "text"
    And I click on "Hide" "button" in the "Chapter four" "mod_annotatepdfseminars > Document in the list"
    And I should see "Hidden from students" in the "Chapter four" "mod_annotatepdfseminars > Document in the list"
    And I am on the "Week 3" "annotatepdfseminars activity" page logged in as student1
    And I should see "Chapter five: the argument"
    And I should not see "Chapter four"
    And I should not see "Move up"
    And I should not see "Hide"

  Scenario: A PDF can be replaced only until someone annotates its Document
    Given I am on the "Week 3" "annotatepdfseminars activity" page logged in as teacher1
    When I click on "Edit" "link" in the "Chapter four" "mod_annotatepdfseminars > Document in the list"
    Then I should see "PDF"
    And I should not see "its PDF can't be replaced"
    And the following "mod_annotatepdfseminars > annotations" exist:
      | document     | user     | page | comment         |
      | Chapter four | student1 | 1    | Why start here? |
    And I am on the "Week 3" "annotatepdfseminars activity" page
    And I click on "Edit" "link" in the "Chapter four" "mod_annotatepdfseminars > Document in the list"
    And I should see "This Document has annotations, so its PDF can't be replaced."

  Scenario: A teacher deletes a Document no one has annotated
    Given the following "mod_annotatepdfseminars > annotations" exist:
      | document     | user     | page | comment         |
      | Chapter four | student1 | 1    | Why start here? |
    When I am on the "Week 3" "annotatepdfseminars activity" page logged in as teacher1
    Then "Delete" "button" should not exist in the "Chapter four" "mod_annotatepdfseminars > Document in the list"
    And I click on "Delete" "button" in the "Chapter five" "mod_annotatepdfseminars > Document in the list"
    And I should see "Delete Chapter five? This cannot be undone."
    And I press "Cancel"
    And I should see "Chapter five"
    And I click on "Delete" "button" in the "Chapter five" "mod_annotatepdfseminars > Document in the list"
    And I press "Continue"
    And I should see "Deleted \"Chapter five\"."
    And "Chapter four" "mod_annotatepdfseminars > Document in the list" should exist
    And "Chapter five" "mod_annotatepdfseminars > Document in the list" should not exist
