# Learning e-portal home (block_eportal_home)

A Moodle 5.3 block for the Dashboard or the site front page of a Moodle site acting as a
学習eポータル (learning e-portal, as described by ICT CONNECT 21's 相互運用標準モデル Ver. 6.00,
March 2026). It shows school notices and a child-friendly "My tools" launcher: large tiles for
the user's external tool (LTI) and MEXCBT activities, grouped by subject or by course, with a
未受検 / 受検済み (not taken / taken) badge on each MEXCBT test.

It is part of the 学習eポータル suite for Moodle:

- [moodle-ltisource_eportal](https://github.com/adamjenkins/moodle-ltisource_eportal): identity and LTI 1.3 launch layer (利用者識別子 / UUID)
- [moodle-tool_oneroster](https://github.com/adamjenkins/moodle-tool_oneroster): OneRoster 1.2 (Japan Profile) roster import
- [moodle-mod_mexcbt](https://github.com/adamjenkins/moodle-mod_mexcbt): MEXCBT activity
- [moodle-tool_eportal_xapi](https://github.com/adamjenkins/moodle-tool_eportal_xapi): MEXCBT study-log (xAPI) sync
- [moodle-report_eportal](https://github.com/adamjenkins/moodle-report_eportal): course results report
- [moodle-block_eportal_home](https://github.com/adamjenkins/moodle-block_eportal_home): this block
- [eportal-fixtures](https://github.com/adamjenkins/eportal-fixtures): test fixtures
- [eportal-mock-mexcbt](https://github.com/adamjenkins/eportal-mock-mexcbt): mock MEXCBT for testing
- [eportal-mock-lrs](https://github.com/adamjenkins/eportal-mock-lrs): mock LRS for testing

## Status

**ALPHA (0.1.0).** The suite has been built and tested only against its own mock
MEXCBT, mock LRS and generated rosters. It has not been verified against the real MEXCBT, a real
校務支援システム (school administration system) export or a real LRS, and it is not
conformance-certified. Do not rely on it in production yet.

## Requirements

- Moodle 5.3 (`$plugin->requires = 2026100500`).
- PHP 8.3 or 8.4.
- No required sibling plugins. Optional:

| Plugin | Used for | Without it |
|---|---|---|
| [mod_mexcbt](https://github.com/adamjenkins/moodle-mod_mexcbt) | MEXCBT tiles and 未受検 / 受検済み badges | no MEXCBT tiles |
| [tool_oneroster](https://github.com/adamjenkins/moodle-tool_oneroster) | grouping tiles by subject | tiles are grouped by course |
| [filter_ruby](https://github.com/adamjenkins/moodle-filter_ruby) | furigana in notices (and in tool names when filters apply to names) | no furigana |

## Installation

1. Copy the plugin to `public/blocks/eportal_home` in your Moodle 5.3 code (the folder name must
   be `eportal_home`).
2. Log in as an administrator and go to *Site administration > Notifications* to finish the
   installation.

## Configuration

1. **For every student's Dashboard:** go to *Site administration > Appearance > Default
   Dashboard page*, turn editing on, choose *Add a block > Learning e-portal home*, then press
   *Reset Dashboard for all users*. Students can also add the block to their own Dashboard
   (`block/eportal_home:myaddinstance`).
2. **On the site front page:** Moodle 5.3 starts with the site home switched off. To use it, turn
   on *Site administration > Appearance > Navigation > Enable Home* (`enablemyhome`), open the
   site home (`/?redirect=0`), turn editing on and add the block.
3. **Block settings** (the block's *Configure* menu):
   - *Notices*: shown at the top of the block and formatted with `format_text()`, so enabled
     text filters apply. With [filter_ruby](https://github.com/adamjenkins/moodle-filter_ruby)
     enabled, notices get furigana. Tool names are formatted with `format_string()`; filters
     apply to them only when *Filter all strings* (`filterall`) is on.
   - *Use a universal design (UD) font*: uses UD Digi Kyokasho or BIZ UD fonts when the device
     has them. No font is bundled or downloaded.
   - *Group tools by*: subject (needs `tool_oneroster`) or course.

Guests and visitors who are not logged in see the notices only, never "My tools".

The tiles are at least 48 × 48 px, the layout adapts to tablets, and all colours come from
Bootstrap 5.3 tokens, so Boost's dark mode works.

## Capabilities

| Capability | Context | Default roles | Risks | Allows |
|---|---|---|---|---|
| `block/eportal_home:addinstance` | block | Teacher (editingteacher), Manager | spam, XSS | adding the block to the site front page and writing its notices (the block is offered only on the Dashboard and the site front page) |
| `block/eportal_home:myaddinstance` | system | Authenticated user | none | adding the block to one's own Dashboard |

The "My tools" tiles follow Moodle's own visibility (`uservisible`). The MEXCBT badge appears only
for users who can take the test (`mod/mexcbt:attempt`).

## Known limitations

- No timetable: the OneRoster Japan Profile has no day or time data for classes.
- Grade-aware automatic furigana belongs to filter_ruby's own settings, not to this block.
- Moodle app: no remote templates (`db/mobile.php`). The app gets the notices through the block's
  external configuration only.
- The MEXCBT badges are cached per user for up to five minutes (cache definition `mexcbtstatus`).
  A new score from MEXCBT updates the badge at once; other changes (an activity reset, a result
  deleted by a privacy request) show within five minutes.
- Course subjects for "group by subject" are cached per course for up to five minutes (cache
  definition `coursesubject`), so a new roster import changes the grouping within five minutes.

## Privacy

Notices that a user writes in a block on their own Dashboard are stored in the block subsystem
in that user's context; the privacy provider reports them, exports them and deletes the block on
request. Notices in front-page and course blocks belong to the school and are not personal data.
The block itself stores nothing else: the activities and MEXCBT results it shows belong to core
and mod_mexcbt, which declare them. It keeps each user's MEXCBT taken / not taken statuses in a
cache for at most five minutes.

## Support

Report bugs and ask questions at
[github.com/adamjenkins/moodle-block_eportal_home/issues](https://github.com/adamjenkins/moodle-block_eportal_home/issues).
Report security vulnerabilities privately, as described in [SECURITY.md](SECURITY.md).
Contributions are welcome: see [CONTRIBUTING.md](CONTRIBUTING.md).

## Licence

GNU GPL v3 or later (see [LICENSE](LICENSE)). © 2026 Adam Jenkins <adam@wisecat.net>.
`block_eportal_home.php` and `edit_form.php` follow patterns from core `block_html`
(© 1999 onwards Martin Dougiamas; © 2009 Tim Hunt). The privacy provider and its test are
modelled on core `block_html`'s (© 2018 Andrew Nicols).

---

## 日本語

**学習eポータル ホーム（block_eportal_home）**

学習eポータル（ICT CONNECT 21「相互運用標準モデル」Ver. 6.00、2026 年 3 月）として使う Moodle
サイトのダッシュボードやサイトトップページに置く、Moodle 5.3 用のブロックです。学校からのお知らせと、
児童生徒向けの「わたしのツール」を表示します。「わたしのツール」は、利用者の外部ツール（LTI）と
MEXCBT の活動を大きなタイルで並べ、教科ごとまたはコースごとにまとめます。MEXCBT のテストには
「未受検」「受検済み」のバッジが付きます。

Moodle 用の学習eポータル スイートの一部です。

- [moodle-ltisource_eportal](https://github.com/adamjenkins/moodle-ltisource_eportal)：利用者識別子（UUID）と LTI 1.3 起動
- [moodle-tool_oneroster](https://github.com/adamjenkins/moodle-tool_oneroster)：OneRoster 1.2（Japan Profile）名簿の取り込み
- [moodle-mod_mexcbt](https://github.com/adamjenkins/moodle-mod_mexcbt)：MEXCBT 活動
- [moodle-tool_eportal_xapi](https://github.com/adamjenkins/moodle-tool_eportal_xapi)：MEXCBT スタディ・ログ（学習ログ、xAPI）の同期
- [moodle-report_eportal](https://github.com/adamjenkins/moodle-report_eportal)：コースの結果レポート
- [moodle-block_eportal_home](https://github.com/adamjenkins/moodle-block_eportal_home)：このブロック
- [eportal-fixtures](https://github.com/adamjenkins/eportal-fixtures)：テスト用データ
- [eportal-mock-mexcbt](https://github.com/adamjenkins/eportal-mock-mexcbt)：テスト用の MEXCBT モック
- [eportal-mock-lrs](https://github.com/adamjenkins/eportal-mock-lrs)：テスト用の LRS モック

## 開発状況

**アルファ版（0.1.0）** です。スイートは、同梱のモック MEXCBT、モック LRS、生成した名簿
だけを使って開発・テストしています。実際の MEXCBT、実際の校務支援システムの出力データ、実際の LRS
では検証しておらず、適合性の認証も受けていません。まだ本番環境では使わないでください。

## 動作要件

- Moodle 5.3（`$plugin->requires = 2026100500`）
- PHP 8.3 または 8.4
- 必須の関連プラグインはありません。任意：

| プラグイン | 用途 | ない場合 |
|---|---|---|
| [mod_mexcbt](https://github.com/adamjenkins/moodle-mod_mexcbt) | MEXCBT のタイルと「未受検」「受検済み」バッジ | MEXCBT のタイルは表示されません |
| [tool_oneroster](https://github.com/adamjenkins/moodle-tool_oneroster) | 教科ごとのまとめ表示 | コースごとにまとめます |
| [filter_ruby](https://github.com/adamjenkins/moodle-filter_ruby) | お知らせ（および名前にフィルタが適用される場合はツール名）のふりがな | ふりがなは付きません |

## インストール

1. Moodle 5.3 のコードの `public/blocks/eportal_home` にプラグインをコピーします（フォルダ名は
   `eportal_home` にしてください）。
2. 管理者でログインし、「サイト管理 > 通知」を開いてインストールを完了します。

## 設定

1. **全児童生徒のダッシュボードに置く場合：**「サイト管理 > 表示 > デフォルトダッシュボードページ」で
   編集モードにし、「ブロックを追加 > 学習eポータル ホーム」を選んでから「すべてのユーザのダッシュボードを
   リセットする」を押します。児童生徒が自分のダッシュボードに追加することもできます
   （`block/eportal_home:myaddinstance`）。
2. **サイトトップページに置く場合：** Moodle 5.3 はサイトホームが無効の状態で始まります。
   「サイト管理 > 表示 > ナビゲーション > ホームを有効にする」（`enablemyhome`）をオンにし、
   サイトホーム（`/?redirect=0`）を開いて編集モードでブロックを追加します。
3. **ブロックの設定**（ブロックの「設定」メニュー）：
   - 「お知らせ」：ブロックの上部に表示します。`format_text()` を通すため、有効なテキストフィルタが
     適用されます。[filter_ruby](https://github.com/adamjenkins/moodle-filter_ruby) が有効な場所では
     ふりがなが付きます。ツール名は `format_string()` を通すため、「すべての文字列をフィルタする」
     （`filterall`）がオンの場合だけフィルタが適用されます。
   - 「UD（ユニバーサルデザイン）フォントを使う」：端末に UD デジタル 教科書体や BIZ UD フォントが
     入っている場合に使います。フォントの同梱やダウンロードは行いません。
   - 「ツールのまとめ方」：教科ごと（tool_oneroster が必要）またはコースごと。

ゲストとログインしていない訪問者には、お知らせだけを表示し、「わたしのツール」は表示しません。

タイルは 48 × 48 px 以上で、タブレットの画面幅にも合わせて並びます。色はすべて Bootstrap 5.3 の
トークンを使うため、Boost のダークモードでも表示できます。

## ケイパビリティ

| ケイパビリティ | コンテキスト | 既定のロール | リスク | できること |
|---|---|---|---|---|
| `block/eportal_home:addinstance` | ブロック | 教師（editingteacher）、マネージャ | スパム、XSS | サイトトップページやコースページへのブロックの追加と、お知らせの作成 |
| `block/eportal_home:myaddinstance` | システム | 認証済みユーザ | なし | 自分のダッシュボードへのブロックの追加 |

「わたしのツール」のタイルは Moodle の表示設定（`uservisible`）に従います。MEXCBT のバッジは、
そのテストを受検できる利用者（`mod/mexcbt:attempt`）にだけ表示します。

## 既知の制限

- 時間割はありません。OneRoster Japan Profile のクラスには曜日・時限のデータがないためです。
- 学年に応じた自動ふりがなは、このブロックではなく filter_ruby 側の設定で扱います。
- Moodle アプリ：リモートテンプレート（`db/mobile.php`）はありません。アプリにはブロックの外部設定を
  通してお知らせだけを渡します。
- MEXCBT のバッジは利用者ごとに最大 5 分間キャッシュします（キャッシュ定義 `mexcbtstatus`）。
  MEXCBT から新しいスコアが届いた場合はすぐに更新されますが、それ以外の変更（活動のリセット、
  プライバシー要求による結果の削除など）は 5 分以内に反映されます。
- 「教科ごと」のまとめに使うコースの教科は、コースごとに最大 5 分間キャッシュします（キャッシュ定義
  `coursesubject`）。名簿を新しく取り込んだ場合、まとめ方には 5 分以内に反映されます。

## プライバシー

利用者が自分のダッシュボードのブロックに書いたお知らせは、その利用者のコンテキストでブロックの
サブシステムに保存されます。プライバシープロバイダはこれを報告・エクスポートし、要求に応じてブロックを
削除します。サイトトップページやコースのブロックのお知らせは学校のもので、個人データではありません。
このブロック自体はほかに何も保存しません。表示する活動や MEXCBT の結果は Moodle 本体と mod_mexcbt の
データで、それぞれが申告しています。利用者ごとの MEXCBT の受検済み／未受検の状態は、最大 5 分間
キャッシュに保持します。

## サポート

不具合の報告や質問は
[github.com/adamjenkins/moodle-block_eportal_home/issues](https://github.com/adamjenkins/moodle-block_eportal_home/issues)
へどうぞ。セキュリティ上の脆弱性は、[SECURITY.md](SECURITY.md) に従って非公開で報告してください。
貢献の方法は [CONTRIBUTING.md](CONTRIBUTING.md) を参照してください。

日本語の言語パックはリポジトリに含めず、AMOS を通して提供します。

## ライセンス

GNU GPL v3 以降（[LICENSE](LICENSE) を参照）。© 2026 Adam Jenkins <adam@wisecat.net>。
`block_eportal_home.php` と `edit_form.php` は Moodle 本体の `block_html` の作り方に倣っています
（© 1999 onwards Martin Dougiamas、© 2009 Tim Hunt）。プライバシープロバイダとそのテストは
本体の `block_html` のものを手本にしています（© 2018 Andrew Nicols）。
