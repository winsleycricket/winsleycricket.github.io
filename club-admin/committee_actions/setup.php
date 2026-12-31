<?php
declare(strict_types=1);
require __DIR__.'/private/common.php';
if (PHP_SAPI!=='cli') { http_response_code(403); exit('CLI only'); }
if (!extension_loaded('pdo_sqlite')) exit("Enable pdo_sqlite in php.ini first.\n");
if (is_file(DB_PATH)) exit("Database already exists. Refusing to overwrite it.\n");
echo "Committee Action Register setup\nUsername [admin]: ";
$user=trim((string)fgets(STDIN)); if ($user==='') $user='admin';
if (strlen($user)>80) exit("Username too long\n");
echo "Password (visible while typing, min 12 characters): ";
$pass=rtrim((string)fgets(STDIN),"\r\n");
if (strlen($pass)<12) exit("Password too short; nothing created.\n");
$p=new PDO('sqlite:'.DB_PATH,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$p->exec("PRAGMA foreign_keys=ON;
CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL);
CREATE TABLE actions (id INTEGER PRIMARY KEY AUTOINCREMENT, reference TEXT UNIQUE NOT NULL, raised_date TEXT NOT NULL, title TEXT NOT NULL, description TEXT NOT NULL DEFAULT '', owner TEXT NOT NULL DEFAULT '', due_date TEXT, status TEXT NOT NULL DEFAULT 'Open' CHECK(status IN ('Open','In progress','On hold','Closed')), closed_date TEXT, created_at TEXT NOT NULL, updated_at TEXT NOT NULL);
CREATE TABLE updates (id INTEGER PRIMARY KEY AUTOINCREMENT, action_id INTEGER NOT NULL REFERENCES actions(id) ON DELETE CASCADE, note TEXT NOT NULL, author TEXT NOT NULL, created_at TEXT NOT NULL);
CREATE INDEX idx_actions_due ON actions(due_date); CREATE INDEX idx_actions_status ON actions(status); CREATE INDEX idx_updates_action ON updates(action_id);");
$s=$p->prepare('INSERT INTO users(username,password_hash) VALUES(?,?)');
$s->execute([$user,password_hash($pass,PASSWORD_DEFAULT)]);
@chmod(DB_PATH,0600);
echo "Database created. Username: {$user}\n";
