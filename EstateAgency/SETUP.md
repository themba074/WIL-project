# Local setup

RealHome uses PHP with PDO MySQL and a local MySQL database. These instructions use XAMPP on Windows, but the same database settings apply to other PHP/MySQL setups.

## Requirements

- PHP 8.0 or later with `pdo_mysql` enabled.
- MySQL or MariaDB running locally.
- A PHP-capable web server such as Apache from XAMPP. Do not open the pages as `file://` URLs; PHP handlers need a web server.

## Install the database

1. Start Apache and MySQL from the XAMPP Control Panel.
2. Import `database/schema.sql` using phpMyAdmin's Import tab, or open Command Prompt / XAMPP Shell, change to the `EstateAgency` directory, and run:

   ```cmd
   cd /d C:\xampp\htdocs\EstateAgency
   C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
   ```

   If your MySQL root account has a password, include `-p` and enter it when prompted.

## Configure the application

1. Copy `.env.example` to `.env` in this directory.
2. Set `REALHOME_DB_HOST`, `REALHOME_DB_PORT`, `REALHOME_DB_NAME`, `REALHOME_DB_USER`, and `REALHOME_DB_PASSWORD` in `.env` to match your local MySQL account. The default example matches a standard XAMPP installation with an empty root password.
3. Keep `.env` private. It is excluded from Git and blocked from direct Apache requests by `.htaccess`.
4. Place `EstateAgency` under your web server document root, for example `C:\xampp\htdocs\EstateAgency`, then open `http://localhost/EstateAgency/`.

The site has no seed accounts. Register through **Register/Login**. Public registration always creates a `buyer_seller` account; agent access must be provisioned separately by a trusted administrator.

## Current behavior and limitations

- Contact form submissions are saved in `contact_messages`.
- Logged-in users can submit property details. New submissions are stored with `pending` status and are not automatically published on the static property pages.
- Property image uploads, listing review/publishing tools, and listing edit/delete are not part of the current implementation.
- Favorites remain in browser local storage and do not require an account.

## Troubleshooting

- If PHP reports that the MySQL driver is missing, enable `pdo_mysql` in the PHP configuration used by Apache and restart Apache.
- If a form reports a database error, confirm MySQL is running, `realhome_db` exists, and the `.env` values match the database account.
- PHP logs details for server-side database errors; the browser receives a generic error message rather than database credentials or raw SQL errors.
