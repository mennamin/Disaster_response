<?php
  echo $this->view('/includes/header');
 
?>

<!<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>home</title>
<link rel="stylesheet" href="Disaster_response/Public/CSS/indexstyle.css" >
</head>
<body>
  
 
  <div class="wrap">
    <div id ="imgbg">
    <img class="img" src="Disaster_response/Public/images/background.jpg"  alt ="firefighters saving others">
    </div>
    <p class="slogan"  id="aboutus">A second can cost a life</p>

    <main class="cards">
      <section class="card">
        <h2 class ="header" >Who are we</h2>
        <p class="parag"> We are an organization operating under the local government with a mission to save every life that can be saved and to protect every
          smile on a child's face even if we have to put our lives on the line.
        </p>
      </section>
      <section class="card">
        <h2 class="header">Our vision</h2>
        <p class="parag">We aspire to a future where children smile with their parents and families and friends live together in safety.</p>
      </section>
    </main>

    <div class="signin"><a href="Disaster_response/Public/PHP/login.php">Sign in</a></div>
  </div>
</body>
</html>
<?php
 echo"<pre>";
 print_r($rows);
?>
<?php
  echo $this->view('/includes/footer');
?>
