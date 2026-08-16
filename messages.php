<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once "config.php";

$current_user_id = $_SESSION['user_id'];

// ১. Unread Message Count Query (Navbar-এর জন্য)
$unread_msg_query = "SELECT COUNT(*) AS unread_count FROM messages WHERE receiver_id = $current_user_id AND is_read = 0";
$unread_msg_result = mysqli_query($conn, $unread_msg_query);
$unread_msg_data = mysqli_fetch_assoc($unread_msg_result);
$unread_count = $unread_msg_data['unread_count'] ?? 0;

// ২. একটি নির্দিষ্ট কথোপকথন সিলেক্ট করা
$active_chat_user_id = isset($_GET['chat_user']) ? intval($_GET['chat_user']) : 0;
$active_item_id = isset($_GET['item_id']) ? intval($_GET['item_id']) : 0;

// ৩. যেসব ইউজারদের সাথে কথোপকথন হয়েছে তাদের লিস্ট বের করা
$conversations_sql = "SELECT DISTINCT 
                        IF(sender_id = $current_user_id, receiver_id, sender_id) AS chat_user_id,
                        item_id
                      FROM messages 
                      WHERE sender_id = $current_user_id OR receiver_id = $current_user_id
                      ORDER BY created_at DESC";
$conversations_result = mysqli_query($conn, $conversations_sql);

