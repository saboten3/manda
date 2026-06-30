あなたはLaravel / Nuxt.jsに詳しいシニアWebエンジニアです。

以下の前提で、M&A情報サイト構築案件の初期実装を進めてください。

# 前提

システム種別：
M&A情報サイト / M&A案件マッチングサイト

技術構成：

- バックエンド：PHP / Laravel
- フロントエンド：Nuxt.js
- DB：MySQL
- OS：Linux
- API構成：Laravel REST API + Nuxt.js フロントエンド
- 認証：Laravel Sanctumを想定
- 公開ページ：SEOを考慮してSSRを想定
- 管理画面・マイページ：SPA寄りでも可

# システム目的

売却希望企業のM&A案件情報を掲載し、買収希望企業・投資家・仲介担当者が案件を検索、閲覧、問い合わせ、資料請求できるシステムを作る。

# 主な利用者

- 一般ユーザー
- 会員ユーザー
- 買い手企業
- 売り手企業
- 管理者
- 営業担当者
- 仲介担当者

# 実装したい主な機能

## フロント側

- 会員登録
- ログイン
- ログアウト
- 案件一覧
- 案件詳細
- 業種検索
- 地域検索
- 売上規模検索
- 譲渡希望価格検索
- お気に入り登録
- 問い合わせ
- 資料請求
- マイページ
- 通知確認

## 管理画面側

- ユーザー管理
- 企業情報管理
- 案件管理
- 問い合わせ管理
- 資料請求管理
- 商談ステータス管理
- お知らせ管理
- 権限管理
- CSV出力
- 操作ログ管理

# 想定DBテーブル

以下のテーブル設計をベースに、Laravel Migration / Model / Seeder / Factory / Controller / Request / Resource を作成してください。

- users
- companies
- ma_projects
- industries
- areas
- favorites
- inquiries
- documents
- negotiations
- notifications
- roles
- permissions
- activity_logs

# ma_projects テーブルの想定カラム

- id
- company_id
- title
- description
- industry_id
- area_id
- sales_amount
- profit_amount
- asking_price
- employee_count
- transfer_reason
- is_public
- status
- created_at
- updated_at

# inquiries テーブルの想定カラム

- id
- user_id
- project_id
- name
- email
- phone
- message
- status
- created_at
- updated_at

# negotiations テーブルの想定カラム

- id
- project_id
- buyer_user_id
- seller_company_id
- staff_user_id
- status
- last_contacted_at
- created_at
- updated_at

# 実装方針

1. まずDB設計を整理してください。
2. Laravel側のMigrationを作成してください。
3. 各Modelのリレーションを定義してください。
4. Seederで動作確認用のダミーデータを作成してください。
5. REST APIのControllerを作成してください。
6. FormRequestでバリデーションを定義してください。
7. API Resourceでレスポンス形式を整理してください。
8. Nuxt.js側で以下の画面を作成してください。
   - 案件一覧ページ
   - 案件詳細ページ
   - 検索フォーム
   - 問い合わせフォーム
   - ログインページ
   - マイページ
9. 画面はまず最低限のUIでよいです。
10. デザインよりも、データ構造・API連携・CRUD動作を優先してください。

# API設計

以下のAPIを想定してください。

## 公開API

GET /api/projects
GET /api/projects/{id}
GET /api/industries
GET /api/areas
POST /api/inquiries

## 認証API

POST /api/register
POST /api/login
POST /api/logout
GET /api/user

## 会員API

GET /api/favorites
POST /api/favorites
DELETE /api/favorites/{id}
GET /api/mypage
GET /api/notifications

## 管理API

GET /api/admin/projects
POST /api/admin/projects
GET /api/admin/projects/{id}
PUT /api/admin/projects/{id}
DELETE /api/admin/projects/{id}

GET /api/admin/users
GET /api/admin/inquiries
GET /api/admin/negotiations

# 注意点

- SQLインジェクション対策としてEloquent / Query Builderを使うこと
- XSS対策として出力値の扱いに注意すること
- CSRF / CORS / Cookie設定に注意すること
- 認証が必要なAPIにはSanctum middlewareを適用すること
- 管理系APIには管理者権限チェックを入れること
- 個人情報・企業情報を扱うため、アクセス制御を必ず考慮すること
- N+1問題を避けるため、必要に応じてwith()でEager Loadingすること
- 検索条件にはindexを考慮すること

# 出力してほしいもの

以下の順番で実装・説明してください。

1. ディレクトリ構成案
2. DB設計
3. Migrationコード
4. Modelコード
5. Seeder / Factoryコード
6. API Routes
7. Controllerコード
8. FormRequestコード
9. API Resourceコード
10. Nuxt.js側の画面構成
11. Nuxt.jsのAPI通信処理
12. 今後追加すべき機能
13. セキュリティ上の注意点
14. 動作確認手順

# 重要

一度に全てを雑に作らず、まずは以下のMVPから作成してください。

MVP範囲：

- 案件一覧
- 案件詳細
- 案件検索
- 問い合わせ送信
- 管理者による案件CRUD
- ダミーデータ投入

このMVPが動作する状態を優先してください。
