<?php
declare(strict_types=1);
const DB_PATH = __DIR__ . '/committee.sqlite';
const STATUSES = ['Open','In progress','On hold','Closed'];
function db(): PDO {
    if (!is_file(DB_PATH)) throw new RuntimeException('Database not initialised. Run php setup.php first.');
    $p = new PDO('sqlite:' . DB_PATH, null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $p->exec('PRAGMA foreign_keys=ON');
    return $p;
}
function esc(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function input(string $k): string { return is_string($_POST[$k]??null) ? trim($_POST[$k]) : ''; }
function date_ok(string $s, bool $optional=false): bool {
    if ($optional && $s==='') return true;
    $d = DateTimeImmutable::createFromFormat('!Y-m-d',$s);
    return $d!==false && $d->format('Y-m-d')===$s;
}
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function checked(): void { if (!is_string($_POST['csrf']??null) || !hash_equals(csrf(),$_POST['csrf'])) { http_response_code(403); exit('Invalid form token'); } }
function go(string $where): never { header('Location: '.$where); exit; }
function auth(): void { if (empty($_SESSION['uid'])) go('?page=login'); }
function ui_top(string $title, bool $logged=true): void {
    echo '<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.esc($title).' | Winsley CC Executive Committee Actions</title><link rel="stylesheet" href="style.css"></head><body><header><div class="wrap"><h1>Winsley CC Executive Committee Actions</h1>';
    if ($logged) echo '<nav><a href="index.php">Dashboard</a><a href="?page=new">New action</a><a href="?page=export">Export CSV</a><a href="?page=export_html">Export HTML</a><form method="post" action="?page=logout" class="inline"><input type="hidden" name="csrf" value="'.esc(csrf()).'"><button class="link">Log out</button></form></nav>';
    echo '</div></header><main class="wrap"><h2>'.esc($title).'</h2>';
}
function ui_end(): void { echo '</main><footer class="wrap">Private, local SQLite register. Back up the database regularly.</footer></body></html>'; }
function csrf_field(): void { echo '<input type="hidden" name="csrf" value="'.esc(csrf()).'">'; }
function csv_safe(mixed $s): string { $s=(string)$s; return preg_match('/^[\x00-\x20]*[=+\-@]/',$s) ? "'".$s : $s; }
