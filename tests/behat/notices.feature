@block @block_eportal_home
Feature: School notices in the learning e-portal home block
  In order to tell students about school events
  As an administrator
  I need to write notices that students see on the front page

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Taro      | Yamada   |

  @javascript
  Scenario: The administrator writes a notice and a student reads it on the front page
    Given I log in as "admin"
    And I am on site homepage
    And I turn editing mode on
    And I add the "Learning e-portal home" block
    And I configure the "Learning e-portal home" block
    And I set the following fields to these values:
      | Notices                          | Sports day is tomorrow. |
      | Use a universal design (UD) font | 1                       |
    And I press "Save changes"
    And I log out
    When I log in as "student1"
    And I am on site homepage
    Then I should see "Sports day is tomorrow." in the "Learning e-portal home" "block"
    And "#page .block_eportal_home .eportal-udfont" "css_element" should exist
