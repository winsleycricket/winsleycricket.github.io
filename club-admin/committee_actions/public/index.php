<?php
declare(strict_types=1);
require dirname(__DIR__).'/private/common.php';
header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer'); header('Cache-Control: no-store');
ini_set('session.use_strict_mode','1');
session_name('committee_actions');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
session_start();
try { $p=db(); } catch(Throwable $e) { http_response_code(503); ui_top('Setup required',false); echo '<p>'.esc($e->getMessage()).'</p>'; ui_end(); exit; }
$page=is_string($_GET['page']??null) ? $_GET['page'] : 'list';
if ($page==='login') {
    if (!empty($_SESSION['uid'])) go('index.php');
    $error='';
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        checked(); $s=$p->prepare('SELECT * FROM users WHERE username=?'); $s->execute([input('username')]); $u=$s->fetch();
        if ($u && password_verify(input('password'),$u['password_hash'])) { session_regenerate_id(true); $_SESSION['uid']=(int)$u['id']; go('index.php'); }
        $error='Incorrect username or password.';
    }
    ui_top('Sign in',false); if ($error) echo '<p class="error">'.esc($error).'</p>';
    echo '<form class="card short" method="post">'; csrf_field();
    echo '<label>Username<input name="username" autocomplete="username" required></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button>Sign in</button></form>';
    ui_end(); exit;
}
auth();
if ($page==='logout') {
    if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); exit('POST required'); }
    checked(); $_SESSION=[]; session_destroy(); go('?page=login');
}
if ($page === 'export_html') {

    $actions = $p->query("
        SELECT *
        FROM actions
        ORDER BY raised_date DESC, reference ASC
    ")->fetchAll();

    $updates = $p->query("
        SELECT *
        FROM updates
        ORDER BY action_id, created_at, id
    ")->fetchAll();

    // Group updates by action
    $history = [];

    foreach ($updates as $update) {
        $history[$update['action_id']][] = $update;
    }

    header('Content-Type: text/html; charset=UTF-8');
    $filename = 'WCC-ExCo-Actions-' . date('Ymd-Hi') . '.html';

header(
    'Content-Disposition: attachment; filename="' . $filename . '"'
);

    $today = date('Y-m-d');

    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Winsley CC Executive Committee Actions</title>

<style>
body {
    font-family: Arial, sans-serif;
    margin: 35px;
    color: #222;
}

title { color:#00af50; }

<!-- Styles for printing #17496b -->
h1 {
    color: #00af50;
    border-bottom: 3px solid #17496b;
    padding-bottom: 10px;
}

h2 {
    margin-top: 0;
    color: #00af50;
}

.summary {
    color: #666;
    margin-bottom: 25px;
}

.action {
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 18px;
    margin-bottom: 20px;
    break-inside: avoid;
}

table {
    border-collapse: collapse;
    width: 100%;
    margin: 15px 0;
}

th, td {
    padding: 9px;
    border: 1px solid #ddd;
    text-align: left;
    vertical-align: top;
}

th {
    background: #e9f0f5;
    width: 150px;
}

.status {
    font-weight: bold;
}

.closed {
    color: green;
}

.overdue {
    color: #b00020;
    font-weight: bold;
}

.update {
    padding: 8px 12px;
    margin: 8px 0;
    border-left: 3px solid #17496b;
    background: #f5f7f9;
}

.description {
    white-space: pre-wrap;
}

@media print {
    body {
        margin: 12mm;
    }

    .action {
        box-shadow: none;
    }
}
</style>
</head>

<body>

<h1>Committee Action Register</h1>
<p class="summary">Report generated: {$today}</p>

HTML;

    foreach ($actions as $action) {

        $id = (int)$action['id'];

        $ref = esc($action['reference']);
        $title = esc($action['title']);
        $raised = esc($action['raised_date']);
        $owner = esc($action['owner'] ?: 'Unassigned');
        $deadline = esc($action['due_date'] ?: 'Not set');
        $status = esc($action['status']);
        $description = esc($action['description']);

        $isClosed = $action['status'] === 'Closed';

        $isOverdue = !$isClosed
            && !empty($action['due_date'])
            && $action['due_date'] < $today;

        $statusClass = $isClosed ? 'closed' : '';

        $deadlineClass = $isOverdue ? 'overdue' : '';

        echo <<<HTML
<section class="action">

<h2>{$ref}: {$title}</h2>

<table>
<tr><th>Date raised</th><td>{$raised}</td></tr>
<tr><th>Responsible</th><td>{$owner}</td></tr>
<tr><th>Deadline</th><td class="{$deadlineClass}">{$deadline}</td></tr>
<tr><th>Status</th><td class="status {$statusClass}">{$status}</td></tr>
</table>

<h3>Description</h3>
<p class="description">{$description}</p>

HTML;

        if (!empty($history[$id])) {

            echo '<h3>Progress updates</h3>';

            foreach ($history[$id] as $update) {

                $date = esc($update['created_at']);
                $author = esc($update['author']);
                $note = esc($update['note']);

                echo <<<HTML
<div class="update">
<strong>{$date} - {$author}</strong>
<p class="description">{$note}</p>
</div>
HTML;
            }
        }

        if ($isClosed) {
            echo '<p class="closed"><strong>Closed: '
                . esc($action['closed_date'])
                . '</strong></p>';
        }

        echo '</section>';
    }

    echo '</body></html>';

    exit;
}
if ($page==='export') {
    header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="committee-actions.csv"');
    $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['Reference','Raised','Action','Description','Responsible','Deadline','Status','Closed','Created','Last modified']);
    foreach ($p->query('SELECT * FROM actions ORDER BY id ASC') as $a) {
        fputcsv($out,array_map('csv_safe',[$a['reference'],$a['raised_date'],$a['title'],$a['description'],$a['owner'],$a['due_date'],$a['status'],$a['closed_date'],$a['created_at'],$a['updated_at']]));
    }
    fclose($out); exit;
}
if ($page==='new' || $page==='edit') {
    $editing=$page==='edit'; $a=['reference'=>'','raised_date'=>date('Y-m-d'),'title'=>'','description'=>'','owner'=>'','due_date'=>'','status'=>'Open'];
    if ($editing) {
        $id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT); if (!$id || $id<1) { http_response_code(404); exit('Not found'); }
        $s=$p->prepare('SELECT * FROM actions WHERE id=?'); $s->execute([$id]); $a=$s->fetch();
        if (!$a) { http_response_code(404); exit('Not found'); }
    }
    $error='';
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        checked();
        foreach (['reference','raised_date','title','description','owner','due_date','status'] as $k) $a[$k]=input($k);
        if ($a['reference']==='' || strlen($a['reference'])>70 || $a['title']==='' || strlen($a['title'])>250) $error='Reference (max 70 characters) and title (max 250 characters) are compulsory.';
        elseif (!date_ok($a['raised_date']) || !date_ok($a['due_date'],true)) $error='Enter valid dates.';
        elseif (!in_array($a['status'],STATUSES,true)) $error='Invalid status.';
        elseif (strlen($a['description'])>10000 || strlen($a['owner'])>150) $error='Description or responsible person field is too long.';
        else {
            try {
                $now=gmdate('Y-m-d H:i:s').' UTC'; $closed=$a['status']==='Closed' ? date('Y-m-d') : null;
                if ($editing) {
                    $s=$p->prepare('UPDATE actions SET reference=?,raised_date=?,title=?,description=?,owner=?,due_date=?,status=?,closed_date=CASE WHEN ?=char(67,108,111,115,101,100) THEN COALESCE(closed_date,?) ELSE NULL END,updated_at=? WHERE id=?');
                    $s->execute([$a['reference'],$a['raised_date'],$a['title'],$a['description'],$a['owner'],$a['due_date']?:null,$a['status'],$a['status'],$closed,$now,$id]);
                } else {
                    $s=$p->prepare('INSERT INTO actions(reference,raised_date,title,description,owner,due_date,status,closed_date,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)');
                    $s->execute([$a['reference'],$a['raised_date'],$a['title'],$a['description'],$a['owner'],$a['due_date']?:null,$a['status'],$closed,$now,$now]);
                    $id=(int)$p->lastInsertId();
                }
                go('?page=view&id='.$id);
            } catch(PDOException $e) {
                if ($e->getCode()==='23000') $error='That reference is already in use. Please choose a unique reference.';
                else { error_log($e->getMessage()); $error='Unable to save. Check the database permissions.'; }
            }
        }
    }
    ui_top($editing?'Edit action':'New action'); if ($error) echo '<p class="error">'.esc($error).'</p>';
    echo '<form class="card" method="post">'; csrf_field(); echo '<div class="grid">';
    foreach ([['reference','Reference *','text'],['raised_date','Date raised *','date'],['title','Action / title *','text'],['owner','Responsible person','text'],['due_date','Deadline','date']] as [$k,$label,$type]) echo '<label>'.esc($label).'<input type="'.esc($type).'" name="'.esc($k).'" value="'.esc($a[$k]??'').'" '.(in_array($k,['reference','raised_date','title'],true)?'required':'').'></label>';
    echo '<label>Status<select name="status">'; foreach (STATUSES as $st) echo '<option value="'.esc($st).'" '.($a['status']===$st?'selected':'').'>'.esc($st).'</option>'; echo '</select></label></div>';
    echo '<label>Details<textarea name="description" rows="5">'.esc($a['description']).'</textarea></label><button>'.($editing?'Save changes':'Create action').'</button> <a href="'.($editing?'?page=view&amp;id='.$id:'index.php').'">Cancel</a></form>';
    ui_end(); exit;
}
if ($page==='view' || $page==='update' || $page==='status') {
    $id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT); if (!$id||$id<1) { http_response_code(404); exit('Not found'); }
    $s=$p->prepare('SELECT * FROM actions WHERE id=?'); $s->execute([$id]); $a=$s->fetch();
    if (!$a) { http_response_code(404); exit('Not found'); }
    if (in_array($page,['update','status'],true)) {
        if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); exit('POST required'); }
        checked();
        if ($page==='update') {
            $note=input('note'); $author=input('author');
            if ($note==='' || $author==='' || strlen($note)>10000 || strlen($author)>150) { http_response_code(422); exit('Enter an update and author (within 10,000 and 150 characters).'); }
            $p->beginTransaction();
            try {
                $s=$p->prepare('INSERT INTO updates(action_id,note,author,created_at) VALUES (?,?,?,?)');
                $s->execute([$id,$note,$author,gmdate('Y-m-d H:i:s').' UTC']);
                $s=$p->prepare('UPDATE actions SET updated_at=? WHERE id=?'); $s->execute([gmdate('Y-m-d H:i:s').' UTC',$id]);
                $p->commit();
            } catch(Throwable $e) { $p->rollBack(); throw $e; }
        } else {
            $next=input('status'); if (!in_array($next,STATUSES,true)) { http_response_code(422); exit('Invalid status'); }
            $s=$p->prepare('UPDATE actions SET status=?, closed_date=CASE WHEN ?=char(67,108,111,115,101,100) THEN COALESCE(closed_date,?) ELSE NULL END, updated_at=? WHERE id=?');
            $s->execute([$next,$next,date('Y-m-d'),gmdate('Y-m-d H:i:s').' UTC',$id]);
            $s=$p->prepare('INSERT INTO updates(action_id,note,author,created_at) VALUES(?,?,?,?)');
            $s->execute([$id,'Status changed from '.$a['status'].' to '.$next,'System',gmdate('Y-m-d H:i:s').' UTC']);
        }
        go('?page=view&id='.$id);
    }
    ui_top($a['reference'].' · '.$a['title']);
    $overdue=$a['status']!=='Closed' && !empty($a['due_date']) && $a['due_date']<date('Y-m-d');
    echo '<div class="card"><p><strong>Reference:</strong> '.esc($a['reference']).' &nbsp; <strong>Raised:</strong> '.esc($a['raised_date']).'</p><p><strong>Responsible:</strong> '.esc($a['owner']?:'Unassigned').'</p><p><strong>Deadline:</strong> '.esc($a['due_date']?:'None').' '.($overdue?'<span class="danger">Overdue</span>':'').'</p><p><strong>Status:</strong> <span class="badge">'.esc($a['status']).'</span> '.($a['closed_date']?'(closed '.esc($a['closed_date']).')':'').'</p><p class="preserve">'.esc($a['description']?:'No further details.').'</p><a class="button secondary" href="?page=edit&amp;id='.$id.'">Edit action</a></div>';
    echo '<section class="card"><h3>Change status</h3><form method="post" action="?page=status&amp;id='.$id.'">'; csrf_field(); echo '<label>Status<select name="status">';
    foreach (STATUSES as $st) echo '<option value="'.esc($st).'" '.($st===$a['status']?'selected':'').'>'.esc($st).'</option>';
    echo '</select></label><button>Save status</button></form></section>';
    echo '<section class="card"><h3>Add progress update</h3><form method="post" action="?page=update&amp;id='.$id.'">'; csrf_field();
    echo '<label>Update<textarea name="note" required rows="4" maxlength="10000"></textarea></label><label>Added by<input name="author" required maxlength="150"></label><button>Add update</button></form></section>';
    echo '<section class="card"><h3>Update history</h3>';
    $s=$p->prepare('SELECT * FROM updates WHERE action_id=? ORDER BY id DESC'); $s->execute([$id]);
    $count=0; foreach ($s as $u) { $count++; echo '<article class="update"><strong>'.esc($u['author']).'</strong> · '.esc($u['created_at']).'<p class="preserve">'.esc($u['note']).'</p></article>'; }
    if (!$count) echo '<p>No updates recorded yet.</p>'; echo '</section>';
    ui_end(); exit;
}
if ($page!=='list') { http_response_code(404); exit('Page not found'); }
$status=is_string($_GET['status']??null)?$_GET['status']:'Active';
if (!in_array($status,['All','Active','Overdue',...STATUSES],true)) $status='Active';
$q=trim(is_string($_GET['q']??null)?$_GET['q']:''); if (strlen($q)>100) $q=substr($q,0,100);
$sql='SELECT * FROM actions WHERE 1=1'; $params=[];
if ($status==='Active') $sql.=" AND status!='Closed'";
elseif ($status==='Overdue') { $sql.=" AND status!='Closed' AND due_date IS NOT NULL AND due_date < ?"; $params[]=date('Y-m-d'); }
elseif ($status!=='All') { $sql.=' AND status=?'; $params[]=$status; }
if ($q!=='') { $sql.=' AND (reference LIKE ? OR title LIKE ? OR owner LIKE ? OR description LIKE ?)'; $like='%'.$q.'%'; array_push($params,$like,$like,$like,$like); }
$sort = $_GET['sort'] ?? 'date_desc';
$sortOptions = [
    'date_asc'   => 'raised_date ASC, id ASC',
    'date_desc'  => 'raised_date DESC, id DESC',
    'ref_asc'    => 'reference ASC',
    'ref_desc'   => 'reference DESC',
    'due_asc'    => 'due_date ASC',
    'due_desc'   => 'due_date DESC'
];

