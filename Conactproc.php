<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Process</title>
</head>
<body>
    <?php
    
    require 'dbconn.php';

    if (isset($_POST['Contact'])) {
        if (isset($_POST['name']) && isset($_POST['email']) && isset($_POST['message'])) {
            $name = strip_tags(trim($_POST['name']));
            $email = strip_tags(trim($_POST['email']));
            $message = strip_tags(trim($_POST['message']));

            if ($name === '' || $email === '' || $message === '') {
                header('Location: ./Contact.php?error=All fields are required');
                exit();
            }

            
            $stmt = mysqli_prepare($conn, "INSERT INTO contactinformation (name, email, message) VALUES (?, ?, ?)");
            if (!$stmt) {
            
                die('Prepare failed: ' . mysqli_error($conn));
            }
            mysqli_stmt_bind_param($stmt, 'sss', $name, $email, $message);
            $exec = mysqli_stmt_execute($stmt);
            if ($exec) {
                header('Location: ./Contact.php?error=Message sent successfully');
            } else {
                header('Location: ./Contact.php?error=Failed to send message: ' . urlencode(mysqli_error($conn)));
            }
            mysqli_stmt_close($stmt);
        }
    }

    mysqli_close($conn);
    ?>
</body>
</html>