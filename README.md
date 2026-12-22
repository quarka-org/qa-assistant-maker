# QA Assistant Maker

QA Assistants / QA ZERO 用のアシスタントプラグインを **AI で生成する**ためのツールです。

**ブランチの見方**＝main は正式版、next はアーリーアクセス版に合わせた内容。正式版が出たときに next を main へ取り込みます。

仕様書の写しは持たず、AI は**製品のコードそのもの**を読んで書きます。人が維持するのは `AGENTS.md`（AI 向けの指示書）と `guide.html`（人向けの説明）の2ページだけです。

## 必要なもの

| もの | 用途 | 補足 |
|------|------|------|
| **AI** | アシスタントを書く・検証を回す | 2種類のどちらでも作れます。**フォルダの中で動かせる AI**＝AI 自身が Maker のフォルダを開いて読み、検証コマンドを打つ（Claude Code など。PC 上でも Web 上でも構いません）。**フォルダを ZIP で渡す AI**＝AI がフォルダを見られないので、チャットに ZIP を添付する（ChatGPT など）。動作確認済みは Claude Code と ChatGPT（有料版）。無料版のチャット AI は対象外です（確認しているのは有料版だけです） |
| **製品のコード** | AI が読む正本。検証もこの中の検証エンジンで動きます | **サイトに入れてある版と同じもの**を使います。配布 ZIP を展開したフォルダ（`qa-heatmap-analytics/` か `qa-zero/`）、または自分のサイトに入れてあるプラグインのフォルダのコピー |
| **PHP 7.4 以上** | 検証コマンド `validate.php` を動かす | **AI が検証コマンドを打つ場所に要ります**。手元の PC で AI を動かすなら PC に。Web 上の AI（Claude Code の Web 版や ChatGPT）なら AI 側にあるので、手元には不要 |

**動作確認した製品の版**＝この Maker（main）は **QA ZERO 3.3.0.0**・**QA Assistants 5.3.0.3** で確認しています（2026-12）。製品の版が変わったときは、`AGENTS.md` の中の「QA ZERO 3.3.0.0 から」などの注記を確認してください。

WordPress.org の **QA Assistants 5.3.0.3** では、見本の `qa-assistant-monthly-compare` と `qa-assistant-report-sample` は使えません（検証で INVALID になります）。`AGENTS.md` の版の表で 2.16.0 より上の書き方も同じです。使える書き方は、製品のコードの `qahm-const.php` にある `QAHM_ASSISTANT_SPEC_VERSION` の版までです。

## 使い方

### 準備（どちらの AI でも共通）

1. このリポジトリを手元に置く（`git clone`、または GitHub の「Code → Download ZIP」を展開）。できたフォルダを以下「**Maker のフォルダ**」と呼びます
2. **製品のコードのフォルダ**を Maker のフォルダの中に置く（`AGENTS.md` と同じ階層）

```
qa-assistant-maker/
├── AGENTS.md                 指示書（AI が読む）
├── validate.php              検証プログラム
├── examples/                 見本6本
├── qa-heatmap-analytics/     ← 2 で置く製品のコード（サイトと同じ版）
└── qa-assistant-{name}-{rand}/  ← AI がここに作る（{rand}＝ランダム6文字）
```

### AI に作らせる（使う AI に合わせて A か B）

**A. フォルダの中で動かせる AI（Claude Code など）**

