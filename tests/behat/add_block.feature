@block @block_eportal_home
Feature: Students launch their tools from the learning e-portal home block
  In order to open my learning tools quickly
  As a student
  I need large tiles for my external tools and MEXCBT tests on my Dashboard

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student1 | Taro      | Yamada   |
    And the following "courses" exist:
      | fullname     | shortname |
      | Class 5-1    | C51       |
      | Other class  | OTHER     |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C51    | student |
    And the following "activities" exist:
      | activity | course | name          | idnumber |
      | lti      | C51    | Kanji drill   | lti1     |
      | lti      | OTHER  | Not my tool   | lti2     |
    And the following "activities" exist:
      | activity | course | name        | idnumber | targetlinkuri                                                                                                            |
      | mexcbt   | C51    | Maths check | mexcbt1  | http://127.0.0.1:8301/ltiDeliveryProvider/DeliveryTool/launch1p3?delivery=http%3A%2F%2Fcbt.mock.local%2Ftao.rdf%23i0001 |

  @javascript
  Scenario: A student adds the block to the Dashboard and sees one tile per tool
    Given I log in as "student1"
    And I turn editing mode on
    When I add the "Learning e-portal home" block
    And I turn editing mode off
    Then I should see "My tools" in the "Learning e-portal home" "block"
    And I should see "Kanji drill" in the "Learning e-portal home" "block"
    And I should see "Maths check" in the "Learning e-portal home" "block"
    And I should see "Not taken" in the "Learning e-portal home" "block"
    And I should not see "Not my tool" in the "Learning e-portal home" "block"
