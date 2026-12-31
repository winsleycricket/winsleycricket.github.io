<?php
declare(strict_types=1);

const APP_NAME = 'Club Bar Training Register';
const DATA_DIR = __DIR__ . '/data';
const DB_FILE = DATA_DIR . '/training.sqlite';
const CHECKLIST = [
    'The club operates under a Club Premises Certificate.',
    'Alcohol may only be supplied to people aged 18 or over.',
    'The club operates a Challenge 25 policy.',
    'Anyone who appears under 25 must be asked for ID.',
    'Acceptable ID is a Passport, Photocard Driving Licence, or PASS Proof of Age Card.',
    'If acceptable ID cannot be produced, service must be refused.',
    'Service must be refused to anyone who appears drunk or intoxicated.',
    'Service must be refused if there is concern that alcohol is being purchased for someone under 18.',
    "All refusals should be recorded in the club's refusals register.",
    'Any incidents or malfunctioning equipment should be reported to the Bar Manager, Club Secretary or committee member on duty.',
    'The trainee understands the hours that alcohol may be served under the CPC.',
    'The trainee understands where the fire exits are.',
];
const DECLARATION = "I have received training on the club's Challenge 25 and alcohol service procedures and understand my responsibilities.";

function db(): PDO {
    if (!is_file(DB_FILE)) {
        throw new RuntimeException('Database not found. Run setup.php from the command line first.');
    }
    $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
}
function h(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('club_bar_training');
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Strict', 'path' => '/']);
    ini_set('session.use_strict_mode', '1');
    session_start();
}
function token(): string {
    if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function check_token(): void {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(token(), $_POST['csrf'])) {
        http_response_code(403); exit('Invalid form token. Please return to the form and try again.');
    }
}
function logged_in(): bool { return isset($_SESSION['admin_id']); }
function require_login(): void { if (!logged_in()) { header('Location: ?page=login'); exit; } }
function redirect(string $route): never { header('Location: ' . $route); exit; }
function layout_start(string $title): void {
    $nav = logged_in();
    echo '<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . h($title) . ' | ' . h(APP_NAME) . '</title><link rel="stylesheet" href="style.css"></head><body><header><div class="wrap"><h1>' . h(APP_NAME) . '</h1>';
    if ($nav) echo '<nav><a href="?">Records</a><a href="?page=new">New training record</a><a href="?page=export">Export CSV</a><form method="post" action="?page=logout" class="inline"><input type="hidden" name="csrf" value="' . h(token()) . '"><button type="submit" class="link">Log out</button></form></nav>';
    echo '</div></header><main class="wrap"><h2>' . h($title) . '</h2>';
}
function layout_end(): void { echo '</main><footer class="wrap">Local, offline training register. Keep regular backups of the private database file.</footer></body></html>'; }
function value(string $key): string { return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ''; }
