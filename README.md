<div align="center">

# TruthHubBD

### Check before you trust.

Find an organization in Bangladesh, read what people say about it, and report a problem safely.<br>
Works in Bangla and English, on phone and computer.

**[Open the live site](https://truthhubbd.eastasia.cloudapp.azure.com/)**

![React](https://img.shields.io/badge/React-19-149ECA?logo=react&logoColor=white)
![TypeScript](https://img.shields.io/badge/TypeScript-5.9-3178C6?logo=typescript&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Azure](https://img.shields.io/badge/Hosted_on-Azure-0078D4)

![TruthHubBD home page with search, scam money total and the eight divisions](docs/screenshots/home.jpg)

</div>

## Contents

[About](#about) · [Features](#features) · [Screenshots](#screenshots) · [Technology](#technology) · [How it works](#how-it-works) · [Run it on your computer](#run-it-on-your-computer) · [Tests](#tests) · [Security](#security) · [Deployment](#deployment) · [Data and credits](#data-and-credits) · [Team](#team)

## About

In Bangladesh it is hard to know whether a shop, clinic or online seller can be trusted before paying. TruthHubBD puts the organization, its reviews and any reported problems in one place.

- The directory has more than 6,700 real organizations, each linked to its source.
- Anyone can search and read. A verified email is needed to write.
- Owners can claim their organization and answer reviews publicly.
- A listing is not an endorsement, and a reported case is an allegation, not proof of guilt.

> **Sample content:** the live site is a student project. Its 12 sample shops, 24 reviews, 7 scam reports and 3 advertisements are made up to show how the site works. Their pictures are stamped "SAMPLE, NOT REAL", and they are included in the scam money total. The other organizations are real.

## Features

| For | What they can do |
| --- | --- |
| **Visitors** | Search by name, type and area, see places on a map, read reviews, scam alerts and advertisements |
| **Members** | Write reviews with photos, comment, react, report a scam, save organizations, get notifications |
| **Owners** | Claim an organization with documents, update its profile, reply to reviews and cases |
| **Moderators and admins** | Review claims, cases, images, reports and appeals, manage advertisements and accounts, read the audit log |

Also included: sign-in with Google or email, password reset, a home page total of reported scam money by division, and a full Bangla interface.

## Screenshots

| Places you may know | Scam alerts |
| --- | --- |
| ![Photos of well-known places in Bangladesh with type buttons](docs/screenshots/places.jpg) | ![List of scam alerts with stamped sample pictures](docs/screenshots/alerts.jpg) |

<div align="center">

<img src="docs/screenshots/phone.jpg" width="260" alt="Home page on a phone in English"> &nbsp; <img src="docs/screenshots/phone-bangla.jpg" width="260" alt="Home page on a phone in Bangla">

*Taken from the live site on 13 December 2026.*

</div>

## Technology

| Part | Tools |
| --- | --- |
| Frontend | React 19, TypeScript 5.9, Vite 8, Tailwind CSS 4, MapLibre GL |
| Backend | PHP 8.4, Laravel 12, Sanctum sessions, Socialite for Google sign-in |
| Database | MySQL 8, with SQLite in memory for tests |
| Server | Ubuntu 24.04 on a 1 GB Azure VM, Nginx, PHP-FPM, Let's Encrypt HTTPS |
| Upload safety | ClamAV scans every uploaded file |

## How it works

```mermaid
flowchart LR
    U[Browser] -->|HTTPS| N[Nginx]
    N --> F[React app<br>built files]
    N --> L[Laravel API<br>PHP 8.4]
    L --> D[(MySQL 8)]
    L --> C[ClamAV scan]
    C --> S[File storage]
    L --> Q[Queue worker]
    Q --> D
```

React and Laravel share one address, so sign-in uses normal secure cookies. The queue worker sends scam alert notifications in the background.

<details>
<summary><strong>Main database tables</strong></summary>

![Links between users, organizations, reviews, claims and scam cases](docs/screenshots/database.png)

In the code, an organization is called `Business`. The full structure is in [`backend/database/migrations`](backend/database/migrations).

</details>

<details>
<summary><strong>Folders</strong></summary>

| Folder | What is inside |
| --- | --- |
| `frontend/app`, `frontend/src` | Pages, components, translations and API calls |
| `frontend/public` | Images and icons |
| `backend/app` | Controllers, models, security checks and commands |
| `backend/database` | Database structure |
| `backend/routes` | API and sign-in addresses |
| `backend/tests`, `frontend/tests` | Tests |
| `deploy/azure` | Server setup and release scripts |
| `docs` | Screenshots and the [API list](docs/API.md) |

</details>

## Run it on your computer

You need PHP 8.2 or newer (8.4 recommended) with the `pdo_mysql`, `pdo_sqlite`, `mbstring`, `gd` and `intl` extensions, Composer 2, Node.js 22.13 or newer, and MySQL 8.

**1. Get the code and install the backend**

```bash
git clone https://github.com/faysaliqbal007/TruthHubBD.git
cd TruthHubBD/backend
composer install
cp .env.example .env
php artisan key:generate
```

**2. Create an empty MySQL database called `truthhubbd`, then set these lines in `backend/.env`**

```ini
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:8000
DB_DATABASE=truthhubbd
DB_USERNAME=your_mysql_user
DB_PASSWORD=your_mysql_password
SANCTUM_STATEFUL_DOMAINS=localhost:8000
MAIL_MAILER=log
```

**3. Create the tables**

```bash
php artisan migrate
php artisan storage:link
```

**4. Build the frontend**

```bash
cd ../frontend
npm ci
cp -R public/. ../backend/public/
npm run build
```

**5. Start it**

```bash
cd ../backend
php artisan serve --host=localhost --port=8000
```

Open **http://localhost:8000**. Run `npm run build` again after changing the frontend.

**Good to know**

- Emails are not sent on your computer. Verification codes are written to `backend/storage/logs/laravel.log`.
- `php artisan admin:create` makes an administrator.
- `php artisan sample:showcase --apply` adds the sample shops, reviews and cases. Use `--remove` to delete them.
- File uploads need ClamAV. Put the path to `clamscan` in `CLAMAV_BINARY`.
- For Google sign-in, set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` and `GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback`.
- Never run the default `DatabaseSeeder` on a real server. It creates an administrator with a known password.

## Tests

```bash
cd backend && php artisan test
cd frontend && npm test
```

There are 212 backend tests and 54 frontend tests. `npm test` also checks the types and builds the app.

## Security

- Passwords are hashed, sessions use secure cookies, and forms are protected against CSRF.
- Email must be verified before writing anything, and sign-in and submissions are rate limited.
- Staff on the live site must use an authenticator app.
- Every upload is scanned. If the scanner is not working, uploads are refused.
- Ownership-claim documents are private. Files attached to public reviews and reports can be seen by everyone.
- Important staff actions are written to an audit log.
- Passwords and keys stay in `.env` on the server and are never committed.

Found a security problem? Please tell the team privately instead of opening a public issue.

## Deployment

```mermaid
flowchart LR
    A[Test and build<br>away from the server] --> B[Pack the release]
    B -->|SSH| C[Azure VM]
    C --> D[Update database<br>and caches]
    D --> E[Check /api/health]
```

The server has only 1 GB of memory, so nothing is built on it.

| File | Purpose |
| --- | --- |
| [`setup-server.sh`](deploy/azure/setup-server.sh) | Prepares a new Ubuntu 24.04 server, including the queue worker and nightly backups |
| [`release.sh`](deploy/azure/release.sh) | Installs a release on the server |
| [`deploy-azure.yml`](.github/workflows/deploy-azure.yml) | Does the same from GitHub Actions. It is started by hand and needs the secrets `AZURE_HOST`, `AZURE_SSH_KEY` and `AZURE_KNOWN_HOSTS` |

[`/api/health`](https://truthhubbd.eastasia.cloudapp.azure.com/api/health) shows whether the database is connected and which commit is live. The other workflows belong to an earlier server that is no longer used.

## Data and credits

- Directory data: [© OpenStreetMap contributors](https://www.openstreetmap.org/copyright) (Open Database License) and public DGHS health facility records. Each listing links to its source and may be incomplete or out of date.
- Photos of real places come from Wikimedia Commons. Authors and licences are in [CREDITS.md](frontend/public/directory-media/CREDITS.md).
- There is no licence file for the source code yet, so please ask before reusing it.

## Team

| Name | Work |
| --- | --- |
| **M.M. Faysal Iqbal** | Backend, Laravel, APIs, database, security, integration and testing |
| **Nahid Hasan Nafi** | Frontend, React, UI and UX |
| **Ishraq Alom Khan** | Frontend, React, UI and UX |

To contribute, create a branch, run both test suites, and open a pull request into `main`.