if (!is_string($sort) || !isset($sortOptions[$sort])) {
    $sort = 'date_desc';
}
$sql .= ' ORDER BY ' . $sortOptions[$sort] . ' LIMIT 500';
$s=$p->prepare($sql); $s->execute($params);
$stats=$p->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status!='Closed' THEN 1 ELSE 0 END) AS active, SUM(CASE WHEN status='Closed' THEN 1 ELSE 0 END) AS closed, SUM(CASE WHEN status!='Closed' AND due_date < date('now','localtime') THEN 1 ELSE 0 END) AS overdue FROM actions")->fetch();
ui_top('Action dashboard');
echo '<div class="stats"><p><strong>'.(int)$stats['total'].'</strong>All actions</p><p><strong>'.(int)$stats['active'].'</strong>Outstanding</p><p><strong>'.(int)$stats['overdue'].'</strong>Overdue</p><p><strong>'.(int)$stats['closed'].'</strong>Closed</p></div>';
echo '<form method="get" class="filters">
    <label>Sort by
        <select name="sort">';

foreach ([
    'date_desc' => 'Date (newest first)',
    'date_asc'  => 'Date (oldest first)',
    'ref_asc'   => 'Reference (A-Z)',
    'ref_desc'  => 'Reference (Z-A)',
    'due_asc'   => 'Deadline (earliest first)',
    'due_desc'  => 'Deadline (latest first)'
] as $key => $label) {
    echo '<option value="' . esc($key) . '"'
        . ($sort === $key ? ' selected' : '')
        . '>' . esc($label) . '</option>';
}

