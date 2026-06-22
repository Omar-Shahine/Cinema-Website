\<!DOCTYPE html>
<html>
<head>
    <title>Document</title>
    <link rel="stylesheet" href="Contact.style.css">
</head>
<body>
     <form action="Conactproc.php" method="POST">
        <h1>Contact us</h1>
        <input type="text" name="name" id="" placeholder="Name" required>
        <input type="text" name="email" id="" placeholder="Email" required>
        <textarea name="message" id="" cols="30" rows="10" placeholder="Message" required></textarea>
          <button type="submit" name="Contact">Submit
          </button>
    </form>
    <?php
      if (isset($_GET['error'])){
          echo '<p class="error">' . htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8') . '</p>';
      }
    
    ?>
</body>
</html>