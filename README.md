# Taj Traders - Laravel retail store

Laravel 11 + MySQL + Bootstrap 5 (CDN, no npm build needed).

## Install
Requirements: PHP 8.2+, Composer, MySQL.

    unzip taj-traders.zip && cd taj-traders-package
    DB_NAME=taj_traders DB_USER=root DB_PASS=yourpass ./install.sh
    cd taj-traders && php artisan serve

The installer creates a fresh Laravel 11 app, copies the Taj Traders files over it, configures MySQL and
the Asia/Kolkata timezone, runs migrations + seeders, and links storage.

### Manual install (Windows / no script)
1. `composer create-project laravel/laravel:^11.0 taj-traders`
2. Copy everything inside `overlay/` into the project (overwrite when asked).
3. In `.env`: set MySQL `DB_*` values, `APP_NAME="Taj Traders"`, `APP_TIMEZONE=Asia/Kolkata`.
4. In `config/app.php` set `'timezone' => 'Asia/Kolkata'`.
5. `php artisan key:generate && php artisan migrate --seed && php artisan storage:link && php artisan serve`

## Test logins
| Area | URL | Email | Password |
|---|---|---|---|
| Admin | /admin/login | admin@tajtraders.test | Admin@12345 |
| Customer | /login | customer@tajtraders.test | Customer@123 |

Change the admin password from Admin > My profile before going live.

## Store details
Edit `config/store.php` (phone, email, address, support hours) - used in header and footer.

## Password reset emails
By default `MAIL_MAILER=log`, so reset links are written to `storage/logs/laravel.log`.
Set real SMTP values in `.env` for production.

## How security is handled
- Separate guards and tables: `web` -> `users` (customers), `admin` -> `admins`. A customer login never grants admin access and vice versa.
- Every form has CSRF protection; all input is validated server-side; output is escaped by Blade.
- Passwords are hashed; login routes are rate-limited; sessions are regenerated on login.
- Deactivated customers cannot log in and are signed out on their next request.
- Product images: only JPG/PNG/WebP up to 2 MB, saved under random names in `storage/app/public/products`.
- Checkout locks stock rows in a DB transaction so the same unit can't be sold twice; cancelling returns stock.

## Structure
- `routes/web.php` - storefront, customer area, `/admin/*`
- `app/Http/Controllers` (+ `Admin/`, `Auth/`), `app/Models`
- `database/migrations`, `database/seeders/DatabaseSeeder.php` (sample products and logins)
- `resources/views` (customer) and `resources/views/admin`
- `public/css/taj.css`, `public/images/logo.svg`
