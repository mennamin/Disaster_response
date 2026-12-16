<?php
  echo $this->view('/includes/header');
?>
<!DOCTYPE html>
<html>
<head>
<title>create user</title>
<link rel="stylesheet" href="Disaster_response/Public/CSS/create_user.css">
</head>
<body>
  <form id="form">
    <h2 id="title">Create user</h2>
    <input type="text" id="name" placeholder="Name" required>
    <input type="email" id="email" placeholder="Email" required>
    <input type="password" id="password" placeholder="Password" required>
    <input type="password" id="confirm" placeholder="Confirm password" required>
    <input type="tel" id="phone" placeholder="Phone number" required pattern="(\+20|0)1[0125][0-9]{8}" title="Enter a valid Egyptian mobile number, e.g. 01012345678">
    <input type="text" id="address" placeholder="Address" required>
    <input type="text" id="shifttime" placeholder="Shift time" required>
    <input type="text" id="shiftdays" placeholder="Shift days" required>
    <input type="text" id="reporterid" placeholder="Reporter id" required>
    <select name="role" id="role">
      <option value="reporter">reporter</option>
      <option value="incidentmanagment">incident managment</option>
      <option value="department">department</option>
      <option value="admin">admin</option>
    </select>
    <input type="date" id="birthday" placeholder="Date of birth" required>
    <div class="gender-group">
      <span>Gender:</span>
      <label for="male">
        <input type="radio" id="male" name="gender" value="male" required> Male
      </label>
      <label for="female">
        <input type="radio" id="female" name="gender" value="female" required> Female
      </label>
    </div>
    <label for="photo">Reporter id:</label>
    <input type="file" id="photo" accept="image/*" required>
    <label for="pfp">Profile Picture:</label>
    <input type="file" id="pfp" accept="image/*" required>
    <button type="submit" id="submit">Create user</button>
    <p id="msg"></p>
  </form>

  <script>
    var $ = function (id) { return document.getElementById(id); };

    function getUsers() {
      try {
        return JSON.parse(localStorage.getItem('users')) || [];
      } catch (e) {
        return [];
      }
    }

    function saveUsers(users) {
      localStorage.setItem('users', JSON.stringify(users));
    }

    $('form').onsubmit = function (e) {
      e.preventDefault();

      if (/\d/.test($('name').value)) {
        $('msg').textContent = 'Name cannot contain numbers.';
        return;
      }
      if ($('password').value !== $('confirm').value) {
        $('msg').textContent = 'Passwords do not match.';
        return;
      }

      var email = $('email').value.trim().toLowerCase();
      var users = getUsers();

      for (var i = 0; i < users.length; i++) {
        if (users[i].email === email) {
          $('msg').textContent = 'A user with this email already exists.';
          return;
        }
      }

      users.push({
        id: Date.now(),
        name: $('name').value.trim(),
        email: email,
        password: $('password').value,
        role: $('role').value,
        joined: new Date().toISOString().slice(0, 7),
        phone: $('phone').value,
        address: $('address').value,
        shift_time: $('shifttime').value,
        shift_days: $('shiftdays').value,
        reporter_id: $('reporterid').value,
        birthday: $('birthday').value,
        gender: document.querySelector('input[name="gender"]:checked').value
      });

      try {
        saveUsers(users);
      } catch (err) {
        $('msg').textContent = 'Could not save (storage full or blocked).';
        return;
      }

      $('msg').textContent = 'Account created.';
      window.location.href = 'users.php';
    };
  </script>
</body>
</html>

<?php
  echo $this->view('/includes/footer');
?>