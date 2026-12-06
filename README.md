# Tadreeb

A management system for small training institutes: courses on a weekly room schedule, admissions, students, attendance, fees in installments, receipts, expenses, finance reports and certificates. Arabic (right to left) and English throughout, including the printed PDFs.

![Dashboard in Arabic](docs/screenshots/dashboard.png)

## Why it exists

I built this as a portfolio project against the requirements of a public Upwork job post for a web-based institute management system. It was not built for that client and nobody paid for it. The post asked for Arabic support, a live demo and examples of similar work, which is what this repository is meant to be: something a training centre, language academy or IT institute can open, log into as different staff members and judge for themselves.

## What it does

- **Courses and the weekly schedule.** A course has a fee, seats, dates and a weekly pattern (for example Sunday and Tuesday, 18:00 to 20:00, Hall 2). Saving it generates every session and refuses the save if any session overlaps another one in the same room or with the same trainer, and says which one. Single sessions can be moved or cancelled from the weekly view.
- **Admissions.** Applications with a source (walk-in, phone, Facebook, WhatsApp, referral) move through New, Contacted, Accepted or Rejected, with notes. Accepting one creates the student and enrolls them if a seat is free.
- **Attendance.** Today's sessions for the trainer, one tap per student (present, late, absent, excused), a 7-day window for corrections (older ones are admin only), and attendance rates per student and per course. Changed marks go to the audit log.
- **Fees.** Enrolling creates the student's dues for that course. The accountant can add a discount and split the rest into installments, as long as nothing has been paid yet. Payments can never be more than the balance.
- **Receipts and expenses.** Every payment gets a numbered receipt voucher, every expense a numbered payment voucher with a category and an optional invoice upload (PDF, JPG or PNG, checked by file content, not only by extension). Vouchers are cancelled with a reason, never deleted. Both print as PDF in Arabic or English.
- **Reports.** Monthly income, expenses and net, collected per course, and outstanding and overdue dues, on screen and as a PDF.
- **Certificates.** Issued to students who reach the attendance threshold (75% by default, a setting). An admin can issue below the threshold with a written reason, which is logged. Each certificate has a serial number (`TD-2026-000001`) and prints on the institute's own background image, with the position and size of every field set from the settings page.
- **Staff and permissions.** Admin, Registrar, Accountant and Trainer are presets; each person's actual permissions are ticked on their staff page and checked on the server for every action. A trainer only sees their own sessions; a registrar never sees money.
- **Audit log.** Sign-ins, failed sign-ins, and every create, change and delete on the main records, with old and new values.
- **Dashboard.** Today's sessions and attendance, new applications, money collected, the month's income and expenses, what is still owed and who is late. Each card only appears for people allowed to see it.

| | |
|---|---|
| ![Weekly room schedule](docs/screenshots/schedule.png) | ![Taking attendance](docs/screenshots/attendance.png) |
| ![Student dues and installments](docs/screenshots/dues.png) | ![Certificates for a finished course](docs/screenshots/certificates.png) |
| ![Monthly finance report](docs/screenshots/finance-report.png) | ![Dashboard in English](docs/screenshots/dashboard-en.png) |

On a phone:

<img src="docs/screenshots/phone-dashboard.png" width="260" alt="Dashboard on a phone"> <img src="docs/screenshots/phone-attendance.png" width="260" alt="Attendance on a phone">

## How money is handled

- Amounts are `DECIMAL(12,2)` in the database and strings in PHP. `App\Support\Money` converts them to integer minor units for any arithmetic, so there are no floats anywhere.
- Every write that touches more than one row runs in a transaction. Payments lock the due row first, so two accountants cannot both take the last 500 of a balance.
- Voucher numbers come from a counter row per type and year, taken under a row lock in the same transaction (`R-2026-00001` for receipts, `P-2026-00001` for payments).
- Cancelled vouchers stay visible and are left out of every total.

## Stack

- PHP 8.5, Laravel 13
- Livewire 4 with Flux UI, Tailwind CSS 4 (built with Vite; the server does not need Node)
- MySQL 8.4 (InnoDB). Should also run on MariaDB 10.6+, but the tests have only been run on MySQL 8.4.
- mPDF 8 for PDFs, because it joins Arabic letters and handles right-to-left text
- spatie/laravel-permission for permissions
- Pest for tests, Larastan at level 7, Pint

The main design decisions are written up in [docs/decisions](docs/decisions).

## Run it locally

You need PHP 8.5 with the usual Laravel extensions, Composer, Node 20+ and Docker (only for MySQL).

```bash
git clone <this repository> tadreeb
cd tadreeb
docker compose up -d            # MySQL 8.4 on port 3307, plus an empty tadreeb_testing database
composer install
cp .env.example .env
php artisan key:generate
npm install && npm run build
php artisan migrate
php artisan db:seed             # permissions, and a local admin: admin@tadreeb.test / password
php artisan serve
```

To fill it with three months of a made-up institute (4 rooms, 7 courses, 80 students, attendance, payments, expenses, certificates and applications), run the demo seeder on top. It goes through the same code the screens use, with the clock moved back, so it takes a few minutes:

```bash
TADREEB_DEMO=true php artisan db:seed --class=DemoSeeder
```

With `TADREEB_DEMO=true` the seeder also creates these accounts, all with the password `demo1234`:

| Email | Role |
|---|---|
| admin@demo.tadreeb.test | Admin, sees everything |
| registrar@demo.tadreeb.test | Admissions and students, no money |
| accountant@demo.tadreeb.test | Dues, receipts, expenses, reports |
| trainer@demo.tadreeb.test | Own sessions and attendance |

All names, phone numbers and amounts in the demo data are invented.

## Demo mode

`TADREEB_DEMO=true` is meant for a public demo server. It lists the demo accounts on the sign-in page and turns off file uploads, password, email and two-factor changes, staff account changes and settings, so one visitor cannot lock out the next. Taking attendance, recording payments and the rest of the daily work still work.

`php artisan tadreeb:reset-demo` wipes the database and runs the demo seeder again. It only runs when demo mode is on **and** `APP_ENV=demo`, so a copied `.env` on a real server cannot wipe it. It is scheduled every night at 03:00, which needs the usual Laravel cron line on the server.

## Tests

```bash
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse
```

The tests run against the `tadreeb_testing` MySQL database from the Docker container, not SQLite, so the row locking is tested on the real engine. They cover the clash check, payments that would go over the balance, voucher numbering, attendance windows, certificate thresholds, permissions on every screen (as users who do not have them), both languages, and the demo mode.

## Not in version 1

These were in the job post and are left for later:

- **Offline attendance.** The planned approach: the attendance screen as a PWA, marks kept in IndexedDB while offline and sent when the connection returns, each with an id generated on the device so a retry never saves a mark twice.
- Refunds and a refund voucher type.
- Assets and inventory.
- Task tracking for trainers and staff.
- A reports centre with Excel export. Version 1 has the reports above, as PDF.
- WhatsApp notifications and the WhatsApp chatbot.
- Backup and restore from the settings screen.
- A student or parent portal, online payment, e-invoicing, several branches.

Known limits of what is here:

- PDFs use the fonts that ship with mPDF (XB Riyaz and DejaVu Sans), not the font of the web screens.
- The app is for one institute. There is no sign-up and no multi-tenancy.