// ৪. যদি কোনো চ্যাট সিলেক্ট করা থাকে, তবে আনরিড মেসেজগুলো Read হিসেবে চিহ্নিত করা
if ($active_chat_user_id > 0) {
    $update_read = "UPDATE messages SET is_read = 1 WHERE receiver_id = $current_user_id AND sender_id = $active_chat_user_id";
    mysqli_query($conn, $update_read);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - CampusCare</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Theme CSS with Cache Buster -->
    <link rel="stylesheet" href="css/style.css?v=1.2">

    <style>
        .chat-box {
            height: 400px;
            overflow-y: auto;
            background-color: #f8fafc;
            border-radius: 12px;
            padding: 15px;
        }
        .message-bubble {
            max-width: 70%;
            padding: 10px 16px;
            border-radius: 16px;
            margin-bottom: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            font-size: 0.95rem;
        }
        .sent {
            background: linear-gradient(135deg, #4318ff 0%, #2b3674 100%);
            color: #ffffff;
            margin-left: auto;
            border-bottom-right-radius: 2px;
        }
        .received {
            background-color: #ffffff;
            color: #2b3674;
            border: 1px solid #e0e5f2;
            margin-right: auto;
            border-bottom-left-radius: 2px;
        }
    </style>
</head>
<body class="bg-light">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashboard.php"><i class="bi bi-mortarboard-fill"></i> CampusCare</a>
            <div class="d-flex align-items-center gap-3">
                <a href="messages.php" class="btn btn-outline-light btn-sm position-relative">
                    <i class="bi bi-chat-left-text-fill"></i> Messages
                    <?php if ($unread_count > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light">
                            <?php echo $unread_count; ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a href="lost_found.php" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-left"></i> Back to Lost & Found</a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="card shadow-sm border-0">
            <div class="row g-0">
                
                <!-- Left Sidebar: Conversations List -->
                <div class="col-md-4 border-end bg-white">
                    <div class="p-3 border-bottom">
                        <h5 class="fw-bold mb-0"><i class="bi bi-chat-dots text-primary"></i> Conversations</h5>
                    </div>
                    <div class="list-group list-group-flush overflow-auto" style="max-height: 480px;">
                        <?php 
                        if (mysqli_num_rows($conversations_result) > 0): 
                            while ($conv = mysqli_fetch_assoc($conversations_result)):
                                $other_user_id = $conv['chat_user_id'];
                                $c_item_id = $conv['item_id'];

                                // ইউজারের নাম ও আইটেম ইনফো আনা
                                $u_res = mysqli_query($conn, "SELECT name FROM users WHERE id = $other_user_id");
                                $u_data = mysqli_fetch_assoc($u_res);

                                $i_res = mysqli_query($conn, "SELECT title FROM lost_found WHERE id = $c_item_id");
                                $i_data = mysqli_fetch_assoc($i_res);

                                $is_active = ($active_chat_user_id == $other_user_id && $active_item_id == $c_item_id) ? 'active bg-primary text-white' : '';
                        ?>
                            <a href="messages.php?chat_user=<?php echo $other_user_id; ?>&item_id=<?php echo $c_item_id; ?>" class="list-group-item list-group-item-action p-3 <?php echo $is_active; ?>">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($u_data['name'] ?? 'User'); ?></h6>
                                </div>
                                <small class="d-block opacity-75"><i class="bi bi-tag"></i> <?php echo htmlspecialchars($i_data['title'] ?? 'Item'); ?></small>
                            </a>
                        <?php 
                            endwhile;
                        else:
                        ?>
                            <div class="p-4 text-center text-muted">No conversations yet.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Side: Chat Box Area -->
                <div class="col-md-8 d-flex flex-column bg-white">
                    <?php if ($active_chat_user_id > 0 && $active_item_id > 0): 
                        // সক্রিয় কথোপকথনের তথ্য
                        $active_user_res = mysqli_query($conn, "SELECT name FROM users WHERE id = $active_chat_user_id");
                        $active_user_data = mysqli_fetch_assoc($active_user_res);

                        $active_item_res = mysqli_query($conn, "SELECT title FROM lost_found WHERE id = $active_item_id");
                        $active_item_data = mysqli_fetch_assoc($active_item_res);

                        // দুজন ইউজারের যাবতীয় আদান-প্রদান করা মেসেজ লোড
                        $chat_sql = "SELECT * FROM messages 
                                    WHERE ((sender_id = $current_user_id AND receiver_id = $active_chat_user_id) 
                                       OR (sender_id = $active_chat_user_id AND receiver_id = $current_user_id))
                                      AND item_id = $active_item_id
                                    ORDER BY created_at ASC";
                        $chat_res = mysqli_query($conn, $chat_sql);
                    ?>
                        <!-- Chat Header -->
                        <div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="fw-bold mb-0"><?php echo htmlspecialchars($active_user_data['name'] ?? 'User'); ?></h6>
                                <small class="text-muted">Regarding: <strong><?php echo htmlspecialchars($active_item_data['title'] ?? 'Item'); ?></strong></small>
                            </div>
                        </div>

                        <!-- Chat Messages Container -->
                        <div class="chat-box p-3" id="chatBox">
                            <?php while ($msg = mysqli_fetch_assoc($chat_res)): 
                                $is_me = ($msg['sender_id'] == $current_user_id);
                            ?>
                                <div class="d-flex">
                                    <div class="message-bubble <?php echo $is_me ? 'sent' : 'received'; ?>">
                                        <div><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                                        <div class="text-end mt-1" style="font-size: 0.7rem; opacity: 0.8;">
                                            <?php echo date('h:i A, M d', strtotime($msg['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>

                        <!-- Reply Input Box -->
                        <div class="p-3 border-top bg-light">
                            <form action="send_message.php" method="POST" class="d-flex gap-2">
                                <input type="hidden" name="receiver_id" value="<?php echo $active_chat_user_id; ?>">
                                <input type="hidden" name="item_id" value="<?php echo $active_item_id; ?>">
                                <input type="hidden" name="redirect_to" value="messages">
                                
                                <textarea name="message" class="form-control" rows="1" placeholder="Type your reply..." required style="resize: none;"></textarea>
                                <button type="submit" name="send_msg" class="btn btn-primary fw-bold"><i class="bi bi-send-fill"></i></button>
                            </form>
                        </div>

                    <?php else: ?>
                        <!-- No Active Chat Selected Placeholder -->
                        <div class="p-5 text-center text-muted my-auto">
                            <i class="bi bi-chat-left-dots fs-1 d-block mb-3"></i>
                            <h5>Select a conversation to start chatting</h5>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <script>
        // চ্যাট বক্স অটোমেটিক স্ক্রল হয়ে নিচে চলে যাবে
        var chatBox = document.getElementById("chatBox");
        if(chatBox) {
            chatBox.scrollTop = chatBox.scrollHeight;
        }
    </script>
</body>
</html>