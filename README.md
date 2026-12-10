# Placement Job Portal

A Job & Application Tracker Portal built with **Laravel 12**, **Vue 3**, **Inertia.js**, **Tailwind CSS** and **MySQL**.
The starting point is the Laravel Breeze (Vue) starter kit, so authentication screens (register, login, password reset, profile) work out of the box.

> All data in this project is **synthetic**. See [Security & data policy](#security--data-policy).
>
> Design, ERD, RBAC matrix and the 6-week plan: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).
> REST API v1 contract: [docs/API.md](docs/API.md) · Postman collection: [docs/postman/](docs/postman/).

---

## Version matrix

These are the versions the project was set up and verified with. Other versions in the "Supported" column should also work.

| Tool / Package          | Verified version | Supported      |
| ----------------------- | ---------------- | -------------- |
| PHP                     | 8.2.30           | 8.2, 8.3, 8.4  |
| Composer                | 2.11.3           | 2.x            |
| Laravel Framework       | 12.75.0          | 12.x           |
| Laravel Breeze (Vue)    | 2.4.2            | 2.x            |
| Inertia.js (Laravel)    | 2.0.28           | 2.x            |
| Inertia.js (Vue 3)      | 2.3.29           | 2.x            |
| Vue                     | 3.5.47           | 3.4+           |
| Tailwind CSS            | 3.4.19           | 3.x            |
| Vite                    | 7.3.8            | 7.x            |
| Node.js                 | 20.19.6          | 20.19+ or 22.12+ |
| npm                     | 10.8.2           | 10.x           |
| MySQL                   | 8.4.8            | 8.0+           |

## Prerequisites

Install these before cloning:

- **PHP 8.2+** with the `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip` and `xml` extensions
- **Composer 2**
- **Node.js 20.19+** and npm
- **MySQL 8**
- **Git**

The easiest way to get all of these:

- **Windows:** [Laravel Herd](https://herd.laravel.com/windows) or [Laragon](https://laragon.org/) (PHP, Composer, MySQL and Node in one installer, already on PATH)
- **macOS:** [Laravel Herd](https://herd.laravel.com/) (add DBngin or Herd Pro for MySQL)
- **Linux / Docker:** [Laravel Sail](https://laravel.com/docs/sail)

Check your setup:

```bash
php -v
composer -V
node -v
npm -v
mysql --version
```

## Setup

### 1. Clone and install dependencies

```bash
git clone https://github.com/bushra-aziz/placement-job-portal.git
cd placement-job-portal
composer install
npm install
```

### 2. Configure the environment

```bash
cp .env.example .env        # Windows CMD: copy .env.example .env
php artisan key:generate
```

Open `.env` and set your **local** MySQL credentials (`DB_USERNAME`, `DB_PASSWORD`). The defaults are:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=placement_job_portal
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Create the database

```bash
mysql -u root -p -e "CREATE DATABASE placement_job_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

You can also do this in HeidiSQL, phpMyAdmin, TablePlus or the Herd UI.

### 4. Run migrations and seed synthetic data

```bash
php artisan migrate --seed
```

### 5. Build the front end and start the app

Production-style build:

```bash
npm run build
php artisan serve
```

Or, for development with hot reload, run each command in its own terminal:

```bash
php artisan serve
npm run dev
```

On macOS/Linux, `composer run dev` starts the server, queue worker, logs and Vite in one terminal.

Open **http://127.0.0.1:8000**. Herd users can use **http://placement-job-portal.test** instead.

### 6. Log in

| Role      | Email                  | Password   | What to try |
| --------- | ---------------------- | ---------- | ----------- |
| Candidate | `demo@example.com`     | `password` | **My Candidate Profile**: headline, education, skills with proficiency |
| Employer  | `employer@example.com` | `password` | **Company** and **Opportunities**: create, edit, publish, archive |
| Employer 2 | `employer2@example.com` | `password` | Second company, used to show cross-tenant 403s in the API |
| Admin     | `admin@example.com`    | `password` | Passes every policy check (admin console arrives in Week 5) |

These are local-only demo accounts created by the seeder. Do not reuse this password anywhere else.
New users can also register and pick **Candidate** or **Employer**. Admin can never be chosen at registration.

### 7. Run the tests

```bash
php artisan test
```

## Project structure

```
app/Enums/                Roles and status enums (incl. application state machine)
app/Http/Controllers/     Thin controllers: Auth, Candidate/, Employer/
app/Http/Requests/        FormRequests: all input validation lives here
app/Policies/             Ownership & role rules (Opportunity, Application, Company, CandidateProfile)
app/Services/             Business logic (CandidateProfile, Company, Opportunity services)
app/Models/               Eloquent models with explicit $fillable, casts and scopes
resources/js/Pages/       Inertia page components (Vue 3 SFCs)
resources/js/Components/  Reusable Vue components
resources/js/Layouts/     Authenticated and guest layouts
routes/web.php            Web routes rendered through Inertia
database/migrations/      Schema migrations
database/seeders/         Synthetic seed data only
.github/                  Pull request template
docs/ARCHITECTURE.md      Technical design (RFC), ERD and delivery plan
```

## Git workflow

| Branch   | Purpose                                                        |
| -------- | -------------------------------------------------------------- |
| `main`   | Stable, releasable code. Only updated from `develop`.          |
| `develop`| Integration branch. All feature PRs target this branch.        |
| `feat/*`, `fix/*`, `chore/*`, `docs/*` | Short-lived work branches cut from `develop`. |

1. `git checkout develop && git pull`
2. `git checkout -b feat/w<week>-<short-description>`
3. Make small, atomic commits using [Conventional Commits](https://www.conventionalcommits.org/), for example:
   - `feat(jobs): add job listing page`
   - `fix(auth): redirect after email verification`
   - `chore(deps): bump vite`
   - `docs: update setup steps`
4. Push and open a PR into `develop`. Fill in `.github/PULL_REQUEST_TEMPLATE.md`.
5. Merge once the checklist is complete and the build passes.

## Security & data policy

- **No secrets in Git.** `.env`, `.env.*` (except `.env.example`), `/vendor`, `/node_modules`, `storage/*.key`, key files and local SQLite databases are git-ignored.
- **`.env.example` is sanitized.** It contains placeholders only: `APP_KEY` and `DB_PASSWORD` are empty. Every developer generates their own key and uses their own local credentials.
- **Synthetic data only.** Seeders, factories, test fixtures and screenshots use Faker-generated data and reserved domains (`example.com`, `example.test`). Never use real names, emails, phone numbers, CVs, passwords or other personal data of candidates or employers.
- **Leaked a secret?** Rotate it immediately. Deleting the commit is not enough, because it stays in Git history.

## Troubleshooting

| Problem | Fix |
| ------- | --- |
| `could not find driver` | Enable `extension=pdo_mysql` in your `php.ini` (run `php --ini` to find it). |
| `SQLSTATE[HY000] [2002] No connection could be made` | MySQL is not running. Start it from Herd/Laragon or your MySQL service. |
| `SQLSTATE[HY000] [1049] Unknown database` | Create the database (step 3). |
| `No application encryption key has been specified` | Run `php artisan key:generate`. |
| `Vite manifest not found` | Run `npm run build`, or keep `npm run dev` running. |
| `'composer' is not recognized` (Windows) | Use Herd/Laragon, or install Composer and reopen the terminal so PATH is refreshed. |
| `composer run dev` fails on Windows (`pcntl`) | Run `php artisan serve` and `npm run dev` in separate terminals instead. |

## License

This is an internship training project. The Laravel framework is open-source software licensed under the [MIT license](https://opensource.org/licenses/MIT).
