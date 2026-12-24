# Changelog

All notable changes to this plugin are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.0] - 2026-12-24

First public release (alpha).

### Added

- "My tools" launcher: large tiles (48 px targets and more) for the user's visible external
  tool (LTI) and MEXCBT activities, grouped by subject (tool_oneroster) or by course.
- MEXCBT status badges: 未受検 / 受検済み (mod_mexcbt).
- Notices editor in the block settings, rendered with `format_text()` so text filters such as
  the Ruby (furigana) filter apply.
- Universal design (UD) font option using fonts installed on the device.
- Dashboard and site front page; responsive tiles; Bootstrap 5.3 colour tokens for dark mode.
- Guests and visitors who are not logged in see the notices only (now covered by tests).

### Changed

- Performance: the 未受検 / 受検済み badges no longer run one database query per MEXCBT activity
  on every page view. Statuses are cached per user for up to five minutes (new cache definition
  `mexcbtstatus`), and a new score from MEXCBT updates the badge at once.
- Performance: grouping tools by subject no longer asks the school roster import (tool_oneroster)
  for each course on every page view. Course subjects are cached for up to five minutes (new
  cache definition `coursesubject`), so a new roster import changes the grouping within five
  minutes.
- Performance: the block checks whether mod_mexcbt and tool_oneroster are installed in a cheaper
  way, once per page, instead of loading the details of every installed activity and admin tool
  plugin.

### Fixed

- Privacy: notices a user writes in the block on their own Dashboard are now declared, exported
  and deleted through the privacy API (the plugin previously declared that it stored no personal
  data). Front-page and course blocks are never deleted by a privacy request.

[0.1.0]: https://github.com/adamjenkins/moodle-block_eportal_home/releases/tag/v0.1.0
