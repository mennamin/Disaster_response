
<?php

$this->require_login(['admin', 'incident_managment','department']);
?>
<?php
// Private/Views/backuprequests.view.php  (rendered by BackupRequestController::index)
$e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$pageUrl  = $self . '?url=backuprequestcontroller';
$auditUrl = $self . '?url=auditlogcontroller';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Backup Requests | Disaster Response</title>
  <link rel="stylesheet" href="<?= $e($cssUrl) ?>">
  <style>
    .filters{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:14px}
    .filters select{max-width:160px;padding:8px;border:1px solid #d4deeb;border-radius:8px;font:inherit;font-size:12px}
    .request-layout.single{grid-template-columns:1fr}
    /* style1.css has ".mini-stat span{display:block}", which overrides the icon's centering */
    .mini-stat .mini-icon{display:flex;align-items:center;justify-content:center;flex-shrink:0;line-height:1}
  </style>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="<?= $e($pageUrl) ?>">Disaster<span>Response</span></a>
    <nav>
      <a class="active" href="<?= $e($pageUrl) ?>">Backup Request</a>
      <?php if ($isAdmin): ?><a href="<?= $e($auditUrl) ?>">Audit Log</a><?php endif; ?>
    </nav>
    <span class="role-pill"><?= $e($roleLabel ?: 'Guest') ?></span>
  </header>

  <main class="container">
    <?php if ($error): ?>
      <div class="notice error"><strong>Database problem:</strong> <?= $e($error) ?></div>
    <?php endif; ?>
    <?php if ($flash): ?>
      <div class="notice <?= $e($flash['type']) ?>"><?= $e($flash['text']) ?></div>
    <?php endif; ?>

    <section class="page-heading">
      <div>
        <p class="eyebrow">RESOURCE COORDINATION</p>
        <h1>Backup requests</h1>
        <p class="muted">Request additional resources for an existing emergency incident.</p>
      </div>
      <div class="heading-stats">
        <div class="stat-card">
          <span>Total requests</span>
          <strong><?= sprintf('%02d', $stats['total']) ?></strong>
          <small>All resource requests</small>
        </div>
        <div class="stat-card">
          <span>Awaiting review</span>
          <strong><?= sprintf('%02d', $stats['waiting']) ?></strong>
          <small>Pending decisions</small>
        </div>
      </div>
    </section>

    <section class="panel">
      <div class="section-title">
        <div>
          <h2>Request backup from your department</h2>
          <p>Select an incident and enter the resources needed by your team.</p>
        </div>
      </div>

      <div class="request-layout single">
        <form class="request-form" method="post" action="<?= $e($self) ?>?url=backuprequestcontroller/submit">
          <label>Incident
            <?php if ($incidents): ?>
              <select name="incident_id" required>
                <option value="">Select an incident</option>
                <?php foreach ($incidents as $i): ?>
                  <option value="<?= $e($i['id']) ?>">#<?= $e($i['id']) ?> — <?= $e($i['type']) ?> (<?= $e($i['location']) ?>)</option>
                <?php endforeach; ?>
              </select>
            <?php else: ?>
              <input type="number" name="incident_id" min="1" placeholder="Incident ID" required>
            <?php endif; ?>
          </label>

          <label>Department
            <select name="department" required>
              <option value="">Select your department</option>
              <?php foreach ($departments as $d): ?>
                <option><?= $e($d) ?></option>
              <?php endforeach; ?>
            </select>
          </label>

          <label>Resource type
            <select name="resource_type">
              <?php foreach ($resourceTypes as $t): ?>
                <option><?= $e($t) ?></option>
              <?php endforeach; ?>
            </select>
          </label>

          <label>Quantity
            <input type="number" name="quantity" min="1" max="1000" value="1" required>
          </label>

          <label>Priority
            <select name="priority">
              <?php foreach ($priorities as $p): ?>
                <option value="<?= $e($p) ?>"<?= $p === 'high' ? ' selected' : '' ?>><?= $e(ucfirst($p)) ?></option>
              <?php endforeach; ?>
            </select>
          </label>

          <label class="full">Reason / details
            <textarea name="reason" rows="3" placeholder="Explain what is needed and why..." required></textarea>
          </label>

          <div class="full form-actions">
            <button class="btn primary" type="submit">Submit backup request</button>
          </div>
        </form>
      </div>
    </section>

    <section class="queue-overview">
      <div class="mini-stat">
        <span class="mini-icon amber">◷</span>
        <div><strong><?= sprintf('%02d', $stats['waiting']) ?></strong><span>Waiting</span></div>
      </div>
      <div class="mini-stat">
        <span class="mini-icon red">!</span>
        <div><strong><?= sprintf('%02d', $stats['critical']) ?></strong><span>Critical priority</span></div>
      </div>
      <div class="mini-stat">
        <span class="mini-icon green">✓</span>
        <div><strong><?= sprintf('%02d', $stats['solved']) ?></strong><span>Solved</span></div>
      </div>
    </section>

    <section class="panel queue-panel">
      <div class="section-title">
        <div>
          <p class="eyebrow">OVERVIEW</p>
          <h2>Request queue</h2>
        </div>
        <span class="queue-count"><?= sprintf('%02d', count($requests)) ?> shown</span>
      </div>

      <form class="filters" method="get" action="<?= $e($self) ?>">
        <input type="hidden" name="url" value="backuprequestcontroller">
        <select name="status">
          <option value="">Open requests</option>
          <?php foreach ($statuses as $s): ?>
            <option value="<?= $e($s) ?>"<?= ($filters['status'] ?? '') === $s ? ' selected' : '' ?>><?= $e(ucfirst($s)) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="priority">
          <option value="">All priorities</option>
          <?php foreach ($priorities as $p): ?>
            <option value="<?= $e($p) ?>"<?= ($filters['priority'] ?? '') === $p ? ' selected' : '' ?>><?= $e(ucfirst($p)) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn small" type="submit">Filter</button>
        <a class="btn secondary small" href="<?= $e($pageUrl) ?>">Clear</a>
      </form>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Request</th>
              <th>Incident / location</th>
              <th>Resource</th>
              <th>Priority</th>
              <th>Details</th>
              <th>Department</th>
              <th>Status</th>
              <th>Update</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$requests): ?>
              <tr><td colspan="8" class="empty">No backup requests found.</td></tr>
            <?php endif; ?>
            <?php foreach ($requests as $r): ?>
              <tr>
                <td><strong>#<?= $e(sprintf('%02d', $r['id'])) ?></strong><small><?= $e(date('M j, H:i', strtotime($r['created_at']))) ?></small></td>
                <td>
                  <?php if (!empty($r['incident_type'])): ?>
                    <strong><?= $e($r['incident_type']) ?></strong><small><?= $e($r['incident_location'] ?? '') ?></small>
                  <?php else: ?>
                    <strong>Incident #<?= $e($r['incident_id']) ?></strong>
                  <?php endif; ?>
                </td>
                <td><?= $e($r['resource_type']) ?><small>Quantity: <?= $e($r['quantity']) ?></small></td>
                <td><span class="priority <?= $e($r['priority']) ?>"><?= $e(ucfirst($r['priority'])) ?></span></td>
                <td class="request-details-cell"><?= $e($r['reason']) ?><small>Requested by: <?= $e(trim($r['requested_by_name'] ?? '') ?: 'User #' . $r['requested_by']) ?></small></td>
                <td><?= $e($r['department']) ?></td>
                <td><span class="status <?= $e($r['status']) ?>"><?= $e(ucfirst($r['status'])) ?></span></td>
                <td>
                  <?php if ($canReview): ?>
                    <form class="inline-form" method="post" action="<?= $e($self) ?>?url=backuprequestcontroller/savestatus/<?= (int) $r['id'] ?>">
                      <select name="status" aria-label="Status">
                        <?php foreach ($statuses as $s): ?>
                          <option value="<?= $e($s) ?>"<?= $r['status'] === $s ? ' selected' : '' ?>><?= $e(ucfirst($s)) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <button class="btn small" type="submit">Save</button>
                    </form>
                  <?php else: ?>
                    —
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>