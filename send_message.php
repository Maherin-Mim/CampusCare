<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once "config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['send_msg'])) {
    $sender_id = $_SESSION['user_id'];
    $receiver_id = intval($_POST['receiver_id']);
    $item_id = intval($_POST['item_id']);
    $message = trim($_POST['message']);
    $redirect_to = isset($_POST['redirect_to']) ? $_POST['redirect_to'] : 'lost_found';

    if (!empty($message) && $receiver_id > 0 && $item_id > 0) {
        $sql = "INSERT INTO messages (sender_id, receiver_id, item_id, message, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())";
        
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "iiis", $sender_id, $receiver_id, $item_id, $message);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }

    // মেসেজ ইনবক্সের ভেতর থেকে Reply দিলে চ্যাট পেজেই থাকবে
    if ($redirect_to == 'messages') {
        header("Location: messages.php?chat_user=" . $receiver_id . "&item_id=" . $item_id);
    } else {
        header("Location: lost_found.php?msg=sent");
    }
    exit();
}
?>