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

$base    = '/Disaster_response/Public/';
$editing = $id !== null;
$title   = $editing ? 'Edit user' : 'Add user';
$action  = $base . ($editing ? 'users/edit/' . (int)$id : 'users/create');

// value of a text field / whether a select option is chosen
$val = function ($key) use ($values) {
    return e($values[$key] ?? '', '');
};
$sel = function ($key, $option) use ($values) {
    return (($values[$key] ?? '') === $option) ? 'selected' : '';
};
?>
<?php

$this->require_login('admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <link rel="stylesheet" href="<?= $base ?>CSS/style.css">
</head>
<body>
<div class="container">

  <div class="topbar">
    <h1><?= e($title) ?></h1>
  </div>

  <div class="panel">

    <div class="actions">
      <a class="btn secondary" href="<?= $base ?>users">&larr; Back to users</a>
    </div>

    <?php foreach ($errors as $error): ?>
      <div class="flash error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" action="<?= e($action) ?>">

      <label>First name
        <input type="text" name="FirstName" value="<?= $val('FirstName') ?>" required>
      </label>

      <label>Last name
        <input type="text" name="LastName" value="<?= $val('LastName') ?>" required>
      </label>

      <label>Email
        <input type="email" name="Email" value="<?= $val('Email') ?>" required>
      </label>

      <label>Gender
        <select name="Gender" required>
          <option value="">Choose…</option>
          <option value="Male"   <?= $sel('Gender', 'Male') ?>>Male</option>
          <option value="Female" <?= $sel('Gender', 'Female') ?>>Female</option>
        </select>
      </label>

      <label>Role
        <select name="Role" required>
          <option value="">Choose…</option>
          <?php foreach ($roles as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $sel('Role', $key) ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>Date of birth
        <input type="date" name="Birthdate" value="<?= $val('Birthdate') ?>" required>
      </label>

      <label>Shift
        <input type="text" name="shift_time" maxlength="50" value="<?= $val('shift_time') ?>" required>
      </label>

      <label>Password
        <input type="password" name="Psswd" minlength="8" autocomplete="new-password" <?= $editing ? '' : 'required' ?>>
        <?php if ($editing): ?>
          <small>Leave blank to keep the current password.</small>
        <?php endif; ?>
      </label>

      <div class="actions">
        <button class="btn" type="submit"><?= $editing ? 'Save changes' : 'Create user' ?></button>
      </div>

    </form>
  </div>

</div>
</body>
</html>