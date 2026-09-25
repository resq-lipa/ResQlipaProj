# Deploying ResQ-Lipa to Namecheap Stellar Plus (resqlipa.online)

Run these in order. Each step says whether it happens in **cPanel** (browser)
or **SSH** (terminal, once SSH access is enabled on the hosting account).

## 0. Prerequisites
- Domain `resqlipa.online` and Stellar Plus hosting are active (same Namecheap account).
- SSH access enabled for the hosting account (cPanel > Manage Shell, or ask
  Namecheap support to enable it if you don't see the option).
- You have: a Gemini API key, Firebase service-account JSON, and either an
  SMTP provider or Namecheap Private Email for sending OTP mail.

## 1. Create the PostgreSQL database (cPanel)
cPanel > **PostgreSQL Databases**:
1. Create a database (e.g. `resqlipa`) — cPanel will name it `cpaneluser_resqlipa`.
2. Create a database user with a strong password.
3. Add the user to the database with **All Privileges**.
4. Note the final database name, username, and password — you'll need them in step 5.

## 2. Upload the code
**Recommended: zip upload via File Manager** (simpler, no GitHub token
needed). Locally, zip just the `resq_lipa_api` folder's contents —
excluding `vendor/`, `node_modules/`, `.venv/`, `.git/`, and `.env` (these
get rebuilt/recreated on the server, no need to upload them). In cPanel
File Manager: create a folder named `resq_lipa_api` in your home directory,
enter it, Upload the zip, then Extract it there, so you end up with
`~/resq_lipa_api/app`, `~/resq_lipa_api/public`, etc.

**Alternative: git clone (SSH)**, if you'd rather pull from GitHub:
```bash
cd ~
git clone https://<YOUR_GITHUB_TOKEN>@github.com/Vanjobee/ResQlipaProj.git
mv ResQlipaProj/resq_lipa_api resq_lipa_api
rm -rf ResQlipaProj   # drops the mobile app folder, not needed on the server
```
(The repo is a monorepo and private, so a plain `git clone <url>` won't
work as-is — generate a GitHub Personal Access Token first: GitHub >
Settings > Developer settings > Personal access tokens > Tokens (classic) >
Generate new token, scope `repo` — and use it in place of
`<YOUR_GITHUB_TOKEN>` above.)

Either way, you should end up with a folder at exactly `~/resq_lipa_api`,
which every path further down this guide assumes.

## 3. Point the domain at Laravel's `public/` folder
Laravel's entry point is `public/index.php`; everything else (`app/`, `.env`,
`vendor/`, `storage/`) must stay **outside** the web root.

On this account, cPanel > **Domains** doesn't allow editing the document
root for the primary domain ("No configuration options currently exist" —
this is locked on some shared plans). Use a symlink instead, once step 2 is
done:
```bash
cd ~
mv public_html public_html_backup   # keep the old parking page as backup
ln -s resq_lipa_api/public public_html
```
`cgi-bin` and other top-level folders are untouched by this — only
`public_html` itself becomes a symlink. Apache serves through it exactly as
if the files were really there.

## 4. Install dependencies and build assets (SSH)
```bash
composer install --no-dev --optimize-autoloader
npm install
npm run build
```
`npm run build` produces `public/build/` — this is git-ignored and must be
built on the server (or built locally and uploaded, if `npm`/Node isn't
available in the SSH environment).

## 5. Configure environment (SSH)
```bash
cp .env.production.example .env
php artisan key:generate
```
Then edit `.env` and fill in every `REPLACE_ME` / `REPLACE_CPANEL_USER`
placeholder: DB credentials from step 1, SMTP credentials, Gemini API key.
Leave `NLP_PYTHON_PATH` for now — it gets set in step 7.

## 6. Upload the git-ignored files the app needs
These exist locally but are intentionally not in git (secrets / large
binary) — upload them via SFTP or cPanel File Manager to the **same relative
paths** on the server:
- `storage/app/firebase-service-account.json`
- `storage/app/ml/predict.py`
- `storage/app/ml/model.pkl`

## 7. Set up the Python ML environment (cPanel + SSH)
cPanel > **Setup Python App**:
1. Create an app — Python version 3.x, application root `resq_lipa_api/ml`,
   application URL not needed (this isn't served over HTTP, PHP just shells
   out to the venv's python binary directly).
2. cPanel shows you a command to enter the venv, e.g.
   `source /home/resqepaq/virtualenv/resq_lipa_api/ml/3.x/bin/activate`.
3. With that venv active:
   ```bash
   pip install -r ~/resq_lipa_api/ml/requirements.txt
   ```
   (installs `scikit-learn` and `pandas`).
4. Copy the venv's python binary path (shown in the Setup Python App page,
   ends in `/bin/python`) into `.env` as `NLP_PYTHON_PATH`.

