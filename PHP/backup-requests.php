
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Backup Requests | Disaster Response</title>
  <link rel="stylesheet" href="../CSS/style1.css">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="backup-requests.php">Disaster<span>Response</span></a>
    <nav>
      <a class="active" href="backup-requests.php">Backup Request</a>
      <a href="best-route.php">Best Route</a>
    </nav>
    <span class="role-pill">Admin · UI Preview</span>
  </header>

  <main class="container">
    <div class="phase-note">
      <strong>PHASE 1 — UI DESIGN ONLY</strong> · Static preview. Forms, status updates, route calculation, and database operations are not active yet.
    </div>

    <section class="page-heading">
      <div>
        <p class="eyebrow">RESOURCE COORDINATION</p>
        <h1>Backup requests</h1>
        <p class="muted">Request additional resources for an existing emergency incident.</p>
      </div>
      <div class="heading-stats">
        <div class="stat-card">
          <span>Total requests</span>
          <strong>08</strong>
          <small>All resource requests</small>
        </div>
        <div class="stat-card">
          <span>Awaiting review</span>
          <strong>04</strong>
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

      <div class="request-layout">
        <form class="request-form" onsubmit="return false">
          <label>Incident
            <select>
              <option>Select an incident</option>
              <option>#1 — Building fire (Tahrir Square, Cairo)</option>
              <option>#2 — Road accident (Cairo Tower, Cairo)</option>
              <option>#3 — Flooded street (Nasr City, Cairo)</option>
            </select>
          </label>

          <label>Department
            <select>
              <option>Select your department</option>
              <option>Police Department</option>
              <option>Hospital Department</option>
              <option>Fire Department</option>
              <option>Rescue Department</option>
              <option>Civil Defense Department</option>
            </select>
          </label>

          <label>Resource type
            <select>
              <option>Ambulance</option>
              <option>Fire engine</option>
              <option>Rescue team</option>
              <option>Medical supplies</option>
              <option>Other</option>
            </select>
          </label>

          <label>Quantity
            <input type="number" min="1" max="1000" value="1">
          </label>

          <label>Priority
            <select>
              <option>Low</option>
              <option>Medium</option>
              <option selected>High</option>
              <option>Critical</option>
            </select>
          </label>

          <label class="full">Reason / details
            <textarea rows="3" placeholder="Explain what is needed and why..."></textarea>
          </label>

          <div class="full form-actions">
            <button class="btn primary static-control" type="button">Submit backup request</button>
          </div>
        </form>

        <aside class="incident-report-card">
          <p class="eyebrow">INCIDENT REPORT</p>
          <h3>Select an incident</h3>
          <p class="report-hint">Incident information preview.</p>
          <div class="report-detail"><span>Location</span><strong>—</strong></div>
          <div class="report-detail"><span>Lead department</span><strong>—</strong></div>
          <div class="report-detail"><span>Priority</span><strong>—</strong></div>
          <div class="report-detail"><span>Status</span><strong>—</strong></div>
          <div class="report-description">
            <span>Report details</span>
            <p>Incident details will be shown here in Phase 2.</p>
          </div>
        </aside>
      </div>
    </section>

    <section class="queue-overview">
      <div class="mini-stat">
        <span class="mini-icon amber">◷</span>
        <div><strong>04</strong><span>Waiting</span></div>
      </div>
      <div class="mini-stat">
        <span class="mini-icon red">!</span>
        <div><strong>02</strong><span>Critical priority</span></div>
      </div>
      <div class="mini-stat">
        <span class="mini-icon green">✓</span>
        <div><strong>02</strong><span>Solved</span></div>
      </div>
    </section>

    <section class="panel queue-panel">
      <div class="section-title">
        <div>
          <p class="eyebrow">OVERVIEW</p>
          <h2>Request queue</h2>
          <p>Sample rows shown for layout preview only.</p>
        </div>
        <span class="queue-count">08 requests</span>
      </div>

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
            <tr>
              <td><strong>#08</strong><small>Oct 26, 10:30</small></td>
              <td><strong>Building fire</strong><small>Tahrir Square, Cairo</small></td>
              <td>Fire engine<small>Quantity: 2</small></td>
              <td><span class="priority critical">Critical</span></td>
              <td class="request-details-cell">Additional fire suppression support needed.<small>Requested by: Demo User</small></td>
              <td>Fire Department</td>
              <td><span class="status waiting">Waiting</span></td>
              <td>
                <select aria-label="Status preview">
                  <option>Waiting</option>
                  <option>Approved</option>
                  <option>Solved</option>
                </select>
                <button class="btn small static-control" type="button">Save</button>
              </td>
            </tr>
            <tr>
              <td><strong>#07</strong><small>Oct 26, 09:15</small></td>
              <td><strong>Road accident</strong><small>Cairo Tower, Cairo</small></td>
              <td>Ambulance<small>Quantity: 1</small></td>
              <td><span class="priority high">High</span></td>
              <td class="request-details-cell">Medical assistance required at the scene.<small>Requested by: Demo User</small></td>
              <td>Hospital Department</td>
              <td><span class="status approved">Approved</span></td>
              <td>
                <select aria-label="Status preview">
                  <option>Approved</option>
                  <option>Waiting</option>
                  <option>Solved</option>
                </select>
                <button class="btn small static-control" type="button">Save</button>
              </td>
            </tr>
            <tr>
              <td><strong>#06</strong><small>Oct 25, 18:45</small></td>
              <td><strong>Flooded street</strong><small>Nasr City, Cairo</small></td>
              <td>Rescue team<small>Quantity: 3</small></td>
              <td><span class="priority medium">Medium</span></td>
              <td class="request-details-cell">Support for residents in affected area.<small>Requested by: Demo User</small></td>
              <td>Rescue Department</td>
              <td><span class="status solved">Solved</span></td>
              <td>
                <select aria-label="Status preview">
                  <option>Solved</option>
                  <option>Waiting</option>
                  <option>Approved</option>
                </select>
                <button class="btn small static-control" type="button">Save</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>

  <script src="app.js"></script>
</body>
</html>
