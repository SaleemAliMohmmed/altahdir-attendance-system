# Altahdir: Smart Attendance & Payroll System

**التحضير الذكي**: a complete attendance, time-tracking and payroll system for companies in Saudi Arabia. Employees check in and out from a **Flutter mobile app** bound to their own phone, and HR manages schedules, deductions, payroll and reports from a **Laravel admin panel**. Arabic-first (RTL).

> **Demo data only.** The company name ("شركة أفق التقنية"), logo, employees and phone numbers are fictional.

```
altahdir/
├── backend/   Laravel 13 admin panel + REST API (Sanctum)
└── mobile/    Flutter employee app (BLoC, Dio, biometrics)
```

---

## Features

### 📱 Employee app (Flutter)
- Sign in with **email, employee code or national ID**.
- **Device binding:** an account is locked to the employee's phone, and signing in from another device is rejected until HR resets it.
- **Biometric confirmation** (fingerprint / Face ID) before check-in and check-out.
- Live clock, today's shift and status, and an attendance history screen.

### 🖥️ Admin panel (Laravel)
- **Work schedules:** single, **split** (several periods a day) or flexible, each with its own check-in/check-out windows and grace period. Attendance windows can be opened or closed with one click.
- **Employees:** monthly or hourly salaries, auto-generated employee codes, device reset and lock control.
- **Attendance log** per day with manual corrections, plus **automatic absence processing** every night at 23:59 (`attendance:process-absentees`).
- **Deduction rules:** late penalties, hourly absence and half-day deductions, applied automatically.
- **Payroll:** generate a whole month in one click, then approve and mark as paid.
- **Dashboard and reports:** weekly trend and daily breakdown charts, commitment rate, filters by employee or department, and export to **Excel (CSV) and PDF**.

---

## Tech stack

| Part | Technology |
|---|---|
| Backend | PHP 8.3+, Laravel 13, Sanctum, Blade, Tailwind CSS |
| Mobile | Flutter 3, flutter_bloc, Dio, flutter_secure_storage, local_auth, device_info_plus |
| Database | SQLite (default) or MySQL |
| Tests | 57 PHPUnit feature tests, Flutter unit and widget tests |

---

## Getting started

### 1. Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite      # or set your MySQL connection in .env
php artisan migrate --seed
php artisan serve
```

The seeder creates the admin account from `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env`. If `ADMIN_PASSWORD` is empty, a strong random password is generated and **printed once**.

In `local` (or with `SEED_DEMO_DATA=true`) it also adds four demo employees. They sign in as `ahmed@altahdir.com`, `sara@altahdir.com`, `fahad@altahdir.com` or `noura@altahdir.com` with the password `Employee@123456`. Demo data is never seeded in production.

Admin panel: <http://localhost:8000/admin>

For automatic absence processing, run Laravel's scheduler (`php artisan schedule:work` locally, or a cron entry in production).

### 2. Mobile app

```bash
cd mobile
flutter pub get
flutter run                                   # Android emulator → http://10.0.2.2:8000/api/v1
flutter run --dart-define=API_BASE_URL=https://your-server.com/api/v1
```

Debug builds may use a local `http://` server. **Release builds only allow HTTPS.**

### Tests

```bash
cd backend && php artisan test     # runs on in-memory SQLite
cd mobile && flutter test
```

---

## Author

**Saleem Ali Mohammed Qaid**: Full-Stack Engineer & AI Researcher
[GitHub](https://github.com/SaleemAliMohmmed) · [Email](mailto:engsaleemali65@gmail.com)
