# Learning e-portal home (block_eportal_home)

A Moodle 5.3 block for the Dashboard or the site front page of a 学習eポータル (learning
e-portal) site. It shows school notices and a child-friendly "My tools" launcher.

Part of the gakushu-e-portal suite. Every other suite plugin is optional:

| Plugin | Used for | Without it |
|---|---|---|
| `mod_mexcbt` | MEXCBT tiles and 未受検 / 受検済み badges | no MEXCBT tiles |
| `tool_oneroster` | grouping tiles by subject | grouped by course |
| `filter_ruby` | furigana in notices (and in tool names when filters apply to names) | no furigana |

## Requirements

- Moodle 5.3 (`$plugin->requires = 2026100500`), PHP 8.3 or later.

## Installation

Copy the plugin to `public/blocks/eportal_home` and visit *Site administration > Notifications*.

## Using it

- **Dashboard:** students can add it themselves (`block/eportal_home:myaddinstance`). For the
  whole school, an administrator adds it to the default Dashboard (*Site administration >
  Appearance > Default Dashboard page*) and resets Dashboards.
- **Front page:** add it on the site home page in edit mode.
- **Block settings:**
  - *Notices*: formatted with `format_text()`, so enabled filters apply. With
    [filter_ruby](https://github.com/adamjenkins/moodle-filter_ruby) enabled, notices get
    furigana. Tool names are formatted with `format_string()`; filters apply to them only when
    *Filter all strings* (`filterall`) is on.
  - *Use a universal design (UD) font*: uses UD Digi Kyokasho or BIZ UD fonts when the device
    has them. No font is bundled or downloaded.
  - *Group tools by*: subject (needs `tool_oneroster`) or course.

The tiles are at least 48 × 48 px, the layout adapts to tablets, and all colours come from
Bootstrap 5.3 tokens, so Boost's dark mode works.

## Not in 0.1.0

- Today's timetable: the OneRoster Japan Profile has no day/time data.
- Grade-aware automatic furigana: that belongs to filter_ruby's own settings.
- Moodle app remote templates (`db/mobile.php`): the app gets the notices through the block's
  external configuration only.

## 日本語

学習eポータル サイトのダッシュボードやサイトトップページに置くブロックです。お知らせと、
児童生徒向けの「わたしのツール」（外部ツールや MEXCBT のテストを大きなタイルで表示）を表示します。

- MEXCBT のテストには「未受検」「受検済み」のバッジが付きます（mod_mexcbt が必要）。
- 名簿の取り込み（tool_oneroster）がある場合は教科ごとにまとめて表示できます。
- お知らせはテキストフィルタを通して表示するため、ルビ（ふりがな）フィルタ（filter_ruby）が
  有効な場所ではふりがなが付きます。
- 「UD フォントを使う」を有効にすると、端末に入っている UD デジタル 教科書体や BIZ UD フォントで
  表示します（フォントの配布は行いません）。
- 時間割は、OneRoster Japan Profile に曜日・時限のデータがないため、0.1.0 では対象外です。

日本語の言語ファイルはリポジトリに含まれていません（開発用ドキュメント側で管理）。

## Licence

GNU GPL v3 or later. © 2026 Adam Jenkins <adam@wisecat.net>. `block_eportal_home.php` and
`edit_form.php` follow patterns from core `block_html` (© 1999 onwards Martin Dougiamas;
© 2009 Tim Hunt).