1. Maker のフォルダを開いて AI を起動する（Claude Code なら、そのフォルダで `claude` を実行）。指示書 `AGENTS.md` が自動で読み込まれます（Codex・Cursor・GitHub Copilot のコーディングエージェント・Jules・Windsurf・Zed・Aider など。Claude Code は `CLAUDE.md` 経由で同じものを読みます。Gemini CLI は設定が要ります。対応しているツールの最新の一覧は [agents.md](https://agents.md/) を参照）。自動で読み込まれない AI では、最初に「`AGENTS.md` に従って作って」と伝えてください。
2. 「〜を分析するアシスタントを作りたい」等、ふつうの日本語で頼む。AI は構成を一度だけ確認してから生成に入ります。
3. AI が自分で検証コマンド（`php validate.php ./qa-heatmap-analytics ./qa-assistant-{name}-{rand}`）を回して **VALID** を報告します。示されなければ「検証は通った？」と聞いてください。

**B. フォルダを ZIP で渡す AI（ChatGPT など）**

1. 準備の 2 で製品のコードを置いた状態の Maker のフォルダを、**フォルダごと1つの ZIP** にする（展開後 20MB 前後・圧縮すると 7MB 程度・1,300 ファイルほど）。製品のコードが同じ ZIP に入っていないと検証が動きません。
2. 新しいチャットにその ZIP を添付し、次の文と一緒に「作ってほしいもの」を送る。フォルダを見られない AI は `AGENTS.md` を自動では読まないので、この文の1行目がその代わりです。

```
添付の ZIP は「QA Assistant Maker」のフォルダを丸ごと固めたものです。展開して、直下の AGENTS.md を AI 向けの指示書として読み、これに従ってください。製品のコードは同じ ZIP の中の qa-heatmap-analytics フォルダに入っています。見本は examples フォルダにあります。

作ってほしいもの＝（ここに頼みたい内容を書く）

検証コマンド（php validate.php ./qa-heatmap-analytics ./qa-assistant-作ったフォルダ名）はあなたの側で実行し、VALID になった出力をそのまま貼ってください。INVALID なら直して、VALID になるまで繰り返してください。指示書の決まりで作れない項目があれば、勝手に別のものに置き換えず、何が作れないかを先に報告してください。

できたら、アシスタントのフォルダ（manifest.json、lang/ja.json、lang/en.json、PHP、icon.png）を丸ごと1つの ZIP にして、ダウンロードできるようにしてください。
```

3. AI は ZIP の中の指示書と見本を読み、5ファイルを作って自分で検証を回し、VALID の出力とアシスタントの ZIP を返します。作れない項目があれば先に報告してくるので、別の内容に変えて続けてください。ZIP を展開すると `qa-assistant-{name}-{rand}/` ができます（2026-09 に ChatGPT 有料版で確認）。

### 仕上げ（どちらの AI でも共通）

1. **WordPress に入れる**＝`qa-assistant-{name}-{rand}/` を `wp-content/plugins/` に置いて有効化する（ZIP のまま「プラグインのアップロード」でも可）。「AI アシスタント」画面にカードとして現れます。
   - ZIP の形＝開くと名前のフォルダ（`qa-assistant-{name}-{rand}/`）が 1 つだけ。中身だけを固めない。
2. **実データで数字を見る**＝VALID は「壊れていない」であって「数字が正しい」ではありません。管理画面の数字と桁が合っているか、期間を広げて数字が減らないかを見てください。おかしければ AI に「この数字が管理画面と合わない。材料の選び方を実コードで確認して」と伝えます。

作ったアシスタントの中身は、製品の安全の確かめの対象外です。使うかどうかは各自の判断でお願いします。

人向けの詳しい説明（渡すもの・正本マップ・「VALID」の意味・動かないときの3チェック）は **[guide.html](./guide.html)** を参照してください。

## ファイル構成

```
qa-assistant-maker/
├── AGENTS.md              AI 向け指示書（間違えると壊れる規則＋どこを読むか、だけ）
├── CLAUDE.md              上の1行だけの読み込み用（Claude Code はこれを見る）
├── guide.html             人間向け使い方ページ
├── validate.php           検証ラッパー（製品のコードに入っている検証エンジンを呼ぶだけの glue＝構造・参照の整合・翻訳・パッケージ構成・ZIP を入れるときの確かめを全部呼ぶ）
├── assets/
│   └── default-icon.png   デフォルトアイコン
└── examples/              動く見本6本（qa-assistant-sample / qa-assistant-form-sample / qa-assistant-hitokoto / qa-assistant-lp-bounce / qa-assistant-monthly-compare / qa-assistant-report-sample）
```

- **仕様の説明書はこのリポジトリにありません。** schema・データ材料の一覧（semantics 宣言つき）・QAL 文法・動作コードは、すべて**製品のコードの中の実物**を読みます（`AGENTS.md` がパスを案内します）。

## 生成されるファイル

| ファイル | 内容 |
|---------|------|
| `manifest.json` | アシスタントの動作定義 |
| `lang/ja.json` | 日本語翻訳 |
| `lang/en.json` | 英語翻訳 |
| `qa-assistant-{name}-{rand}.php` | WordPress プラグインヘッダー（`Update URI` の行が要ります。下の「前に作ったアシスタントが入らないとき」） |
| `icon.png` | アイコン（無指定なら `assets/default-icon.png` をコピー） |

名前（フォルダ名＝PHP のファイル名＝manifest の `id`）の後ろの `{rand}` は、別の人の作品と名前がかぶらないためのランダムな6文字です（例 `qa-assistant-monthly-report-7k2m9x`）。最初に1回だけ決まり、作り直しても変わりません。

## 前に作ったアシスタントが入らないとき

新しい製品は、ZIP のアップロードのときにアシスタントの形を確かめます。形が合わないと、途中で止まって文が出ます（すでに入っている物は、そのまま動きます）。文は画面の言語と製品の版によって、英語か日本語で出ます。出た文の目印で、下の表から AI への頼み方を選んでください。

| 何が起きたか | 英語の文の目印 | 日本語の文の目印 | AI への頼み方 |
|---|---|---|---|
| PHP のヘッダーに Update URI の行が無い | `Update URI header` | 「Update URI の行が必要です」 | このアシスタントの PHP のヘッダーに、Update URI の行を足してください。値は https://example.com/（アシスタントのフォルダ名） にしてください。Version は manifest.json の version と同じ値にそろえてください。名前は変えないでください。 |
| PHP の Version と manifest.json の version が違う | `the same as the Version header` | 「Version と同じにしてください」 | PHP のヘッダーの Version と manifest.json の version を、同じ値にそろえてください。名前は変えないでください。 |
| 入れられないファイルがある | `a file that is not allowed` | 「入れられないファイルが含まれています」 | アシスタントのフォルダから、文に出たファイルを外してください。中に置くのは PHP・manifest.json・icon.png・lang/ja.json・lang/en.json だけにしてください。名前は変えないでください。 |
| フォルダ名か ZIP の形が違う | `folder name is not allowed`・`exactly one top folder` | 「フォルダー名が使えない形です」・「同じ名前のフォルダー 1 つ」 | アシスタントのフォルダを、フォルダごと 1 つの ZIP にしてください（開くと名前のフォルダが 1 つだけ出る形）。名前が qa-assistant- で始まり英小文字・数字・- だけで 64 字までになっていなければ、その形に直してください。（名前を変えると、別のアシスタントとして入ります） |

## 動作環境

- 生成したアシスタントの実行: QA Assistants / QA ZERO（WordPress プラグイン）。QAL でデータを取るアシスタントも両環境で動作（`wp_posts` マテリアルのみ QA Assistants 限定）。
- 検証ラッパー: PHP 7.4+（製品のコードに入っている検証エンジンを使用）

## ライセンス

**GPL-2.0-or-later**（全文は `LICENSE`）。この Maker で生成したアシスタントは、**各自の著作権表示のもとで同じライセンスで配布**できます。

Licensed under **GPL-2.0-or-later** (see `LICENSE`). Assistants generated with this tool may be distributed under the same license, under each author's own copyright notice.

## 由来・問い合わせ

本リポジトリは開発元の Schema・サンプルを反映した配布の器です。最新化は適時行われます。

- **開発元**＝ウェブジョブズ（QA Assistants / QA ZERO の開発元）
- **質問・不具合**＝このリポジトリの [Issues](https://github.com/quarka-org/qa-assistant-maker/issues) へどうぞ
