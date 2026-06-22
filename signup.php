<?php
require_once 'dbconn.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first = isset($_POST['first']) ? trim($_POST['first']) : '';
    $last = isset($_POST['last']) ? trim($_POST['last']) : '';
    $bday = isset($_POST['bday']) ? trim($_POST['bday']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $repassword = isset($_POST['repassword']) ? $_POST['repassword'] : '';
    $cardno = isset($_POST['cardno']) ? trim($_POST['cardno']) : '';
    $payment = isset($_POST['payment']) ? trim($_POST['payment']) : '';

    if ($first === '') $errors[] = 'First name is required.';
    if ($last === '') $errors[] = 'Last name is required.';
    if ($bday === '') $errors[] = 'Birthday is required.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if ($password === '') $errors[] = 'Password is required.';
    if ($password !== $repassword) $errors[] = 'Passwords do not match.';
    if ($cardno === '') $errors[] = 'Card/payment number is required.';
    if ($payment === '') $errors[] = 'Payment method is required.';

    if (empty($errors)) {
        $check = mysqli_prepare($conn, 'SELECT Email FROM `login` WHERE LOWER(Email) = LOWER(?) LIMIT 1');
        if ($check) {
            mysqli_stmt_bind_param($check, 's', $email);
            mysqli_stmt_execute($check);
            $res = mysqli_stmt_get_result($check);
            if ($res && mysqli_fetch_assoc($res)) {
                $errors[] = 'Email already registered.';
            }
            mysqli_stmt_close($check);
        } else {
            $errors[] = 'Database error: ' . mysqli_error($conn);
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $card_hash = hash('sha256', $cardno);
        $stmt = mysqli_prepare($conn, 'INSERT INTO `login` (`First`,`Last`,`BDAY`,`Email`,`Password`,`cardno`,`paymenttype`) VALUES (?, ?, ?, ?, ?, ?, ?)');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sssssss', $first, $last, $bday, $email, $hash, $card_hash, $payment);
            $ok = mysqli_stmt_execute($stmt);
            if ($ok) {
                mysqli_stmt_close($stmt);
                mysqli_close($conn);
                header('Location: /train/index.html');
                exit;
            } else {
                $errors[] = 'Failed to create account: ' . mysqli_error($conn);
                mysqli_stmt_close($stmt);
            }
        } else {
            $errors[] = 'Database error: ' . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Sign Up</title>
    <link rel="stylesheet" href="sign.css">
    <meta charset="utf-8">
</head>
<body>

<div class="container">
    <h2>Sign Up</h2>

    <?php if (!empty($errors)): ?>
        <div class="errors">
            <?php foreach ($errors as $e): ?>
                <p style="color:red"><?php echo htmlspecialchars($e); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form id="signupForm" method="POST" action="/train/signup.php">

        <div class="input-group">
            <label>First Name</label>
            <input type="text" name="first" value="<?php echo isset($first) ? htmlspecialchars($first) : ''; ?>" required>
        </div>

        <div class="input-group">
            <label>Last Name</label>
            <input type="text" name="last" value="<?php echo isset($last) ? htmlspecialchars($last) : ''; ?>" required>
        </div>

        <div class="input-group">
            <label>Birthday</label>
            <input type="date" name="bday" value="<?php echo isset($bday) ? htmlspecialchars($bday) : ''; ?>" required>
        </div>

        <div class="input-group">
            <label>Email</label>
            <input type="email" name="email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
        </div>

        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>

        <div class="input-group">
            <label>Retype Password</label>
            <input type="password" name="repassword" required>
        </div>

        <div class="input-group">
            <label>Payment Method</label>
            <select name="payment" required>
                <option value="" disabled selected>Select a payment type</option>
                <option>Visa</option>
                <option>MasterCard</option>
                <option>Credit Card</option>
                <option>Wish Money</option>
            </select>
        </div>

        <div class="input-group">
            <label>Card / Payment Number</label>
            <input type="text" name="cardno" value="<?php echo isset($cardno) ? htmlspecialchars($cardno) : ''; ?>" required>
        </div>

        <button class="btn" type="submit">Create Account</button>

        <p id="message"></p>
    </form>
</div>

<script src="sign.css"></script>

</body>
</html>
