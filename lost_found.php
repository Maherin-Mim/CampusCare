<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once "config.php";

$message = "";
$error = "";

// --- STEP 1: UNREAD MESSAGES COUNT LOGIC FOR NAVBAR ---
$current_user_id = $_SESSION['user_id'];
$unread_msg_query = "SELECT COUNT(*) AS unread_count FROM messages WHERE receiver_id = $current_user_id AND is_read = 0";
$unread_msg_result = mysqli_query($conn, $unread_msg_query);
$unread_msg_data = mysqli_fetch_assoc($unread_msg_result);
$unread_count = $unread_msg_data['unread_count'] ?? 0;
// -----------------------------------------------------

// URL Notification message handling
if (isset($_GET['msg']) && $_GET['msg'] == 'sent') {
    $message = "Your message has been sent successfully!";
}

// --- MARK AS RESOLVED / RETURNED LOGIC ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['mark_resolved'])) {
    $item_id = $_POST['item_id'];

    // নিশ্চিত হওয়া যে কেবল পোস্টের আসল ইউজারই এটি আপডেট করতে পারছে
    $sql = "UPDATE lost_found SET status = 'Resolved' WHERE id = ? AND user_id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $item_id, $current_user_id);
        if (mysqli_stmt_execute($stmt)) {
            $message = "Item status updated to Resolved successfully!";
        } else {
            $error = "Failed to update item status.";
        }
        mysqli_stmt_close($stmt);
    }
}

// --- NEW LOST/FOUND ITEM SUBMIT LOGIC ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['post_item'])) {
    $user_id = $_SESSION['user_id'];
    $type = $_POST['type'];
    $title = trim($_POST['title']);
    $category = trim($_POST['category']);
    $location = trim($_POST['location']);
    $description = trim($_POST['description']);
    $image_name = NULL;

    // ইমেজ আপলোড
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "uploads/";
        $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
        $image_name = time() . '_lf_' . uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $image_name;

        $allowed_types = array('jpg', 'jpeg', 'png', 'gif');
        if (in_array(strtolower($file_extension), $allowed_types)) {
            move_uploaded_file($_FILES["image"]["tmp_name"], $target_file);
        }
    }

    if (!empty($title) && !empty($category) && !empty($location) && !empty($description)) {
        $sql = "INSERT INTO lost_found (user_id, type, title, category, location, description, image, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "issssss", $user_id, $type, $title, $category, $location, $description, $image_name);
            if (mysqli_stmt_execute($stmt)) {
                $message = "Item posted successfully!";
            } else {
                $error = "Failed to post item.";
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}

// --- SEARCH & FILTER LOGIC ---
$search_query = "";
$type_filter = "";
$category_filter = "";

$where_clauses = array();

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_query = trim($_GET['search']);
    $safe_search = mysqli_real_escape_string($conn, $search_query);
    $where_clauses[] = "(lost_found.title LIKE '%$safe_search%' OR lost_found.location LIKE '%$safe_search%' OR lost_found.description LIKE '%$safe_search%')";
}

if (isset($_GET['type']) && !empty($_GET['type'])) {
    $type_filter = $_GET['type'];
    $safe_type = mysqli_real_escape_string($conn, $type_filter);
    $where_clauses[] = "lost_found.type = '$safe_type'";
}

if (isset($_GET['category']) && !empty($_GET['category'])) {
    $category_filter = $_GET['category'];
    $safe_cat = mysqli_real_escape_string($conn, $category_filter);
    $where_clauses[] = "lost_found.category = '$safe_cat'";
}

$items_sql = "SELECT lost_found.*, users.name as poster_name, users.email as poster_email FROM lost_found 
              JOIN users ON lost_found.user_id = users.id";

if (count($where_clauses) > 0) {
    $items_sql .= " WHERE " . implode(" AND ", $where_clauses);
}

