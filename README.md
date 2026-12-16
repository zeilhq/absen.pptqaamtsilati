# Horalo

Horalo is a dark, premium team-management and time-tracking dashboard built with Laravel, Inertia, React, TypeScript and Tailwind CSS. It ships with realistic mock data so every screen works out of the box.

## Requirements

- PHP 8.2+ (the project runs on PHP 8.5)
- Composer
- Node.js 20+ and npm

## Getting started

```bash
# 1. Install dependencies
composer install
npm install

# 2. Configure the app
cp .env.example .env
php artisan key:generate

# 3. Create the SQLite database and seed the demo workspace
php artisan migrate --seed

# 4. Run the dev servers
composer run dev
# or, separately:
php artisan serve
npm run dev
```

Open the URL printed by `php artisan serve` (usually `http://127.0.0.1:8000`).

## Demo sign-in

The seeder creates these accounts (password: `password`):

| Role  | Email               |
| ----- | ------------------- |
| Admin | `admin@example.com` |
| User  | `test@example.com`  |

Admins are forwarded to `/admin/dashboard`; regular users land on `/dashboard`.

## Scripts

```bash
npm run dev          # Vite dev server
npm run build        # Production build
npm run types:check  # TypeScript checks
php artisan test     # Pest test suite
vendor/bin/pint      # PHP formatting
```

## What is inside

- **Shell** — collapsible sidebar with accordion navigation and badges, global search (`⌘K`), date-range and team filters, notifications, theme toggle and an "Add New" menu.
- **Pages** — Dashboard, Time Tracking (Timesheets / Live timer / Approvals), Attendance (Today / Month view / Shifts), Employees (Directory / Teams / Org chart), Projects (All projects / Budgets / Clients), Tasks, Office Management (Desks / Rooms / Equipment), Leave & Holidays (Requests / Calendar / Holidays), Reports (Hours / Productivity / Export) and Settings > Appearance.
- **Reports > Productivity** — KPI cards, trend chart with previous-period comparison, donut split, team and employee rankings, weekday × hour heatmap, top/bottom performer tables with sparklines and automatic insights.
- **Export** — builds a preview and downloads a real CSV for the selected dataset, range, team and columns.
- **Appearance** — background, text size, heading font, surface style, roundness, density, glow, focus ring and motion, applied instantly through CSS variables and persisted in `localStorage`.

## Project structure

```
app/Http/Controllers        Laravel controllers
resources/css/horalo.css     Design tokens and .h-* component classes
resources/js/components/horalo  Reusable UI (StatCard, ChartCard, DataTable, Tabs, Modal, SlideOver, …)
resources/js/data/horalo-mock.ts  Deterministic mock data + aggregations
resources/js/lib             Filters, appearance store, formatters
resources/js/pages           Inertia pages
routes/web.php               App routes
```

## Notes

- All figures are mock data generated deterministically; no external API is required.
- Date range, team filter and search are persisted in `localStorage` and shared across pages.
- The design re-imagines the Horalo demo; it does not reuse the paid template's source or assets.
