<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database Connection
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'campuscare_db';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch current user details securely using Prepared Statements
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name, role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $user_name = $row['name'];
    $raw_role  = strtolower($row['role']);
    $user_role = ucfirst($raw_role);
} else {
    $user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User';
    $raw_role  = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : (isset($_SESSION['user_role']) ? strtolower($_SESSION['user_role']) : 'student');
    $user_role = ucfirst($raw_role);
}
$stmt->close();

// NOTE: Redirection code removed so Admin and Staff can freely access dashboard.php!
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CampusCare</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Theme CSS with Cache Buster -->
    <link rel="stylesheet" href="css/style.css?v=1.2">
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold fs-4" href="dashboard.php">
                <i class="bi bi-mortarboard-fill"></i> CampusCare
            </a>
            <div class="d-flex align-items-center gap-3">
                <?php if ($raw_role === 'admin'): ?>
                    <a href="admin_dashboard.php" class="btn btn-warning btn-sm fw-bold">
                        <i class="bi bi-speedometer2 me-1"></i> Admin Panel
                    </a>
                <?php elseif ($raw_role === 'staff'): ?>
                    <a href="staff_dashboard.php" class="btn btn-warning btn-sm fw-bold">
                        <i class="bi bi-tools me-1"></i> Staff Panel
                    </a>
                <?php endif; ?>

                <span class="text-white fw-semibold">
                    <i class="bi bi-person-circle me-1"></i> <?php echo htmlspecialchars($user_name); ?> (<?php echo htmlspecialchars($user_role); ?>)
                </span>
                <a href="logout.php" class="btn btn-danger btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container my-5">
        <div class="card shadow-lg border-0 rounded-3 p-4">
            <h1 class="fw-bold text-primary mb-3">Welcome to CampusCare Dashboard!</h1>
            <p class="fs-5 text-muted">
                Hello, <strong><?php echo htmlspecialchars($user_name); ?></strong>! You are logged in as a <strong><?php echo htmlspecialchars($user_role); ?></strong>.
            </p>
            <hr class="my-4">

            <div class="row g-4 mt-2">
                <!-- Report Issue -->
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4 border-primary">
                        <i class="bi bi-exclamation-triangle-fill fs-1 text-primary mb-3"></i>
                        <h4 class="fw-bold">Report an Issue</h4>
                        <p class="text-muted small">Submit maintenance issues or complaints easily.</p>
                        <a href="report_issue.php" class="btn btn-outline-primary mt-auto">Submit Issue</a>
                    </div>
                </div>

                <!-- Lost & Found -->
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4 border-success">
                        <i class="bi bi-search fs-1 text-success mb-3"></i>
                        <h4 class="fw-bold">Lost & Found</h4>
                        <p class="text-muted small">Post or search for lost items in campus.</p>
                        <a href="lost_found.php" class="btn btn-outline-success mt-auto">View Items</a>
                    </div>
                </div>

                <!-- My Reports -->
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4 border-info">
                        <i class="bi bi-clock-history fs-1 text-info mb-3"></i>
                        <h4 class="fw-bold">My Reports</h4>
                        <p class="text-muted small">Track the status of your reported issues.</p>
                        <a href="my_reports.php" class="btn btn-outline-info mt-auto">Check Status</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>