# HireSwipe – enhanced academic project (PHP + MySQL)

## Stack
- PHP 8.1+ (recommended), MySQL/MariaDB, PDO
- Bootstrap 5, Bootstrap Icons, JavaScript
- XAMPP on Windows

## Install in XAMPP
1. Extract `HireSwipe` into `C:\xampp\htdocs\HireSwipe\`.
2. Start Apache and MySQL from XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`.
4. For a fresh database, import `database/hireswipe_db.sql` first, then import `database/upgrade.sql`.
5. If the original database already exists, import only `database/upgrade.sql` (do not re-import the base SQL because it drops and recreates tables).
6. Check `config/database.php`: defaults are `127.0.0.1`, port `3306`, database `hireswipe_db`, user `root`, blank password. Change these if your XAMPP MySQL settings differ.
7. Open `http://localhost/HireSwipe/` and register an account.
8. Choose **Looking for Work** or **Looking for an Employee**. Use **Switch role** to create the other profile under the same account.

## Main implemented workflows
- Email/password registration, login, logout, password hashing and session protection.
- Employee/employer role selection and role switching.
- Employee profile: about, age, experience, salary, location, nationality, qualification, employment preference, preferred location, certificates/tickets, multiple industries, profile picture and CV upload.
- Employer profile: company details, email, contact number, location, industry, position, hiring description, employment preference, salary, job details and logo upload.
- Job search, keyword search, industry filters, job cards, interest/pass and applications.
- Employer job posting and management, candidate search/filter, applicant status updates and CV download restricted to the employer who owns the job.
- Interview listing and generated Jitsi meeting links after mutual interest.
- Notification centre and persistent notification preference switches.
- Profile viewing/editing, subscription-plan selection and phone OTP verification workflow.
- Interactive location selection with a map and address search.

## Optional external provider setup
The code supports provider configuration, but external accounts/credentials are not bundled:
- Google/Facebook OAuth: copy `config/local.sample.php` to `config/local.php`, add real client ID/secret values, and register `http://localhost/HireSwipe/oauth-callback.php` as the OAuth redirect URI in each provider console. Enable PHP cURL.
- SMS OTP: add Twilio Account SID, Auth Token and sender number to `config/local.php`. Without these credentials, local development shows a demo OTP on screen; this is not real phone delivery.
- Google Maps: add a Google Maps JavaScript API key and enable the required Maps JavaScript and Geocoding APIs. Without a key, the location screen uses OpenStreetMap/Leaflet as a no-key fallback.

## Important academic-demo limitations
- Subscription selection is recorded in MySQL, but no payment is charged. A real payment gateway needs a merchant account and keys.
- Jitsi meeting URLs are external links; HireSwipe does not host video meetings.
- The exact original Android/XML layouts referenced by names such as `signInFragment` and `ticketsFragment` were not supplied with this PHP project. This implementation maps the stated requirements into responsive PHP web pages. The `Tickets` fields are implemented as one certificate/licence detail set because the exact original multiple-field layout was not supplied.
- OAuth, SMS and Google Maps become provider-backed only after you add valid credentials. Do not submit demo OTP as evidence of real SMS delivery.
- No local XAMPP/MySQL server is available in this build environment, so database integration and real provider callbacks must be tested on your machine. PHP syntax checks are included in the delivery notes.

## Security notes
- Use HTTPS and secure environment variables for any public deployment.
- Uploads are stored outside direct web access; images are served through an authenticated endpoint and CV downloads are permission-checked.
- Restrict file size and extensions. Keep PHP, MySQL and dependencies updated.
- Use real provider credentials only in a private `config/local.php`; never commit it to a public repository.


## Premium UI refresh

This package includes a refreshed HireSwipe visual system: navy and gold branding, responsive navigation, modern cards, improved form controls, refined spacing, mobile breakpoints, and accessible focus states. Existing PHP routes and database structure have been retained. External fonts and Bootstrap assets load from their respective CDNs when internet access is available.


## Quick Google and Facebook login setup

The Google and Facebook buttons are already connected to `oauth-start.php` and `oauth-callback.php`. They will only authenticate users after provider credentials are added.

1. Copy `config/local.sample.php` to `config/local.php`.
2. Open `config/local.php` in a text editor and replace the placeholder values with your own provider credentials. Do not share the Client Secret or commit `config/local.php` to GitHub.
3. In Google Cloud Console, set the OAuth client type to **Web application** and add this exact Authorized redirect URI: `http://localhost/HireSwipe/oauth-callback.php`. Add `http://localhost` as an Authorized JavaScript origin. If your project folder or `BASE_URL` differs, use the exact callback URL formed by `BASE_URL . '/oauth-callback.php'` instead.
4. In Facebook for Developers, enable Facebook Login and add the same callback URL to **Valid OAuth Redirect URIs**. Configure the app's required privacy/contact details and make your account an app tester/developer while the app is in development mode.
5. Enable PHP cURL in XAMPP (`php.ini`, extension `curl`), restart Apache, then test the buttons.

Example `config/local.php` format (replace placeholders locally):

```php
<?php
putenv('HIRESWIPE_GOOGLE_CLIENT_ID=YOUR_GOOGLE_CLIENT_ID');
putenv('HIRESWIPE_GOOGLE_CLIENT_SECRET=YOUR_GOOGLE_CLIENT_SECRET');
putenv('HIRESWIPE_FACEBOOK_APP_ID=YOUR_FACEBOOK_APP_ID');
putenv('HIRESWIPE_FACEBOOK_APP_SECRET=YOUR_FACEBOOK_APP_SECRET');
```

**Important:** OAuth cannot be made functional using placeholder credentials. Google and Facebook must each issue their own app credentials, and the redirect URI must match exactly. If a Client Secret was pasted into a chat or shared publicly, regenerate it in the provider console before using it.