## 8. Enable subprocess execution (cPanel)
cPanel > **Select PHP Version** > **Options** (or **MultiPHP INI Editor**):
remove `exec`, `shell_exec`, and `proc_open` from the `disable_functions`
list, then save. Without this, `NlpClassifierService` can't spawn the Python
classifier and will silently fall back to Gemini/keyword matching every time.

## 9. Migrate, link storage, cache config (SSH)
```bash
php artisan migrate --force
php artisan db:seed --class=BarangaySeeder --force   # required: report routing and notifications need the 72 barangays
php artisan storage:link
php artisan config:cache
php artisan route:cache
```

### 9b. Cron job for the Gemini fallback (cPanel)
Reports the local model isn't sure about are sent to Gemini in the
background, so residents don't wait on it. That needs Laravel's scheduler to
run regularly. Namecheap allows cron jobs **every 5 minutes at most**, so in
cPanel > **Cron Jobs** > add, with "Once Per Five Minutes" (`*/5 * * * *`):
```
cd ~/resq_lipa_api && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```
(Use the full PHP path from `which php`; cron doesn't always find the same
`php` as the terminal.)
(`~/resq_lipa_api` is the folder from step 2). Check it with:
```bash
php artisan ai:gemini-test      # sends one test report, shows answer + time
php artisan ai:classify-pending # processes waiting reports right now
```
To see whether reports are stuck waiting for Gemini (cron not running, or
Gemini failing):
```bash
php artisan tinker --execute='echo App\Models\IncidentReport::where("gemini_status", "pending")->count().PHP_EOL;'
```
A few right after new reports is normal; the number should drop to 0 within
5 minutes.

## 10. Enable HTTPS (cPanel)
cPanel > **SSL/TLS Status** > run **AutoSSL** for `resqlipa.online` (free).
Confirm `https://resqlipa.online` loads without a certificate warning before
moving on — the mobile app will only talk to `https://`.

## 11. Verify the deployment
- Visit `https://resqlipa.online` — the dashboard login page should load.
- Log in and check the incidents/map/analytics pages render.
- Submit a test incident report (via the dashboard or a quick `curl`/Postman
  call to `/api/incident-reports`) and confirm it gets classified. If it
  always comes back as a Gemini/keyword fallback instead of the trained
  model, check `storage/logs/laravel.log` for the Python process error —
  usually a wrong `NLP_PYTHON_PATH` or `exec()` still disabled.

## 12. Build and test the mobile app against production
```bash
cd resq_lipa_mobile
flutter build apk --release --dart-define=API_BASE_URL=https://resqlipa.online
```
Release APKs are signed with the shared ResQ-Lipa key:
`resq_lipa_mobile/android/key.properties` and
`resq_lipa_mobile/android/app/resq-lipa-release.jks`. Both are git-ignored and
are shared privately between the team. Without them, the build falls back to
the debug key (Gradle prints a warning), and that APK won't install over
the existing app. If the keystore is lost, installed apps can't be updated.

Install the APK on a physical device **over mobile data, not your home
Wi-Fi/LAN** — this confirms it's actually reaching the public domain and not
a cached LAN address from a previous dev build. Test login, submitting a
report with a photo, and push notifications.

## Redeploying with Git
The server runs the `deploy` branch of `resq-lipa/ResQlipaProj`. The repo is
cloned (sparse, only `resq_lipa_api/`) at `~/resqlipa_repo`, and
`~/resq_lipa_api` is a symlink to `~/resqlipa_repo/resq_lipa_api`, so every
path above (cron, `.env`, `public_html`) still works.

Branches: work on `Feature`, move it to `main`, and move `main` to `deploy`
only when it should go live:
```bash
git push origin Feature:main     # main = Feature
git push origin main:deploy      # go live with what's on main
```
Then on the server (cPanel > Terminal):
```bash
~/resq_lipa_api/deploy.sh
```
`deploy.sh` backs up the database to `~/backups` (keeps the last 10), pulls
`deploy`, runs `composer install`, builds the web assets, copies the ML model
into `storage/app/ml`, migrates, and re-caches config/routes/views. The site
shows a maintenance page while it runs.

Server requirements for `deploy.sh` (already set up on resqlipa.online):
- **Deploy key**: `ssh-keygen -t ed25519 -f ~/.ssh/resqlipa_deploy -N ""`, a
  `~/.ssh/config` entry `Host github.com / IdentityFile ~/.ssh/resqlipa_deploy`,
  and the `.pub` key added read-only in the repo's Settings > Deploy keys.
  New GitHub organizations disable deploy keys: enable them in the org's
  Settings > Repository (or Member privileges) first. Test with
  `ssh -T git@github.com`.
