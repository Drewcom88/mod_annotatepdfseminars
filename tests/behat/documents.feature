@mod @mod_annotatepdfseminars
Feature: Add and open Documents
  In order to set the reading for a seminar
  As a teacher
  I need to add PDF Documents that students can open and read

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

  @javascript @_file_upload
  Scenario: A teacher adds a Document and a student opens it
    Given I am on the "Week 3" "annotatepdfseminars activity" page logged in as teacher1
    And I should see "There are no Documents yet."
    When I press "Add a Document"
    And I set the field "Title" to "Chapter four"
    And I upload "mod/annotatepdfseminars/tests/fixtures/reading.pdf" file to "PDF" filemanager
    And I press "Save changes"
    Then I should see "Chapter four"
    And I log out
    And I am on the "Week 3" "annotatepdfseminars activity" page logged in as student1
    And I should not see "Add a Document"
    And I click on "Chapter four" "link"
    And I should see "Chapter four" in the "page-header" "region"
    And "//h2[normalize-space(.)='Chapter four']" "xpath_element" should exist
    And I should see "Page 1 of 2"
    And I press "Next page"
    And I should see "Page 2 of 2"
    And I follow "Back to Week 3"
    And I should see "Chapter four"

  @javascript @_file_upload
  Scenario: Without a title, a Document is named after its file
    Given I am on the "Week 3" "annotatepdfseminars activity" page logged in as teacher1
    When I press "Add a Document"
    And I upload "mod/annotatepdfseminars/tests/fixtures/reading.pdf" file to "PDF" filemanager
    And I press "Save changes"
    Then I should see "reading" in the ".mod_annotatepdfseminars-documents" "css_element"
