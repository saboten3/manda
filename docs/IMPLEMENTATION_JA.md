# M&A情報サイト MVP 初期実装

## 1. ディレクトリ構成案

```text
backend/                  Laravel API
  app/Models              Eloquent Model
  app/Http/Controllers    公開API・認証API・管理API
  app/Http/Requests       バリデーション
  app/Http/Resources      APIレスポンス整形
  app/Support             ActivityLogger / NotificationDispatcher
  database/migrations     DB定義
  database/factories      ダミーデータFactory
  database/seeders        初期データSeeder
  routes/api.php          API Route
frontend/                 Nuxt.js
  composables/useApi.ts   API通信共通処理
  pages/projects          案件一覧・詳細
  pages/admin/projects    管理者案件CRUD
  pages/admin/inquiries   管理者問い合わせ管理・CSV出力
  pages/admin/negotiations 商談ステータス管理
  pages/admin/users       管理者ユーザー一覧
docker/                   Docker設定
docker-compose.yml        MySQL / Laravel / Nginx / Nuxt
```

## 2. DB設計

MVPおよびPhase2で以下のテーブルを実装しています。

- `users`: 認証ユーザー。`is_admin` で管理者判定
- `companies`: 売り手企業
- `industries`: 業種マスタ
- `areas`: 地域マスタ
- `ma_projects`: M&A案件
- `inquiries`: 問い合わせ
- `favorites`: お気に入り
- `activity_logs`: 操作ログ
- `negotiations`: 商談（project, buyer_user, seller_company, staff_user, status, last_contacted_at）
- `user_notifications`: 通知（type, title, body, related_type, related_id, read_at）

`ma_projects` は `industry_id`、`area_id`、`sales_amount`、`asking_price`、`is_public`、`status` に検索向けIndexを付けています。`negotiations` は `(project_id, status)` と `status` 単独にIndexを付けています。

## 3. Migrationコード

`backend/database/migrations` 配下:

- `create_users_table`
- `add_is_admin_to_users_table`
- `create_manda_mvp_tables` （industries / areas / companies / ma_projects / inquiries / favorites）
- `create_personal_access_tokens_table`
- `create_cache_table`
- `create_jobs_table`
- `create_activity_logs_table`
- `create_negotiations_table` *(Phase 2)*
- `create_user_notifications_table` *(Phase 2)*

## 4. Modelコード

`backend/app/Models` に以下を追加しています。

- `User`、`Company`、`Industry`、`Area`、`MaProject`、`Inquiry`、`Favorite`、`ActivityLog`
- *(Phase 2)* `Negotiation`、`UserNotification`

`MaProject` は `company`、`industry`、`area`、`inquiries`、`favorites`、`negotiations` と関連します。

## 5. Seeder / Factoryコード

`MandaMvpSeeder` で投入するデータ:

- 管理者ユーザー: `admin@example.com / password`
- 業種マスタ・地域マスタ
- ダミー案件12件
- ダミー商談4件 *(Phase 2)*

## 6. API Routes

`backend/routes/api.php` に以下を定義済みです。

### 公開・認証

- `POST /api/register`
- `POST /api/login`
- `POST /api/logout`
- `GET /api/user`
- `GET /api/projects`
- `GET /api/projects/{project}`
- `GET /api/industries`
- `GET /api/areas`
- `POST /api/inquiries`

### 会員（要 `auth:sanctum`）

- `GET /api/favorites`、`POST /api/favorites`、`DELETE /api/favorites/{favorite}`
- *(Phase 2)* `GET /api/favorites/project/{project}`、`DELETE /api/favorites/project/{project}`
- `GET /api/mypage`、`GET /api/mypage/inquiries`
- *(Phase 2)* `GET /api/notifications`、`PATCH /api/notifications/{notification}/read`、`PATCH /api/notifications/read-all`

### 管理（要 `auth:sanctum + can:staff`）

