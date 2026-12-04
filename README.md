# NIVAL Travel & Tours

A PHP/MySQL travel and tours website with package enquiries, booking management, and optional email notifications.

## Requirements

- XAMPP with PHP, Apache, and MySQL
- Composer

## Run locally with XAMPP

1. Clone or copy this project into `C:\xampp\htdocs\nival`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Install PHP dependencies from the project directory:

   ```powershell
   composer install
   ```

4. Import `database.sql` in phpMyAdmin at `http://localhost/phpmyadmin`.
5. Copy `config.local.php.example` to `config.local.php` and set the local database connection values. Do not commit or share `config.local.php`.
6. Configure an admin password in PowerShell:

   ```powershell
   .\setup-admin.ps1 -ConfigPath 'C:\xampp\htdocs\nival\config.local.php'
   ```

7. Open `http://localhost/nival/index.html`. Review enquiries at `http://localhost/nival/admin.php`.

## Email notifications

Email is optional. For Gmail, enable 2-Step Verification and create an App Password. Then run:

```powershell
.\setup-smtp.ps1
```

The script saves SMTP settings in the local `config.local.php` and sends a test email. Enter the App Password only into the hidden local prompt; never put it in source code or commit it.

## Security and hosting

- `config.local.php` contains private database and SMTP settings and is excluded from Git.
- `vendor/` is excluded; recreate it with `composer install`.
- Do not commit customer enquiries, credentials, or database exports containing live customer data.
- GitHub Pages cannot run PHP or MySQL. Use a PHP-capable web host to deploy the booking system.
