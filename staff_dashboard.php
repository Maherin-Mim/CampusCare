<?php
session_start();

// Case-insensitive staff role check
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role'] ?? '') !== 'staff') {
    header("Location: login.php");
    exit();
}

require_once "config.php";

$message = "";
$staff_id = $_SESSION['user_id'];

// স্টাফ কর্তৃক স্ট্যাটাস আপডেট করার লজিক
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {
    $issue_id = intval($_POST['issue_id']);
    $status = $_POST['status'];

    $sql = "UPDATE issues SET status = ? WHERE id = ? AND assigned_staff_id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "sii", $status, $issue_id, $staff_id);
        if (mysqli_stmt_execute($stmt)) {
            $message = "Task status updated successfully!";
        }
        mysqli_stmt_close($stmt);
    }
}

// এই স্টাফের জন্য অ্যাসাইন করা ইস্যুগুলো তুলে আনা
$sql = "SELECT issues.*, users.name as student_name 
        FROM issues 
        LEFT JOIN users ON issues.user_id = users.id 
        WHERE issues.assigned_staff_id = ? 
        ORDER BY issues.created_at DESC";

if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $staff_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
}

$staff_name = $_SESSION['user_name'] ?? 'Staff';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - CampusCare</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Theme CSS with Cache Buster -->
    <link rel="stylesheet" href="css/style.css?v=1.2">
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-secondary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#"><i class="bi bi-tools"></i> Staff Task Panel</a>
            <div class="d-flex align-items-center text-white">
                <span class="me-3">Staff: <strong><?php echo htmlspecialchars($staff_name); ?></strong></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <h3 class="fw-bold mb-4"><i class="bi bi-list-task"></i> My Assigned Tasks</h3>

        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <?php if (isset($result) && mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card shadow-sm h-100 border-0">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-primary"><?php echo htmlspecialchars($row['category'] ?? 'General'); ?></span>
                                    <small class="text-muted">Task #<?php echo htmlspecialchars($row['id']); ?></small>
                                </div>
                                
                                <h5 class="card-title fw-bold">
                                    <?php 
                                        if (!empty($row['title'])) {
                                            echo htmlspecialchars($row['title']);
                                        } elseif (!empty($row['issue_title'])) {
                                            echo htmlspecialchars($row['issue_title']);
                                        } else {
                                            echo htmlspecialchars($row['category'] ?? 'Issue Details');
                                        }
                                    ?>
                                </h5>

                                <p class="card-text text-muted mb-1"><i class="bi bi-geo-alt text-danger"></i> Location: <strong><?php echo htmlspecialchars($row['location'] ?? 'N/A'); ?></strong></p>
                                <p class="card-text mb-3"><?php echo htmlspecialchars($row['description'] ?? ''); ?></p>

                                <?php if (!empty($row['photo_path'])): ?>
                                    <div class="mb-3">
                                        <img src="<?php echo htmlspecialchars($row['photo_path']); ?>" class="img-fluid rounded" alt="Issue Photo" style="max-height: 180px; width: 100%; object-fit: cover;">
                                    </div>
                                <?php endif; ?>

                            </div>
                            <div class="card-footer bg-white border-top-0 d-flex justify-content-between align-items-center pb-3">
                                <small class="text-muted"><i class="bi bi-person"></i> Reported by: <?php echo htmlspecialchars($row['student_name'] ?? 'N/A'); ?></small>
                                
                                <form action="staff_dashboard.php" method="POST" class="d-flex align-items-center gap-1">
                                    <input type="hidden" name="issue_id" value="<?php echo $row['id']; ?>">
                                    <select name="status" class="form-select form-select-sm" style="width: 110px;">
                                        <option value="Pending" <?php if(($row['status'] ?? '') == 'Pending') echo 'selected'; ?>>Pending</option>
                                        <option value="In Progress" <?php if(($row['status'] ?? '') == 'In Progress') echo 'selected'; ?>>In Progress</option>
                                        <option value="Resolved" <?php if(($row['status'] ?? '') == 'Resolved') echo 'selected'; ?>>Resolved</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-sm btn-success">Update</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <i class="bi bi-check-circle text-success display-1"></i>
                    <h4 class="mt-3 text-muted">No tasks currently assigned to you!</h4>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>