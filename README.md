# manda — M&A案件マッチングサイト

> 売り手企業の **M&A案件を掲載**し、買い手企業・投資家・仲介担当者が **検索 → 閲覧 → 問い合わせ → 資料請求 → 商談** まで行える、フルスタックの受託MVP。
> **Laravel REST API ＋ Nuxt 3 (SSR)** 構成。会員・管理・ロール権限・商談管理・操作ログ・自動テストまで実装済み。

![Laravel](https://img.shields.io/badge/Laravel-API-FF2D20?logo=laravel&logoColor=white)
![Nuxt 3](https://img.shields.io/badge/Nuxt_3-SSR-00DC82?logo=nuxtdotjs&logoColor=white)
![Vue 3](https://img.shields.io/badge/Vue_3-frontend-4FC08D?logo=vuedotjs&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-database-4479A1?logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Pest](https://img.shields.io/badge/Tested_with-Pest_3-8BC34A)
![License](https://img.shields.io/badge/License-MIT-green)

<!-- スクリーンショットを差し込むと訴求力が上がります（案件一覧 / 管理画面など） -->
<!-- ![案件一覧](docs/screenshots/projects.png) -->

---

## 主な機能

### 公開ページ（SEO配慮の SSR）
- 案件一覧・案件詳細
- **複合検索**：業種 / 地域 / 売上規模 / 譲渡希望価格
- 会員登録・ログイン（Laravel Sanctum トークン認証）
- 問い合わせ・資料請求（ゲストでも送信可）

### 会員マイページ
- お気に入り登録・トグル
- 問い合わせ履歴・資料請求履歴
- 通知一覧（問い合わせ・商談ステータスと連動）

### 管理画面
- 案件 CRUD・売り手企業管理
- 問い合わせ管理（ステータス更新・**CSV出力**）
- **商談ステータス管理**（担当者 / キーワード / 期間フィルタ・ページング）
- **資料アップロード**（multipart・最大20MB）／**資料請求の承認・却下フロー**
- ユーザー / ロール管理（後述のセーフガード付き）
- **操作ログ**の一覧・フィルタ・CSV出力

---

## 技術スタック

| 層 | 採用技術 |
|---|---|
| Backend | PHP / **Laravel** REST API・Sanctum 認証・Eloquent |
| Frontend | **Nuxt 3**（Vue 3・SSR）・TypeScript composables |
| Database | MySQL（検索カラムに index）／テストは SQLite in-memory |
| Infra | **Docker Compose**（MySQL / Laravel / Nginx / Nuxt） |
| Test | **Pest 3**（Feature 27ケース / 93 assertions） |

## アーキテクチャ

```mermaid
flowchart LR
    B["Browser"] -->|SSR| N["Nuxt 3 (SSR)<br/>useApi.ts"]
    N -->|REST / JSON| L["Laravel API<br/>Sanctum 認証・ロール Gate"]
    L --> R["FormRequest 検証<br/>API Resource 整形"]
    R --> DB[("MySQL")]
```

---

## 設計のこだわり（受託品質のポイント）

- **ロール / 権限**：`admin / sales_staff / broker / buyer / seller / member` を Laravel Gate（`can:staff`）で制御し、管理APIを保護
- **アカウント保全**：**最後の管理者は降格不可**・**自分自身を管理者から外せない**（締め出し防止、422で拒否）
- **監査ログ**：全操作を `activity_logs` に記録し、管理画面でフィルタ＋**BOM付きUTF-8のCSV**で書き出し（Excel互換）
- **通知連携**：問い合わせ作成・ステータス変更・商談更新を、関係する管理者／会員へ自動配信
- **個人情報保護**：問い合わせ等の個人情報は管理者以外に返さないアクセス制御
- **パフォーマンス**：N+1回避の Eager Loading、検索条件への index、`FormRequest`＋`API Resource` で入出力を分離
- **回帰テスト**：認証 / 検索 / 問い合わせ / 資料請求 / 商談 / 操作ログ / 権限を Pest でカバー（27ケース・93アサーション）

実装の詳細・フェーズ履歴は [docs/IMPLEMENTATION_JA.md](docs/IMPLEMENTATION_JA.md) を参照。

---

## セットアップ（Docker）

```bash
docker compose up -d mysql
docker compose run --rm backend composer install
docker compose run --rm backend cp .env.example .env
docker compose run --rm backend php artisan key:generate
docker compose run --rm backend php artisan migrate --seed
docker compose up -d
```

| 用途 | URL |
|---|---|
| フロント (Nuxt) | <http://localhost:3000> |
| API (Laravel) | <http://localhost:8000/api/projects> |
| 管理ログイン | <http://localhost:3000/login> |

デモ管理者アカウント（シーダー投入・サンプル用）：`admin@example.com` / `password`

## テスト

```bash
docker compose exec backend ./vendor/bin/pest
```

SQLite in-memory ＋ `RefreshDatabase` でテストごとに DB を再生成するため、ローカル MySQL のデータには影響しません。

---

## ディレクトリ構成

```text
backend/        Laravel API（Models / Controllers / Requests / Resources / Migrations / Seeders）
frontend/       Nuxt 3（pages / composables/useApi.ts）
docker/         Docker 設定（backend / frontend / nginx）
docs/           実装ドキュメント（IMPLEMENTATION_JA.md）
docker-compose.yml
```

---

## 位置づけ

受託開発のスキルを示す **ポートフォリオ用 MVP サンプル**です。
本番運用時は `.env` / `APP_KEY` / DB認証情報の差し替え、メール通知・S3ストレージ・CI（GitHub Actions で Pest 実行）などの拡張を想定しています。
