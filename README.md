<div align="center">

# kost-management-system

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=flat-square&logo=php&logoColor=white)
![Go](https://img.shields.io/badge/Go-1.27.5-00ADD8?style=flat-square&logo=go&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.x-4479A1?style=flat-square&logo=mysql&logoColor=white)
![PowerShell](https://img.shields.io/badge/PowerShell-Windows-5391FE?style=flat-square&logo=powershell&logoColor=white)

</div>

Monorepo boarding house (Kost) management system built with **Laravel 13** and **Golang 1.27.5** for RBAC operations, payment verification, idempotent billing, automated reminders with retry backoff, and financial CSV reporting.

## Key Features

- **Role-Based Access Control (RBAC)**: Protected web workflows for `owner`, `staff`, and `tenant` (`/dashboard`, `/rooms`, `/tenancies`, `/tenant/invoices`).
- **Payment Verification & Expenses**: Tenant proof submission, owner/staff approval (`approved` status & `amount_paid` tracking), expense recording, and net profit calculation.
- **Idempotent Billing & Overdue Worker (Go)**: Generates monthly invoices via `INSERT IGNORE` and marks past-due `unpaid` invoices as `overdue`.
- **Notification Queue & Exponential Backoff**: Enqueues `H-3`, `H-0`, and `OVERDUE` jobs into `notification_logs`, supporting dry-run mode and retries up to 3 attempts (`2^attempts` minutes backoff).
- **Signed Internal Webhook (HMAC-SHA256)**: Go worker signs requests with `X-Kost-Timestamp` and `X-Kost-Signature`; Laravel verifies them with `hash_equals()` and a 300-second replay window at `/internal/notifications/webhook`.
- **Owner Financial CSV Export**: Streams UTF-8 BOM CSV reports (`GET /reports/export.csv`) covering approved income, expenses, and net profit.

## Tech Stack

- **Web App**: Laravel 13, PHP, Eloquent ORM, Blade
- **Background Worker**: Go 1.27.5, `database/sql`, `[github.com/go-sql-driver/mysql](https://github.com/go-sql-driver/mysql)`, `crypto/hmac`
- **Database**: MySQL (`users`, `rooms`, `tenancies`, `invoices`, `payments`, `expenses`, `notification_logs`)
- **Tooling**: VS Code, Windows PowerShell, Git

## Folder Structure

```text
kost-management-system/
├── apps/
│   └── laravel-app/
│       ├── app/Http/Controllers/   # DashboardController (incl. exportCsv), PaymentController, etc.
│       ├── database/migrations/    # Schema & notification_logs migration
│       ├── routes/web.php          # RBAC routes, /reports/export.csv, /internal/notifications/webhook
│       └── .env.example            # Includes INTERNAL_WEBHOOK_SECRET
├── services/
│   └── go-worker/
│       ├── main.go                 # Billing, overdue, notification queue, retry & HMAC signing
│       ├── go.mod
│       └── go.sum
└── README.md

Local Setup (Windows PowerShell)
Configure Laravel environment in apps/laravel-app/.env:

Cuplikan kode
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kost_management
DB_USERNAME=root
DB_PASSWORD=
INTERNAL_WEBHOOK_SECRET=replace-with-a-strong-random-secret
Run migrations & clear config cache:

PowerShell
cd C:\Users\muham\PROJECT\kost-management-system\apps\laravel-app
php artisan migrate
php artisan config:clear
Start Laravel server:

PowerShell
php artisan serve
Build & run the Go worker (in a separate terminal):

PowerShell
cd C:\Users\muham\PROJECT\kost-management-system\services\go-worker
$env:DB_DSN="root:@tcp(127.0.0.1:3306)/kost_management?parseTime=true&loc=Asia%2FJakarta"
$env:INTERNAL_WEBHOOK_SECRET="replace-with-a-strong-random-secret"
go build .
go run .
Verify endpoints:

Sign in as owner and download /reports/export.csv.

Point NOTIFY_WEBHOOK_URL to [http://127.0.0.1:8000/internal/notifications/webhook](http://127.0.0.1:8000/internal/notifications/webhook) to test HMAC verification.

Author
Developed by Muhammad Syukron (GitHub: SyukronJR).


Kalau mau cek dulu sebelum simpan, klik tab **Preview**—bagian **Local Setup** sampai
