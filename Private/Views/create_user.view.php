<?php

  $this->view('/includes/headerin');

  
$this->require_login('admin');
?>


<!DOCTYPE html>
<html>
<head>
<title>create user</title>
<link rel="stylesheet" href="Disaster_response/Public/CSS/create_user1.css">
</head>
<body>
  <form class="hi" method ="POST" id="form">
    <h2 id="title">Create user</h2>
      <?php if (!empty($errors)): ?>
  <ul>
    <?php foreach ($errors as $e): ?>
      <li><?php echo htmlspecialchars($e) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
    <input type="text" name="FirstName" id="firsname" placeholder="firstName" required>
        <input type="text" id="lastname" name="LastName" placeholder="lastName" required>
    <input type="email" id="email" name="Email" placeholder="Email" required>
    <input type="password" id="password" name="Psswd" placeholder="Password" required>
    <input type="password" id="confirm"  name="Confirm"  placeholder="Confirm password" required>
    <select name="shift_time" id="shifttime" required>
  <option value="day">day</option>
  <option value="night">night</option>
</select>
  <!-- <input type="text" id="reporterid" placeholder="Reporter id" required>-->
    <select name="Role" id="role">
      <option value="reporter">reporter</option>
      <option value="incident_management">incident managment</option>
      <option value="department">department</option>
      <option value="admin">admin</option>
    </select>
    <input type="date" id="birthday" name="Birthdate" placeholder="Date of birth" required>
    <div class="gender-group">
      <span>Gender:</span>
      <label for="male">
        <input type="radio"  name="Gender"  id="male" value="male" required> Male
      </label>
      <label for="female">
        <input type="radio" id="female"  name="Gender"  value="female" required> Female
      </label>
    </div>
 
    <button type="submit" id="submit">Create user</button>
    <p id="msg"></p>
  </form>

  
</body>
</html>

<?php
   $this->view('/includes/footer');
?>