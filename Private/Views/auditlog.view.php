<?php
$this->require_login('admin');
?>

<?php
// Private/Views/auditlog.view.php  (rendered by AuditLogController::index)
$e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$pageUrl  = $self . '?url=backuprequestcontroller';
$auditUrl = $self . '?url=auditlogcontroller';

$fmt = function ($d) use ($e) {
    if ($d === null || $d === '') return '';
    $arr = json_decode($d, true);
    if (!is_array($arr)) return $e($d);
    $parts = [];
    foreach ($arr as $k => $v) {
        $parts[] = $e($k) . ': ' . $e(is_scalar($v) || $v === null ? (string) $v : json_encode($v));
    }
    return implode('<br>', $parts);
};
$pageLink = function ($p) use ($auditUrl, $filters) {
    return $auditUrl . '&' . http_build_query($filters + ['page' => $p]);
};
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Audit Log | Disaster Response</title>
  <link rel="stylesheet" href="<?= $e($cssUrl) ?>">
  <style>
    .filters{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:14px}
    .filters input{max-width:170px;padding:8px;border:1px solid #d4deeb;border-radius:8px;font:inherit;font-size:12px}
    .pager{display:flex;justify-content:space-between;align-items:center;margin-top:16px;font-size:12px;color:var(--muted)}
  </style>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= $e($pageUrl) ?>">Disaster<span>Response</span></a>
    <nav>
      <a href="<?= $e($pageUrl) ?>">Backup Request</a>
      <a class="active" href="<?= $e($auditUrl) ?>">Audit Log</a>
    </nav>
    <span class="role-pill"><?= $e($roleLabel) ?></span>
  </header>

  <main class="container">
    <?php if ($error): ?>
      <div class="notice error"><strong>Database problem:</strong> <?= $e($error) ?></div>
    <?php endif; ?>

    <section class="page-heading">
      <div>
        <p class="eyebrow">ACCOUNTABILITY</p>
        <h1>Audit log</h1>
        <p class="muted">A read-only record of who did what in the system, newest first.</p>
      </div>
    </section>

    <section class="panel">
      <form class="filters" method="get" action="<?= $e($self) ?>">
        <input type="hidden" name="url" value="auditlogcontroller">
        <input type="text" name="action" placeholder="Action contains…" value="<?= $e($filters['action'] ?? '') ?>">
        <input type="text" name="entity_type" placeholder="Record type" value="<?= $e($filters['entity_type'] ?? '') ?>">
        <input type="number" name="user_id" placeholder="User ID" value="<?= $e($filters['user_id'] ?? '') ?>">
        <button class="btn small" type="submit">Filter</button>
        <a class="btn secondary small" href="<?= $e($auditUrl) ?>">Clear</a>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Time</th>
              <th>User</th>
              <th>Action</th>
              <th>Record</th>
              <th>Details</th>
              <th>IP address</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$logs): ?>
              <tr><td colspan="6" class="empty">No log entries found.</td></tr>
            <?php endif; ?>
            <?php foreach ($logs as $l): ?>
              <tr>
                <td><strong><?= $e(date('M j, Y', strtotime($l['created_at']))) ?></strong><small><?= $e(date('H:i:s', strtotime($l['created_at']))) ?></small></td>
                <td><?= $e(trim($l['user_name'] ?? '') ?: ($l['user_id'] ? 'User #' . $l['user_id'] : 'System')) ?><small>ID: <?= $e($l['user_id']) ?></small></td>
                <td><strong><?= $e($l['action']) ?></strong></td>
                <td><?= $e($l['entity_type']) ?><?= $l['entity_id'] ? ' #' . $e($l['entity_id']) : '' ?></td>
                <td class="request-details-cell"><?= $fmt($l['details']) ?></td>
                <td><?= $e($l['ip_address']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="pager">
        <span>Page <?= (int) $page ?></span>
        <span>
          <?php if ($page > 1): ?><a class="btn secondary small" href="<?= $e($pageLink($page - 1)) ?>">← Newer</a><?php endif; ?>
          <?php if ($hasNext): ?><a class="btn secondary small" href="<?= $e($pageLink($page + 1)) ?>">Older →</a><?php endif; ?>
        </span>
      </div>
    </section>
  </main>
</body>
</html>
