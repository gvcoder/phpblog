# Deployment Guide — `https://chaiwithstrategist.in/`

Step-by-step instructions for deploying `phpblog` to **https://chaiwithstrategist.in/** on a cPanel shared hosting environment using the **Zip → Upload → Unzip + phpMyAdmin** workflow.

---

## Prerequisites

Before starting, verify these two items in cPanel:

1. **PHP Version (8.0+):** Open **MultiPHP Manager** in cPanel and ensure `chaiwithstrategist.in` is set to **PHP 8.0, 8.1, 8.2, or 8.3** (with `pdo_mysql` and `mbstring` enabled — both are enabled by default on most cPanel hosts).
2. **HTTPS / SSL:** Open **SSL/TLS Status** (or **AutoSSL**) in cPanel and confirm an active certificate is installed for `chaiwithstrategist.in`.

---

## Step 1: Generate Your Production Admin Password Hash

On your local machine, generate a strong bcrypt hash for the password you will use to sign in at `https://chaiwithstrategist.in/login.php`:

```bash
php -r "echo password_hash('YOUR_STRONG_PASSWORD', PASSWORD_DEFAULT) . PHP_EOL;"
```

Copy the resulting string (it starts with `$2y$10$...`) and keep it handy for **Step 6**. Never commit this hash or your `.env` file to Git.

---

## Step 2: Pack the Release Zip Locally

From your local project folder (`/home/gvmuthu/code/microblog/phpblog`), create a clean release archive containing only the runtime files (excluding `.git`, local `.env`, and documentation):

```bash
zip -r phpblog-release.zip \
  .htaccess \
  .env.example \
  index.php \
  post.php \
  login.php \
  logout.php \
  dashboard.php \
  edit.php \
  delete.php \
  assets \
  includes \
  sql
```

---

## Step 3: Create the MySQL Database & User in cPanel

1. Log in to **cPanel** and open **MySQL Databases** (or **Manage My Databases**).
2. **Create a new database** (e.g., `phpblog`). Note the full prefixed name cPanel assigns (for example, `cpaneluser_phpblog`).
3. **Create a new MySQL user** (e.g., `phpblog_user`) with a strong password. Note the full prefixed username (for example, `cpaneluser_phpblog_user`) and password.
4. Under **Add User to Database**, select your new user and new database, click **Add**, check **ALL PRIVILEGES**, and click **Make Changes**.

---

## Step 4: Import the Database Schema via phpMyAdmin

1. In cPanel, open **phpMyAdmin**.
2. In the left sidebar, click your newly created database (`cpaneluser_phpblog`).
3. Click the **Import** tab at the top.
4. Click **Choose File** and select `sql/schema.sql` from your local repo.
5. Leave the format as **SQL** and click **Import** (or **Go**).
6. Confirm that three tables now appear in your database:
   - `posts`
   - `tags`
   - `post_tags`

---

## Step 5: Upload & Extract the Zip in cPanel File Manager

1. In cPanel, open **File Manager**.
2. Click **Settings** (top-right) → check **Show Hidden Files (dotfiles)** → click **Save**.
   *(This ensures `.htaccess` and `.env` are visible.)*
3. Navigate to the document root for `chaiwithstrategist.in`:
   - `public_html/` if `chaiwithstrategist.in` is your primary domain, or
   - the domain's configured folder (check **Domains** in cPanel if it is an addon domain).
4. Click **Upload**, select `phpblog-release.zip`, and wait until the upload reaches 100%.
5. Return to File Manager, right-click `phpblog-release.zip`, and click **Extract** into the current directory.
6. **Delete `phpblog-release.zip`** from the server after extraction so the archive isn't left publicly downloadable.

---

## Step 6: Create & Configure `.env` on the Server

1. In File Manager, right-click `.env.example` → **Copy** → name the copy `.env` in the same folder.
2. Right-click `.env` → **Edit**, and update it with your production values:

