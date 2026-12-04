NIVAL TRAVEL AND TOURS WEBSITE

Local setup (PHP and MySQL required):
1. Install XAMPP, start Apache and MySQL, and copy the project files into C:\xampp\htdocs\nival. Run `composer install` in the project folder to install the `vendor` dependencies.
2. Open phpMyAdmin at http://localhost/phpmyadmin and import database.sql. This creates the nival_travel database and booking_inquiries table.
3. Copy config.local.php.example to config.local.php. Set the MySQL connection details. Keep config.local.php private; it is excluded from version control and blocked from direct web access.
4. Configure the admin password locally in PowerShell:
   & 'C:\Users\DELL\Downloads\Nival_Travel_and_Tours_Website (2)\setup-admin.ps1' -ConfigPath 'C:\xampp\htdocs\nival\config.local.php'
   The script asks for the password twice without displaying it, requires at least 14 characters, and writes only its hash into the local config. Never share your password or config.local.php in chat.
5. Open http://localhost/nival/index.html. Booking requests are posted to submit-booking.php and saved to the booking_inquiries table.
6. Open http://localhost/nival/admin.php to review requests and update their status.

Email notifications:
- PHPMailer is included through Composer. Keep composer.json, composer.lock and vendor/ together when deploying.
- Notifications are disabled until SMTP is configured. Add mail_host, mail_port, mail_username, mail_password, mail_encryption, mail_from and mail_to to config.local.php. Use credentials from your chosen email provider; never put the password in website code or send it in chat.
- For Gmail, enable 2-Step Verification and create an App Password in the Google Account security settings. Do not use the regular Gmail password. To configure the XAMPP installation, run `& 'C:\Users\DELL\Downloads\Nival_Travel_and_Tours_Website (2)\setup-smtp.ps1'` in PowerShell; the script prompts for the App Password without displaying it and updates `C:\xampp\htdocs\nival\config.local.php`.
- The SMTP account must permit authenticated SMTP with TLS or SSL. Configure its approved sender address as mail_from. If mail_to is blank, notifications go to vinlettanzania@gmail.com.
- If SMTP is missing or delivery fails, the booking is still saved and the customer is told to keep the reference. Check the PHP error log for the delivery failure and review the enquiry in admin.php.
- Never copy config.local.php from one installation to another or publish it.

Pages:
- index.html, about.html, services.html, destinations.html, packages.html, contact.html, privacy.html and terms.html are static pages.
- book.php creates a CSRF-protected session for the booking form.
- package-catalog.php supplies the allow-listed package details used by the package enquiry form.
- database.sql creates the MySQL database and booking table.
- config.php reads local or environment configuration. Never publish real database credentials.
- admin.php shows all-time enquiry totals by status and lets signed-in staff search or filter the latest 200 requests.

Before publishing:
- Confirm sample routes, durations, inclusions and prices before presenting draft journey ideas as confirmed offers.
- Verify the published phone and email, and confirm the WhatsApp number remains active. Add an office address and direct Instagram URL only after confirming them.
- Publish only genuine customer reviews with permission, and verified company or guide credentials.
- Have the draft privacy notice and booking terms reviewed against Nival's actual business, hosting, retention and supplier practices.
- Package enquiries do not ask for a group size; the admin dashboard displays this as "Group size not specified".
- For compatibility with the current database schema, package enquiries store a traveller count of 0 to mean "not specified"; the admin page does not display it as a real group size.
- Use HTTPS and a dedicated MySQL user with only the required database permissions.
- Obtain approval to use the logo and publish the website on behalf of the company.

Booking requests are only saved when PHP, PDO MySQL, the MySQL database and private configuration are set up correctly. The admin page requires a configured password hash. The homepage slideshow advances automatically, can be paused or resumed with its on-screen control, and respects the visitor's reduced-motion preference. Photography is stored locally in the project.
