<p align="center">
  <img src="resq_lipa_api/public/images/resq-lipa-logo.png" alt="ResQ-Lipa logo" width="140">
</p>

<h1 align="center">ResQ-Lipa</h1>

<p align="center">
  <b>An Incident Reporting and Analytics System with NLP-Based Auto-Classification<br>
  for Emergency Response Decision Support in Lipa City</b>
</p>

<p align="center">
  <a href="https://resqlipa.online">Website</a> ·
  <a href="https://resqlipa.online/#download">Download the Android app</a> ·
  <a href="DEVELOPER_GUIDE.md">Developer Guide</a>
</p>

---

ResQ-Lipa lets residents of Lipa City report incidents from their phones and helps barangay officials and the
city's disaster risk reduction office (CDRRMO) monitor, review, and analyze those reports in one place.
Each report's text description is classified automatically (English, Tagalog, or Taglish) so that officials can
see what kind of incident it is as soon as it arrives.

## Features

**Mobile app (Android) for residents**
- Incident reporting with a text description, optional photos, and the location from GPS or a map pin
- A reference number for every report, status tracking under *My Reports*, and push notifications on updates
- Registration with an ID photo and a selfie with a live-person check; barangay approval of new residents
- Emergency hotline shortcuts for urgent situations

**Mobile app and web portal for barangay officials**
- Reports routed automatically to the barangay where the incident happened
- Status updates (Pending, Reviewing, Resolved, Dismissed) with remarks that notify the resident
- Review of new resident registrations

**Web portal for administrators (CDRRMO / LGU)**
- Dashboard with KPI counts, incident trends, and charts by category and barangay
- Interactive map with barangay boundaries and incident clusters
- Filters by date, category, barangay, and status, with Excel and PDF export
- Seven-day outlook and busiest times, plus category-based recommendations in exported reports
- Staff account management and activity logs

**Automatic classification**
- A Multinomial Naive Bayes model (scikit-learn, TF-IDF features) sorts each report into one of 12 categories:
  Accident, Crime / Theft, Earthquake, Fire, Flood, Hazardous Material, Medical Emergency, Missing Person,
  Natural Disaster, Power Outage, Traffic Obstruction, and False Report
- 98.30% accuracy and a weighted F1-score of 98.29% on 13,088 held-out records of the prepared dataset
- Reports the model is unsure about (below 75% confidence) are re-checked in the background by Google Gemini

## Tech stack

| Part | Technology |
| --- | --- |
| Backend and web portal | Laravel 13 (PHP 8.3+), Blade, Tailwind CSS, Vite, Laravel Sanctum |
| Database | PostgreSQL |
| Mobile app | Flutter (Dart), Android 7.0 or higher |
| Classification | Python, scikit-learn, pandas |
| AI re-check | Google Gemini API |
| Push notifications | Firebase Cloud Messaging |
| Hosting | Shared hosting with cPanel (resqlipa.online) |

## Repository layout

| Folder | What it contains |
| --- | --- |
| [`resq_lipa_api/`](resq_lipa_api) | Laravel backend: REST API for the mobile app, the web portal, and the public landing page |
| [`resq_lipa_api/ml/`](resq_lipa_api/ml) | Training data, training script, and prediction script of the text classifier |
| [`resq_lipa_mobile/`](resq_lipa_mobile) | Flutter mobile app for residents and barangay officials |

## Getting started

Setting up a local copy takes a few one-time steps (database, `.env`, the classifier model, and Firebase files
that are not stored in git). Follow the **[Developer Guide](DEVELOPER_GUIDE.md)** for the full list. In short:

```bash
# Backend
cd resq_lipa_api
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan db:seed --class=BarangaySeeder
php artisan storage:link
pip install -r ml/requirements.txt
python ml/train_model.py
php artisan serve --host=0.0.0.0

# Mobile app (in another terminal)
cd resq_lipa_mobile
flutter pub get
flutter run
```

Deployment to the production server is described in [`resq_lipa_api/DEPLOYMENT.md`](resq_lipa_api/DEPLOYMENT.md).

## About

ResQ-Lipa is a capstone project for the Bachelor of Science in Information Technology – Business Analytics Track,
College of Informatics and Computing Sciences, Batangas State University – The National Engineering University,
Lipa Campus (2026).

**Developers:** Aaron Vladimir V. De Castro, Vanjo E. Rodriguez, John Reindel I. Ison
