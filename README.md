# Sembly API — Laravel 11

---

## What you need installed first

| Tool | Minimum | How to check |
|---|---|---|
| PHP | 8.2+ | `php -v` |
| Composer | any | `composer -V` |
| XAMPP | any | MySQL running |

**Install PHP on Mac (if not installed):**
```bash
brew install php
```

**Install PHP on Windows:**
Download from https://windows.php.net/download/ — get **VS16 x64 Non Thread Safe**.
Extract it, rename the folder to `C:\php`, then add `C:\php` to your system PATH.

**Install Composer:**
Download the installer from https://getcomposer.org/download/ and run it.

---

## Step 1 — Install all PHP packages

Open your terminal, navigate to this folder, and run:

```bash
composer install
```

This downloads Laravel and all dependencies into the `vendor/` folder.
It will take 1–2 minutes the first time.

---

## Step 2 — Start XAMPP MySQL

Open the XAMPP application and click **Start** next to **MySQL**.
Wait for it to turn green before continuing.

---

## Step 3 — Create the database

Open your browser and go to:
```
http://localhost/phpmyadmin
```

1. Click **New** in the left sidebar
2. Type `sembly` as the database name
3. Set collation to `utf8mb4_unicode_ci`
4. Click **Create**

---

## Step 4 — Find your MySQL port

Look at the top of the phpMyAdmin page — it shows something like
`Server: 127.0.0.1:3307`. Note that port number.

---

## Step 5 — Create your .env file

```bash
cp .env.example .env
```

Open `.env` in VS Code or any text editor.

Set `DB_PORT` to the port you found in Step 4:
```
DB_PORT=3307
```

If XAMPP has no password (the default), leave `DB_PASSWORD=` blank.
If you set a password, fill it in:
```
DB_PASSWORD=yourpassword
```

---

## Step 6 — Generate the application key

```bash
php artisan key:generate
```

You will see:
```
INFO  Application key set successfully.
```

---

## Step 7 — Create all the database tables

```bash
php artisan migrate
```

You will see it creating all 21 tables. If it asks "Do you want to continue?" type `yes`.

---

## Step 8 — Seed demo data

```bash
php artisan db:seed
```

This fills the database with Greenfield Academy, 4 demo accounts, classes,
students, results, invoices, and announcements.

---

## Step 9 — Start the server

```bash
php artisan serve
```

You will see:
```
INFO  Server running on [http://127.0.0.1:8000].
```

Leave this terminal open.

---

## Step 10 — Confirm it works

Open your browser and go to:
```
http://localhost:8000/up
```

You should see a green page that says the application is running.

Then test the API:
```
http://localhost:8000/api/auth/login
```
It should return `{ "message": "The email field is required." }` — which means
the API is live and validating correctly.

---

## Step 11 — Start the queue worker (for SMS announcements)

Open a **second terminal** in this folder and run:
```bash
php artisan queue:work
```

Leave it running. Without it, SMS announcements will queue up but never send.
For the Paystack payment webhook to process correctly this must also be running.

---

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Super Admin | admin@sembly.com | sembly2025 |
| School Admin | adunola@greenfield.edu.ng | password |
| Teacher | b.ojo@greenfield.edu.ng | password |
| Parent | james.okafor@gmail.com | password |

---

## Step 12 — Connect the frontend

In the `sembly-web` folder, create a file called `.env.local` and add:
```
NEXT_PUBLIC_API_URL=http://localhost:8000/api
```

Start the frontend in another terminal:
```bash
cd sembly-web
npm install
npm run dev
```

Go to `http://localhost:3000` — it will redirect to `/login`.
Log in with any of the demo accounts above.

---

## Every day you want to work

Keep three terminals open:

| Terminal | Folder | Command | Purpose |
|---|---|---|---|
| 1 | sembly-api | `php artisan serve` | API server |
| 2 | sembly-api | `php artisan queue:work` | SMS & payment jobs |
| 3 | sembly-web | `npm run dev` | Frontend |

And XAMPP must be open with MySQL running (green).

---

## Common problems

**`composer install` fails with "PHP not found"**
PHP is not installed or not in your PATH. Install it per the instructions at the top.

**`php artisan key:generate` says "bootstrap/cache directory must be writable"**
```bash
mkdir -p bootstrap/cache storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chmod -R 775 bootstrap/cache storage
```

**`php artisan migrate` says "Access denied"**
Your `DB_PASSWORD` in `.env` is wrong, or MySQL is not running in XAMPP.
Open phpMyAdmin and confirm you can access it, then update `.env` to match.

**`php artisan migrate` says "Unknown database 'sembly'"**
You skipped Step 3. Create the `sembly` database in phpMyAdmin first.

**`php artisan migrate` says "Table 'sembly.users' doesn't exist"**
Run `php artisan migrate:fresh --seed` to start the migration from scratch.

**Port 3307 vs 3306**
Check phpMyAdmin's header for the exact port. Update `DB_PORT` in `.env` to match.

**Rate limiter error on login ("Rate limiter [login] is not defined")**
This means `AppServiceProvider` is not loading. Run:
```bash
php artisan config:clear
php artisan cache:clear
php artisan serve
```

**CORS error from the frontend**
Confirm `FRONTEND_URL=http://localhost:3000` in your `.env` exactly matches
where Next.js is running (check the port in `npm run dev` output).

---

## Reset everything (fresh start)

```bash
php artisan migrate:fresh --seed
```