- `GET/POST/PUT/DELETE /api/admin/projects`
- `GET/POST/PUT/DELETE /api/admin/companies`
- `GET /api/admin/inquiries`、`GET /api/admin/inquiries/{inquiry}`、`PATCH /api/admin/inquiries/{inquiry}/status`
- *(Phase 2)* `GET /api/admin/inquiries/export` (CSVストリームダウンロード)
- *(Phase 2)* `GET/POST/PUT/DELETE /api/admin/negotiations`
- *(Phase 2)* `GET /api/admin/users`、`GET /api/admin/users/{user}`

## 7. Controllerコード

公開側:

- `ProjectController`、`MasterDataController`、`InquiryController`、`AuthController`、`FavoriteController`、`MyPageController`
- *(Phase 2)* `NotificationController`

管理側 (`App\Http\Controllers\Admin`):

- `ProjectController`、`CompanyController`、`InquiryController`
- *(Phase 2)* `NegotiationController`、`UserController`
- *(Phase 2)* `InquiryController::export` でCSVストリーム配信

## 8. FormRequestコード

- `ProjectIndexRequest`、`StoreInquiryRequest`、`UpdateInquiryStatusRequest`、`UpsertProjectRequest`、`UpsertCompanyRequest`
- *(Phase 2)* `UpsertNegotiationRequest`

## 9. API Resourceコード

- `ProjectResource`、`IndustryResource`、`AreaResource`、`InquiryResource`、`CompanyResource`
- *(Phase 2)* `NegotiationResource`、`UserNotificationResource`、`UserResource`

## 10. Nuxt.js側の画面構成

- `/projects`: 案件一覧・検索フォーム
- `/projects/[id]`: 案件詳細・問い合わせフォーム・お気に入りトグル *(Phase 2でトグル化)*
- `/login`: 管理API用トークン取得
- `/mypage`: お気に入り・問い合わせ履歴・通知 *(Phase 2で通知一覧追加)*
- `/admin/projects`: 管理者向け案件CRUD
- `/admin/inquiries`: 管理者向け問い合わせ一覧 + *(Phase 2)* CSVダウンロード
- *(Phase 2)* `/admin/negotiations`: 商談ステータス管理
- *(Phase 2)* `/admin/users`: ユーザー一覧

## 11. Nuxt.jsのAPI通信処理

`frontend/composables/useApi.ts` に `$fetch` ベースの共通処理を追加しています。CSVダウンロードのみ `fetch` 直接利用（バイナリ取得のため）。

API URLは `NUXT_PUBLIC_API_BASE` で変更できます。Dockerでは `http://localhost:8000/api` を使います。

## 12. 通知 / 商談の連携 *(Phase 2)*

`App\Support\NotificationDispatcher` 経由で以下を自動配信します。

- 問い合わせ作成時: 管理者全員に通知
- 問い合わせステータス変更時: 問い合わせをした会員ユーザーに通知
- 商談ステータス変更時: バイヤーユーザーに通知

操作ログは引き続き `App\Support\ActivityLogger` 経由で `activity_logs` テーブルに記録されます。

## 13. Phase 3 追加機能 *(2026-05-22)*

### ロール / 権限

- `roles` テーブル（slug: admin / sales_staff / broker / buyer / seller / member）
- `users.role_id` でひも付け（admin は既存 `is_admin` も自動セット）
- `User::isStaff()` で admin / sales_staff / broker を判定
- `Gate::define('staff', ...)` を追加し、管理 API は `can:staff` 経由

### 資料アップロード

- `project_documents` テーブル（visibility: `public` / `restricted`）
- `POST /api/admin/projects/{project}/documents` で multipart アップロード（最大 20MB、pdf/doc/xls/ppt/zip/png/jpg）
- ストレージは `storage/app/documents/project-{id}/...` に保存（Local disk）
- `GET /api/projects/{project}/documents` で公開資料 + 承認済み制限資料を返す
- `GET /api/documents/{document}/download` で会員 / staff にダウンロード提供

