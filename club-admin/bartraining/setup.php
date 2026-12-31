<?php
declare(strict_types=1);
require __DIR__ . '/private/bootstrap.php';
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Command line only.'); }
if (!extension_loaded('pdo_sqlite')) { exit("PHP PDO_SQLITE is not enabled. Enable it and try again.\n"); }
if (is_file(DB_FILE)) { exit("Database already exists. Setup does not overwrite it.\n"); }
echo "Club Bar Training Register initial setup\nAdministrator username [admin]: ";
$username = trim((string)fgets(STDIN));
if ($username === '') $username = 'admin';
if (strlen($username) > 80) exit("Username too long.\n");
echo "Administrator password (input visible): ";
$password = rtrim((string)fgets(STDIN), "\r\n");
if (strlen($password) < 12) exit("Use a password of at least 12 characters. No database has been created.\n");
if (!is_dir(DATA_DIR) && !mkdir(DATA_DIR, 0700, true) && !is_dir(DATA_DIR)) exit("Unable to create data directory.\n");
$pdo = new PDO('sqlite:' . DB_FILE, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE admins (id INTEGER PRIMARY KEY, username TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL);
CREATE TABLE records (
 id INTEGER PRIMARY KEY AUTOINCREMENT,
 trainee_name TEXT NOT NULL, trainer_name TEXT NOT NULL,
 training_date TEXT NOT NULL, checklist_json TEXT NOT NULL,
 declaration_text TEXT NOT NULL, trainee_signature TEXT NOT NULL,
 trainer_signature TEXT NOT NULL, created_at TEXT NOT NULL
);
CREATE INDEX idx_training_date ON records(training_date);');
$stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
$stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
@chmod(DB_FILE, 0600);
echo "Database created in private/data/training.sqlite. Username: {$username}\n";
