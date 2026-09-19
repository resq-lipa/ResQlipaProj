# ResQ-Lipa Developer Guide

Everything you need to set up, run and maintain ResQ-Lipa on a new machine, plus the
one-time steps that are easy to miss because they are **not** stored in git.

> **Quick checklist for a fresh clone** (details below):
> `composer install` → `npm install` → copy `.env` → `php artisan key:generate` →
> `php artisan migrate` → `php artisan db:seed` → `php artisan db:seed --class=BarangaySeeder` →
> `php artisan storage:link` → set up the ML model → add Firebase files → set `config.dart` IP → `flutter pub get`.

---

## 1. Project layout

| Folder | What it is |
| --- | --- |
| `resq_lipa_api/` | Laravel backend: REST API for the mobile app, the web portal (admin + officials), and the public landing page at `/`. |
| `resq_lipa_api/ml/` | Python text classifier (scikit-learn) that suggests an incident category and flags possible false reports. |
| `resq_lipa_mobile/` | Flutter app for residents and barangay officials (Android; also runs in Chrome for testing). |

Roles: **resident** (mobile), **official** (mobile + web portal), **admin** (web portal only).

---

## 2. Prerequisites

| Tool | Version used | Notes |
| --- | --- | --- |
| PHP | 8.3+ (tested on 8.5) | Enable `pdo_pgsql` and `pgsql` in `php.ini`. XAMPP's PHP works. |
| Composer | 2.x | |
| PostgreSQL | any recent | The database is **PostgreSQL**, not MySQL. Create a database named `resq_lipa`. |
| Node.js | 20+ (tested on 24) | For Vite / Tailwind (web styling). |
| Python | 3.10+ (tested on 3.13) | For the ML classifier. `pip install -r resq_lipa_api/ml/requirements.txt` |
| Flutter | 3.44+ (Dart 3.12+) | Plus Android SDK and a phone with USB debugging, or an emulator. |

---

## 3. Backend setup (`resq_lipa_api`)

