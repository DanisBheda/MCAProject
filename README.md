# Aurelia Exports (local XAMPP demo)

This PHP/MySQL project is intended for local educational use with XAMPP. It uses
PHP pages and shared partials, JSON files for the product catalog, MySQL for
accounts/prices/orders/inquiries, and separate storefront/admin styles and
scripts.

## Local setup

1. Copy the project into `C:\xampp\htdocs\MCAProject`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Before importing or updating `database.sql`, export the `aurelia_exports`
   database from phpMyAdmin (or use `mysqldump`) so the local data can be
   restored if needed. Import `database.sql` in phpMyAdmin; its table and
   column checks are repeatable and do not delete existing rows.
4. Open `http://localhost/MCAProject/`. Database settings default to the
   standard local XAMPP setup; optional `AURELIA_DB_HOST`, `AURELIA_DB_NAME`,
   `AURELIA_DB_USER`, and `AURELIA_DB_PASSWORD` environment variables are
   supported.
5. To use admin quote emails, configure the Gmail app password as described
   below. The rest of the site works without email configured.

## Gmail quote email setup (optional)

The previously hardcoded Gmail app password must be considered compromised:
revoke it in the Google account and create a replacement app password. Do not
put the replacement in project files, source control, or this example.

In XAMPP's Apache configuration, add the following directive inside the
applicable `<Directory "C:/xampp/htdocs">` block in
`C:\xampp\apache\conf\extra\httpd-xampp.conf` (the value shown is only a
placeholder):

```apache
SetEnv AURELIA_GMAIL_APP_PASSWORD "REPLACE_WITH_YOUR_NEW_GOOGLE_APP_PASSWORD"
```

Save the local Apache configuration and restart Apache in the XAMPP Control
Panel. The PHP mail helper reads this variable using `getenv()`. If it is
missing, quote sending reports that email is not configured. Never replace
the placeholder in the tracked project example; set the actual value only in
your local Apache configuration.

## Current demonstration limitations

- Customer passwords are stored as entered to retain the project's
  educational authentication behavior. Use only disposable local accounts
  and passwords.
- Admin sign-in retains the built-in demonstration fallback. Do not expose
  this installation to other users or the public internet.
- Before real-world use, authentication, payment handling, hosting
  configuration, logging, privacy/data retention, and administrator access
  would need a thorough security and operational redesign.
