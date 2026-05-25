# Marketing Insights Board

A self-contained marketing reporting dashboard for managing and generating
reports across every channel and activity — blogs, social media (Facebook,
LinkedIn, Twitter/X), community posts, landing pages (new & updated), email
campaigns, videos, SEO performance, tasks/planning, and campaigns.

Everything is entered manually (links + performance numbers), organized by
month/year, and visualized with dynamic charts that sync as you edit. Monthly
reports are generated on demand and yearly summaries are compiled automatically
from the monthly data.

Built in **plain PHP (8.1+)** with **MySQL** and a dependency-free vanilla-JS
frontend (Chart.js is bundled locally). No build step, no Composer — deploy
straight from git on **xCloud.host**.

## Features

- **Dashboard** — KPIs, content mix, task & campaign status for the selected month.
- **Per-channel pages** — Blogs, Documentation, Social Media, Community, Email
  Campaigns, Videos, Landing Pages, SEO Reports, Other Activities. Full create /
  edit / delete, **CSV import** and **CSV export** on every page.
- **Monthly Overview** — one consolidated form for aggregate channel metrics
  (Website/Search, YouTube, Community, LinkedIn, Facebook, Twitter/X).
- **Comparison & Trends** — combined graphs comparing recent months with
  growth deltas vs the previous month.
- **Planning & Tasks** — a status board (planned / ongoing / done) with dates,
  priorities and progress.
- **Campaigns** — a status board for planned, ongoing and completed campaigns.
- **Analytics** — full-year monthly breakdown across all channels.
- **Monthly Report / Yearly Report** — printable reports; the yearly report is
  compiled automatically from monthly data.
- **Appearance** — live controls for colors, fonts, font size, corner radius,
  light/dark theme and the app title.

## Project structure

```
public/            <- web root (point xCloud here)
  index.php        <- front controller (API + app shell)
  app.php          <- HTML shell with server-injected theme
  .htaccess        <- routes everything to index.php
  assets/          <- css, js, and bundled Chart.js
config/config.php  <- reads env vars / .env
src/               <- Database, Api, entity registry, helpers
storage/           <- (only used if you choose the SQLite driver)
.env.example       <- copy to .env for local development
```

## Deploying on xCloud.host

1. **Create a PHP application** from this Git repository in the xCloud panel.
2. **Set the web root / document root to the `public` directory.**
   (If the panel cannot change the web root, the included root `.htaccess`
   forwards requests into `public/` automatically.)
3. **Create a MySQL database** and user in xCloud, and grant the user access.
4. **Set these environment variables** for the app (xCloud panel → Environment):

   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=your_database
   DB_USERNAME=your_user
   DB_PASSWORD=your_password
   APP_DEBUG=false
   ```

   (Alternatively copy `.env.example` to `.env` and fill it in — the app reads
   either source.)
5. **Deploy.** On the first request the app creates all tables automatically.
   Visit `/health` to confirm the database connection (`{"status":"ok"}`).

No migration command is required — the schema is created on demand.

## CSV import / export

Each page has **Import CSV** and **Export CSV** buttons. Use **Download
template** in the import dialog to get a CSV with the exact column headers for
that page. Headers map to fields by name; unknown columns are ignored and
missing columns use defaults. Periodic pages include `month` and `year` columns.

## Local development

Requires PHP 8.1+ with `pdo_mysql` (or `pdo_sqlite`).

```bash
cp .env.example .env        # set your DB credentials, or use sqlite:
# DB_CONNECTION=sqlite
php -S 127.0.0.1:8080 -t public
```

Then open http://127.0.0.1:8080.
