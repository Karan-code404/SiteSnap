# SiteSnap — AI Builds My Website

**SiteSnap** is a Laravel + MySQL web application where a business owner submits their real business details, links, brochures, price lists, and photos, and AI builds a clean, ready-to-publish website **without inventing facts**.

## The Golden Rule

SiteSnap enforces a strict **Golden Rule** across both fact verification and website copy generation:

> Never invent or guess any phone number, address, price, opening hour, email, review, or service. If a fact is not explicitly present in the submitted sources or confirmed by the owner, leave it `null` and omit it cleanly from the published site.

---

## Tech Stack

- **Backend**: Laravel 13 (PHP 8.3+)
- **Database**: MySQL 8 (`businesses`, `business_assets`, `website_sections`)
- **Frontend**: Laravel Blade + custom CSS (`public/css/app.css`) with a Left-Sidebar Sky Blue (`#0284C7`) & White (`#FFFFFF`) editorial design system
- **AI & Grounding**: Google Gemini REST API (`gemini-2.5-flash` default) with Google Search Grounding
- **Document Parsing**: `smalot/pdfparser` for extracting selectable text from uploaded PDFs, plus native TXT/CSV parsing

---

## Local Setup

1. **Clone the repository**
   ```bash
   git clone https://github.com/Karan-code404/SiteSnap.git
   cd SiteSnap
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Create and configure `.env`**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configure MySQL**
   Create the `sitesnap` database in MySQL:
   ```sql
   CREATE DATABASE IF NOT EXISTS sitesnap CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Update the database credentials in `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sitesnap
   DB_USERNAME=root
   DB_PASSWORD=your_mysql_password
   ```

5. **Add your Gemini API key**
   In `.env`, set:
   ```env
   GEMINI_API_KEY=your_gemini_api_key
   GEMINI_MODEL=gemini-3.5-flash-lite
   ```

6. **Run migrations and link public storage**
   ```bash
   php artisan migrate
   php artisan storage:link
   ```

7. **Start the local server**
   ```bash
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` (or your configured port) in your browser.

8. **Run the test suite**
   ```bash
   php artisan test
   ```

---

## Authentication & 4-Step Workflow

All builder and workspace routes (`/`, `/businesses/*`) are protected by Laravel's built-in email & password authentication (`/login` and `/register`, with Remember Me and per-user business scoping via `user_id`), while published customer-facing websites (`/site/{slug}`) remain completely public.

1. **Step 1 — Business Inputs (`/`)**
   Submit the business name, city, owner notes, Google Business Profile URL, newline-separated social links, PDFs, price lists/menus, and business photos. Files are stored under `storage/app/public/businesses/{id}/{type}/` and persisted in MySQL.

2. **Step 2 — Data & Sources (`/businesses/{business}/review`)**
   Run `FileExtractionService` (`smalot/pdfparser` + TXT/CSV reading) and `LinkScraperService` (10s HTTP timeout with browser headers). Blocked social pages (e.g., Instagram/Facebook login walls or 403/429 responses) display a `Blocked by Site` badge with an inline manual paste box so the owner can supply their bio or details safely.

3. **Step 3 — Verify & Resolve (`/businesses/{business}/verify`)**
   Triggers `GeminiService::analyzeBusiness()`:
   - **Step A**: Searches the web via Gemini Google Search Grounding (`tools: [{"google_search": {}}]`).
   - **Step B**: Reconciles all sources into strict JSON (`possible_matches`, `verified_facts`, `conflicts`, `missing_questions`).
   The owner disambiguates duplicate business names, resolves conflicting values with source badges (or enters a custom override), and optionally fills missing fields.

4. **Step 4 — Website Editor & Public URL (`/businesses/{business}/editor` & `/site/{slug}`)**
   Generates 5 structured sections (`hero`, `about`, `services`, `gallery`, `contact`) into `website_sections`. Each section supports inline manual editing, single-section AI regeneration with an optional tone instruction, full-site regeneration, and one-click publishing/unpublishing to `/site/{slug}`.
