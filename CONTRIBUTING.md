# Contributing

Issues and pull requests are welcome at
[github.com/adamjenkins/moodle-block_eportal_home](https://github.com/adamjenkins/moodle-block_eportal_home).

- Report a bug or ask for a feature in an
  [issue](https://github.com/adamjenkins/moodle-block_eportal_home/issues). Please say which
  Moodle and PHP versions you use and which of the suite's other plugins are installed.
- Security problems: do not open a public issue; follow [SECURITY.md](SECURITY.md).
- Code follows the [Moodle coding style](https://moodledev.io/general/development/policies/codingstyle).
  Target Moodle 5.3.
- Every bug fix comes with a test that fails without the fix.
- Run the checks with [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/), as the
  GitHub Actions workflow in `.github/workflows/ci.yml` does: `phplint`, `phpcs`, `phpdoc`,
  `validate`, `savepoints`, `mustache`, `grunt`, `phpunit` and `behat`. The MEXCBT and subject
  grouping tests need [mod_mexcbt](https://github.com/adamjenkins/moodle-mod_mexcbt) and
  [tool_oneroster](https://github.com/adamjenkins/moodle-tool_oneroster) installed
  (`moodle-plugin-ci add-plugin adamjenkins/moodle-mod_mexcbt`); without them they are skipped.
- English strings live in `lang/en/`. Japanese and other translations are not kept in this
  repository: contribute them through [AMOS](https://lang.moodle.org/) once the plugin is in the
  Moodle plugins directory.

---

## 日本語

不具合の報告（issue）やプルリクエストを歓迎します。
[github.com/adamjenkins/moodle-block_eportal_home](https://github.com/adamjenkins/moodle-block_eportal_home)

- 不具合の報告や機能の要望は
  [issue](https://github.com/adamjenkins/moodle-block_eportal_home/issues) へどうぞ。使っている
  Moodle と PHP のバージョン、スイートのほかのプラグインのうちどれを入れているかを書いてください。
- セキュリティ上の問題は公開の issue にせず、[SECURITY.md](SECURITY.md) に従ってください。
- コードは [Moodle のコーディングスタイル](https://moodledev.io/general/development/policies/codingstyle)
  に従い、Moodle 5.3 を対象にします。
- 不具合の修正には、修正前のコードでは失敗するテストを付けてください。
- チェックは [moodle-plugin-ci](https://moodlehq.github.io/moodle-plugin-ci/) で実行します
  （`.github/workflows/ci.yml` の GitHub Actions と同じく `phplint`、`phpcs`、`phpdoc`、`validate`、
  `savepoints`、`mustache`、`grunt`、`phpunit`、`behat`）。MEXCBT と教科ごとのまとめ表示のテストには
  [mod_mexcbt](https://github.com/adamjenkins/moodle-mod_mexcbt) と
  [tool_oneroster](https://github.com/adamjenkins/moodle-tool_oneroster) が必要です
  （`moodle-plugin-ci add-plugin adamjenkins/moodle-mod_mexcbt`）。ない場合はスキップされます。
- 英語の文字列は `lang/en/` にあります。日本語などの翻訳はこのリポジトリには置きません。プラグインが
  Moodle プラグインディレクトリに登録された後、[AMOS](https://lang.moodle.org/) を通して提供してください。
