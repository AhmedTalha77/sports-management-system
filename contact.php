<?php
include 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'player') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$msg_alert = "";

if (isset($_POST['send_message'])) {
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);

    $query = "INSERT INTO messages (user_id, subject, message) VALUES ('$user_id', '$subject', '$message')";
    if (mysqli_query($conn, $query)) {
        $msg_alert = "Swal.fire('Message Sent!', 'Admin will reply to your inquiry soon.', 'success');";
    } else {
        $msg_alert = "Swal.fire('Error!', 'Failed to send message.', 'error');";
    }
}

$my_messages = mysqli_query($conn, "SELECT * FROM messages WHERE user_id = '$user_id' ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Admin - Sports Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f0f2f5; }
        .card-modern { border: none; border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.05); }
        .card-modern .card-header { border-top-left-radius: 16px; border-top-right-radius: 16px; font-weight: 600; }
    </style>
</head>
<body>
<div class="container mt-5 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold"><i class="bi bi-headset text-primary me-2"></i>Contact Admin & Inquiries</h3>
        <a href="dashboard.php" class="btn btn-dark rounded-pill px-4"><i class="bi bi-arrow-left me-1"></i> Back to Dashboard</a>
    </div>

    <div class="row g-4">
        <div class="col-md-5">
            <div class="card card-modern">
                <div class="card-header bg-primary text-white py-3"><i class="bi bi-send me-2"></i>Send a New Inquiry</div>
                <div class="card-body p-4">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Subject</label>
                            <input type="text" name="subject" class="form-control rounded-3" placeholder="e.g., Next Football Tournament Date?" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Message</label>
                            <textarea name="message" rows="4" class="form-control rounded-3" placeholder="Write your question here..." required></textarea>
                        </div>
                        <button type="submit" name="send_message" class="btn btn-primary w-100 rounded-pill py-2 fw-semibold">Send Message</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card card-modern">
                <div class="card-header bg-dark text-white py-3"><i class="bi bi-clock-history me-2"></i>My Inquiries & Admin Replies</div>
                <div class="card-body p-4">
                    <?php if (mysqli_num_rows($my_messages) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($my_messages)): ?>
                            <div class="border rounded-4 p-3 mb-3 bg-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong><?php echo htmlspecialchars($row['subject']); ?></strong>
                                    <span class="badge rounded-pill bg-<?php echo ($row['status'] == 'Replied') ? 'success' : 'warning text-dark'; ?>">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </div>
                                <p class="mt-2 mb-1 text-muted"><?php echo htmlspecialchars($row['message']); ?></p>
                                <?php if (!empty($row['admin_reply'])): ?>
                                    <div class="alert alert-info mt-2 mb-0 py-2 rounded-3">
                                        <strong><i class="bi bi-reply-fill me-1"></i>Admin Reply:</strong> <?php echo htmlspecialchars($row['admin_reply']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted mb-0">No messages sent yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    <?php if (!empty($msg_alert)) echo $msg_alert; ?>
</script>
</body>
</html>