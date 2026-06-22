<?php
require_once 'dbconn.php';
header('Content-Type: application/json; charset=utf-8');

session_start();

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $movieId = isset($_GET['movie_id']) ? trim($_GET['movie_id']) : null;
    $movieName = isset($_GET['movie_name']) ? trim($_GET['movie_name']) : null;

    if (empty($movieId) && empty($movieName)) {
        echo json_encode(['ok' => false, 'error' => 'Missing movie identifier']);
        exit;
    }

    if (!empty($movieId)) {
        $sel = mysqli_prepare($conn, 'SELECT MovieID, Name, Seats FROM `MovieInfo` WHERE MovieID = ? LIMIT 1');
        mysqli_stmt_bind_param($sel, 'i', $movieId);
    } else {
        $sel = mysqli_prepare($conn, 'SELECT MovieID, Name, Seats FROM `MovieInfo` WHERE Name = ? LIMIT 1');
        mysqli_stmt_bind_param($sel, 's', $movieName);
    }
    if (!$sel) {
        echo json_encode(['ok' => false, 'error' => mysqli_error($conn)]);
        exit;
    }
    mysqli_stmt_execute($sel);
    $res = mysqli_stmt_get_result($sel);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($sel);

    if (!$row) {
        if (!empty($movieName)) {
            $like = '%' . $movieName . '%';
            $sel2 = mysqli_prepare($conn, 'SELECT MovieID, Name, Seats FROM `MovieInfo` WHERE Name LIKE ? LIMIT 1');
            if ($sel2) {
                mysqli_stmt_bind_param($sel2, 's', $like);
                mysqli_stmt_execute($sel2);
                $res2 = mysqli_stmt_get_result($sel2);
                $row = $res2 ? mysqli_fetch_assoc($res2) : null;
                mysqli_stmt_close($sel2);
            }
        }
        if (!$row) {
            echo json_encode(['ok' => false, 'error' => 'Movie not found']);
            exit();
        }
    }

    echo json_encode(['ok' => true, 'movie' => $row['Name'], 'seats' => (int)$row['Seats']]);
    exit();
}

$movieId = isset($_POST['movie_id']) ? trim($_POST['movie_id']) : null;
$movieName = isset($_POST['movie_name']) ? trim($_POST['movie_name']) : null;
$email = null;
if (isset($_SESSION['user_email'])) {
    $email = $_SESSION['user_email'];
} elseif (isset($_POST['email'])) {
    $email = trim($_POST['email']);
}

if (empty($movieId) && empty($movieName)) {
    echo json_encode(['ok' => false, 'error' => 'Missing movie identifier']);
    exit;
}

if (empty($email)) {
    echo json_encode(['ok' => false, 'error' => 'Email required to book']);
    exit;
}

$create = "CREATE TABLE IF NOT EXISTS `bookings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `movie_id` INT NULL,
    `movie_name` VARCHAR(255) NULL,
    `user_email` VARCHAR(255) NOT NULL,
    `booked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
mysqli_query($conn, $create);

if (!empty($movieId)) {
    $sel = mysqli_prepare($conn, 'SELECT MovieID, Name, Seats FROM `MovieInfo` WHERE MovieID = ? LIMIT 1');
    mysqli_stmt_bind_param($sel, 'i', $movieId);
} else {
    $sel = mysqli_prepare($conn, 'SELECT MovieID, Name, Seats FROM `MovieInfo` WHERE Name = ? LIMIT 1');
    mysqli_stmt_bind_param($sel, 's', $movieName);
}
if (!$sel) {
    echo json_encode(['ok' => false, 'error' => mysqli_error($conn)]);
    exit;
}
mysqli_stmt_execute($sel);
$res = mysqli_stmt_get_result($sel);
$row = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($sel);

if (!$row) {
    if (!empty($movieName)) {
        $like = '%' . $movieName . '%';
        $sel2 = mysqli_prepare($conn, 'SELECT MovieID, Name, Seats FROM `MovieInfo` WHERE Name LIKE ? LIMIT 1');
        if ($sel2) {
            mysqli_stmt_bind_param($sel2, 's', $like);
            mysqli_stmt_execute($sel2);
            $res2 = mysqli_stmt_get_result($sel2);
            $row = $res2 ? mysqli_fetch_assoc($res2) : null;
            mysqli_stmt_close($sel2);
        }
    }
    if (!$row) {
        echo json_encode(['ok' => false, 'error' => 'Movie not found']);
        exit;
    }
}

$mID = $row['MovieID'];
$mName = $row['Name'];
$seats = (int)$row['Seats'];

if ($seats <= 0) {
    echo json_encode(['ok' => false, 'error' => 'No seats available']);
    exit;
}


mysqli_begin_transaction($conn);
try {
    
    $qry = mysqli_prepare($conn, 'SELECT Seats FROM `MovieInfo` WHERE MovieID = ? FOR UPDATE');
    if ($qry) {
        mysqli_stmt_bind_param($qry, 'i', $mID);
        mysqli_stmt_execute($qry);
        $r2 = mysqli_stmt_get_result($qry);
        $rrow = $r2 ? mysqli_fetch_assoc($r2) : null;
        mysqli_stmt_close($qry);
        if ($rrow) $seats = (int)$rrow['Seats'];
    }

    if ($seats <= 0) {
        mysqli_rollback($conn);
        echo json_encode(['ok' => false, 'error' => 'No seats available']);
        exit;
    }

    $upd = mysqli_prepare($conn, 'UPDATE `MovieInfo` SET Seats = Seats - 1 WHERE MovieID = ?');
    mysqli_stmt_bind_param($upd, 'i', $mID);
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);

    $ins = mysqli_prepare($conn, 'INSERT INTO `bookings` (movie_id, movie_name, user_email) VALUES (?, ?, ?)');
    mysqli_stmt_bind_param($ins, 'iss', $mID, $mName, $email);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);

    mysqli_commit($conn);
    $after = mysqli_prepare($conn, 'SELECT Seats FROM `MovieInfo` WHERE MovieID = ? LIMIT 1');
    if ($after) {
        mysqli_stmt_bind_param($after, 'i', $mID);
        mysqli_stmt_execute($after);
        $r3 = mysqli_stmt_get_result($after);
        $arow = $r3 ? mysqli_fetch_assoc($r3) : null;
        mysqli_stmt_close($after);
        $remaining = $arow ? (int)$arow['Seats'] : null;
    } else {
        $remaining = null;
    }

    echo json_encode(['ok' => true, 'message' => 'Seat booked', 'movie' => $mName, 'seats' => $remaining]);
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}

?>
