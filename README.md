# 手話単語学習アプリ（ポートフォリオ版）

手話単語をイラストの4択クイズで学べる Web アプリケーションです。
授業（Web アプリ開発実習）で作ったアプリをもとに、**セキュリティ更新・コードの点検・デザインの作り直し・手話イラストのオリジナル化**を行ったポートフォリオ版です。

- スマートフォンで使うことを想定した画面（PC では中央に表示）。ライト／ダークモードに対応
- 手話イラストはすべてオリジナル（[画像について](#画像について)）
- 収録語数：10語（作者が手話として確認した単語のみ）

## 主な機能

### 学習
- **4択クイズ**：イラストを見て、意味を4つの選択肢から選びます（1回10問。登録語が10語より少ないときはその数だけ）
  - 回答すると、正解（緑）と自分の答え（赤）をその場で表示
  - 2コマのイラスト（動きのはじめ①とおわり②）は、横長の枠で大きく表示
- **中断・再開**：「ホーム」ボタンで途中経過を保存し、ホームの「続きから（N / M問）」で再開できます
- **結果と復習**：正解率、まちがえた単語と「あなたの答え」を表示。「まちがえたN語を復習」でその単語だけをもう一度出題
- **ホーム**：習得済み・学習中・未学習の数（輪グラフ）、連続学習日数（日本時間で日付を区切る）、苦手な単語
- **進み具合・苦手な単語**：苦手な単語は「◯回まちがえ」とイラストで確認できます

### アカウント
- 新規登録・ログイン・ログアウト
- パスワード再設定（メールで再設定リンクを送信）・パスワード変更・退会（パスワードの再確認つき）
- 一般ユーザー／管理者の権限（管理者は新規登録画面からは作れません）

### 管理者
- 単語（イラスト・意味・出典・4つの選択肢と正解）の登録・編集・削除
- 管理画面のすべてのルートに、管理者だけが入れるミドルウェア（`EnsureUserIsAdmin`）を設定

## 技術構成

| 区分 | 使用技術（バージョン） |
|---|---|
| 言語・フレームワーク | PHP 8.4.28 / Laravel 13.46 |
| データベース | MySQL 8.4 LTS（8.4.13） |
| Web サーバー | nginx 1.30.9 + PHP-FPM |
| フロントエンド | Blade / Tailwind CSS 4.3（Vite 8 でビルド） |
| テスト | PHPUnit 12.5（Feature テスト 107件） |
| 開発環境 | Docker Compose（WSL2 + Docker Desktop） / phpMyAdmin 5.2.3（開発用） |
| 画像の仕上げ | Python 3 + Pillow（`tools/add_arrows.py`） |

## テーブル構成

| テーブル | 内容 |
|---|---|
| `users` | ユーザー（`role` で一般ユーザー／管理者を区別） |
| `signs` | 手話イラスト（画像のパス・出典） |
| `sign_words` | イラストに対応する単語（意味） |
| `quiz_options` | クイズの選択肢（4つ。`is_correct` で正解を示す） |
| `quiz_results` | 回答の記録（選んだ選択肢 `quiz_option_id` を含む） |
| `user_progress` | ユーザーごとの学習状況（習得済み／学習中） |
| `quiz_sessions` | 中断中のクイズ（出題順・何問目か・正解数） |
| `password_reset_tokens` | パスワード再設定用のトークン |

単語を削除すると、関連する単語・選択肢・回答の記録・学習状況もいっしょに削除されます（外部キーの `cascadeOnDelete`）。選択肢だけが削除されたときは、回答の記録の `quiz_option_id` が空になります（`nullOnDelete`）。

## 開発環境の構築

前提：Docker Desktop が起動していること（Windows の場合は WSL2 上での利用を推奨）。

```bash
# 1. リポジトリを取得
git clone https://github.com/ivyc259005kaku/shuwa-tango-portfolio.git
cd shuwa-tango-portfolio

# 2. 環境設定ファイルを作成し、次の項目に自分で決めた値を入れる
#    DB_PASSWORD、DB_ROOT_PASSWORD、ADMIN_EMAIL、ADMIN_PASSWORD（8文字以上）
cp .env.example .env

# 3. コンテナを作って起動
docker compose up -d --build

# 4. 依存パッケージのインストールとアプリケーションキーの生成
docker compose exec app composer install
docker compose exec app php artisan key:generate

# 5. テーブルの作成と、初期データ（手話イラスト10語・管理者）の登録
docker compose exec app php artisan migrate --seed

# 6. 画像を表示するためのリンクを作成
docker compose exec app php artisan storage:link

# 7. CSS・JavaScript のビルド（Node.js のコンテナを使う）
docker run --rm -u "$(id -u):$(id -g)" -e HOME=/tmp -v "$PWD":/app -w /app node:24-alpine \
  sh -c "npm ci && npm run build"
```

- 初期データは `database/seeders/` の Seeder が登録します。
  - `SignSeeder`：`database/seeders/data/signs.json` を読み、作者が確認済み（`"checked": true`）の単語だけを、画像・単語・選択肢とともに登録します。何度実行しても重複せず、内容が変わっていない単語の選択肢は作り直しません（過去の「あなたの答え」が消えないように）。
  - `AdminUserSeeder`：`.env` の `ADMIN_EMAIL`・`ADMIN_PASSWORD` から管理者を作ります（値が空・8文字未満のときは止まります）。
- テストの実行：`docker compose exec app php artisan test`（テストはメモリ上の SQLite を使うので、開発用のDBは変わりません）

### アクセス先

| 用途 | URL |
|---|---|
| アプリ | http://localhost:8000 |
| phpMyAdmin（開発用） | http://localhost:8080 |

- **phpMyAdmin は開発用です。** `.env` の `DB_ROOT_PASSWORD`（MySQL の root）で自動ログインする設定のため、公開する環境では使わないでください。phpMyAdmin と MySQL のポートは、自分の PC（127.0.0.1）からだけ接続できるようにしています。
- 管理者は `.env` の `ADMIN_EMAIL`・`ADMIN_PASSWORD` でログインします（ログインすると管理画面に移ります）。

### 開発環境でのメール送信

`.env` の `MAIL_MAILER=log` のため、パスワード再設定のメールは送信されず、`storage/logs/laravel.log` に出力されます。再設定リンクは次のコマンドで取り出せます。

```bash
docker compose exec app grep -o "http://localhost:8000/reset-password[^ \"]*" storage/logs/laravel.log | tail -n 1
```

### データのバックアップ

```bash
# パスワードはコンテナの中の環境変数から読む（コマンドに直接書かない）
docker compose exec db sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' > backup.sql
```

`backup.sql` には個人情報が含まれるため、GitHub にはアップロードしないでください（`.gitignore` で `*.sql` を除外しています）。

## 本番環境へのデプロイ（AWS Lightsail）

本番用には、開発用とは別に `Dockerfile.prod` と `docker-compose.prod.yml` を用意しています。

| | 開発用 | 本番用 |
|---|---|---|
| コード | フォルダをコンテナにつなぐ（保存するとすぐ反映） | イメージの中に入れる（作り直す＝デプロイ） |
| 外に出すポート | 8000（アプリ）、127.0.0.1 の 3306・8080 | **443（HTTPS）と 80（https:// への切り替えだけ）** |
| nginx の設定 | `docker/nginx/default.conf` | `docker/nginx/prod.conf.template`・`cloudflare-realip.conf` |
| phpMyAdmin | あり | **なし** |
| Composer | 開発用パッケージも入れる | `--no-dev`（テスト用などは入れない） |
| CSS・JavaScript | Node.js のコンテナで手動ビルド | イメージを作るときに自動でビルド（Node.js は本番のイメージに残らない） |
| PHP の設定 | 開発用 | `php.ini-production`、OPcache 有効 |

- コードは root の持ち物にして、アプリ（PHP-FPM の一般ユーザー）からは書き換えられないようにしています。書き込めるのは `storage` と `bootstrap/cache` だけです。
- コンテナを起動するたびに `php artisan optimize`（設定・ルート・画面のキャッシュ）を自動で実行します。
- サーバーは Ubuntu 24.04、Docker は公式リポジトリから入れたもの（`docker compose` が使えるもの）を前提にしています。メモリ 2GB のサーバーでは、ビルド中のメモリ不足を防ぐため swap（2GB）を作っています。
- ファイアウォールで開けるのは 22（SSH）・80（HTTP）・443（HTTPS）だけです。MySQL・phpMyAdmin のポートは外に出していません。

### HTTPS（Cloudflare）

公開アドレスは https://shuwa.larakaku-works.com です。ドメインは Cloudflare で管理し、プロキシ（オレンジの雲）を通しています。

```
利用者 ──HTTPS──▶ Cloudflare ──HTTPS（Origin CA 証明書）──▶ nginx ──▶ PHP-FPM（Laravel）
```

- **証明書**：Cloudflare の Origin CA 証明書（無料・有効期間15年）を使っています。Let's Encrypt と違って自動更新の仕組みがいらず、API トークンも不要です。Cloudflare を通したときだけ信頼される証明書なので、Cloudflare の SSL/TLS は **Full (strict)** にしています（Flexible にすると、http:// への切り替えがくり返されて開けなくなります）。
- **証明書の置き場所**：サーバーの `/etc/ssl/shuwa-origin/`（`origin.pem`・`origin.key`）。root だけが読めるようにし、nginx のコンテナに読み取り専用でつないでいます。GitHub にもイメージにも入れません（`.gitignore`・`.dockerignore` で `*.pem`・`*.key` を除外）。
- **証明書の期限**：作成から15年。期限が近づいたら、Cloudflare で作り直して同じ場所に置き、`sudo docker compose -f docker-compose.prod.yml restart web` で読み込み直します。
- **http:// で開いたとき**：nginx が https:// に 301 で切り替えます（Cloudflare の「常に HTTPS を使用」でも切り替えています）。
- **決めたドメイン以外は応答しない**：IP アドレスで直接開いたときなどは、nginx が何も返さずに接続を切ります。HTTPS では証明書も見せません。
- **Laravel が HTTPS を正しく判断する**：TLS は nginx で終わり、nginx が PHP に `HTTPS=on` を渡すので、Laravel は TrustProxies を使わなくても HTTPS と判断できます。
- **利用者の本当の IP**：Cloudflare を通すと接続元が Cloudflare のサーバーになり、ログインの回数制限（メールアドレスと IP で数える）で関係のない人どうしが同じ IP として扱われてしまいます。そこで nginx の `real_ip` で、**接続元が Cloudflare の IP 範囲のときだけ** `CF-Connecting-IP` を本当の IP として使います。Laravel で「すべてのプロキシを信用する」（`trustProxies(at: '*')`）にすると、ヘッダーを偽って IP をごまかせるので、そうしていません。
- **Cookie**：`SESSION_SECURE_COOKIE=true` で HTTPS のときだけ送り、名前は `SESSION_COOKIE=shuwa_session` にしています。

```bash
# 1. リポジトリを取得
git clone https://github.com/ivyc259005kaku/shuwa-tango-portfolio.git
cd shuwa-tango-portfolio

# 2. 本番用の .env を作る（他の人に読まれないようにする）
#    APP_ENV=production、APP_DEBUG=false、APP_URL=https://shuwa.larakaku-works.com、
#    SESSION_SECURE_COOKIE=true、DB のパスワード（ランダムな値）、ADMIN_EMAIL・ADMIN_PASSWORD を設定する
cp .env.example .env
chmod 600 .env

# 3. Cloudflare の Origin CA 証明書と秘密鍵を置く（中身は Cloudflare の画面からコピーして貼り付ける）
sudo mkdir -p /etc/ssl/shuwa-origin
sudo nano /etc/ssl/shuwa-origin/origin.pem
sudo nano /etc/ssl/shuwa-origin/origin.key
sudo chmod 700 /etc/ssl/shuwa-origin
sudo chmod 600 /etc/ssl/shuwa-origin/origin.pem /etc/ssl/shuwa-origin/origin.key

# 4. イメージを作って起動
sudo docker compose -f docker-compose.prod.yml up -d --build

# 5. アプリケーションキーを作り、.env の APP_KEY に書く
sudo docker compose -f docker-compose.prod.yml exec app php artisan key:generate --show

# 6. .env を変えたら app を作り直して反映する（キャッシュも作り直される）
sudo docker compose -f docker-compose.prod.yml up -d --force-recreate app

# 7. テーブルの作成と初期データの登録（本番では --force が必要）
sudo docker compose -f docker-compose.prod.yml exec app php artisan migrate --seed --force

# 8. 管理者ができたら、.env の ADMIN_PASSWORD を空に戻す（パスワードをファイルに残さない）
```

コードを更新したときは、`git pull` のあとに `sudo docker compose -f docker-compose.prod.yml up -d --build` でイメージを作り直します。テーブルの変更があれば `php artisan migrate --force` も実行します。

`ADMIN_PASSWORD` を空にしたあとは、`db:seed`（全部）は管理者を作るところでエラーになります。単語を追加するときは `php artisan db:seed --class=SignSeeder --force` を使います。

## セキュリティ対応

授業版からの主な更新内容です。

### PHP・MySQL・依存パッケージの更新
- **PHP**：8.4.28 に更新しました。2026年10月に公表された PHP 本体の重大な脆弱性（CVE-2026-109618 / CVE-2026-109619、CVSS 9.2、認証なしでのリモートコード実行）は 8.4.27 で修正されています。`Dockerfile` でパッチ版まで固定し、`docker compose build --pull --no-cache` で作り直しています。
- **MySQL**：8.0 は 2026年4月（8.0.46）でサポートが終了したため、**8.4 LTS** に移行しました。データは移行せず、Seeder で作り直しています。
- **nginx・phpMyAdmin**：`latest` をやめ、バージョンを固定しました（nginx 1.30.9、phpMyAdmin 5.2.3）。
- **Laravel・依存パッケージ**：`composer update` で更新しました。
- **脆弱性の確認結果**
  - `composer audit`：No security vulnerability advisories found（0件）
  - `npm audit`：found 0 vulnerabilities（0件）
- Tailwind CSS を外部 CDN の読み込みから、Vite でのビルドに変更しました（外部のスクリプトを実行しない）。

### コードの点検で直したこと
- **ログインの総当たり対策**：同じメールアドレスと IP で5回失敗すると60秒ロック。新規登録・パスワード再設定の送信にも回数制限（1分に6回）
- **パスワード再設定**：メールアドレスが登録されているかどうかが、画面の文言からわからないようにした
- **権限の昇格を防ぐ**：`User` の `$fillable` から `role` を外し、新規登録では常に一般ユーザーとして作成
- **画像アップロードの検証**：拡張子（png / jpg / webp）・MIME タイプ・5MB まで・4000px までを確認。nginx と PHP の上限もそろえた
- **パスワード変更時**：ほかの端末のログイン状態を無効にする（`authenticateSessions`）
- **単語の登録・更新**：トランザクションでまとめ、画像ファイルは DB の更新が成功してから削除する。選択肢4つ（重複なし）と正解を必須に
- **クイズの不正な操作**：回答の再送信（再読み込み・戻る）で採点が二重にならないようにした。答えずに次の問題へ進めないようにした。復習する単語の ID は利用者から受け取らず、サーバー側（セッション）に保存した値だけを使う
- **管理者が単語を削除したとき**：その単語を含む中断中のクイズを再開してもエラーにならないようにした
- **nginx・PHP**：バージョンを応答に出さない（`server_tokens off`、`expose_php = Off`）、エラー内容を画面に出さない、セキュリティ用のヘッダー（`X-Content-Type-Options`・`X-Frame-Options`・`Referrer-Policy`）を追加
- **XSS・CSRF**：Blade の `{!! !!}`（エスケープしない出力）は使っていません。すべてのフォーム（ログアウトを含む）に `@csrf` があります
- **秘密の値**：パスワード・API キーはコードに書かず `.env` で管理。`docker-compose.yml` も `.env` から読み込みます

### 公開する環境での注意（`.env.example` にも記載）
- `APP_ENV=production`、`APP_DEBUG=false` にする（`true` のままだと、エラー画面に設定値や SQL などの内部情報が表示される）
- HTTPS で公開するときは `SESSION_SECURE_COOKIE=true` にする
- 管理者を作ったあとは `ADMIN_PASSWORD` を空に戻す

### 本番公開での対応
- **HTTPS 化**：Cloudflare（Full (strict)）と Origin CA 証明書で、利用者からサーバーまでのすべての区間を暗号化。http:// は https:// に切り替え（詳しくは「HTTPS（Cloudflare）」）
- **IP アドレスでの直接アクセスを拒否**：決めたドメイン以外では応答せず、証明書も見せない
- **ログインの回数制限が正しく働くように**：Cloudflare の IP 範囲から来たときだけ本当の IP を使う（IP をいつわられない）
- **秘密の値を残さない**：証明書の秘密鍵はサーバーの root だけが読める場所に置き、管理者のパスワードは作成後に `.env` から消している

## 画像について

> 手話イラストはすべてオリジナルです。Geminiで生成し、作者（全国手話検定4級）が手話として正しいかを確認したうえで、矢印などをプログラム（tools/add_arrows.py）で描き足しています。

- 授業版では本からコピーしたイラストを使っていましたが、著作権に配慮し、すべて差し替えました。本の画像は AI への入力や画像の加工にも使っていません。
- 人物・服装・構図をそろえるため、同じ基本キャラクターの画像を毎回 Gemini に渡して生成しています。
- 矢印（動きの向き）は、AI に描かせると手の形がくずれるため、プログラムで描き足しています。
  - 1回の動き＝矢印1本、くり返す動き＝同じ向きの矢印を平行に2本
  - 色はピンク（#E8467C）に白いふち。顔や襟にかからない位置に描く
  - 動きの「はじめ」と「おわり」を見せたい単語は、2枚の画像を左右に並べて①②の番号を付ける
  - 07「茶」の矢印は作者が Canva で手作業で追加しました。`signs.json` で `"manual": true` とし、`tools/add_arrows.py` を実行し直しても上書きしないようにしています
- 画像は `database/seeders/data/images/` に、単語ごとの設定（切り取り範囲・矢印の座標・選択肢）は `database/seeders/data/signs.json` にあります。Gemini の生成した元画像は GitHub には入れていません。

## 制作で工夫した点

- **Seeder によるデータ投入の自動化**：`signs.json` と仕上げた画像から、単語・選択肢・画像のコピーまでを1つのコマンドで登録できるようにしました。何度実行しても重複せず、確認済みの単語だけを登録します。登録済みの単語を別の単語に入れかえようとしたときは、古い単語の回答の記録が新しい単語の記録に見えてしまわないよう、DB を変える前に止まります。
- **AI の苦手な部分をプログラムで補う**：画像の生成は Gemini、矢印・2コマの並べ方・番号は `tools/add_arrows.py` と、役割を分けました。矢印の位置は、目盛りを付けた下見用の画像（`--grid`）で座標を決めています。
- **著作権への配慮**：本からコピーした画像をすべてオリジナルに差し替え、手話としての正しさは作者が確認しています。
- **使いやすさ・アクセシビリティ**：文字と背景のコントラスト比を 4.5:1 以上（ライト・ダークとも）にそろえました。キーボード操作時の枠の表示、ボタンの押せる範囲（44px 以上）、画像の代替テキスト（クイズでは答えがわからない書き方）、アニメーションを減らす設定への対応などを行っています。
- **テスト**：機能ごとに Feature テストを書き、修正のたびに全件（107件）を確認しています。
- **画像の更新がすぐに反映される工夫**：画像の URL に更新日時を付け、ブラウザが古い画像を使い続けないようにしました。

## 今後の課題

- 単語の追加（イラストの作成と、手話としての確認を続ける）
- 動画への対応（手の動きをより正確に伝える）
- メール送信の設定（パスワード再設定のメールを本番で送れるようにする）
- HSTS（ブラウザに HTTPS だけで開くよう覚えさせる設定）の導入（HTTPS が安定してから）
- 証明書の期限（作成から15年）の管理

※ 外部への公開は完了しました（AWS Lightsail・Cloudflare・HTTPS。https://shuwa.larakaku-works.com）。

## ライセンス

プログラムのコードは MIT ライセンスです。手話イラスト（database/seeders/data/images/ の画像）は作者のオリジナルで、MIT ライセンスの対象外です。無断での転載・再利用はご遠慮ください。
