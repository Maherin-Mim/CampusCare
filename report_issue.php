<?php
session_start();

// ইউজার লগইন না থাকলে লগইন পেজে রিডাইরেক্ট করা
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ডাটাবেজ কানেকশন ফাইল লিংক করা
require_once "config.php";

$message = "";
$error = "";

// ফর্ম সাবমিট হলে ডাটা প্রসেস করা
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $category = trim($_POST['category']);
    $location = trim($_POST['location']);
    $description = trim($_POST['description']);
    $image_name = NULL;

    // ছবি আপলোড লজিক
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "uploads/";
        
        // ফাইলনেম ইউনিক করা যাতে একই নামের ফাইলে সমস্যা না হয়
        $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
        $image_name = time() . '_' . uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $image_name;

        $allowed_types = array('jpg', 'jpeg', 'png', 'gif');
        if (in_array(strtolower($file_extension), $allowed_types)) {
            if (!move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $error = "Failed to upload image.";
            }
        } else {
            $error = "Only JPG, JPEG, PNG & GIF files are allowed.";
        }
    }

    // যদি কোনো এরর না থাকে তবে ডাটাবেজে ইনসার্ট করা
    if (empty($error)) {
        if (!empty($category) && !empty($location) && !empty($description)) {
            $sql = "INSERT INTO issues (user_id, category, location, description, image) VALUES (?, ?, ?, ?, ?)";
            
            if ($stmt = mysqli_prepare($conn, $sql)) {
                mysqli_stmt_bind_param($stmt, "issss", $user_id, $category, $location, $description, $image_name);
                
                if (mysqli_stmt_execute($stmt)) {
                    $message = "Issue reported successfully!";
                } else {
                    $error = "Something went wrong. Please try again later.";
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            $error = "Please fill in all required fields.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report an Issue - CampusCare</title>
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
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-body p-4">
                        <h3 class="card-title fw-bold text-center text-primary mb-4">
                            <i class="bi bi-exclamation-triangle-fill"></i> Report an Issue
                        </h3>

                        <!-- Success Alert -->
                        <?php if (!empty($message)): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bi bi-check-circle-fill me-2"></i> <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Error Alert -->
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-octagon-fill me-2"></i> <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form action="report_issue.php" method="POST" enctype="multipart/form-data">
                            
                            <!-- Category -->
                            <div class="mb-3">
                                <label for="category" class="form-label fw-bold">Issue Category <span class="text-danger">*</span></label>
                                <select class="form-select" id="category" name="category" required>
                                    <option value="" selected disabled>Select Category</option>
                                    <option value="Electricity / Light / Fan">Electricity / Light / Fan</option>
                                    <option value="Plumbing / Water">Plumbing / Water Supply</option>
                                    <option value="Furniture / Classroom">Furniture / Classroom Repair</option>
                                    <option value="Wi-Fi / Network">Wi-Fi / Internet Problem</option>
                                    <option value="Cleanliness / Washroom">Cleanliness / Washroom</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>

                            <!-- Location -->
                            <div class="mb-3">
                                <label for="location" class="form-label fw-bold">Location / Room No <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="location" name="location" placeholder="e.g., Building 2, Room 403 or Library 2nd Floor" required>
                            </div>

                            <!-- Description -->
                            <div class="mb-3">
                                <label for="description" class="form-label fw-bold">Issue Description <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="description" name="description" rows="4" placeholder="Describe the problem clearly..." required></textarea>
                            </div>

                            <!-- Image Upload -->
                            <div class="mb-4">
                                <label for="image" class="form-label fw-bold">Upload Photo (Optional)</label>
                                <input class="form-control" type="file" id="image" name="image" accept="image/*">
                                <small class="text-muted">Allowed formats: JPG, PNG, GIF</small>
                            </div>

                            <!-- Submit Button -->
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg fw-bold">
                                    <i class="bi bi-send-fill me-1"></i> Submit Report
                                </button>
                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>