<?php
session_start();

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'campuscare_db';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['temp_user_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $entered_otp = trim($_POST['otp']);
    $user_id     = $_SESSION['temp_user_id'];

    // Fetch OTP and Expiry without checking NOW() in SQL to prevent Timezone bugs
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        $db_otp       = trim($user['otp']);
        $otp_expiry   = strtotime($user['otp_expiry']);
        $current_time = time();

        // Validate OTP String and Expiry Time in PHP
        if ($db_otp === $entered_otp && $otp_expiry >= $current_time) {
            
            // Set Permanent Sessions
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = strtolower($user['role']);
            $_SESSION['role']      = strtolower($user['role']);

            // Clear OTP Data from Database
            $reset_stmt = $conn->prepare("UPDATE users SET otp = NULL, otp_expiry = NULL WHERE id = ?");
            $reset_stmt->bind_param("i", $user_id);
            $reset_stmt->execute();

            // Clear Temporary Sessions
            unset($_SESSION['temp_user_id']);
            unset($_SESSION['temp_user_name']);
            unset($_SESSION['temp_user_phone']);
            unset($_SESSION['temp_user_role']);
            unset($_SESSION['demo_otp']);

            // Dynamic Role-based Dashboard Redirection
            $user_role = strtolower($user['role']);
            
            if ($user_role === 'admin') {
                header("Location: admin_dashboard.php");
            } elseif ($user_role === 'staff') {
                header("Location: staff_dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();

        } else {
            $message = "Invalid or expired OTP!";
        }
    } else {
        $message = "User not found!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - CampusCare</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Theme CSS with Cache Buster -->
    <link rel="stylesheet" href="css/style.css?v=1.2">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold fs-4" href="index.html">
                <i class="bi bi-mortarboard-fill"></i> CampusCare
            </a>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow-lg border-0 rounded-3">
                    <div class="card-body p-4 text-center">
                        <i class="bi bi-shield-check fs-1 text-primary"></i>
                        <h3 class="fw-bold mt-2">Enter OTP Code</h3>
                        <p class="text-muted small">Please check your phone for the verification code</p>

                        <?php if (isset($_SESSION['demo_otp'])): ?>
                            <div class="alert alert-info alert-dismissible fade show text-start small" role="alert">
                                OTP sent to <strong><?php echo $_SESSION['temp_user_phone']; ?></strong> | Demo OTP Code: <strong><?php echo $_SESSION['demo_otp']; ?></strong>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($message)): ?>
                            <div class="alert alert-danger alert-dismissible fade show text-start small" role="alert">
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form action="verify_otp.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">6-Digit OTP</label>
                                <input type="text" class="form-control text-center fs-4 letter-spacing-2" name="otp" maxlength="6" placeholder="------" required autocomplete="off">
                            </div>

                            <button type="submit" class="btn btn-primary w-100 fw-bold py-2 mt-2">Verify & Login</button>
                        </form>

                        <div class="text-center mt-3">
                            <a href="login.php" class="text-muted small text-decoration-none"><i class="bi bi-arrow-left"></i> Back to Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>