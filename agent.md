# Agent Guide — `phpblog`

Lightweight, zero-dependency personal tech blog built with PHP 8 and MySQL, designed for cPanel shared hosting (Zip → Upload → Unzip + phpMyAdmin SQL import).

## Tech Stack & Requirements

- **Runtime:** PHP 8.0+ with `PDO`, `pdo_mysql`, and `mbstring`.
- **Database:** MySQL 5.7+ / 8.0+ or MariaDB 10.3+ (`InnoDB`, `utf8mb4_unicode_ci`).
- **Frontend:** Vanilla HTML, monochrome (BnW) CSS with Light/Dark theme toggle (`assets/style.css`), and vanilla JS (`assets/app.js`).
- **Dependencies / Build:** None (no Composer, npm, or build step).

## Project Structure

| Path | Role |
| --- | --- |
| `.htaccess` | Blocks direct HTTP access to `.env`, `includes/`, `sql/`, dotfiles, and docs; rewrites `/post/<slug>` and `/tag/<slug>`. |
| `.env.example` | Configuration template (`BLOG_*`, `APP_*`, `DB_*`). Real `.env` is gitignored. |
| `sql/schema.sql` | cPanel phpMyAdmin-importable schema (`posts`, `tags`, `post_tags`). |
| `includes/bootstrap.php` | `.env` loader, hardened session startup, security headers, CSRF helpers, flash messages, URL/slug/date/theme helpers. |
| `includes/db.php` | Singleton `PDO` MySQL connection (`ATTR_EMULATE_PREPARES => false`). |
| `includes/auth.php` | `password_verify()` login with session rate-limiting, `session_regenerate_id(true)`, `require_auth()`, and `logout_user()`. |
| `includes/posts.php` | Prepared-statement CRUD, unique slug generation, transactional tag syncing, batched tag loading, and pagination. |
| `includes/markdown.php` | Zero-dependency, XSS-safe Markdown renderer (fenced code blocks, inline code, headings, lists, blockquotes, safe links). |
| `index.php` | Public homepage with clickable tag filter bar, published post list, and 10-per-page pagination. |
| `post.php` | Dedicated single-post view with SEO `<title>`/`<meta description>`, Markdown prose, and draft preview for signed-in authors. |
| `login.php` | Author sign-in form with CSRF protection. |
| `logout.php` | `POST`-only logout endpoint with CSRF verification. |
| `dashboard.php` | Auth-protected post manager with `Published`/`Draft` badges, preview/edit links, and `POST` delete. |
| `edit.php` | Auth-protected unified Create/Edit post form (PRG pattern, Markdown editor, status toggle, optional custom slug). |
| `delete.php` | `POST`-only delete endpoint with CSRF verification. |
| `assets/style.css` | Monochrome BnW editorial styles supporting OS `prefers-color-scheme` and `[data-theme="dark"|"light"]`. |
| `assets/app.js` | Theme toggle (`localStorage` key `phpblog-theme`), live editor word count & reading-time helper, and `data-confirm` submit guard. |

## Local Development & Verification

- **Syntax check (lint) all PHP files:**
  ```bash
  for f in *.php includes/*.php; do php -l "$f"; done
  ```
- **Run local dev server:**
  ```bash
  php -S localhost:8000
  ```
- **Generate admin password hash:**
  ```bash
  php -r "echo password_hash('your-strong-password', PASSWORD_DEFAULT) . PHP_EOL;"
  ```

## Coding & Security Conventions

- Require `includes/bootstrap.php` first on every PHP entrypoint before any output.
- Gate every author-only page with `require_auth()` immediately after loading `includes/auth.php`.
- Require `POST` + `require_csrf()` for every state-changing action (including login, create/edit, delete, and logout).
- Use `PDO` prepared statements exclusively — never interpolate variables into SQL.
- Escape all dynamic HTML output with `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
- Keep raw HTML escaped in `includes/markdown.php` and restrict Markdown links to `http://`, `https://`, and relative `/` URLs.
- Keep the codebase zero-dependency and cPanel zip-deployable unless the user explicitly asks to introduce external packages.
