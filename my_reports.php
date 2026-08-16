<?php
session_start();

// ইউজার লগইন না থাকলে লগইন পেজে রিডাইরেক্ট করা
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ডাটাবেজ কানেকশন ফাইল লিংক করা
require_once "config.php";

$user_id = $_SESSION['user_id'];

// শুধু বর্তমান ইউজারের জমা দেওয়া ইস্যুগুলো নিয়ে আসা
$sql = "SELECT * FROM issues WHERE user_id = ? ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reports - CampusCare</title>
    <!-- Bootstrap CSS -->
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
            <a class="navbar-brand fw-bold" href="dashboard.php">
                <i class="bi bi-mortarboard-fill"></i> CampusCare
            </a>
            <div class="ms-auto">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-left"></i> Dashboard</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-primary mb-0">
                <i class="bi bi-clock-history"></i> My Reported Issues
            </h2>
            <a href="report_issue.php" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> Report New Issue
            </a>
        </div>

        <div class="card shadow-sm border-0 rounded-3">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Category</th>
                                <th>Location</th>
                                <th>Description</th>
                                <th>Photo</th>
                                <th>Status</th>
                                <th>Submitted On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php $count = 1; ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><strong><?php echo $count++; ?></strong></td>
                                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['category']); ?></span></td>
                                        <td><?php echo htmlspecialchars($row['location']); ?></td>
                                        <td><?php echo htmlspecialchars($row['description']); ?></td>
                                        <td>
                                            <?php if (!empty($row['image'])): ?>
                                                <a href="uploads/<?php echo htmlspecialchars($row['image']); ?>" target="_blank">
                                                    <img src="uploads/<?php echo htmlspecialchars($row['image']); ?>" alt="Issue Photo" class="img-thumbnail" style="width: 60px; height: 60px; object-fit: cover;">
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">No Image</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                                $status = strtolower($row['status']);
                                                if ($status == 'pending') {
                                                    echo '<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> Pending</span>';
                                                } elseif ($status == 'in progress') {
                                                    echo '<span class="badge bg-info text-dark"><i class="bi bi-gear-wide-connected"></i> In Progress</span>';
                                                } elseif ($status == 'resolved') {
                                                    echo '<span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> Resolved</span>';
                                                } else {
                                                    echo '<span class="badge bg-secondary">' . ucfirst($status) . '</span>';
                                                }
                                            ?>
                                        </td>
                                        <td class="text-muted small">
                                            <?php echo date('M d, Y | h:i A', strtotime($row['created_at'])); ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                        No issues reported yet.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"></script>
</body>
</html>