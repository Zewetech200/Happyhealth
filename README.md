# Happy Health

A web-based healthcare management application built with **PHP** and **MySQL**, featuring user authentication, patient/health record management, and PDF report generation via **TCPDF**.

## Features

- **Authentication**: User login, registration, and session management (`auth.php`, `logout.php`).
- **Modular Pages & Includes**: Organized page views (`pages/`), reusable layout/components (`includes/`), and static assets (`assets/`).
- **PDF Generation**: Built-in **TCPDF** library (`tcpdf/`) for generating downloadable PDF documents.
- **File Uploads**: Support for uploaded files (`uploads/`).
- **Database Schema**: Included SQL dump (`happy_health.sql`) for quick local setup.

## Tech Stack

- **Backend**: PHP
- **Database**: MySQL
- **PDF Library**: TCPDF

## Project Structure

```text
happyhealth/
├── assets/             # CSS, JS, and image assets
├── includes/           # Shared PHP includes (headers, footers, helpers)
├── pages/              # Application pages
├── tcpdf/              # TCPDF library for PDF generation
├── uploads/            # Uploaded files directory
├── about.php           # About page
├── auth.php            # Authentication handler
├── config.php          # Database & site configuration
├── happy_health.sql    # MySQL database schema and seed data
├── index.php           # Application entry point
└── logout.php          # Session logout handler
```

## Local Setup (XAMPP / WAMP / Laragon)

1. **Clone the repository**
   ```bash
   git clone https://github.com/Zewetech200/Happyhealth.git
   ```
   Place the folder inside your web server root (e.g., `C:\xampp\htdocs\happyhealth`).

2. **Create the database**
   - Open **phpMyAdmin** (or MySQL CLI).
   - Create a database named `happy_health`.
   - Import `happy_health.sql` into `happy_health`.

3. **Configure `config.php`**
   Update the database credentials and `BASE_URL` in `config.php` if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'happy_health');
   define('BASE_URL', 'http://localhost/happyhealth/');
   ```

4. **Run the application**
   Start Apache and MySQL, then open `http://localhost/happyhealth/` in your browser.
