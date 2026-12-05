@mod @mod_annotatepdfseminars @javascript
Feature: React to annotations and replies
  In order to respond quickly to what others wrote
  As a student or teacher
  I need to add and remove emoji Reactions on annotations and replies, and see who reacted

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
      | Why start here? | teacher1 | Because of the title. |

  Scenario: Reacting to an annotation and a reply, which others see and can add to
    Given I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    When I click on "Add reaction" "button" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And I click on "Heart" "button" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And I click on "Add reaction" "button" in the "Terry Jones" "mod_annotatepdfseminars > Reply"
    And I click on "Thinking" "button" in the "Terry Jones" "mod_annotatepdfseminars > Reply"
    Then "Heart: 1" "button" should exist in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And "Thinking: 1" "button" should exist in the "Terry Jones" "mod_annotatepdfseminars > Reply"
    And I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student2
    And I click on "Heart: 1" "button" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And "Heart: 2" "button" should exist in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And I click on "Heart: 2" "button" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    And "Heart: 1" "button" should exist in the "Bea Brown" "mod_annotatepdfseminars > Annotation"

  Scenario: Hovering a Chip says who reacted
    Given the following "mod_annotatepdfseminars > reactions" exist:
      | annotation      | user     | reaction |
      | Why start here? | student1 | heart    |
      | Why start here? | teacher1 | heart    |
    When I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    And I hover ".mod_annotatepdfseminars-chip[data-reaction='heart']" "css_element"
    Then I should see "Heart (2): You and Terry Jones" in the ".mod_annotatepdfseminars-chip[data-reaction='heart'] [role='tooltip']" "css_element"

  Scenario: A keyboard user opens the Picker, moves through it and reacts
    Given I am on the "Chapter four" "mod_annotatepdfseminars > Document" page logged in as student1
    When I click on "Add reaction" "button" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    Then the focused element is "Thumbs up" "button"
    When I press the right key
    And I press the right key
    Then the focused element is "Heart" "button"
    When I press the end key
    Then the focused element is "Thumbs down" "button"
    When I press the right key
    Then the focused element is "Thumbs up" "button"
    When I press the escape key
    Then the focused element is "Add reaction" "button" in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
    When I press the enter key
    And I press the enter key
    Then "Thumbs up: 1" "button" should exist in the "Bea Brown" "mod_annotatepdfseminars > Annotation"
