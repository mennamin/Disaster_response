<?php
  echo $this->view('/includes/header');

  

$this->require_login('admin');
?>

<?php

$this->require_login();

if (!function_exists('e')) {
    function e($value, $default = '—')
    {
        if ($value === null || $value === '') {
            $value = $default;
        }
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$fullName = trim(($user->FirstName ?? '') . ' ' . ($user->LastName ?? ''));



$photo =  'Disaster_response/Public/images/pfp.jpg';
$base  = '/Disaster_response/Public/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link rel="stylesheet" href="/Disaster_response/Public/CSS/prof.css">
</head>
<body>

<div class="big-card">

    <div class="pic-n-name">
        <img id="pic" src="<?= e($photo) ?>" alt="pfp">
        <div class="name-card">
            <div id="txt-pfp"><?= e($fullName) ?></div>
            <div class="role-card">
                <div id="role">Role:</div>
                <div id="txt-role"><?= e($user->Role ?? null) ?></div>
            </div>
            <div class="small-txt">
                <div class="small-info" id="email"><?= e($user->Email ?? null) ?></div>
            </div>
        </div>
    </div>

    <div id="info-parent">
        <div class="info-card" id="infc1">
            <div class="txt-box">
                <div class="txt-style">WORK ID: </div>
            </div>
            <img id="repid" src="'Disaster_response/Public/images/repID.png" alt="Reporter ID">
             <?php echo $user->id?>
        </div>
        

    </div>

    <div id="info-parent2">
        <div class="txt-box txt-style2">
            <div class="txt-style">EMPLOYEE INFORMATION: </div>
        </div>
        <br><hr>

        <div class="wide-left">
            <div class="txt-style down"><b>Gender: </b><?= e($user->Gender ?? null) ?></div>
            <div class="txt-style txt5 down"><b>Date of Birth: </b><?= e($user->Birthdate ?? null) ?></div>
            <div class="txt-style down side"><b>Address: </b><?= e($user->Email ?? null) ?></div>
        </div>

        <br><hr>

        <div class="wide-col">
            <div class="txt-style down s"><b>Shift: </b><?= e($user->shift_time ?? null) ?></div>

            <div class="txt-style down s"><b>Joined since </b><?= e($user->CreatedAt ?? 0) ?></div>
        </div>
    </div>
<form method="POST"
      action="<?= $base ?>editpf/delete"
      onsubmit="return confirm('Delete this user?');">

    <input type="hidden" name="id"
           value="<?= (int)$user->id ?>">

    <button type="submit" class="btn danger">
        Delete User
    </button>

</form>
</div>

</body>
</html>