@mod @mod_annotatepdfseminars @javascript
Feature: Be told when someone replies
  In order to keep up with the discussion before the seminar
  As a student or teacher
  I need a notification when someone replies to my annotation or reply, leading me to the thread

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
      | Chapter four | student2 | 2    | Why start here? |
    And the following "mod_annotatepdfseminars > replies" exist:
      | annotation      | user     | comment               |
      | Why start here? | student1 | Because of the title. |

  Scenario: A reply reaches the annotation's author and leads to the thread
    Given I log in as "student2"
    When I open the notification popover
    Then I should see "Sam Student replied to your annotation on Chapter four" in the ".popover-region-notifications" "css_element"
    And I click on "View full notification" "link" in the ".popover-region-notifications" "css_element"
    And I should see "Because of the title."
    And I follow "Chapter four"
    And I should see "Page 2 of 2"
    And ".mod_annotatepdfseminars-mark-selected" "css_element" should exist
    And I should see "Because of the title." in the "Sam Student" "mod_annotatepdfseminars > Reply"

  Scenario: The notification can be turned off in notification preferences
    Given I log in as "student2"
    And I open the notification popover
    When I follow "Notification preferences"
    Then I should see "Replies to your annotations and replies"
