# FindMyJob Ethiopia

> Every opportunity. One platform. Personalized for you.

Full-stack automated job aggregator platform that scans Ethiopian and international job sources 24/7 (ReliefWeb, Ethiojobs, UN Jobs, GeezJobs, ETcareers, UNJobnet, African Union Careers, EthiopianJobs.net, plus dynamic RSS/Atom/JSON sources in `job_sources`), classifies vacancies across 38+ fields, and notifies matched users automatically via Email and Telegram.

## Tech Stack
- **Backend**: PHP 8.2+ / Laravel 11, Laravel Sanctum, MySQL 8, Guzzle, Symfony DomCrawler
- **Frontend**: React 19 / TypeScript, Vite, Tailwind CSS, Zustand, React Query, Axios

## Getting Started

### Backend
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Configure MySQL credentials, TELEGRAM_BOT_TOKEN, and MAIL_* SMTP settings in .env
php artisan migrate --seed
php artisan scrape:all
php artisan serve
```

### 24/7 Automated Scanning & Notifications
For continuous local/dev scanning and alert delivery:
```bash
cd backend
./scripts/start-24-7.sh
```
For production servers, add Laravel's scheduler cron entry (runs `scrape:all` every 2 hours, `queue:work` every 5 minutes, `jobs:send-digest` daily at 08:00, and `jobs:clean-expired` daily at 00:00):
```cron
* * * * * cd /path/to/FindMyJobEthiopia/backend && php artisan schedule:run >> /dev/null 2>&1
```

### Frontend
```bash
cd frontend
npm install
npm run dev
```

## Production Deployment

### 1. Frontend on Vercel (`frontend/`)
- Import this repository into Vercel and set **Root Directory** to `frontend`.
- Framework preset: **Vite** (`npm run build` -> `dist`, with SPA routing configured in `frontend/vercel.json`).
- Set environment variable in Vercel:
  - `VITE_API_URL=https://your-backend-domain.com/api`

### 2. Backend & 24/7 Automation (`backend/` on PHP 8.2+ / MySQL Server)
- Vercel hosts the React SPA; the Laravel API, MySQL database, and 24/7 scraper/alert scheduler require a PHP 8.2+ & MySQL host (VPS, cPanel, or cloud VM).
- Set production `.env` values: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `FRONTEND_URL=https://your-app.vercel.app`, MySQL credentials, `TELEGRAM_BOT_TOKEN`, and `MAIL_*`.
- Run `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force --seed`, `php artisan optimize`, and configure cron:
```cron
* * * * * cd /path/to/FindMyJobEthiopia/backend && php artisan schedule:run >> /dev/null 2>&1
```
