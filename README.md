# Fashion DSMS — Digital Sample Management System

Fashion brands waste **$50B/year** on physical samples. Fashion DSMS replaces them with AI-generated images and a collaborative approval workflow — from sketch to sign-off, digitally.

**Built for the Perfect Corp Hackathon** — leveraging Perfect Corp's visual AI to eliminate fashion's most expensive, wasteful, and slow tradition.

---

## Tech Stack

- **Backend:** Vanilla PHP (no framework)
- **Frontend:** Bootstrap 5.3, jQuery 3.7, Font Awesome 6
- **Database:** MySQL (utf8mb4)
- **AI Engine:** [Perfect Corp YouCam API](https://yce.perfectcorp.com/document/index.html) — AI Clothes Virtual Try-On
- **Font:** [Outfit](https://fonts.google.com/specimen/Outfit) (Google Fonts)

## Features

- **Digital Sample Creation** — Upload tech packs, generate AI renders
- **Virtual Try-On** — AI Clothes powered by Perfect Corp API
- **Version Tracking** — Every render iteration is logged
- **Annotation System** — Pin comments directly on rendered images
- **Review Workflow** — Submit for review, approve/reject/request revisions
- **Project Management** — Organize samples into collections/seasons
- **Role-Based Access** — Designer, Reviewer, Admin roles
- **Mobile-First UI** — Native app feel with bottom navigation on mobile

## Setup

### 1. Requirements

- PHP 8.0+ with `curl`, `pdo_mysql` extensions
- MySQL 5.7+ or MariaDB 10.3+
- A [Perfect Corp YouCam API key](https://yce.makeupar.com/api-console/en/api-keys/)

### 2. Database

Create the database and tables by importing the schema:

```bash
mysql -u root -p < db_schema.sql
```

### 3. Configuration

Edit `config.php` and update:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'fashiondsms');
define('DB_USER', 'root');
define('DB_PASS', '');

define('PERFECTCORP_API_KEY', 'your_api_key_here');
```

### 4. Run

Start the PHP built-in server:

```bash
php -S localhost:8000
```

Open [http://localhost:8000](http://localhost:8000) in your browser.

### 5. First Use

1. Register a new account at `/auth_register.php`
2. A default project is created automatically
3. Create your first digital sample from the dashboard
4. Generate an AI render (requires a valid Perfect Corp API key)
5. Submit for review, annotate, and collaborate

## File Structure

```
fashiondsms/
├── config.php              # DB connection, API key, helpers
├── db_schema.sql           # MySQL schema
├── header.php              # Shared header (sidebar, topbar)
├── footer.php              # Shared footer (bottom nav, scripts)
├── index.php               # Entry point (redirect)
├── app.css                 # Global stylesheet
├── app.js                  # Global JavaScript
├── api_helpers.php         # Reusable Perfect Corp API functions
├── .htaccess               # Apache security rules
│
├── auth_login.php          # Login page
├── auth_register.php       # Registration page
├── auth_logout.php         # Logout handler
│
├── dashboard.php           # Main dashboard
├── sample_list.php         # Sample grid with filters
├── sample_create.php       # Create new sample (upload tech pack)
├── sample_view.php         # Sample detail (render, annotations, versions)
├── sample_api.php          # Backend API handler (Perfect Corp)
│
├── tryon_page.php          # Standalone virtual try-on
├── tryon_api.php           # Try-on AJAX polling handler
│
├── review_list.php         # Review queue
├── review_action.php       # Review decision page
│
├── project_list.php        # Project list
├── project_create.php      # Create new project
├── settings.php            # Profile & API settings
│
└── uploads/                # Uploaded images (auto-created)
```

## Color Palette

| Role       | Color     |
|------------|-----------|
| Primary    | `#F23B77` |
| Secondary  | `#212529` |
| Background | `#FFFFFF` |

---

*$5 per digital render vs $500 per physical sample. The math does the selling.*
