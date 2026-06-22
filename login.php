<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PLUTO Cinema | Login</title>
    <link rel="stylesheet" href="LoginStyle.css">
</head>
<body>

    <div class="login-container">
        <h1 class="logo">PLUTO <span>Cinema</span></h1>

        <form class="login-form" method="POST" action="/train/login.php">
            <h2>Member Login</h2>

            <div class="input-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="Enter your email" required>
            </div>

            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter your password" required>
            </div>

            <button type="submit" class="btn">Login</button>

            <p class="extra">
                Not a member? <a href="signup.php">Create account</a>
            </p>
        </form>
    </div>
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'dbconn.php';

    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($email === '' || $password === '') {
        echo '<p style="color:red; text-align:center;">Please provide both email and password.</p>';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM `login` WHERE email = ? LIMIT 1');
        if (!$stmt) {
            echo '<p style="color:red; text-align:center;">Database error: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
        } else {
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $result = false;
            if (function_exists('mysqli_stmt_get_result')) {
                $result = mysqli_stmt_get_result($stmt);
            }
            $row = null;
            if ($result !== false && $result !== null) {
                $row = mysqli_fetch_assoc($result);
            } else {
                mysqli_stmt_store_result($stmt);
                $meta = mysqli_stmt_result_metadata($stmt);
                if ($meta) {
                    $fields = array();
                    $row = array();
                    $fieldNames = array();
                    while ($f = mysqli_fetch_field($meta)) {
                        $fieldNames[] = $f->name;
                        $fields[] = null;
                    }
                    
                    $bindVars = array();
                    foreach ($fields as $i => $v) {
                    
                        $bindVars[$i] = & $fields[$i];
                    }
                    call_user_func_array('mysqli_stmt_bind_result', array_merge(array($stmt), $bindVars));
                    if (mysqli_stmt_fetch($stmt)) {
                        foreach ($fieldNames as $i => $name) {
                            $row[$name] = $fields[$i];
                        }
                    }
                }
            }

            if ($row) {
                $row_lc = array_change_key_case($row, CASE_LOWER);
                $hash = null;
                $pf = 'password'; 
                    if (isset($row_lc[$pf])) { $hash = $row_lc[$pf];}

                $userId = null;
                $idcol = "customerid";
                    if (isset($row_lc[$idcol])) { $userId = $row_lc[$idcol]; }

                $valid = false;
                if ($hash !== null && password_verify($password, $hash)) {
                    $valid = true;
                } elseif ($password === $hash) {
                    $valid = true;
                }

                if ($valid) {
                    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['user_email'] = $email;
                    header('Location: /train/index.html');
                    exit();
                } else {
                    echo '<p style="color:red; text-align:center;">Invalid email or password.</p>';
                }
            } else {
                echo '<p style="color:red; text-align:center;">Invalid email or password.</p>';
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_close($conn);
    }
}

?>
</body>
</html>