<?php
require_once __DIR__.'/includes/database.php';
require_once __DIR__.'/includes/session.php';
startRealHomeSession();
$db=databaseConnection();
$actor=$db->prepare('SELECT role FROM users WHERE id=?');
$actor->execute([$_SESSION['user']['id'] ?? 0]);
$canEdit=$actor->fetchColumn()==='admin';
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!$canEdit || !isValidCsrfToken($_POST['csrf_token'] ?? null)) { http_response_code(403); exit; }
    $name=is_string($_POST['display_name'] ?? null) ? trim($_POST['display_name']) : '';
    $bio=is_string($_POST['biography'] ?? null) ? trim($_POST['biography']) : '';
    $agentId=filter_var($_POST['agent'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if ($name === '' || strlen($name)>100 || strlen($bio)>1000 || !$agentId) {http_response_code(422); exit('Check the agent, name and biography.');}
    $agentCheck=$db->prepare("SELECT 1 FROM users WHERE role='agent' AND id=?");
    $agentCheck->execute([$agentId]);
    if (!$agentCheck->fetchColumn()) {http_response_code(422); exit('Select a current agent account.');}
    $db->prepare("INSERT INTO agent_profiles(user_id,display_name,biography)
        SELECT id,?,? FROM users WHERE role='agent' AND id=?
        ON DUPLICATE KEY UPDATE display_name=?,biography=?")->execute([$name,$bio,$agentId,$name,$bio]);
    header('Location: agent-directory.php?status=saved'); exit;
}
function html($value){return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Agent directory – RealHome</title>
<link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css"><link rel="stylesheet" href="assets/css/main.css"><link rel="stylesheet" href="assets/css/refresh.css?v=3"><main class="container py-4"><a href="index.html">RealHome</a><h1>Agent directory</h1>
<?php if (($_GET['status'] ?? '') === 'saved'): ?><p role="status">The agent profile was saved.</p><?php endif; ?>
<?php $profiles=$db->query("SELECT display_name,biography FROM agent_profiles JOIN users ON users.id=user_id WHERE role='agent' ORDER BY display_name")->fetchAll();
if (!$profiles): ?><p>No agent profiles have been published yet.</p><?php endif; foreach ($profiles as $profile): ?>
<h2><?=html($profile['display_name'])?></h2><p><?=html($profile['biography'])?></p><?php endforeach; ?>
<?php if ($canEdit): ?><h2>Publish or update a profile</h2><p>Choose an existing agent account and enter the public details approved for that person. Only accounts with the current agent role appear on the site.</p><form method="post"><input type="hidden" name="csrf_token" value="<?=html($_SESSION['csrf_token'])?>">
<label>Agent account <select name="agent" required><?php foreach ($db->query("SELECT id,username FROM users WHERE role='agent' ORDER BY username") as $agent): ?>
<option value="<?=(int)$agent['id']?>"><?=html($agent['username'])?></option><?php endforeach; ?></select></label>
<label>Public name <input name="display_name" maxlength="100" required></label><label>Biography <textarea name="biography" maxlength="1000"></textarea></label>
<button>Publish profile</button></form><?php endif; ?></main></html>
