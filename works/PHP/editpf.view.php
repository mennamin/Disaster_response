
<?php

if (!function_exists('e')) {
    function e($value, $default = '')
    {
        if ($value === null) {
            $value = $default;
        }

        return htmlspecialchars(
            (string)$value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

$base = '/Disaster_response/Public/';

$name = trim(
    ($me->FirstName ?? '') . ' ' .
    ($me->LastName ?? '')
);

$initials = strtoupper(
    substr($me->FirstName ?? '', 0, 1) .
    substr($me->LastName ?? '', 0, 1)
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Edit User Profile</title>

    <link rel="stylesheet" href="<?= $base ?>CSS/prof.css">
    <link rel="stylesheet" href="<?= $base ?>CSS/editpf.css">

</head>

<body>

<div class="container">

    <div class="topbar">

        <h1>Edit User Profile</h1>

        <div class="topbar-right">

            <div class="account" id="account">

                <button type="button"
                        class="account-btn"
                        onclick="toggleMenu(event)">

                    <span class="avatar">
                        <?= e($initials) ?>
                    </span>

                    <span class="account-text">

                        <strong><?= e($name) ?></strong>

                        <small>Admin</small>

                    </span>

                </button>

                <div class="account-menu">

                    <div class="avatar big">
                        <?= e($initials) ?>
                    </div>

                    <div class="menu-name">
                        <?= e($name) ?>
                    </div>

                    <div class="menu-email">
                        <?= e($me->Email) ?>
                    </div>

                    <a class="btn small secondary"
                       href="<?= $base ?>profile/<?= (int)$me->id ?>">
                        View profile
                    </a>

                </div>

            </div>

        </div>

    </div>


    <div class="panel">

        <div class="actions">

            <a class="btn secondary"
               href="<?= $base ?>profile/<?= (int)$user->id ?>">

                &larr; Back to profile

            </a>

        </div>


        <?php if (!empty($errors)): ?>

            <div class="flash error">

                <ul>

                    <?php foreach ($errors as $error): ?>

                        <li><?= e($error) ?></li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>


        <form method="POST"
              action="<?= $base ?>editpf/<?= (int)$user->id ?>">

            <div class="big-card">


                <div class="pic-n-name">

                    <div class="name-card">

                        <label>First Name:</label>

                        <input
                            type="text"
                            name="FirstName"
                            value="<?= e($values['FirstName'] ?? '') ?>"
                            required
                        >


                        <label>Last Name:</label>

                        <input
                            type="text"
                            name="LastName"
                            value="<?= e($values['LastName'] ?? '') ?>"
                            required
                        >


                        <label>Role:</label>

                        <select name="Role" required>

                            <?php foreach ($roles as $key => $value): ?>

                                <option
                                    value="<?= e($key) ?>"
                                    <?= ($values['Role'] ?? '') === $key ? 'selected' : '' ?>
                                >

                                    <?= e($value) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>


                        <div class="small-txt">

                            <label>Email:</label>

                            <input
                                type="email"
                                name="Email"
                                value="<?= e($values['Email'] ?? '') ?>"
                                required
                            >

                        </div>

                    </div>

                </div>


                <hr>


                <h3>Employee Information</h3>


                <div id="info-parent2">

                    <div class="wide-left">

                        <div class="txt-style down">

                            <b>Gender:</b>

                            <label>

                                Male

                                <input
                                    type="radio"
                                    name="Gender"
                                    value="Male"
                                    <?= ($values['Gender'] ?? '') === 'Male' ? 'checked' : '' ?>
                                    required
                                >

                            </label>


                            <label>

                                Female

                                <input
                                    type="radio"
                                    name="Gender"
                                    value="Female"
                                    <?= ($values['Gender'] ?? '') === 'Female' ? 'checked' : '' ?>
                                >

                            </label>

                        </div>


                        <br>


                        <div class="txt-style down">

                            <b>Date of Birth:</b>

                            <input
                                type="date"
                                name="Birthdate"
                                value="<?= e($values['Birthdate'] ?? '') ?>"
                                required
                            >

                        </div>


                        <br>


                        <div class="txt-style down">

                            <b>Shift:</b>

                            <input
                                type="text"
                                name="shift_time"
                                value="<?= e($values['shift_time'] ?? '') ?>"
                                placeholder="Morning / Night"
                                required
                            >

                        </div>

                    </div>

                </div>


                <hr>


                <h3>Change Password</h3>

                <p>
                    Leave this field empty if you want to keep
                    the current password.
                </p>

                <input
                    type="password"
                    name="Psswd"
                    minlength="8"
                    placeholder="Enter new password"
                >


                <br><br>


                <div class="actions">

                    <button type="submit" class="btn">
                        Update Profile
                    </button>


                    <a class="btn secondary"
                       href="<?= $base ?>profile/<?= (int)$user->id ?>">

                        Cancel

                    </a>

                </div>


            </div>

        </form>

    </div>


    <div class="site-footer"
         style="text-align:center; padding:18px 10px 0;">

        <strong>Disaster Response System</strong>
        &middot; Incident reporting and emergency coordination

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
