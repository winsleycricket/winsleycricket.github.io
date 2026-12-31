CLUB BAR TRAINING REGISTER - OFFLINE PHP / SQLITE
================================================

WHAT IT DOES
- One administrator login, with password hashing.
- Records all 12 supplied checklist acknowledgements.
- Stores trainee/trainer names, training date, declaration and both typed signatures.
- Displays searchable records and printable individual records.
- Exports records as CSV for Excel.
- Stores records locally in private/data/training.sqlite. No outside service is contacted.
- Once saved, training records are read-only in the interface.

REQUIREMENTS
PHP 8.1 or newer with pdo_sqlite enabled, and a browser.
PHP is needed locally even when you are not connected to the internet.

GET STARTED (WINDOWS, when PHP is installed and in PATH)
1. Unzip the folder somewhere private on the PC, e.g. C:\ClubTraining
2. Open Command Prompt in the extracted 'bar_training_app' folder.
3. Run: php setup.php
4. Choose a username and a strong password (minimum 12 characters).
   Note: the password is visible while typing at this setup prompt.
5. Run: php -S 127.0.0.1:8000 -t public
6. On the same computer, open http://127.0.0.1:8000 in a browser.
7. Sign in and select New training record.
8. Press Ctrl+C in Command Prompt to stop the local server.

The PHP standalone web server must ONLY bind to 127.0.0.1, never 0.0.0.0
or a public network. It is intended for a single trusted local machine.
Do not place the whole project under a public web root. If using Apache,
set DocumentRoot to the 'public' directory, keeping 'private' inaccessible.

RECORDS AND BACKUPS
Back up private/data/training.sqlite to encrypted offline storage regularly.
Close/stop the web server before copying the database file to ensure a
consistent backup. Store backups securely because data includes names.
To move records to another computer, copy the entire extracted project
including private/data/training.sqlite and run the server there.
Never rerun setup.php over an existing populated database: it will refuse.

SIGNATURE NOTE
The two signature text fields are typed acknowledgements, not captured
handwritten signatures or identity-verified electronic signatures. The
administrator is responsible for ensuring both parties actually acknowledge.

SECURITY NOTE
Local files, backups, and exported CSVs must be protected using OS disk
permissions and encryption. Login does not protect against someone with
file-system access to the SQLite file. The app is appropriate for an
isolated trusted machine, not an internet-facing production website.

The training statements have been reproduced from the provided checklist.
Review the actual CPC conditions, hours and club procedures before use.