### 資料請求

- `document_requests` テーブル（status: pending / approved / rejected）
- `POST /api/document-requests` で送信（ゲストでも可）
- `PATCH /api/admin/document-requests/{documentRequest}/status` で承認 / 却下
- 承認時に `document_requests.approved_at`、`approved_by_user_id` を記録
- `NotificationDispatcher::documentRequestCreated` / `::documentRequestStatusChanged` で通知発火

### Frontend

- `/projects/[id]` に資料一覧と資料請求フォームを追加
- `/admin/documents` 案件別の資料アップロード / ダウンロード / 削除
- `/admin/document-requests` 承認 / 却下管理

## 14. Phase 4 追加機能 *(2026-05-22)*

### 操作ログ管理画面

- `GET /api/admin/activity-logs` で `action / user_id / subject_type / from / to` フィルタ + ページング
- `GET /api/admin/activity-logs/export` で CSV ストリームダウンロード（BOM 付き UTF-8）
- `meta_extra.distinct_actions` でアクション一覧を返し、UI のフィルタ select に流用
- `/admin/activity-logs` フロントで一覧 / フィルタ / CSV ダウンロード
- 既存の `ActivityLogger::log()` 経由で蓄積されたログ（project.*、inquiry.*、document.*、negotiation.* など）を可視化

### マイページ拡張

- `GET /api/mypage` に `document_requests` セクション追加（最新10件）
- `mypage` UI に「資料請求履歴」セクションを追加、ステータスバッジ + 管理者メモ + 承認時に案件詳細リンク
- `user.role` を返してプロフィール欄にロールバッジ表示

## 15. 商談一覧フィルタ拡張 *(2026-05-22)*

### 商談検索

- `GET /api/admin/negotiations` に下記フィルタを追加
  - `status`（既存）
  - `staff_user_id`（担当スタッフ）
  - `project_id`
  - `keyword`（案件タイトル / 売り手企業名 / メモを部分一致）
  - `date_field`（`last_contacted_at` / `updated_at` / `created_at`、未指定や不正値は `last_contacted_at` にフォールバック）
  - `from` / `to`（指定 `date_field` の日付範囲）
- `meta_extra.date_field` に解決された date_field を返す（UI 表示用）
- `withQueryString()` でページング時にフィルタを引き継ぐ

### スタッフ select 候補

- `GET /api/admin/users/staff` で `is_admin = true` または role が `admin / sales_staff / broker` のユーザーだけを返す
- フロントの担当 select / 編集フォームの担当割当に使用

### 商談フィルタ Frontend

- `/admin/negotiations` にフィルタフォーム（ステータス / 担当 / キーワード / 期間 / 期間対象列）を追加
- 商談編集フォームの「担当スタッフ UserID」を staff select に置き換え
- ページネーション（前へ / 次へ）と件数表示を追加

## 16. ユーザー編集 UI *(2026-05-22)*

### 編集 API

- `PATCH /api/admin/users/{user}` で `name / email / role_id / is_admin` を部分更新
- `GET /api/admin/roles` でロール一覧（id / slug / name）
- メールの一意制約は自分自身を除外（`unique:users,email,{id}`）

### Safeguard

- **自分自身の `is_admin` を `false` に変更不可**（締め出し防止、422 で `ValidationException`）
- **最後の管理者の権限解除を不可**（自分以外の admin が居なければ 422）
- 更新は `ActivityLogger::log('user.updated', ...)` で `previous` / `changes` を記録

### ユーザー編集 Frontend

- `/admin/users` を「左: 編集パネル / 右: 一覧テーブル」レイアウトに刷新
- 一覧の `編集` ボタンで対象行をハイライトし、左パネルで氏名 / メール / ロール select / 管理者チェックボックスを編集
- バリデーションエラーはフィールドごとに赤字表示
- 編集パネル未表示時は使い方の placeholder を表示

## 17. Pest によるリグレッションテスト *(2026-05-22)*

