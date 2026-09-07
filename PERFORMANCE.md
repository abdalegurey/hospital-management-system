# Hospital Management System — Performance Guide

Audit date: May 2026 · Laravel 10.49 · PHP 8.1 · **631 routes**

## Current status (local)

| Setting | Current | Impact |
|--------|---------|--------|
| `APP_DEBUG` | `true` | High — loads debug tooling, slower responses |
| `CACHE_DRIVER` | `file` | Medium — disk I/O per cache read |
| `SESSION_DRIVER` | `file` | Medium — locks on concurrent users |
| `QUEUE_CONNECTION` | `sync` | High for PDF/email — blocks HTTP requests |
| Config/route cache | **Not built** | High — 631 routes parsed every request |
| Laravel Debugbar | **Installed (dev only)** | Use locally to find slow queries |

## Safe packages added

| Package | Scope | Purpose |
|---------|-------|---------|
| `barryvdh/laravel-debugbar` (^3.16, **require-dev**) | Local only | Query count, memory, timeline per request |

**Not installed (on purpose):**

- **Laravel Octane** — needs Swoole/RoadRunner + process model change; only for dedicated servers.
- **spatie/laravel-responsecache** — risky on authenticated hospital pages without careful route exclusions.
- **Telescope** — heavy DB logging; use Debugbar locally first.

## Production checklist

1. `.env` production values:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   LOG_LEVEL=warning
   CACHE_DRIVER=redis
   SESSION_DRIVER=redis
   QUEUE_CONNECTION=redis
   ```
2. Run once per deploy:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan app:optimize-production
   npm run build
   ```
3. Enable **PHP OPcache** in `php.ini` (Laragon: PHP → php.ini):
   ```ini
   opcache.enable=1
   opcache.memory_consumption=256
   opcache.max_accelerated_files=20000
   opcache.validate_timestamps=0
   ```
   Set `validate_timestamps=1` on local dev only.

4. **Redis** (Laragon: Menu → Redis → Start), then switch cache/session/queue drivers.

5. Move slow work off HTTP:
   - PDF exports, large Excel, accounting recalculations → queued jobs.

## Code hotspots found

### 1. Admin dashboard (`DashboardController`)

~25+ separate `count()` / `sum()` queries per load, plus a 12-month loop (36 queries). **Fix:** cache aggregates 2–5 minutes or one raw SQL summary.

### 2. Pharmacy profit report (`PharmacistController`)

- Loads **all sales** in date range into memory (`->get()`).
- **N+1 fixed:** return rows were queried per sale in a loop (50+ extra queries per page).
- Daily/monthly/yearly stats still load full sale collections — use `SUM()` aggregates when data grows.

### 3. Accounting reports (`AccountingController`)

Many `->get()` without pagination on ledger/transaction lines. Paginate or aggregate in SQL for large date ranges.

### 4. Analytics (`ReportsController`)

Multiple analytics methods per page load. Consider caching `getRevenueAnalytics()` per date range.

## Using Debugbar (development)

1. Browse any slow page (dashboard, profit report, balance sheet).
2. Open the debug bar at the bottom → **Queries** tab.
3. Target: **&lt; 20 queries** per page; watch duplicates (N+1).

Disable in production automatically when `APP_DEBUG=false`.

## Route cache fix applied

Duplicate route name `hr.staff.update` (POST + PUT on same path) blocked `route:cache`. POST was renamed to `hr.staff.update.post`; the HR dashboard form still uses `hr.staff.update` (PUT).

## Commands

```bash
# Build caches (production deploy only — avoid on local while editing routes)
php artisan app:optimize-production

# Clear caches (after .env or route changes; use during local dev)
php artisan app:optimize-production --clear

# Standard Laravel equivalent
php artisan optimize
```

## Database indexes

Many tables have indexes from migrations. For slow reports, ensure indexes on:

- `pharmacy_sales.sold_at`
- `pharmacy_returns.pharmacy_sale_id`
- `lab_requests.payment_status`, `paid_at`
- `financial_transactions.transaction_date`, `source_type`

Run `EXPLAIN` on slow queries identified via Debugbar.

## When to upgrade PHP

Debugbar v4+ requires PHP 8.2+. Upgrading PHP 8.1 → 8.2 on Laragon is a low-risk win (~10–15% CPU on typical Laravel workloads).
