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

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    // Prepared statement for checking email
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            // Generate 6-Digit OTP as String
            $otp = (string)rand(100000, 999999);
            
            // Set Expiry (10 Minutes)
            $otp_expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

            // Save OTP in DB using Prepared Statement
            $update_stmt = $conn->prepare("UPDATE users SET otp = ?, otp_expiry = ? WHERE id = ?");
            $update_stmt->bind_param("ssi", $otp, $otp_expiry, $user['id']);
            
            if ($update_stmt->execute()) {
                $_SESSION['temp_user_id']    = $user['id'];
                $_SESSION['temp_user_name']  = $user['name'];
                $_SESSION['temp_user_phone'] = $user['phone'];
                $_SESSION['temp_user_role']  = $user['role']; 
                $_SESSION['demo_otp']         = $otp; 

                header("Location: verify_otp.php");
                exit();
            } else {
                $message = "Something went wrong. Please try again!";
                $message_type = "danger";
            }
        } else {
            $message = "Invalid password!";
            $message_type = "danger";
        }
    } else {
        $message = "No account found with this email!";
        $message_type = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CampusCare</title>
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
            <a href="register.php" class="btn btn-outline-light btn-sm">Register</a>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow-lg border-0 rounded-3">
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <i class="bi bi-box-arrow-in-right fs-1 text-primary"></i>
                            <h3 class="fw-bold mt-2">Account Login</h3>
                            <p class="text-muted small">Enter your credentials to access CampusCare</p>
                        </div>

                        <?php if (!empty($message)): ?>
                            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form action="login.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" name="email" placeholder="user@bubt.edu.bd" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-key"></i></span>
                                    <input type="password" class="form-control" name="password" placeholder="Enter password" required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 fw-bold py-2 mt-2">Login with OTP</button>
                        </form>

                        <div class="text-center mt-4">
                            <p class="mb-0 small text-muted">Don't have an account? <a href="register.php" class="text-primary fw-bold text-decoration-none">Register Here</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>