- **Composer** at `~/composer.phar` (run as `php ~/composer.phar`).
- **Node** in `~/node`, since the server has none. Namecheap blocks `xz`, so
  use the `.tar.gz` build:
  ```bash
  cd ~ && NODE=$(curl -fsSL https://nodejs.org/dist/latest-v22.x/ | grep -o 'node-v22[0-9.]*-linux-x64.tar.gz' | head -1) && curl -fsSLO "https://nodejs.org/dist/latest-v22.x/$NODE" && mkdir -p ~/node && tar -xzf "$NODE" -C ~/node --strip-components=1 && rm "$NODE"
  ```
  `deploy.sh` adds `~/node/bin` to `PATH` itself; in the terminal, run
  `export PATH="$HOME/node/bin:$PATH"` before using `npm`.

Still manual (not in git): `.env`, `storage/app/firebase-service-account.json`,
and the Python venv. After editing `.env`, run `php artisan config:cache`.

To roll back code: `git push --force origin <good-commit>:deploy`, then on the
server `cd ~/resqlipa_repo && git fetch origin deploy && git reset --hard
origin/deploy` and run `deploy.sh`. To restore the database from a backup:
`pg_restore --clean -d <DB_DATABASE> -U <DB_USERNAME> ~/backups/<file>.dump`.

## Releasing a new Android APK
The landing page's download button and the app's "Update available" prompt
both use `public/downloads/resq-lipa.apk` (git-ignored, uploaded by hand).
1. Raise `version:` in `resq_lipa_mobile/pubspec.yaml` (e.g. `1.1.0+2` to
   `1.2.0+3`). The number after `+` is the build number and must always go up.
2. Build: `flutter build apk --release --dart-define=API_BASE_URL=https://resqlipa.online`
3. Upload it to the server:
   1. On your laptop, go to `resq_lipa_mobile/build/app/outputs/flutter-apk/`
      and rename `app-release.apk` to `resq-lipa.apk`.
   2. cPanel > **File Manager** > open `resqlipa_repo/resq_lipa_api/public/downloads/`
      (create the `downloads` folder the first time).
   3. Click **Upload**, tick **Overwrite existing files**, and choose
      `resq-lipa.apk`. (Renaming in File Manager doesn't work here: it
      refuses a name that already exists.)
   4. Back in File Manager, check `resq-lipa.apk` shows today's date and
      about 53 MB.
4. Server: `cd ~/resq_lipa_api && php artisan app:release 3 --notes="What changed"`
   (the build number from step 1). Add `--min=3` to force older builds to
   update before they can use the app.

Apps check for updates each time they start. Server-only changes (web,
API, AI) don't need a new APK.

## Rollback / troubleshooting notes
- App errors: `storage/logs/laravel.log` on the server. `LOG_LEVEL=error`
  hides warnings (e.g. "FCM is not configured"); set it to `warning` and run
  `php artisan config:cache` while debugging.
- No push notifications: check `FIREBASE_CREDENTIALS` in `.env` is spelled
  right and the file exists (`php artisan tinker --execute='dump(config("services.firebase"))'`).
- Reports not reaching officials / "not assigned to your barangay": the
  barangays table is empty. Run `php artisan db:seed --class=BarangaySeeder --force`
  and `php artisan cache:clear`.
- Update prompt stuck on "Update required" after installing: the uploaded
  APK is older than `--min`. Upload the right build, or run
  `php artisan app:release <build> --min=0`.
- Server-level errors (500s before Laravel even loads): cPanel > **Errors**
  log, or `~/logs/resqlipa.online/error_log` depending on server layout.
- If something's broken and you want to abandon the trial: cancel/disable
  auto-renew in the Namecheap billing dashboard **before** the 30-day trial
  ends, so you're not charged. Check the exact trial end date on the order
  confirmation email.

## Swapping to a permanent domain later
`resqlipa.online` is a cheap placeholder for now. When you buy the real
domain, these are the only things that reference it and need updating:
- `.env` on the server: `APP_URL`, `MAIL_FROM_ADDRESS`
- Re-create the `public_html` symlink pointed at the new project location, same idea as step 3
- cPanel > SSL/TLS Status: run AutoSSL for the new domain
- Rebuild the mobile app with the new `--dart-define=API_BASE_URL=https://yournewdomain`
  and re-release it (existing installs keep working against the old domain
  until they update — plan for some overlap, or keep `resqlipa.online`
  pointed at the same server as a redirect)
- If you registered `resqlipa.online` only to test hosting fit and don't
  plan to keep it, remember to turn off its own auto-renew too.
