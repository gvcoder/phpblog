# phpblog

A lightweight, zero-dependency personal tech blog built with PHP 8 and MySQL, designed for simple **Zip → Upload → Unzip** deployment on cPanel shared hosting.

## Features

- **Minimalistic Monochrome UI** (Black & White) with a persisted **Light / Dark** theme toggle (respects OS preference by default).
- **Zero-Dependency Markdown** supporting headings, fenced code blocks, inline code, lists, blockquotes, bold/italic, and safe links.
- **Essential Blog Capabilities:** SEO-friendly post slugs, dedicated single-post view, clickable tag filtering, Draft/Published status toggle, draft preview for signed-in authors, and 10-posts-per-page pagination.
- **Hardened Security:** `PDO` prepared statements, `password_hash()` / `password_verify()`, CSRF tokens on all `POST` forms, `POST`-only logout and delete, hardened session cookies, login rate-limiting, security response headers, and Apache `.htaccess` rules.

## Requirements

- PHP 8.0+ with `pdo_mysql` and `mbstring` extensions
- MySQL 5.7+ / 8.0+ or MariaDB 10.3+

## Local Development

1. Copy `.env.example` to `.env`:
   ```bash
   cp .env.example .env
   ```
2. Generate your admin password hash and paste it into `.env` as `BLOG_ADMIN_PASSWORD_HASH`:
   ```bash
   php -r "echo password_hash('your-strong-password', PASSWORD_DEFAULT) . PHP_EOL;"
   ```
3. Create a MySQL database and import `sql/schema.sql`:
   ```bash
   mysql -u root -p phpblog < sql/schema.sql
   ```
4. Update `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` in `.env`, then run the PHP dev server:
   ```bash
   php -S localhost:8000
   ```

## Deploying to cPanel Shared Hosting

1. **Pack a release zip** (excluding `.git`, `.env`, and local files):
   ```bash
   zip -r phpblog-release.zip .htaccess .env.example index.php post.php login.php logout.php dashboard.php edit.php delete.php assets includes sql
   ```
2. **Upload & Unzip:** In cPanel **File Manager**, upload `phpblog-release.zip` to `public_html` (or your blog subdomain folder) and extract it.
3. **Create & Import Database:**
   - In cPanel **MySQL Databases**, create a database and user, and grant **All Privileges**.
   - Open **phpMyAdmin**, select the new database, and import `sql/schema.sql`.
4. **Configure `.env`:**
   - Duplicate `.env.example` to `.env` inside your hosting folder.
   - Fill in your cPanel `DB_NAME`, `DB_USER`, `DB_PASS`, `BLOG_ADMIN_USERNAME`, and `BLOG_ADMIN_PASSWORD_HASH`.
   - Set `APP_PRETTY_URLS=true` if Apache `mod_rewrite` is enabled (clean `/post/<slug>` and `/tag/<slug>` URLs).
   - If installed in a subfolder (e.g. `example.com/blog`), set `APP_BASE_PATH=/blog`.