$items_sql .= " ORDER BY lost_found.created_at DESC";
$items_result = mysqli_query($conn, $items_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lost & Found - CampusCare</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Theme CSS with Cache Buster -->
    <link rel="stylesheet" href="css/style.css?v=1.2">
</head>
<body class="bg-light">

    <!-- Navbar with Message Counter Badge -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashboard.php"><i class="bi bi-mortarboard-fill"></i> CampusCare</a>
            <div class="d-flex align-items-center gap-3">
                
                <!-- Messages Inbox Button with Badge -->
                <a href="messages.php" class="btn btn-outline-light btn-sm position-relative">
                    <i class="bi bi-chat-left-text-fill"></i> Messages
                    <?php if ($unread_count > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light">
                            <?php echo $unread_count; ?>
                            <span class="visually-hidden">unread messages</span>
                        </span>
                    <?php endif; ?>
                </a>

                <a href="dashboard.php" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-left"></i> Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        
        <!-- Header & Post Button -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-primary mb-0"><i class="bi bi-search"></i> Lost & Found Portal</h2>
            <button class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#postItemModal">
                <i class="bi bi-plus-circle me-1"></i> Post Lost/Found Item
            </button>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show"><?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show"><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <!-- SEARCH & FILTER BAR -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body bg-white rounded">
                <form action="lost_found.php" method="GET" class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Search by title, location, details..." value="<?php echo htmlspecialchars($search_query); ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select name="type" class="form-select">
                            <option value="">All Types (Lost & Found)</option>
                            <option value="Lost" <?php if($type_filter == 'Lost') echo 'selected'; ?>>Lost Items</option>
                            <option value="Found" <?php if($type_filter == 'Found') echo 'selected'; ?>>Found Items</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>
                            <option value="Electronics" <?php if($category_filter == 'Electronics') echo 'selected'; ?>>Electronics</option>
                            <option value="Documents / ID" <?php if($category_filter == 'Documents / ID') echo 'selected'; ?>>Documents / ID</option>
                            <option value="Keys" <?php if($category_filter == 'Keys') echo 'selected'; ?>>Keys</option>
                            <option value="Clothing / Bag" <?php if($category_filter == 'Clothing / Bag') echo 'selected'; ?>>Clothing / Bag</option>
                            <option value="Other" <?php if($category_filter == 'Other') echo 'selected'; ?>>Other</option>
                        </select>
                    </div>
                    <div class="col-md-1 d-grid">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-filter"></i> Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Items Grid Cards -->
        <div class="row g-4">
            <?php if (mysqli_num_rows($items_result) > 0): ?>
                <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                    
                    <?php 
                    // --- ITEM MATCHING LOGIC ---
                    $match_type = ($item['type'] == 'Lost') ? 'Found' : 'Lost';
                    $item_cat = mysqli_real_escape_string($conn, $item['category']);
                    $item_id = $item['id'];
                    $item_status = $item['status'] ?? 'Active';
                    
                    // শুধু অ্যাক্টিভ ম্যাচগুলোই গুনে দেখাবে
                    $match_sql = "SELECT COUNT(*) as match_count FROM lost_found WHERE type = '$match_type' AND category = '$item_cat' AND id != $item_id AND status = 'Active'";
                    $match_res = mysqli_query($conn, $match_sql);
                    $match_data = mysqli_fetch_assoc($match_res);
                    $has_match = $match_data['match_count'] > 0;
                    ?>

                    <div class="col-md-4">
                        <div class="card h-100 shadow-sm border-0 position-relative">
                            
                            <?php if (!empty($item['image'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>" class="card-img-top" style="height: 200px; object-fit: cover;" alt="Item Image">
                            <?php else: ?>
                                <div class="bg-secondary text-white text-center py-5 d-flex align-items-center justify-content-center" style="height: 200px;">
                                    <i class="bi bi-image fs-1"></i>
                                </div>
                            <?php endif; ?>

                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <?php if ($item_status == 'Resolved'): ?>
                                        <span class="badge bg-secondary">Resolved</span>
                                    <?php else: ?>
                                        <span class="badge <?php echo $item['type'] == 'Lost' ? 'bg-danger' : 'bg-success'; ?>">
                                            <?php echo $item['type']; ?>
                                        </span>
                                    <?php endif; ?>
                                    
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($item['category']); ?></span>
                                </div>

                                <h5 class="card-title fw-bold text-dark"><?php echo htmlspecialchars($item['title']); ?></h5>
                                <p class="text-muted small mb-1"><i class="bi bi-geo-alt text-primary"></i> <?php echo htmlspecialchars($item['location']); ?></p>
                                <p class="card-text text-muted small mb-2"><?php echo htmlspecialchars($item['description']); ?></p>

                                <!-- STATUS & MATCHING NOTICES -->
                                <?php if ($item_status == 'Resolved'): ?>
                                    <div class="alert alert-secondary py-1 px-2 mb-0 small mt-2 d-flex align-items-center gap-1">
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                        <span><strong>Resolved!</strong> Item returned/found.</span>
                                    </div>
                                <?php elseif ($has_match): ?>
                                    <div class="alert alert-warning py-1 px-2 mb-0 small mt-2 d-flex align-items-center gap-1">
                                        <i class="bi bi-lightbulb-fill text-warning"></i>
                                        <span><strong>Potential Match Found!</strong> Check opposite (<?php echo $match_type; ?>) posts in <em><?php echo htmlspecialchars($item['category']); ?></em>.</span>
                                    </div>
                                <?php endif; ?>

                            </div>
                            
                            <!-- Card Footer -->
                            <div class="card-footer bg-white border-top-0 d-flex justify-content-between align-items-center pb-3">
                                <div>
                                    <span class="d-block text-muted small"><i class="bi bi-person"></i> <?php echo htmlspecialchars($item['poster_name']); ?></span>
                                    <span class="text-muted small" style="font-size: 0.75rem;"><?php echo date('M d', strtotime($item['created_at'])); ?></span>
                                </div>
                                
                                <div class="d-flex gap-1 align-items-center">
                                    <!-- DYNAMIC RESOLVE BUTTON (For Post Owner Only) -->
                                    <?php if ($_SESSION['user_id'] == $item['user_id'] && $item_status != 'Resolved'): ?>
                                        <form action="lost_found.php" method="POST" class="d-inline">
                                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                            
                                            <?php if ($item['type'] == 'Lost'): ?>
                                                <!-- Lost পোস্টের মালিকের জন্য -->
                                                <button type="submit" name="mark_resolved" class="btn btn-outline-success btn-sm fw-bold" onclick="return confirm('Did you find/recover this item?');">
                                                    <i class="bi bi-check-lg"></i> Found?
                                                </button>
                                            <?php else: ?>
                                                <!-- Found পোস্টের মালিকের জন্য -->
                                                <button type="submit" name="mark_resolved" class="btn btn-outline-success btn-sm fw-bold" onclick="return confirm('Did you hand over this item to the owner?');">
                                                    <i class="bi bi-hand-thumbs-up"></i> Handed Over?
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    <?php endif; ?>

                                    <!-- IN-APP MESSAGE BUTTON (Triggers Modal) -->
                                    <?php if ($_SESSION['user_id'] != $item['user_id']): ?>
                                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#msgModal<?php echo $item['id']; ?>">
                                            <i class="bi bi-chat-dots-fill"></i> Contact
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- DIRECT MESSAGE MODAL FOR THIS ITEM -->
                    <?php if ($_SESSION['user_id'] != $item['user_id']): ?>
                        <div class="modal fade" id="msgModal<?php echo $item['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header bg-primary text-white">
                                        <h5 class="modal-title fw-bold"><i class="bi bi-chat-left-text"></i> Send Message to <?php echo htmlspecialchars($item['poster_name']); ?></h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form action="send_message.php" method="POST">
                                        <div class="modal-body">
                                            <input type="hidden" name="receiver_id" value="<?php echo $item['user_id']; ?>">
                                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                            
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Regarding Item:</label>
                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($item['title']); ?>" readonly>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Your Message:</label>
                                                <textarea name="message" class="form-control" rows="4" placeholder="Write your message... (e.g., Hi, I think this item belongs to me.)" required></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            <button type="submit" name="send_msg" class="btn btn-primary fw-bold"><i class="bi bi-send"></i> Send Message</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    No items found matching your criteria.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal for Posting New Item -->
    <div class="modal fade" id="postItemModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-lg"></i> Post an Item</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="lost_found.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Post Type</label>
                            <select class="form-select" name="type" required>
                                <option value="Lost">I Lost Something</option>
                                <option value="Found">I Found Something</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Item Title</label>
                            <input type="text" class="form-control" name="title" placeholder="e.g., Black Wallet / ID Card" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Category</label>
                            <select class="form-select" name="category" required>
                                <option value="Electronics">Electronics (Phone, Laptop, etc.)</option>
                                <option value="Documents / ID">ID Card / Wallet / Documents</option>
                                <option value="Keys">Keys / Keychain</option>
                                <option value="Clothing / Bag">Bag / Umbrella / Clothes</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Location</label>
                            <input type="text" class="form-control" name="location" placeholder="e.g., Near Library 2nd floor" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Description</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Provide details to identify the item..." required></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Photo (Optional)</label>
                            <input type="file" class="form-control" name="image" accept="image/*">
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="post_item" class="btn btn-primary fw-bold">Post Item</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>