echo '</select></label>';
echo '<form method="get" class="filters"><label>Filter<select name="status">'; foreach (['Active','Overdue','Open','In progress','On hold','Closed','All'] as $st) echo '<option '.($status===$st?'selected':'').'>'.esc($st).'</option>'; echo '</select></label><label>Search<input name="q" value="'.esc($q).'" placeholder="Reference, title, owner"></label><button>Apply</button></form>';
echo '<p>Showing up to 500 matches. <a href="?page=new">+ Add action</a></p><div class="scroll"><table><thead><tr><th>Ref</th><th>Raised</th><th>Action</th><th>Responsible</th><th>Deadline</th><th>Status</th></tr></thead><tbody>';
$n=0; foreach ($s as $a) { $n++; $late=$a['status']!=='Closed' && $a['due_date'] && $a['due_date']<date('Y-m-d'); echo '<tr><td><a href="?page=view&amp;id='.(int)$a['id'].'">'.esc($a['reference']).'</a></td><td>'.esc($a['raised_date']).'</td><td>'.esc($a['title']).'</td><td>'.esc($a['owner']?:'Unassigned').'</td><td '.($late?'class="danger"':'').'>'.esc($a['due_date']?:'—').'</td><td>'.esc($a['status']).'</td></tr>'; }
if (!$n) echo '<tr><td colspan="6">No matching actions.</td></tr>'; echo '</tbody></table></div>'; ui_end();
