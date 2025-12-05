# TravelNews PHP
A professional, minimal CMS for a travel news website using vanilla PHP + MySQL.

## Quick start
1) Create DB:
   - Import `scripts/schema.sql` into MySQL (password for admin is `admin123`).
2) Configure:
   - Copy `config/.env.example` to `config/.env` and set DB credentials and APP_URL.
3) Deploy:
   - Put this folder under your web server (Apache + PHP >= 8.1 recommended).
   - Point your VirtualHost DocumentRoot to `public/`.
   - Ensure `public/.htaccess` is enabled (AllowOverride All).
   - Make `public/uploads/` writable by the web server user.
4) Login:
   - Visit `/login` → admin@example.com / admin123
5) Create content in Admin:
   - Add categories, articles. Status `published` makes it live.

## Features
- Clean URLs with a light Router & CSRF protection on every POST/Fetch request
- Fully responsive magazine UI with hero, trending section, interactive cards and sticky header
- Realtime search suggestions (XHR) and instant comment submission without page reload
- Article interactions: heart/like toggle, bookmark/save list, share buttons, copy-to-clipboard
- Public account area with avatar upload, nickname/phone fields, password change and saved articles
- "Write article" workflow for community members (cover upload, meta info, pending review)
- Admin dashboard with CRUD for articles/categories plus media upload endpoint
- Secure PDO prepared statements + helper auto-migrations to ensure new columns/tables exist
