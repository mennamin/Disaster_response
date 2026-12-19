<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Report a New Incident</title>
  <link rel="stylesheet" href="Disaster_response/Public/CSS/style.css">
</head>
<body>
<div id="page"></div>
<script>
// The address of the site. Every call to the backend starts with this.
// (No Public in it: .htaccess sends a Public address to a redirect, and a redirect turns a POST into a GET.)
var BASE = '/Disaster_response/';

var severities = ['critical', 'high', 'medium', 'low'];
var statuses = ['open', 'assigned', 'resolved', 'closed'];
var incidentTypes = ['Fire', 'Car accident', 'Burglary', 'Medical emergency', 'Flood', 'Building collapse', 'Other'];

// Makes text safe to put inside HTML (protection against XSS).
// Every value that comes from the backend goes through this function.
function e(text) {
  if (text === null || text === undefined) {
    text = '';
  }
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

// 2018-03 becomes March 2018
function startedText(started) {
  if (started == '') {
    return '-';
  }
  var months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  var parts = started.split('-');
  return months[parseInt(parts[1], 10) - 1] + ' ' + parts[0];
}

// The database writes the role as incident_managment (that spelling is in the Role column).
// The pages use incident_manager, so this turns one into the other.
function normalizeRole(role) {
  if (role == 'incident_managment') {
    return 'incident_manager';
  }
  return role;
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

// Calls the backend and gives back the answer (already turned from JSON into an object).
// Without a body it is a GET, with a body it is a POST.
// The answer always has: ok (true or false), status (the HTTP code), and message or error.
function callApi(path, body) {
  var options = {method: 'GET', credentials: 'same-origin', headers: {'Accept': 'application/json'}};
  if (body !== undefined) {
    options.method = 'POST';
    options.headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(body);
  }
  return fetch(BASE + path, options).then(function (response) {
    return response.json().then(function (result) {
      result.status = response.status;
      return result;
    });
  }).catch(function () {
    return {ok: false, status: 0, error: 'Could not reach the server. Please try again.'};
  });
}

// {text, type} for the green or red message at the top of the page
function messageFrom(result) {
  if (result.ok) {
    return {text: result.message, type: 'ok'};
  }
  return {text: result.error, type: 'error'};
}

function flashHtml(message) {
  if (message) {
    return '  <div class="flash ' + e(message.type) + '">' + e(message.text) + '</div>\n';
  }
  return '';
}

// Shows a page that only has a message (an error, or "you are not allowed").
function pageMessage(text, href, linkText) {
  var html = '<div class="container"><div class="panel">\n';
  html += '  <div class="flash error">' + e(text) + '</div>\n';
  if (href) {
    html += '  <div class="actions"><a class="btn" href="' + e(href) + '">' + e(linkText) + '</a></div>\n';
  }
  html += '</div></div>\n';
  document.getElementById('page').innerHTML = html;
}

// The first thing every page does: ask the backend who is logged in.
//   not logged in  -> go to the login page
//   wrong role     -> show "not allowed" with a link to the user's own dashboard
//   allowed        -> run render(user)
function startPage(allowed, render) {
  callApi('incidents/me').then(function (result) {
    if (result.status == 401) {
      location.href = BASE + 'login';
      return;
    }
    if (!result.ok) {
      pageMessage(result.error);
      return;
    }
    var user = result.user;
    user.role = normalizeRole(user.role);
    if (allowed.indexOf(user.role) == -1) {
      pageMessage('You are not allowed to see this page.', dashboardFor(user.role), 'Go to your dashboard');
      return;
    }
    render(user);
  });
}

function toggleMenu(event) {
  event.stopPropagation();
  document.getElementById('account').classList.toggle('open');
}
function closeMenu() {
  document.getElementById('account').classList.remove('open');
}
document.onclick = closeMenu;

// The top of every page: the title, the avatar menu with Log out.
function headerHtml(pageTitle, account) {
  var roleName = roleLabel(account.role);

  var words = account.name.trim().split(' ');
  var initials = words[0].substring(0, 1).toUpperCase();
  if (words.length > 1) {
    initials = initials + words[words.length - 1].substring(0, 1).toUpperCase();
  }

  document.title = pageTitle;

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
  html += '          <div class="menu-role">' + e(roleName) + '</div>\n';
  html += '          <a class="btn small secondary" href="profile">View profile</a>\n';
  html += '          <form method="post" action="' + BASE + 'logout" style="margin-top:8px">\n';
  html += '            <button class="btn small secondary" type="submit">Log out</button>\n';
  html += '          </form>\n';
  html += '        </div>\n';
  html += '      </div>\n';
  html += '    </div>\n';
  html += '  </div>\n';
  html += '\n';
  html += '  <div class="panel">\n';
  return html;
}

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
var me = null;
var back = '';

// what the user typed, so it is not lost when there is an error
var formType = '';
var formLocation = '';
var formSeverity = 'medium';
var formInjured = 0;
var formDead = 0;
var formDescription = '';
var message = null;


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

  var body = {
    type: formType,
    location: formLocation,
    severity: formSeverity,
    injured: formInjured,
    dead: formDead,
    description: formDescription
  };

  // the backend checks everything again and saves the report in the database
  callApi('incidents/store', body).then(function (result) {
    message = messageFrom(result);
    if (result.ok) {
      formType = '';
      formLocation = '';
      formSeverity = 'medium';
      formInjured = 0;
      formDead = 0;
      formDescription = '';
    }
    showPage();
  });
  return false;
}

function showPage() {
  var html = headerHtml('Report a New Incident', me);
  html += '<div class="actions">\n';
  html += '  <a class="btn secondary" href="' + back + '">&larr; Back to dashboard</a>\n';
  html += '</div>\n';
  html += '\n';
  html += flashHtml(message);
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

startPage(['reporter', 'admin'], function (user) {
  me = user;
  back = dashboardFor(me.role);
  showPage();
});
</script>
</body>
</html>
