<?php
  echo $this->view('/includes/header');
  
?>

<!DOCTYPE html>
<html>
<head>
<title>Log in</title>
<link rel="stylesheet" href="<?= rtrim(preg_replace('#/Public/index\.php$#i', '', $_SERVER['SCRIPT_NAME']), '/') ?>/Public/CSS/loginstyle.css">
</head>
<body>
  <form id="form" method="POST">
    <h2 id="title">Log in</h2>
     <?php if (!empty($errors)): ?>
    <ul>
      <?php foreach ($errors as $e): ?>
        <li><?php echo htmlspecialchars($e); ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
    <input type="email" name="Email" id="email" placeholder="Email" required>
    <input type="password" name="Psswd" id="password" placeholder="Password" required>
    <button type="submit" id="submit">Log in</button>
    <p id="msg"></p>
  </form>

</body>
</html>

<?php
  $this->view('/includes/footer');
?>