```env
BLOG_TITLE="Chai with Strategist"
BLOG_SUBTITLE="Thoughts on technology, strategy, and software."

# Enable clean URLs (/post/<slug> and /tag/<slug>) via .htaccess
APP_PRETTY_URLS=true

# Leave blank when deployed at the root of https://chaiwithstrategist.in/
APP_BASE_PATH=

# Admin Login (wrap the hash in single quotes so $ characters are preserved)
BLOG_ADMIN_USERNAME=admin
BLOG_ADMIN_PASSWORD_HASH='$2y$10$paste_your_generated_hash_here'

# MySQL Database (use the exact prefixed names from Step 3)
DB_HOST=localhost
DB_PORT=3306
DB_NAME=cpaneluser_phpblog
DB_USER=cpaneluser_phpblog_user
DB_PASS=your_cpanel_db_password
```

3. Click **Save Changes**.
4. Right-click `.env` → **Change Permissions** and set it to **`0600`** (or **`0640`** if your PHP handler requires group read) so other accounts on the shared server cannot read it.
5. *(Optional)* Delete `.env.example` from the server once `.env` is configured.

---

## Step 7: Enforce HTTPS

In cPanel, open **Domains**, locate `chaiwithstrategist.in`, and toggle **Force HTTPS Redirect** to **On**.

When accessed over HTTPS, `phpblog` automatically sets the `Secure` flag on session cookies.

---

## Step 8: Post-Deployment Verification Checklist

Run through these quick checks right after deployment:

1. **Homepage:** Visit `https://chaiwithstrategist.in/`. Confirm the page renders cleanly with no PHP/DB errors and that the **Dark / Light** toggle works and persists on reload.
2. **Security rules (`.htaccess`):** Confirm each of these URLs returns **403 Forbidden** (or **404**), **not** file contents:
   - `https://chaiwithstrategist.in/.env`
   - `https://chaiwithstrategist.in/includes/db.php`
   - `https://chaiwithstrategist.in/sql/schema.sql`
3. **Author login:** Visit `https://chaiwithstrategist.in/login.php` and sign in with your username and normal password (not the hash).
4. **Draft & Preview flow:** Click **+ New Post**, write a short Markdown test post (include a heading, code block, and tags), save as **Draft**, and click **Preview**. Confirm it is visible while logged in and hidden on the public homepage (test in an incognito window).
5. **Publish & Clean URLs:** Edit the post, change Status to **Published**, and save. Confirm:
   - It appears on `https://chaiwithstrategist.in/`.
   - Clicking the title opens `https://chaiwithstrategist.in/post/<slug>`.
   - Clicking a `#tag` opens `https://chaiwithstrategist.in/tag/<slug>`.
6. **Logout:** Click **Logout** and confirm `https://chaiwithstrategist.in/dashboard.php` redirects back to `login.php`.

---

## Future Updates (Re-Deploying Code)

1. Before upgrading, export a quick SQL backup of your database from **phpMyAdmin → Export**.
2. Repack `phpblog-release.zip` using the command in **Step 2** (which does **not** include `.env`).
3. Upload and extract it over your existing folder in File Manager — your server's `.env` and MySQL database will remain untouched.
4. Delete `phpblog-release.zip` after extracting.

---

## Troubleshooting

- **Blank page or HTTP 500:** Check **MultiPHP Manager** to confirm PHP 8.0+ is active for `chaiwithstrategist.in`, and check cPanel **Errors** / `error_log` in File Manager.
- **"Unable to connect to the database":** Double-check `DB_HOST=localhost` and confirm `DB_NAME` and `DB_USER` include your cPanel username prefix (`cpaneluser_...`) and that the user has **ALL PRIVILEGES** on the database.
- **404 on `/post/<slug>` or `/tag/<slug>`:** Ensure `.htaccess` was extracted into the document root (turn on *Show Hidden Files* in File Manager to check). If your host disables `mod_rewrite`, set `APP_PRETTY_URLS=false` in `.env` and the blog will automatically use `post.php?slug=...` and `index.php?tag=...`.
- **Login says "Admin password hash is not configured in .env":** Verify `BLOG_ADMIN_PASSWORD_HASH` is wrapped in single quotes (`'...'`) in `.env` with no extra spaces.
