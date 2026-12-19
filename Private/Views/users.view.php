

<?php
if (!function_exists('e')) {
    function e($value, $default = '—')
    {
        if ($value === null || $value === '') {
            $value = $default;
        }
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$base     = '/Disaster_response/Public/';
$myName   = trim(($me->FirstName ?? '') . ' ' . ($me->LastName ?? ''));
$myRole   = $roles[$me->Role ?? ''] ?? ($me->Role ?? '');
$initials = strtoupper(substr($me->FirstName ?? '', 0, 1) . substr($me->LastName ?? '', 0, 1));
?>
<?php

$this->require_login('admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Users &amp; Profiles</title>
  <link rel="stylesheet" href="<?= $base ?>CSS/style.css">
</head>
<body>
<div class="container">

  <div class="topbar">
    <h1>Manage Users &amp; Profiles</h1>

    <div class="topbar-right">
      <div class="account" id="account">
        <button type="button" class="account-btn" onclick="toggleMenu(event)">
          <span class="avatar"><?= e($initials) ?></span>
          <span class="account-text">
            <strong><?= e($myName) ?></strong>
            <small><?= e($myRole) ?></small>
          </span>
        </button>
        <div class="account-menu">
          <div class="avatar big"><?= e($initials) ?></div>
          <div class="menu-name"><?= e($myName) ?></div>
          <div class="menu-email"><?= e($me->Email ?? null) ?></div>
          <div class="menu-role"><?= e($myRole) ?></div>
          <a class="btn small secondary" href="<?= $base ?>profile">View profile</a>
        </div>
      </div>
    </div>
  </div>

  <div class="panel">

    <div class="actions">
      <a class="btn secondary" href="<?= $base ?>admin_dashboard">&larr; Back to dashboard</a>
    </div>

    <?php if (!empty($message)): ?>
      <div class="flash <?= e($message['type']) ?>"><?= e($message['text']) ?></div>
    <?php endif; ?>

    <div class="actions">
      <a class="btn" href="<?= $base ?>create_user">Add user</a>
    </div>

    <h2 style="margin-top:36px">All users</h2>
    <table>
      <tr><th>Name</th><th>Email</th><th>Role</th><th>Shift</th><th></th></tr>

      <?php if (empty($users)): ?>
        <tr><td colspan="5">No users yet.</td></tr>
      <?php endif; ?>

      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e(trim(($u->FirstName ?? '') . ' ' . ($u->LastName ?? ''))) ?></td>
          <td><?= e($u->Email ?? null) ?></td>
          <td><span class="badge"><?= e($roles[$u->Role ?? ''] ?? ($u->Role ?? null)) ?></span></td>
          <td><?= e($u->shift_time ?? null) ?></td>
          <td>
            <a class="btn small secondary" href="<?= $base ?>profile/<?= (int)$u->id ?>">Open profile</a>


            <?php if ((int)$u->id !== (int)$me->id): ?>
           
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>

  </div>

  <div class="site-footer" style="text-align:center;font-style:italic;padding:18px 10px 0;">
    <strong>Disaster Response System</strong> &middot; Incident reporting and emergency coordination<br>
    &copy; <?= date('Y') ?> All rights reserved
  </div>

</div>

<script>
function toggleMenu(event) {
  event.stopPropagation();
  document.getElementById('account').classList.toggle('open');
}
document.onclick = function () {
  document.getElementById('account').classList.remove('open');
};
</script>
</body>
</html>