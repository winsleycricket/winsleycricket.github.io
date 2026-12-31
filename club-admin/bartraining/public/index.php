<?php
declare(strict_types=1);
require dirname(__DIR__) . '/private/bootstrap.php';
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
start_session();
try { $pdo = db(); } catch (Throwable $e) { http_response_code(503); layout_start('Setup needed'); echo '<p>' . h($e->getMessage()) . '</p>'; layout_end(); exit; }
$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'home';

if ($page === 'login') {
    if (logged_in()) redirect('index.php');
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_token();
        $username = value('username'); $password = value('password');
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ?'); $stmt->execute([$username]); $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true); $_SESSION['admin_id'] = (int)$admin['id']; redirect('index.php');
        }
        $error = 'Incorrect username or password.';
    }
    layout_start('Administrator sign in');
    if ($error) echo '<p class="error">' . h($error) . '</p>';
    echo '<form method="post" class="card narrow"><input type="hidden" name="csrf" value="' . h(token()) . '"><label>Username<input name="username" autocomplete="username" required></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button type="submit">Sign in</button></form>';
    layout_end(); exit;
}
require_login();
if ($page === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
    check_token(); $_SESSION = []; session_destroy(); redirect('?page=login');
}
if ($page === 'export') {
    $rows = $pdo->query('SELECT * FROM records ORDER BY training_date DESC, id DESC');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="bar-training-records.csv"');
    $out = fopen('php://output', 'w');
    // UTF-8 BOM enables convenient opening in Excel.
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['ID','Training date','Trainee','Trainer','Checklist acknowledgements','Declaration','Trainee typed signature','Trainer typed signature','Created at']);
    foreach ($rows as $r) {
        $checks = json_decode($r['checklist_json'], true);
        fputcsv($out, array_map('safe_csv', [$r['id'],$r['training_date'],$r['trainee_name'],$r['trainer_name'],implode(' | ', is_array($checks) ? $checks : []), $r['declaration_text'],$r['trainee_signature'],$r['trainer_signature'],$r['created_at']]));
    }
    fclose($out); exit;
}
if ($page === 'new') {
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_token();
        $trainee = value('trainee'); $trainer = value('trainer'); $date = value('training_date');
        $traineeSign = value('trainee_signature'); $trainerSign = value('trainer_signature');
        foreach (['Trainee name' => $trainee, 'Trainer name' => $trainer, 'Trainee signature' => $traineeSign, 'Trainer signature' => $trainerSign] as $label => $v) {
            if ($v === '' || mb_safe_len($v) > 150) $errors[] = "$label must contain 1 to 150 characters.";
        }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date) $errors[] = 'A valid training date is required.';
        $checked = $_POST['checks'] ?? [];
        if (!is_array($checked)) $checked = [];
        $expected = array_map('strval', array_keys(CHECKLIST));
        $submitted = array_values(array_unique(array_map('strval', array_filter($checked, 'is_scalar'))));
        sort($expected); sort($submitted);
        if ($submitted !== $expected) $errors[] = 'Every checklist item must be confirmed before saving.';
        if (($_POST['declaration'] ?? '') !== '1') $errors[] = 'The declaration must be acknowledged.';
        if (!$errors) {
            $stmt = $pdo->prepare('INSERT INTO records (trainee_name, trainer_name, training_date, checklist_json, declaration_text, trainee_signature, trainer_signature, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$trainee, $trainer, $date, json_encode(CHECKLIST, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), DECLARATION, $traineeSign, $trainerSign, gmdate('Y-m-d H:i:s') . ' UTC']);
            redirect('?page=view&id=' . $pdo->lastInsertId());
        }
    }
    layout_start('New training record');
    echo '<p>Tick each statement after training has been completed. Both parties should enter their names as typed acknowledgements. These are not handwritten or cryptographic signatures.</p>';
    foreach ($errors as $error) echo '<p class="error">' . h($error) . '</p>';
    echo '<form method="post" class="card"><input type="hidden" name="csrf" value="' . h(token()) . '"><div class="grid"><label>Trainee full name<input name="trainee" maxlength="150" required value="' . h(value('trainee')) . '"></label><label>Trainer full name<input name="trainer" maxlength="150" required value="' . h(value('trainer')) . '"></label><label>Training date<input type="date" name="training_date" required value="' . h(value('training_date') ?: date('Y-m-d')) . '"></label></div><h3>The trainee understands that:</h3><fieldset><legend>Training checklist</legend>';
    $already = $_POST['checks'] ?? []; if (!is_array($already)) $already = [];
    foreach (CHECKLIST as $i => $text) {
        echo '<label class="check"><input type="checkbox" name="checks[]" value="' . $i . '" required ' . (in_array((string)$i, array_map('strval', array_filter($already, 'is_scalar')), true) ? 'checked' : '') . '><span>' . h($text) . '</span></label>';
    }
    echo '</fieldset><h3>Declaration</h3><p>' . h(DECLARATION) . '</p><label class="check"><input type="checkbox" name="declaration" value="1" required ' . (($_POST['declaration'] ?? '') === '1' ? 'checked' : '') . '>I confirm the declaration above.</label><div class="grid"><label>Trainee typed signature<input name="trainee_signature" maxlength="150" required value="' . h(value('trainee_signature')) . '"></label><label>Trainer typed signature<input name="trainer_signature" maxlength="150" required value="' . h(value('trainer_signature')) . '"></label></div><button type="submit">Save completed training</button></form>';
    layout_end(); exit;
}
if ($page === 'view') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id || $id < 1) { http_response_code(404); exit('Record not found'); }
    $stmt = $pdo->prepare('SELECT * FROM records WHERE id = ?'); $stmt->execute([$id]); $r = $stmt->fetch();
    if (!$r) { http_response_code(404); exit('Record not found'); }
    $checks = json_decode($r['checklist_json'], true);
    layout_start('Training record #' . $r['id']);
    echo '<div class="card"><p><strong>Trainee:</strong> ' . h($r['trainee_name']) . '<br><strong>Trainer:</strong> ' . h($r['trainer_name']) . '<br><strong>Training date:</strong> ' . h($r['training_date']) . '<br><strong>Recorded:</strong> ' . h($r['created_at']) . '</p><h3>Confirmed training checklist</h3><ul class="ticks">';
    foreach (is_array($checks) ? $checks : [] as $text) echo '<li>☑ ' . h($text) . '</li>';
    echo '</ul><h3>Declaration</h3><p>' . h($r['declaration_text']) . '</p><p><strong>Trainee typed signature:</strong> ' . h($r['trainee_signature']) . '</p><p><strong>Trainer typed signature:</strong> ' . h($r['trainer_signature']) . '</p><p class="muted">Typed acknowledgements, not digitally verified signatures.</p></div><button type="button" onclick="window.print()">Print / Save as PDF</button>';
    layout_end(); exit;
}
if ($page !== 'home') { http_response_code(404); exit('Page not found'); }
$search = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
if ($search !== '') {
    $stmt = $pdo->prepare('SELECT id,training_date,trainee_name,trainer_name FROM records WHERE trainee_name LIKE ? OR trainer_name LIKE ? ORDER BY training_date DESC, id DESC LIMIT 500');
    $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
} else {
    $stmt = $pdo->query('SELECT id,training_date,trainee_name,trainer_name FROM records ORDER BY training_date DESC,id DESC LIMIT 500');
}
layout_start('Training records');
echo '<form method="get" class="search"><label>Search trainee or trainer<input name="q" value="' . h($search) . '"></label><button type="submit">Search</button></form><p class="muted">Showing up to 500 records. CSV export includes all records.</p><div class="table-scroll"><table><thead><tr><th>ID</th><th>Date</th><th>Trainee</th><th>Trainer</th><th>Record</th></tr></thead><tbody>';
$count = 0;
foreach ($stmt as $r) { $count++; echo '<tr><td>' . h($r['id']) . '</td><td>' . h($r['training_date']) . '</td><td>' . h($r['trainee_name']) . '</td><td>' . h($r['trainer_name']) . '</td><td><a href="?page=view&amp;id=' . h($r['id']) . '">View / print</a></td></tr>'; }
if (!$count) echo '<tr><td colspan="5">No records found.</td></tr>';
echo '</tbody></table></div>';
layout_end();
function mb_safe_len(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s); }

// Prevent spreadsheet formula execution when user-entered values are opened in Excel.
function safe_csv(mixed $value): string {
    $text = (string)$value;
    return preg_match('/^[\x00-\x20]*[=+\-@]/', $text) ? "'" . $text : $text;
}
