# SDAOne Dual-Host Deployment Guide (Laragon Local + Vercel Cloud)

SDAOne is configured for **dual hosting** so you can keep developing and presenting locally on Laragon while sharing a 24/7 cloud preview link on Vercel with groupmates.

---

## Host 1: Local Development (Laragon / Artisan)

Local behavior is **100% unchanged** — all Vercel-specific overrides (`trustProxies`, `/tmp/storage`, HTTPS scheme forcing, and `/tmp/database.sqlite` fallback) only activate when the `VERCEL` environment variable is present.

```bash
php artisan serve
```
Or access via your Laragon virtual host (`http://sdao-system.test`), using your local `.env` and `database/database.sqlite`.

---

## Host 2: Vercel Remote Preview

### Option A — Deploy via GitHub (Recommended)
1. Push the `sdao-system` repository to GitHub.
2. In [Vercel](https://vercel.com), click **Add New Project** and import the repository.
3. Set the **Root Directory** to `sdao-system` (if the repo wraps it in a parent folder), and leave Build Command / Output Directory blank (`vercel.json` handles routing via `vercel-php@0.7.4`).
4. In **Project Settings → Environment Variables**, add:
   - `APP_KEY` — copy your `base64:...` key from your local `.env` (or generate a new one with `php artisan key:generate --show`).
   - `APP_URL` — your deployed Vercel URL (e.g. `https://sdaone-preview.vercel.app`).
5. Click **Deploy**.

### Option B — Deploy via CLI
```bash
cd sdao-system
npx vercel
```
Then add `APP_KEY` via `npx vercel env add APP_KEY production` and redeploy with `npx vercel --prod`.

---

## Database Behavior on Vercel

- **Zero-Config Preview (Default):** If `DB_HOST` is not set in Vercel Environment Variables, `api/index.php` automatically copies the seeded `database/database.sqlite` into `/tmp/database.sqlite` on cold start. All 7 modules, seeded records, charts, and PDF exports work immediately out of the box. Note that `/tmp` is **ephemeral** on serverless functions, so edits/uploads reset on cold starts.
- **Persistent Remote MySQL (Optional):** To persist remote writes across cold starts, provision a free MySQL database (e.g. **Aiven** or **TiDB Cloud**) and set these Vercel Environment Variables:
  - `DB_CONNECTION=mysql`
  - `DB_HOST=<your-host>`
  - `DB_PORT=3306`
  - `DB_DATABASE=<your-db>`
  - `DB_USERNAME=<your-user>`
  - `DB_PASSWORD=<your-password>`
  Then run `php artisan migrate --seed --force` against the remote database once from your local machine.

---

## Default Staff Login Credentials

- **Email:** `admin@sdao.nu-laguna.edu.ph`
- **Password:** `password`