Run these once, from inside `resq_lipa_api/`:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Edit `.env` (see [section 5](#5-env-reference)), especially the `DB_*` and `MAIL_*` values. Then:

```bash
php artisan migrate
php artisan db:seed
php artisan db:seed --class=BarangaySeeder
php artisan storage:link
```

Why each step matters:

- **`db:seed`** creates the test accounts (see [section 7](#7-test-accounts)).
- **`db:seed --class=BarangaySeeder`** is **not** included in `db:seed`. It fills the 72 Lipa City barangays that report routing depends on. Without it, reports are not routed to any barangay.
- **`storage:link`** creates `public/storage`, which serves uploaded files. Without it, **profile photos and report photos show as blank placeholders** even though uploads "succeed". The link is local to each machine and is not in git.

### ML classifier (required for automatic categories)

The backend runs `storage/app/ml/predict.py` with `storage/app/ml/model.pkl`. That folder is **gitignored**, so a fresh clone does not have it. Create it by training once:

```bash
pip install -r ml/requirements.txt
python ml/train_model.py
```

`train_model.py` trains on `ml/training_data.csv`, writes `ml/model.pkl` + `ml/metrics.json`, and copies `model.pkl` and `predict.py` into `storage/app/ml/`.

> ⚠️ **After pulling changes to anything in `ml/`**, re-run `python ml/train_model.py` (or copy `ml/model.pkl` and `ml/predict.py` into `storage/app/ml/`). Otherwise the backend keeps using the old model.

Quick test: `python storage/app/ml/predict.py "may sunog sa bahay"` should print `{"category": "Fire", ...}`.

If Python is not on your PATH, set `NLP_PYTHON_PATH` in `.env`. The backend also auto-detects a `.venv/` or `venv/` inside `resq_lipa_api/`.

### Firebase (push notifications)

- **Backend:** put the Firebase service-account key at `storage/app/firebase-service-account.json` (gitignored), and set `FIREBASE_CREDENTIALS` in `.env` to its **full path on your machine**. Get the key from Firebase Console → Project settings → Service accounts → Generate new private key. Ask the team lead for the project's existing key instead of generating a new one.
- **Mobile:** `resq_lipa_mobile/android/app/google-services.json` is already in git.

Without the service-account key, the app still works; push notifications just don't send. In-app notifications still appear.

---

## 4. Mobile setup (`resq_lipa_mobile`)

```bash
flutter pub get
```

**Point the app at your laptop.** Open `lib/config.dart` and set the Android IP to your laptop's current Wi-Fi IP (find it with `ipconfig`, "IPv4 Address"). The phone and laptop must be on the same network.

```dart
return 'http://192.168.x.x:8000';   // your laptop's IP
```

Chrome (web) builds use `http://localhost:8000` automatically.

> Your IP changes when you switch networks. If the app suddenly can't connect, check `config.dart` first.
> If it still can't connect, allow `php` through Windows Firewall on port 8000.

---

## 5. `.env` reference

| Key | What it does | Needed for |
| --- | --- | --- |
| `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE=resq_lipa`, `DB_USERNAME`, `DB_PASSWORD` | PostgreSQL connection | Everything |
| `APP_KEY` | Generated by `php artisan key:generate` | Sessions / encryption |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS` | Outgoing email (e.g. Gmail SMTP with an App Password) | Email codes for sign-up, forgot password, change password, delete account. With `MAIL_MAILER=log` the codes are written to `storage/logs/laravel.log` instead of sent. |
| `FIREBASE_CREDENTIALS` | Full path to the service-account JSON | Push notifications |
| `FIREBASE_PROJECT_ID` | Firebase project id (`resq-lipa`) | Push notifications |
| `NLP_PYTHON_PATH` | Path to `python.exe` if not on PATH | ML classifier |
| `NLP_GEMINI_FALLBACK_THRESHOLD` | Below this ML confidence, ask Gemini instead (default `0.60`) | AI fallback |
| `GEMINI_FALLBACK_ENABLED` | `true` to enable the Gemini fallback (default `false`) | AI fallback |
| `GEMINI_API_KEY` | Google AI Studio API key | AI fallback |
| `GEMINI_MODEL`, `GEMINI_TIMEOUT` | Model name and timeout in seconds | AI fallback |

Never commit `.env` or API keys.

---

## 6. Running the project (daily)

Terminal 1, in `resq_lipa_api/` (web styling hot reload):
```bash
npm run dev
```

Terminal 2, in `resq_lipa_api/` (API + web; `0.0.0.0` lets your phone reach it):
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Terminal 3, in `resq_lipa_mobile/` (phone connected over USB):
```bash
flutter run
```

To test two roles at once (e.g. resident on the phone, official in Chrome), run a second copy in Chrome:
```bash
flutter run -d chrome
```

URLs:
- Landing page: `http://localhost:8000/`
- Web portal login: `http://localhost:8000/login` (admins and officials only)

---

## 7. Test accounts

Created by `php artisan db:seed` (`database/seeders/UserSeeder.php`):

| Role | Username | Email | Password | Where |
| --- | --- | --- | --- | --- |
| Admin | `resqlipa` | admin@resqlipa.com | `resqlipaadmin` | Web portal |
| Official | `juan` | juan@email.com | `password` | Web portal + mobile |
| Resident | `maria` | maria@email.com | `password` | Mobile |

Change these before any real deployment.

---

## 8. What each feature needs

| Feature | Needs |
| --- | --- |
| Profile photos / report photos | `php artisan storage:link` |
| Sign-up, forgot password, change password, delete account | Working `MAIL_*` settings (or read codes from `storage/logs/laravel.log` with `MAIL_MAILER=log`) |
| Reports routed to the right barangay | `php artisan db:seed --class=BarangaySeeder` |
| Automatic category + false-report flag | Python deps + `storage/app/ml/model.pkl` and `predict.py` (run `python ml/train_model.py`) |
| Gemini AI fallback for low-confidence reports | `GEMINI_FALLBACK_ENABLED=true` + `GEMINI_API_KEY` |
| Push notifications | Firebase service-account JSON + `FIREBASE_CREDENTIALS` |
| Web portal styling | `npm run dev` running, or `npm run build` once |
| Phone can reach the API | Correct IP in `lib/config.dart`, `--host=0.0.0.0`, firewall allows port 8000 |

---

## 9. ML maintenance

Improve the classifier by adding rows to `ml/training_data.csv`, then retrain:
```bash
python ml/train_model.py
```
Check `ml/metrics.json` for accuracy per category.

When Gemini handles a low-confidence report, the result is saved as an **AI training sample** for review. Admin commands:

```bash
php artisan ml:list-ai-samples                  # pending samples (use --status=approved etc.)
php artisan ml:approve-ai-sample 12             # approve (add --category="Fire" to correct it)
php artisan ml:reject-ai-sample 12              # reject
php artisan ml:export-approved-ai-samples       # append approved samples to training_data.csv (--dry-run to preview)
python ml/train_model.py                        # retrain with the new rows
```

---

## 10. Handy commands

```bash
# After pulling: apply new migrations and clear cached config/views
php artisan migrate
php artisan optimize:clear

# Make a bcrypt password hash (to paste into the database)
php artisan tinker --execute="echo Hash::make('your-password-here');"

# Set a user's password directly (the model hashes it for you)
php artisan tinker --execute="App\Models\User::where('username', 'maria')->first()->update(['password' => 'newpassword1']);"

# Production build of the web styling (no need for `npm run dev`)
npm run build

# Backend tests
php artisan test
```

---

## 11. Troubleshooting

| Problem | Cause / fix |
| --- | --- |
| Photo "saves" but shows a blank placeholder after re-login | `public/storage` link missing. Run `php artisan storage:link`. |
| Phone app can't connect / times out | Wrong IP in `lib/config.dart`, laptop and phone on different networks, server not started with `--host=0.0.0.0`, or Windows Firewall blocking port 8000. |
| Categories look wrong or outdated | `storage/app/ml/` has an old model. Run `python ml/train_model.py`. |
| No verification-code emails | Check `MAIL_*` in `.env`. With Gmail, use an App Password, not your normal password. |
| Web portal has no styling | Run `npm run dev` (or `npm run build`). |
| `could not find driver` when running `php artisan test` | Tests use SQLite in memory. Enable `pdo_sqlite` and `sqlite3` in `php.ini`. |
| Reports not assigned to any barangay | Run `php artisan db:seed --class=BarangaySeeder`. |
| `linux/`, `windows/`, `macos/` plugin files show as modified after a Flutter build | Line endings only; `.gitattributes` handles this. If they still show a real change, it's because a package in `pubspec.yaml` changed; commit them together with `pubspec.yaml` and `pubspec.lock`. |
| Launcher icon didn't change on the phone | Uninstall the app, then `flutter run` again. |

---

## 12. Where things live

| Thing | Location |
| --- | --- |
| Landing page | `resq_lipa_api/resources/views/landing.blade.php` (route: `/` in `routes/web.php`) |
| **App download link (placeholder)** | `$appDownloadUrl` at the top of `landing.blade.php` |
| Landing page app screenshots | `resq_lipa_api/public/images/screens/` |
| Web portal pages | `resq_lipa_api/resources/views/modules/` |
| API routes | `resq_lipa_api/routes/api.php` |
| Mobile API base URL | `resq_lipa_mobile/lib/config.dart` |
| Emergency hotline numbers (mobile) | `resq_lipa_mobile/lib/hotlines.dart` |
| System Policy & Terms text | `resq_lipa_mobile/lib/system_policy_page.dart` |
| Shared mobile colors / styles / logo | `resq_lipa_mobile/lib/widgets/app_ui.dart` |

---

## 13. Git conventions

- Work on the `Feature` branch; `main` is the stable branch.
- Start commit messages with the part you changed: `mobile: ...`, `web: ...`, or `web + mobile: ...`.
- Don't commit `.env`, API keys, `storage/app/firebase-service-account.json`, or anything under `storage/app/ml/`.
