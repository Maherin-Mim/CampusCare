<?php
session_start();

// Case-insensitive admin role check
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}

require_once "config.php";

$message = "";

// স্ট্যাটাস আপডেট করার লজিক
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_status'])) {
    $issue_id = intval($_POST['issue_id']);
    $status = $_POST['status'];

    $sql = "UPDATE issues SET status = ? WHERE id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "si", $status, $issue_id);
        if (mysqli_stmt_execute($stmt)) {
            $message = "Status updated successfully!";
        }
        mysqli_stmt_close($stmt);
    }
}

// স্টাফ অ্যাসাইন করার লজিক
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['assign_staff'])) {
    $issue_id = intval($_POST['issue_id']);
    $staff_id = !empty($_POST['staff_id']) ? intval($_POST['staff_id']) : NULL;

    $sql = "UPDATE issues SET assigned_staff_id = ? WHERE id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $staff_id, $issue_id);
        if (mysqli_stmt_execute($stmt)) {
            $message = "Maintenance Staff assigned successfully!";
        }
        mysqli_stmt_close($stmt);
    }
}

// স্টাফদের তালিকা তুলে আনা (Case-insensitive)
$staff_sql = "SELECT id, name FROM users WHERE LOWER(role) = 'staff'";
$staff_result = mysqli_query($conn, $staff_sql);
$staff_members = array();
if ($staff_result) {
    while ($staff = mysqli_fetch_assoc($staff_result)) {
        $staff_members[] = $staff;
    }
}

// সব কটি ইস্যু ও অ্যাসাইন করা স্টাফের নাম তুলে আনা
$sql = "SELECT issues.*, users.name as student_name, staff_user.name as staff_name 
        FROM issues 
        LEFT JOIN users ON issues.user_id = users.id 
        LEFT JOIN users as staff_user ON issues.assigned_staff_id = staff_user.id
        ORDER BY issues.created_at DESC";
$result = mysqli_query($conn, $sql);

$admin_name = $_SESSION['user_name'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CampusCare</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Theme CSS -->
    <link rel="stylesheet" href="css/style.css?v=1.2">
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#"><i class="bi bi-shield-lock-fill"></i> CampusCare Admin</a>
            <div class="d-flex align-items-center text-white">
                <span class="me-3">Welcome, <strong><?php echo htmlspecialchars($admin_name); ?></strong></span>
                <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">Main Dashboard</a>
                <a href="logout.php" class="btn btn-danger btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <h2 class="fw-bold text-dark mb-4"><i class="bi bi-speedometer2"></i> Maintenance & Complaints Management</h2>

        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>#ID</th>
                                <th>Student</th>
                                <th>Title / Category</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Assigned Staff</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><strong>#<?php echo htmlspecialchars($row['id']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['student_name'] ?? 'N/A'); ?></td>
                                        <td>
                                            <strong>
                                                <?php 
                                                    if (!empty($row['title'])) {
                                                        echo htmlspecialchars($row['title']);
                                                    } elseif (!empty($row['issue_title'])) {
                                                        echo htmlspecialchars($row['issue_title']);
                                                    } else {
                                                        echo htmlspecialchars($row['category'] ?? 'Issue');
                                                    }
                                                ?>
                                            </strong><br>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($row['category'] ?? 'General'); ?></span>
                                        </td>
                                        <td><i class="bi bi-geo-alt text-danger"></i> <?php echo htmlspecialchars($row['location'] ?? 'N/A'); ?></td>
                                        <td>
                                            <?php 
                                                $badge = 'bg-warning text-dark';
                                                if (($row['status'] ?? '') == 'In Progress') $badge = 'bg-info text-dark';
                                                if (($row['status'] ?? '') == 'Resolved') $badge = 'bg-success';
                                            ?>
                                            <span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($row['status'] ?? 'Pending'); ?></span>
                                        </td>
                                        <td>
                                            <!-- Staff Assignment Form -->
                                            <form action="admin_dashboard.php" method="POST" class="d-flex align-items-center gap-1">
                                                <input type="hidden" name="issue_id" value="<?php echo $row['id']; ?>">
                                                <select name="staff_id" class="form-select form-select-sm" style="width: 140px;">
                                                    <option value="">-- Unassigned --</option>
                                                    <?php foreach ($staff_members as $staff): ?>
                                                        <option value="<?php echo $staff['id']; ?>" <?php if (($row['assigned_staff_id'] ?? null) == $staff['id']) echo 'selected'; ?>>
                                                            <?php echo htmlspecialchars($staff['name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" name="assign_staff" class="btn btn-outline-primary btn-sm" title="Assign"><i class="bi bi-check-lg"></i></button>
                                            </form>
                                        </td>
                                        <td>
                                            <!-- Status Update Form -->
                                            <form action="admin_dashboard.php" method="POST" class="d-flex align-items-center gap-1">
                                                <input type="hidden" name="issue_id" value="<?php echo $row['id']; ?>">
                                                <select name="status" class="form-select form-select-sm" style="width: 120px;">
                                                    <option value="Pending" <?php if(($row['status'] ?? '') == 'Pending') echo 'selected'; ?>>Pending</option>
                                                    <option value="In Progress" <?php if(($row['status'] ?? '') == 'In Progress') echo 'selected'; ?>>In Progress</option>
                                                    <option value="Resolved" <?php if(($row['status'] ?? '') == 'Resolved') echo 'selected'; ?>>Resolved</option>
                                                </select>
                                                <button type="submit" name="update_status" class="btn btn-sm btn-dark">Update</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center py-4 text-muted">No complaints found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>