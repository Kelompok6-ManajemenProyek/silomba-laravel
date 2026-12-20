# SILOMBA Laravel

This is the Laravel 12 application for SILOMBA. The legacy PHP-native
application code has been removed from the repository root.

## Local setup

- Use PHP 8.3 and Composer. The XAMPP PHP 8.0 runtime cannot run Laravel 12.
- Start the existing XAMPP MySQL service; the local `.env` points to the existing
  `silomba_db` database.
- The standalone PHP 8.3 installation needs its PDO MySQL extension enabled.
  From this folder, start the app with:

```powershell
C:\php83\php.exe -d extension_dir="C:\php83\ext" -d extension=php_pdo_mysql.dll -d upload_max_filesize=4M -d post_max_size=8M -S 127.0.0.1:8000 -t public server.php
```

Open `http://localhost:8000`. Keep using the same host consistently so browser
session cookies remain available. Do not run `php artisan migrate` against the
existing database; its schema is being reused and has not been changed.

## Migrated so far

- Login with username or email and registration for mahasiswa/PIC.
- Existing hashed passwords are supported. A legacy plaintext password is
  replaced with a secure hash after a successful login.
- PIC competition listing/details, participant management, certificate uploads,
  profile/password/photo settings, and notifications are available in Laravel.
- AKAMA can review submissions, browse participants and certificates, and view
  competition statistics.
- Students can browse and filter open competitions, view details, register,
  review registration history, and access their own certificates and profile.
- The user has tested the migrated role workflows in the browser. The shared
  database and uploaded files remain outside this Laravel application.
- Auth CSS, JavaScript, and logo are served from this application's `public`
  directory.

Run the feature tests with:

```powershell
C:\php83\php.exe artisan test
```