### セットアップ

- `composer require --dev pestphp/pest pestphp/pest-plugin-laravel mockery/mockery`
- `composer config --no-plugins allow-plugins.pestphp/pest-plugin true`
- `./vendor/bin/pest --init` でひな形生成、`phpunit.xml` の DB を SQLite in-memory に切替
- `tests/Pest.php` に `RefreshDatabase` + ヘルパ (`seedReferenceData`, `makeAdmin`, `makeMember`) を集約

### Feature テスト一覧 (27 ケース / 93 assertions)

| ファイル | カバー範囲 |
|---|---|
| `AuthTest.php` | register / login(成功・失敗) / logout / `/api/user` |
| `ProjectTest.php` | 公開フィルタ / keyword / 非公開 404 |
| `InquiryAndFavoriteTest.php` | 問い合わせ作成 + 管理者通知 / お気に入りトグル / 通知既読 |
| `DocumentTest.php` | upload / 公開・制限分離 / 資料請求→承認→DL の E2E / staff bypass |
| `NegotiationTest.php` | staff・keyword・date フィルタ / status 変更通知 / 非 staff 403 |
| `ActivityLogAndCsvTest.php` | activity-logs フィルタ / CSV (BOM 検査) |
| `UserUpdateTest.php` | role 昇格 / 自己降格 422 / 最後の admin / 非 admin 403 / 自分の email unique 除外 |

### 実行コマンド

```bash
docker compose exec backend ./vendor/bin/pest
```

## 18. 今後追加すべき機能

- メール通知（NotificationDispatcherから`Mail`連携）
- ストレージドライバを S3 に切り替え
- 細かい permission（roles → permissions の多段管理）
- 操作ログの保存ポリシー（一定期間で archive / delete）
- ユーザー新規作成（管理側）・パスワードリセット
- CI で Pest を回す GitHub Actions ワークフロー

## 14. セキュリティ上の注意点

- DB操作はEloquent / Query Builderを使い、SQL文字列連結を避ける
- 管理APIは `auth:sanctum` と `is_admin` チェックを通す
- Nuxt側ではHTMLを直接描画しない
- 個人情報を含む問い合わせは管理者以外に返さない
- CSV出力時はBOM付きUTF-8でExcel互換を確保
- CORS、Cookie、Sanctum Stateful Domainを本番ドメインに合わせて調整する
- 本番では `.env`、APP_KEY、DBパスワード、トークンを必ず差し替える

## 15. Dockerでの動作確認手順

```bash
docker compose up -d mysql
docker compose run --rm backend composer install
docker compose run --rm backend cp .env.example .env
docker compose run --rm backend php artisan key:generate
docker compose run --rm backend php artisan migrate --seed
docker compose up
```

Windows/WSL環境で `vendor` の削除権限エラーが出やすいため、`backend/vendor` はDocker named volumeにしています。

確認URL:

- Nuxt: `http://localhost:3000`
- Laravel API: `http://localhost:8000/api/projects`

Phase 2の動作確認手順:

1. `http://localhost:3000/login` で `admin@example.com / password` でログイン
2. `http://localhost:3000/admin/users` でユーザー一覧を確認
3. `http://localhost:3000/admin/negotiations` で商談ステータスを更新
4. `http://localhost:3000/admin/inquiries` で `CSVダウンロード` をクリックして `inquiries_*.csv` が落ちることを確認
5. 案件詳細から問い合わせを送信 → 管理者でログインしたまま `/mypage` で通知を確認

## 検証済み内容（MVP）

- `docker compose build backend frontend`
- `docker compose run --rm backend composer install`
- `docker compose run --rm backend php artisan migrate --seed`
- `GET http://localhost:8000/api/projects`
- `POST http://localhost:8000/api/inquiries`
- `POST http://localhost:8000/api/login`
- `GET http://localhost:8000/api/admin/inquiries`
- `GET http://localhost:3000/projects`
