# WCC Key Register

Requires PHP 8.1+ with `pdo_sqlite` enabled, a writable `private/` directory, and HTTPS for deployment.

## Configure password

Generate a password hash locally:

```sh
php -r 'echo password_hash("CHANGE-THIS-PASSWORD", PASSWORD_DEFAULT), PHP_EOL;'
```

Set the resulting hash as the `KEYREGISTER_PASSWORD_HASH` environment variable in your PHP server configuration. Do not commit passwords or hashes to Git.

For local testing on Linux/macOS:

```sh
export KEYREGISTER_PASSWORD_HASH='PASTE_GENERATED_HASH_HERE'
php -S 127.0.0.1:8000
```

On Windows PowerShell:

```powershell
$env:KEYREGISTER_PASSWORD_HASH='PASTE_GENERATED_HASH_HERE'
php -S 127.0.0.1:8000
```

Open http://127.0.0.1:8000/index.php.

**Production:** Point the web server's document root to this folder, use HTTPS, and DENY all HTTP access to `/private/`. The included `.htaccess` protects the directory on Apache with overrides enabled; Nginx and other servers need their own deny rule. Prefer placing the SQLite database outside the public document root. Restrict access to the PHP app itself.

## Backup

Use **Download JSON backup** for an indented, readable text file. Commit backups to a **private** Git repository only. JSON contains names, key numbers and access history. Do not commit `private/keyholders.sqlite` or any passwords. The **Restore backup** form replaces the database in one transaction.

## Behaviour

- A physical key can have only one active allocation.
- Reassigning closes the old allocation and opens a new one, preserving history.
- Additional-key checkboxes are recorded against each allocation. They are not separately inventoried or exclusivity-enforced.
- Historical dates are editable. The delete option is for correcting erroneous records, not routine returns.
- A seasonal term does not automatically imply a return deadline; no deadline is inferred.
- CSV is a current-register export; JSON includes all history.

For security, keep access restricted to authorised committee members and back up regularly. PHP's built-in development server is for local testing only, not public hosting.
