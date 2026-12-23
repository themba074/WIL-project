<?php
require_once __DIR__.'/includes/database.php';
require_once __DIR__.'/includes/session.php';
startRealHomeSession();
$user = $_SESSION['user']['id'] ?? null;
if (!$user) { header('Location: register_login.html?auth=required'); exit; }
$db = databaseConnection();
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) { http_response_code(403); exit; }
    if (($_POST['action'] ?? '') === 'withdraw') {
        $db->prepare("UPDATE properties SET status='withdrawn' WHERE id=? AND submitted_by=? AND status='pending'")
           ->execute([(int)($_POST['id'] ?? 0),$user]);
        header('Location: my-listings.php'); exit;
    }
    $description = trim($_POST['description'] ?? '');
    if ($description === '' || strlen($description)>10000) { http_response_code(422); exit('Enter a description up to 10000 bytes.'); }
    $update = $db->prepare("UPDATE properties SET description=? WHERE submitted_by=? AND id=? AND status='pending'");
    $update->execute([$description,$user,(int)($_POST['id'] ?? 0)]);
    header('Location: my-listings.php'); exit;
}
$stmt=$db->prepare('SELECT id,title,status,description FROM properties WHERE submitted_by=? ORDER BY id DESC');
$stmt->execute([$user]);
function esc($text){return htmlspecialchars($text, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>My listings – RealHome</title><link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
<main class="container py-4"><a href="listproperty.html">Submit a property</a><h1>My listings</h1>
<?php $rows=$stmt->fetchAll(); if (!$rows): ?><p>You have no submissions yet.</p><?php endif; ?>
<?php foreach ($rows as $row): ?><article class="card p-3 mb-3"><h2><?=esc($row['title'])?></h2><p><?=esc(ucfirst($row['status']))?></p>
<?php if ($row['status']==='pending'): ?><form method="post"><input type="hidden" name="id" value="<?=(int)$row['id']?>">
<input type="hidden" name="csrf_token" value="<?=esc($_SESSION['csrf_token'])?>">
<label>Description<textarea class="form-control" name="description" required><?=esc($row['description'])?></textarea></label>
<button class="btn btn-primary">Save description</button> <button name="action" value="withdraw" formnovalidate class="btn btn-outline-secondary">Withdraw submission</button></form><?php endif; ?></article><?php endforeach; ?></main></html>

