<!DOCTYPE html>
<html lang="en">
<head>
  <?php

$this->require_login(['admin','reporter']);
?>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Report a New Incident</title>
  <link rel="stylesheet" href="Disaster_response/Public/CSS/style.css">
</head>
<body>
<div id="page"></div>
<script>


var roles = ['reporter', 'incident_manager', 'department', 'admin'];
var severities = ['critical', 'high', 'medium', 'low'];
var statuses = ['open', 'assigned', 'resolved', 'closed'];
var incidentTypes = ['Fire', 'Car accident', 'Burglary', 'Medical emergency', 'Flood', 'Building collapse', 'Other'];

var storageKey = 'disaster_response_data';
var redirecting = false;

function e(text) {
  text = String(text);
  text = text.replace(/&/g, '&amp;');
  text = text.replace(/</g, '&lt;');
  text = text.replace(/>/g, '&gt;');
  text = text.replace(/"/g, '&quot;');
  text = text.replace(/'/g, '&#039;');
  return text;
}

function ucfirst(text) {
  return text.charAt(0).toUpperCase() + text.slice(1);
}

function roleLabel(role) {
  var words = role.split('_');
  var result = [];
  for (var i = 0; i < words.length; i++) {
    result.push(ucfirst(words[i]));
  }
  return result.join(' ');
}


function startedText(started) {
  if (started == '') {
    return '-';
  }
  var months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  var parts = started.split('-');
  return months[parseInt(parts[1], 10) - 1] + ' ' + parts[0];
}


function getInitials(name) {
  var words = name.trim().split(' ');
  var letters = words[0].substring(0, 1).toUpperCase();
  if (words.length > 1) {
    letters = letters + words[words.length - 1].substring(0, 1).toUpperCase();
  }
  return letters;
}


function loadData() {
  try {
    var saved = localStorage.getItem(storageKey);
    if (saved) {
      return JSON.parse(saved);
    }
  } catch (err) {
  }
  return {};
}

function saveData() {
  try {
    localStorage.setItem(storageKey, JSON.stringify(data));
  } catch (err) {
  }
}

var data = loadData();
var params = new URLSearchParams(location.search);


function seedData() {

  data.users = [
    {id: 1, name: 'Peter Ben Parker', email: 'peterparker@gmail.com', role: 'reporter', started: '2018-03'},
    {id: 2, name: 'Mary Jane', email: 'maryjane@gmail.com', role: 'incident_manager', started: '2019-06'},
    {id: 3, name: 'Department Staff', email: 'staff@gmail.com', role: 'department', started: '2020-01'},
    {id: 4, name: 'Admin', email: 'admin@city.gov', role: 'admin', started: '2017-09'}
  ];
  data.next_user_id = 5;

  data.incidents = [
    {id: 101, type: 'Fire', location: 'Nasr City', reporter_id: 1, severity: 'critical', status: 'assigned', note: 'Fire trucks on the way', time: '02:10', injured: 3, dead: 0, description: 'A fire started in a shop on the ground floor of a building.'},
    {id: 100, type: 'Car accident', location: 'Maadi', reporter_id: 1, severity: 'high', status: 'open', note: '', time: '01:45', injured: 2, dead: 0, description: 'Two cars collided on the main road.'},
    {id: 99, type: 'Burglary', location: 'Zamalek', reporter_id: 1, severity: 'medium', status: 'open', note: '', time: '01:10', injured: 0, dead: 0, description: 'A shop was broken into while the owner was away.'},
    {id: 98, type: 'Burglary', location: 'Dokki', reporter_id: 1, severity: 'medium', status: 'resolved', note: 'Suspect arrested', time: '00:30', injured: 0, dead: 0, description: 'An apartment was robbed during the night.'},
    {id: 97, type: 'Medical', location: 'Heliopolis', reporter_id: 1, severity: 'low', status: 'closed', note: '', time: '23:50', injured: 1, dead: 0, description: 'A man fainted in the street.'},
    {id: 96, type: 'Car accident', location: 'Dokki', reporter_id: 1, severity: 'high', status: 'assigned', note: 'Ambulance sent', time: '00:50', injured: 4, dead: 1, description: 'A bus and a car collided at an intersection.'}
  ];

  data.backup_pending = 1;
  saveData();
}

if (!data.users || params.has('reset')) {
  seedData();
  if (params.has('reset')) {
    redirecting = true;
    location.replace(location.pathname);
  }
}


function setMessage(text, type) {
  data.message = {text: text, type: type};
  saveData();
}

function getMessage() {
  if (data.message && !redirecting) {
    var message = data.message;
    delete data.message;
    saveData();
    return message;
  }
  return false;
}



function getUser(id) {
  for (var i = 0; i < data.users.length; i++) {
    if (data.users[i].id == id) {
      return data.users[i];
    }
  }
  return false;
}

function userName(id) {
  var u = getUser(id);
  if (u) {
    return u.name;
  }
  return 'Unknown';
}


function checkUser(name, email, role, started, skipId) {
  if (name == '' || email == '') {
    return 'Name and email are required.';
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    return 'Invalid email address.';
  }
  if (roles.indexOf(role) == -1) {
    return 'Invalid role.';
  }
  if (started != '' && (started.length != 7 || started.substring(4, 5) != '-')) {
    return 'Started on must be a month and a year.';
  }
  for (var i = 0; i < data.users.length; i++) {
    var u = data.users[i];
    if (u.id != skipId && u.email.toLowerCase() == email.toLowerCase()) {
      return 'That email is already used by another user.';
    }
  }
  return '';
}

function addUser(name, email, role, started) {
  name = name.trim();
  email = email.trim();

  var error = checkUser(name, email, role, started, 0);
  if (error != '') {
    return error;
  }

  var id = data.next_user_id;
  data.next_user_id = id + 1;
  data.users.push({id: id, name: name, email: email, role: role, started: started});
  saveData();
  return '';
}

function updateUser(id, name, email, role, started, myId) {
  name = name.trim();
  email = email.trim();

  var old = getUser(id);
  if (!old) {
    return 'User not found.';
  }
  var error = checkUser(name, email, role, started, id);
  if (error != '') {
    return error;
  }
  if (id == myId && role != old.role) {
    return "You can't change your own role.";
  }

  for (var i = 0; i < data.users.length; i++) {
    if (data.users[i].id == id) {
      data.users[i].name = name;
      data.users[i].email = email;
      data.users[i].role = role;
      data.users[i].started = started;
    }
  }
  saveData();
  return '';
}

function deleteUser(id, myId) {
  if (id == myId) {
    return 'You cannot delete your own account.';
  }
  if (!getUser(id)) {
    return 'User not found.';
  }

  var left = [];
  for (var i = 0; i < data.users.length; i++) {
    if (data.users[i].id != id) {
      left.push(data.users[i]);
    }
  }
  data.users = left;
  saveData();
  return '';
}



function isActive(incident) {
  return incident.status == 'open' || incident.status == 'assigned';
}


function countStatus(list, wanted) {
  var count = 0;
  for (var i = 0; i < list.length; i++) {
    if (wanted.indexOf(list[i].status) != -1) {
      count = count + 1;
    }
  }
  return count;
}

function countCritical() {
  var count = 0;
  for (var i = 0; i < data.incidents.length; i++) {
    var inc = data.incidents[i];
    if (inc.severity == 'critical' && isActive(inc)) {
      count = count + 1;
    }
  }
  return count;
}

function incidentsOf(reporterId) {
  var list = [];
  for (var i = 0; i < data.incidents.length; i++) {
    if (data.incidents[i].reporter_id == reporterId) {
      list.push(data.incidents[i]);
    }
  }
  return list;
}

function incidentsWithStatus(status) {
  var list = [];
  for (var i = 0; i < data.incidents.length; i++) {
    if (data.incidents[i].status == status) {
      list.push(data.incidents[i]);
    }
  }
  return list;
}


function sortIncidents(list) {
  var sorted = [];

  for (var s = 0; s < severities.length; s++) {
    for (var i = 0; i < list.length; i++) {
      if (list[i].severity == severities[s] && isActive(list[i])) {
        sorted.push(list[i]);
      }
    }
  }
  for (var s = 0; s < severities.length; s++) {
    for (var i = 0; i < list.length; i++) {
      if (list[i].severity == severities[s] && !isActive(list[i])) {
        sorted.push(list[i]);
      }
    }
  }
  return sorted;
}


function isNumeric(value) {
  return String(value).trim() != '' && !isNaN(Number(value));
}

function twoDigits(number) {
  if (number < 10) {
    return '0' + number;
  }
  return '' + number;
}

function addIncident(type, location, severity, injured, dead, description, reporterId) {
  location = location.trim();
  description = description.trim();

  if (incidentTypes.indexOf(type) == -1) {
    return 'Please choose the type of disaster.';
  }
  if (location == '') {
    return 'Please write the location.';
  }
  if (severities.indexOf(severity) == -1) {
    return 'Please choose how critical it is.';
  }

  if (injured != 'unknown' && (!isNumeric(injured) || injured < 0)) {
    return 'The number of injured people must be 0 or more, or unknown.';
  }
  if (dead != 'unknown' && (!isNumeric(dead) || dead < 0)) {
    return 'The number of dead people must be 0 or more, or unknown.';
  }
  if (description == '') {
    return 'Please describe what happened.';
  }

  if (injured != 'unknown') { injured = parseInt(injured, 10); }
  if (dead != 'unknown') { dead = parseInt(dead, 10); }


  var newId = 1;
  for (var i = 0; i < data.incidents.length; i++) {
    if (data.incidents[i].id >= newId) {
      newId = data.incidents[i].id + 1;
    }
  }

  var now = new Date();

  var created = {
    id: newId,
    type: type,
    location: location,
    reporter_id: reporterId,
    severity: severity,
    status: 'open',
    note: '',
    time: twoDigits(now.getHours()) + ':' + twoDigits(now.getMinutes()),
    injured: injured,
    dead: dead,
    description: description.substring(0, 1000)
  };

  data.incidents.unshift(created);
  saveData();
  return '';
}


function updateIncident(id, severity, status, note) {
  if (severities.indexOf(severity) == -1 || statuses.indexOf(status) == -1) {
    return 'Invalid severity or status.';
  }
  for (var i = 0; i < data.incidents.length; i++) {
    if (data.incidents[i].id == id) {
      data.incidents[i].severity = severity;
      data.incidents[i].status = status;
      data.incidents[i].note = note.trim().substring(0, 200);
      saveData();
      return '';
    }
  }
  return 'Incident not found.';
}
</script>
<script>


var DEMO_MODE = true;

if (DEMO_MODE && !redirecting && params.has('as') && getUser(parseInt(params.get('as'), 10))) {
  data.demo_user_id = parseInt(params.get('as'), 10);
  saveData();
}

function currentUser() {
  if (DEMO_MODE) {
    var user = false;
    if (data.demo_user_id !== undefined) {
      user = getUser(data.demo_user_id);
    }
    if (!user) {
      for (var i = 0; i < data.users.length; i++) {
        if (data.users[i].role == 'admin' && !user) {
          user = data.users[i];
        }
      }
    }
    if (user) {
      data.demo_user_id = user.id;
      saveData();
    }
    return user;
  }


  if (data.user_id !== undefined) {
    return getUser(data.user_id);
  }
  return false;
}

function dashboardFor(role) {
  if (role == 'admin') {
    return 'admin_dashboard';
  } else if (role == 'incident_manager') {
    return 'manager_dashboard';
  } else if (role == 'department') {
    return 'department_dashboard';
  }
  return 'reporter_dashboard';
}


function requireRole(allowed) {
  var user = currentUser();
  if (user && allowed.indexOf(user.role) != -1) {
    return;
  }

  for (var i = 0; i < data.users.length; i++) {
    if (allowed.indexOf(data.users[i].role) != -1) {
      data.user_id = data.users[i].id;
      data.demo_user_id = data.users[i].id;
      saveData();
      return;
    }
  }
}
</script>
<script>


function toggleMenu(event) {
  event.stopPropagation();
  document.getElementById('account').classList.toggle('open');
}
function closeMenu() {
  document.getElementById('account').classList.remove('open');
}
document.onclick = closeMenu;

function headerHtml(pageTitle) {
  var account = currentUser();
  var roleName = roleLabel(account.role);


  var words = account.name.split(' ');
  var initials = words[0].substring(0, 1).toUpperCase();
  if (words.length > 1) {
    initials = initials + words[words.length - 1].substring(0, 1).toUpperCase();
  }

  document.title = pageTitle;

  var style = document.createElement('style');
  style.textContent = '\n' +
'.dash-bar {\n' +
'  display: flex;\n' +
'  flex-wrap: wrap;\n' +
'  align-items: stretch;\n' +
'  gap: 10px;\n' +
'  margin-bottom: 18px;\n' +
'  padding: 8px;\n' +
'  background: var(--inner-bg);\n' +
'  border-radius: 999px;\n' +
'}\n' +
'.dash-link {\n' +
'  display: flex;\n' +
'  flex-direction: column;\n' +
'  justify-content: center;\n' +
'  padding: 8px 22px;\n' +
'  border-radius: 999px;\n' +
'  color: var(--text);\n' +
'  text-decoration: none;\n' +
'  line-height: 1.15;\n' +
'}\n' +
'.dash-link small { color: var(--muted); font-style: italic; }\n' +
'.dash-link:hover { background: #d3e0fa; }\n' +
'.dash-link.current { background: var(--accent); color: #fff; }\n' +
'.dash-link.current small { color: #dfe6ff; }\n' +
'.dash-link.reset { margin-left: auto; color: var(--muted); font-style: italic; }\n';
  document.head.appendChild(style);

  var html = '';
  html += '<div class="container">\n';
  html += '  <div class="topbar">\n';
  html += '    <h1>' + e(pageTitle) + '</h1>\n';
  html += '\n';
  html += '    <div class="topbar-right">\n';
  html += '      <div class="account" id="account">\n';
  html += '        <button type="button" class="account-btn" onclick="toggleMenu(event)">\n';
  html += '          <span class="avatar">' + e(initials) + '</span>\n';
  html += '          <span class="account-text">\n';
  html += '            <strong>' + e(account.name) + '</strong>\n';
  html += '            <small>' + e(roleName) + '</small>\n';
  html += '          </span>\n';
  html += '        </button>\n';
  html += '        <div class="account-menu">\n';
  html += '          <div class="avatar big">' + e(initials) + '</div>\n';
  html += '          <div class="menu-name">' + e(account.name) + '</div>\n';
  html += '          <div class="menu-email">' + e(account.email) + '</div>\n';
  html += '          <div class="menu-role">' + e(roleName) + '</div>\n';
  html += '          <a class="btn small secondary" href="profile">View profile</a>\n';
  html += '        </div>\n';
  html += '      </div>\n';
  html += '    </div>\n';
  html += '  </div>\n';
  html += '\n';

  if (DEMO_MODE) {
    html += '    <div class="dash-bar">\n';
    for (var i = 0; i < data.users.length; i++) {
      var u = data.users[i];
      var current = '';
      if (u.id == account.id) {
        current = ' current';
      }
      html += '        <a class="dash-link' + current + '" href="' + dashboardFor(u.role) + '?as=' + e(u.id) + '">\n';
      html += '          ' + e(roleLabel(u.role)) + ' dashboard\n';
      html += '          <small>' + e(u.name) + '</small>\n';
      html += '        </a>\n';
    }
    html += '      <a class="dash-link reset" href="?reset=1">Reset data</a>\n';
    html += '    </div>\n';
  }

  html += '  <div class="panel">\n';
  return html;
}
</script>
<script>


function footerHtml() {
  var html = '';
  html += '</div>\n';
  html += '\n';
  html += '<style>\n';
  html += '  .site-footer {\n';
  html += '    text-align: center;\n';
  html += '    color: var(--muted);\n';
  html += '    font-style: italic;\n';
  html += '    font-size: 15px;\n';
  html += '    padding: 18px 10px 0;\n';
  html += '  }\n';
  html += '  .site-footer strong { color: var(--text); font-style: normal; }\n';
  html += '</style>\n';
  html += '<div class="site-footer">\n';
  html += '  <strong>Disaster Response System</strong> &middot; Incident reporting and emergency coordination<br>\n';
  html += '  &copy; ' + new Date().getFullYear() + ' All rights reserved\n';
  html += '</div>\n';
  html += '\n';
  html += '</div>\n';
  return html;
}
</script>
<script>
requireRole(['reporter', 'admin']);

var me = currentUser();
var back = dashboardFor(me.role);


var formType = '';
var formLocation = '';
var formSeverity = 'medium';
var formInjured = 0;
var formDead = 0;
var formDescription = '';
var message = getMessage();


function sendReport(form) {
  var values = new FormData(form);
  formType = values.get('type');
  formLocation = values.get('location');
  formSeverity = values.get('severity');
  formInjured = values.get('injured');
  formDead = values.get('dead');

  if (values.has('injured_unknown')) { formInjured = 'unknown'; }
  if (values.has('dead_unknown')) { formDead = 'unknown'; }
  formDescription = values.get('description');

  var error = addIncident(formType, formLocation, formSeverity, formInjured, formDead, formDescription, me.id);

  if (error == '') {
    setMessage('Report sent.', 'ok');
    location.href = 'report_incident';
    return false;
  }

  message = {text: error, type: 'error'};
  showPage();
  return false;
}

function showPage() {
  var pageTitle = 'Report a New Incident';
  var html = headerHtml(pageTitle);
  html += '<div class="actions">\n';
  html += '  <a class="btn secondary" href="' + back + '">&larr; Back to dashboard</a>\n';
  html += '</div>\n';
  html += '\n';
  if (message) {
    html += '  <div class="flash ' + message.type + '">' + e(message.text) + '</div>\n';
  }
  html += '\n';
  html += '<form method="post" onsubmit="return sendReport(this);">\n';
  html += '  <div class="form-grid">\n';
  html += '    <div>\n';
  html += '      <label>Type of disaster</label>\n';
  html += '      <select name="type" required>\n';
  html += '        <option value="" disabled ' + (formType == '' ? 'selected' : '') + '>Choose the type</option>\n';
  for (var i = 0; i < incidentTypes.length; i++) {
    html += '          <option value="' + incidentTypes[i] + '" ' + (formType == incidentTypes[i] ? 'selected' : '') + '>' + incidentTypes[i] + '</option>\n';
  }
  html += '      </select>\n';
  html += '    </div>\n';
  html += '    <div>\n';
  html += '      <label>Location</label>\n';
  html += '      <input name="location" required placeholder="Street and area" value="' + e(formLocation) + '">\n';
  html += '    </div>\n';
  html += '    <div>\n';
  html += '      <label>How critical is the situation?</label>\n';
  html += '      <select name="severity">\n';
  for (var i = 0; i < severities.length; i++) {
    html += '          <option value="' + severities[i] + '" ' + (formSeverity == severities[i] ? 'selected' : '') + '>' + ucfirst(severities[i]) + '</option>\n';
  }
  html += '      </select>\n';
  html += '    </div>\n';
  html += '    <div>\n';
  html += '      <label>People injured</label>\n';
  html += '      <input type="number" name="injured" min="0" value="' + (formInjured != 'unknown' ? e(formInjured) : '') + '">\n';
  html += '      <label style="margin-top:6px"><input type="checkbox" name="injured_unknown" ' + (formInjured == 'unknown' ? 'checked' : '') + '> Unknown</label>\n';
  html += '    </div>\n';
  html += '    <div>\n';
  html += '      <label>People dead</label>\n';
  html += '      <input type="number" name="dead" min="0" value="' + (formDead != 'unknown' ? e(formDead) : '') + '">\n';
  html += '      <label style="margin-top:6px"><input type="checkbox" name="dead_unknown" ' + (formDead == 'unknown' ? 'checked' : '') + '> Unknown</label>\n';
  html += '    </div>\n';
  html += '  </div>\n';
  html += '\n';
  html += '  <div style="margin-bottom:18px">\n';
  html += '    <label>Description of the disaster</label>\n';
  html += '    <textarea name="description" rows="5" required placeholder="Write what the caller told you, for example: two people were injured when two cars collided.">' + e(formDescription) + '</textarea>\n';
  html += '  </div>\n';
  html += '\n';
  html += '  <button class="btn" type="submit">Send report</button>\n';
  html += '</form>\n';
  html += footerHtml();
  document.getElementById('page').innerHTML = html;
}

showPage();
</script>
</body>
</html>