# FindMyJob Ethiopia

> Every opportunity. One platform. Personalized for you.

Full-stack automated job aggregator platform that collects Ethiopian and international vacancies (ReliefWeb, Ethiojobs, UN Jobs), classifies them by department and qualification, and notifies users via Email and Telegram.

## Tech Stack
- **Backend**: PHP 8.2+ / Laravel 11, Laravel Sanctum, MySQL 8, Guzzle, Symfony DomCrawler
- **Frontend**: React 18+ / TypeScript, Vite, Tailwind CSS, Zustand, React Query, Axios

## Getting Started

### Backend
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Configure MySQL credentials and DB_DATABASE=findmyjob_ethiopia in .env
php artisan migrate
php artisan db:seed --class=CategorySeeder
php artisan scrape:reliefweb
php artisan serve
```

### Frontend
```bash
cd frontend
npm install
npm run dev
```
