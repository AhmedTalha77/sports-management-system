<?php
include 'db.php';
include 'mail_config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];
$name    = $_SESSION['full_name'] ?? 'User';
$alert   = "";

if ($role === 'admin') {
    if (isset($_POST['create_event'])) {
        $event_name = mysqli_real_escape_string($conn, $_POST['event_name']);
        $event_date = mysqli_real_escape_string($conn, $_POST['event_date']);
        $venue      = mysqli_real_escape_string($conn, $_POST['venue']);

        $sql = "INSERT INTO events (event_name, event_date, venue) VALUES ('$event_name', '$event_date', '$venue')";
        if (mysqli_query($conn, $sql)) {
            notifyAllPlayers($conn, $event_name, $event_date, $venue);
            $alert = "Swal.fire('Published!', 'Tournament created & email notifications sent to players.', 'success');";
        } else {
            $alert = "Swal.fire('Error!', 'Could not create tournament.', 'error');";
        }
    }

    if (isset($_GET['approve_id'])) {
        $reg_id = intval($_GET['approve_id']);
        mysqli_query($conn, "UPDATE registrations SET status = 'approved' WHERE id = '$reg_id'");
        header("Location: dashboard.php");
        exit();
    }

    if (isset($_GET['delete_event'])) {
        $del_id = intval($_GET['delete_event']);
        mysqli_query($conn, "DELETE FROM events WHERE id = '$del_id'");
        header("Location: dashboard.php");
        exit();
    }

    if (isset($_POST['reply_message'])) {
        $msg_id = intval($_POST['msg_id']);
        $reply  = mysqli_real_escape_string($conn, $_POST['admin_reply']);
        mysqli_query($conn, "UPDATE messages SET admin_reply = '$reply', status = 'Replied', is_read = 0 WHERE id = '$msg_id'");
        $alert = "Swal.fire('Sent!', 'Reply has been sent to the player.', 'success');";
    }
}

if ($role === 'player' && isset($_GET['join_event'])) {
    $event_id = intval($_GET['join_event']);
    $check = mysqli_query($conn, "SELECT * FROM registrations WHERE user_id = '$user_id' AND event_id = '$event_id'");
    if (mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "INSERT INTO registrations (user_id, event_id, status) VALUES ('$user_id', '$event_id', 'pending')");
        $alert = "Swal.fire('Request Sent!', 'Waiting for Admin approval.', 'success');";
    } else {
        $alert = "Swal.fire('Already Joined', 'You already requested to join this tournament.', 'info');";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Sports Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f4f6fb; color: #1e293b; }
        h1, h2, h3, h4, h5, .navbar-brand { font-family: 'Outfit', sans-serif; letter-spacing: 0.3px; }
        .navbar { background: linear-gradient(90deg, #1e1b4b, #312e81); }
        .avatar-circle {
            width: 36px; height: 36px; border-radius: 50%;
            background: #6366f1; color: white; font-weight: 600;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .kpi-card { border: none; border-radius: 16px; color: white; transition: 0.25s; cursor: pointer; }
        .kpi-card:hover { transform: translateY(-4px); box-shadow: 0 8px 20px rgba(0,0,0,0.12) !important; }
        .bg-grad-blue   { background: linear-gradient(135deg, #4f46e5, #7c3aed); }
        .bg-grad-green  { background: linear-gradient(135deg, #059669, #10b981); }
        .bg-grad-orange { background: linear-gradient(135deg, #d97706, #f59e0b); }
        .bg-grad-red    { background: linear-gradient(135deg, #dc2626, #ef4444); }
        .card-modern { border: none; border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.05); }
        .card-modern .card-header { border-top-left-radius: 16px; border-top-right-radius: 16px; font-weight: 600; }
        .pass-ticket { border: 2px dashed #4f46e5; border-radius: 16px; background: #f8fafc; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark px-4 py-3 shadow-sm sticky-top">
    <div class="container-fluid">
        <a href="index.php" class="navbar-brand fw-bold"><i class="bi bi-trophy-fill text-warning me-2"></i>ProSports Arena</a>
        <div class="d-flex align-items-center gap-3">
            <a href="profile.php" class="d-flex align-items-center gap-2 text-white text-decoration-none" title="Edit Profile">
                <div class="avatar-circle"><?php echo strtoupper(substr($name, 0, 1)); ?></div>
                <div class="d-none d-md-block">
                    <div class="small fw-semibold lh-1"><?php echo htmlspecialchars($name); ?> <i class="bi bi-pencil-square small opacity-75"></i></div>
                    <span class="badge bg-secondary" style="font-size: 10px;"><?php echo ucfirst($role); ?></span>
                </div>
            </a>

            <?php if ($role === 'player'): 
                $notif_q    = mysqli_query($conn, "SELECT * FROM messages WHERE user_id = '$user_id' AND admin_reply IS NOT NULL AND admin_reply != '' ORDER BY id DESC");
                $unread_q   = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM messages WHERE user_id = '$user_id' AND admin_reply IS NOT NULL AND admin_reply != '' AND is_read = 0");
                $unread_cnt = mysqli_fetch_assoc($unread_q)['cnt'] ?? 0;
            ?>
                <button type="button" class="btn btn-outline-light btn-sm rounded-pill position-relative px-3" data-bs-toggle="modal" data-bs-target="#replyNotifModal" title="Admin Replies">
                    <i class="bi bi-bell-fill"></i>
                    <?php if ($unread_cnt > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo $unread_cnt; ?>
                        </span>
                    <?php endif; ?>
                </button>
                <a href="contact.php" class="btn btn-outline-info btn-sm rounded-pill px-3"><i class="bi bi-chat-dots me-1"></i>Contact Admin</a>
            <?php else: 
                $adm_pending_reqs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM registrations WHERE LOWER(status)='pending'"))['total'];
                $adm_unread_msgs  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM messages WHERE LOWER(status)='pending'"))['total'];
                $adm_notif_total  = $adm_pending_reqs + $adm_unread_msgs;
            ?>
                <button type="button" class="btn btn-outline-light btn-sm rounded-pill position-relative px-3" data-bs-toggle="modal" data-bs-target="#adminNotifModal" title="Notifications">
                    <i class="bi bi-bell-fill"></i>
                    <?php if ($adm_notif_total > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo $adm_notif_total; ?>
                        </span>
                    <?php endif; ?>
                </button>
            <?php endif; ?>

            <a href="logout.php" class="btn btn-danger btn-sm rounded-pill px-3"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-4 mb-5">

    <?php if ($role === 'admin'): ?>
        <?php
        $total_players = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role='player'"))['total'];
        $total_events  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM events"))['total'];
        $pending_reqs  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM registrations WHERE LOWER(status)='pending'"))['total'];
        $unread_msgs   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM messages WHERE LOWER(status)='pending'"))['total'];
        ?>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <a href="#joinRequestsSection" class="text-decoration-none">
                    <div class="card kpi-card bg-grad-blue p-3 shadow-sm">
                        <div class="d-flex justify-content-between align-items-center">
                            <div><p class="mb-1 small opacity-75">Total Players</p><h2 class="fw-bold mb-0"><?php echo $total_players; ?></h2></div>
                            <i class="bi bi-people-fill fs-1 opacity-50"></i>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="#tournamentsSection" class="text-decoration-none">
                    <div class="card kpi-card bg-grad-green p-3 shadow-sm">
                        <div class="d-flex justify-content-between align-items-center">
                            <div><p class="mb-1 small opacity-75">Tournaments</p><h2 class="fw-bold mb-0"><?php echo $total_events; ?></h2></div>
                            <i class="bi bi-trophy-fill fs-1 opacity-50"></i>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="#joinRequestsSection" class="text-decoration-none">
                    <div class="card kpi-card bg-grad-orange p-3 shadow-sm">
                        <div class="d-flex justify-content-between align-items-center">
                            <div><p class="mb-1 small opacity-75">Pending Joins</p><h2 class="fw-bold mb-0"><?php echo $pending_reqs; ?></h2></div>
                            <i class="bi bi-hourglass-split fs-1 opacity-50"></i>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="#inquiriesSection" class="text-decoration-none">
                    <div class="card kpi-card bg-grad-red p-3 shadow-sm">
                        <div class="d-flex justify-content-between align-items-center">
                            <div><p class="mb-1 small opacity-75">New Inquiries</p><h2 class="fw-bold mb-0"><?php echo $unread_msgs; ?></h2></div>
                            <i class="bi bi-envelope-exclamation-fill fs-1 opacity-50"></i>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <div class="row g-4" id="tournamentsSection">
            <div class="col-md-4">
                <div class="card card-modern mb-4">
                    <div class="card-header bg-primary text-white py-3"><i class="bi bi-plus-circle me-2"></i>Create New Tournament</div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Tournament Name</label>
                                <input type="text" name="event_name" class="form-control rounded-3" placeholder="e.g., Inter-Dept Football Cup" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Date</label>
                                <input type="date" name="event_date" class="form-control rounded-3" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Venue</label>
                                <input type="text" name="venue" class="form-control rounded-3" placeholder="e.g., Central Stadium" required>
                            </div>
                            <button type="submit" name="create_event" class="btn btn-primary w-100 rounded-pill py-2 fw-semibold">
                                <i class="bi bi-send-fill me-1"></i> Publish & Notify Players
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card card-modern mb-4">
                    <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-calendar-check me-2"></i>Manage Tournaments</span>
                        <input type="text" id="searchInput" class="form-control form-control-sm w-50 rounded-pill px-3" placeholder="Search tournament or venue...">
                    </div>
                    <div class="card-body table-responsive">
                        <table class="table table-hover align-middle" id="tournamentTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Tournament</th>
                                    <th>Date</th>
                                    <th>Venue</th>
                                    <th>Joined</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $events = mysqli_query($conn, "SELECT * FROM events ORDER BY event_date ASC");
                                while ($ev = mysqli_fetch_assoc($events)):
                                    $eid = $ev['id'];
                                    $joined_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM registrations WHERE event_id='$eid' AND LOWER(status)='approved'"))['c'];
                                ?>
                                    <tr>
                                        <td class="fw-semibold"><?php echo htmlspecialchars($ev['event_name']); ?></td>
                                        <td><?php echo date('d M, Y', strtotime($ev['event_date'])); ?></td>
                                        <td><i class="bi bi-geo-alt text-danger me-1"></i><?php echo htmlspecialchars($ev['venue']); ?></td>
                                        <td><span class="badge bg-info text-dark rounded-pill"><?php echo $joined_count; ?> Players</span></td>
                                        <td>
                                            <button onclick="confirmDelete(<?php echo $ev['id']; ?>)" class="btn btn-outline-danger btn-sm rounded-pill">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-modern mb-4" id="joinRequestsSection">
            <div class="card-header bg-secondary text-white py-3"><i class="bi bi-person-check-fill me-2"></i>Player Join Requests</div>
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Player Name</th>
                            <th>Tournament</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $reqs = mysqli_query($conn, "SELECT registrations.id, users.full_name, events.event_name, registrations.status 
                                                     FROM registrations 
                                                     JOIN users ON registrations.user_id = users.id 
                                                     JOIN events ON registrations.event_id = events.id");
                        while ($r = mysqli_fetch_assoc($reqs)):
                            $status_lower = strtolower($r['status']);
                        ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($r['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($r['event_name']); ?></td>
                                <td>
                                    <span class="badge rounded-pill bg-<?php echo ($status_lower == 'approved') ? 'success' : 'warning text-dark'; ?>">
                                        <?php echo ucfirst($status_lower); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($status_lower == 'pending'): ?>
                                        <a href="dashboard.php?approve_id=<?php echo $r['id']; ?>" class="btn btn-success btn-sm rounded-pill px-3">
                                            <i class="bi bi-check-lg"></i> Approve
                                        </a>
                                    <?php else: ?>
                                        <span class="text-success small fw-semibold"><i class="bi bi-check-circle-fill"></i> Approved</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-modern" id="inquiriesSection">
            <div class="card-header bg-dark text-white py-3"><i class="bi bi-chat-left-text-fill me-2"></i>Player Inquiries (Contact Us Messages)</div>
            <div class="card-body">
                <?php
                $all_msgs = mysqli_query($conn, "SELECT messages.*, users.full_name, users.email FROM messages JOIN users ON messages.user_id = users.id ORDER BY messages.created_at DESC");
                if (mysqli_num_rows($all_msgs) > 0):
                    while ($m = mysqli_fetch_assoc($all_msgs)):
                        $msg_status = strtolower($m['status']);
                    ?>
                        <div class="border p-3 mb-3 rounded-4 bg-white">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo htmlspecialchars($m['full_name']); ?></strong> <span class="text-muted small">(<?php echo $m['email']; ?>)</span>
                                    <div class="text-primary small fw-semibold"><?php echo htmlspecialchars($m['subject']); ?></div>
                                </div>
                                <span class="badge rounded-pill bg-<?php echo ($msg_status == 'replied') ? 'success' : 'warning text-dark'; ?>"><?php echo ucfirst($msg_status); ?></span>
                            </div>
                            <p class="mt-2 mb-2 text-secondary"><?php echo htmlspecialchars($m['message']); ?></p>
                            <form method="POST" class="d-flex gap-2">
                                <input type="hidden" name="msg_id" value="<?php echo $m['id']; ?>">
                                <input type="text" name="admin_reply" class="form-control rounded-pill" placeholder="Write reply to player..." value="<?php echo htmlspecialchars($m['admin_reply'] ?? ''); ?>" required>
                                <button type="submit" name="reply_message" class="btn btn-success btn-sm rounded-pill px-4">Reply</button>
                            </form>
                        </div>
                    <?php endwhile;
                else: ?>
                    <p class="text-muted mb-0">No inquiries from players yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Interactive Admin Notification Modal -->
        <div class="modal fade" id="adminNotifModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header text-white rounded-top-4" style="background: linear-gradient(90deg, #1e1b4b, #312e81);">
                        <h5 class="modal-title fw-bold"><i class="bi bi-bell-fill text-warning me-2"></i>Admin Notifications (<?php echo $adm_notif_total; ?>)</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-3">
                        <h6 class="fw-bold text-dark mb-2"><i class="bi bi-person-plus-fill text-warning me-1"></i> Pending Join Requests (<?php echo $pending_reqs; ?>)</h6>
                        <?php
                        $modal_reqs = mysqli_query($conn, "SELECT registrations.id, users.full_name, events.event_name 
                                                           FROM registrations 
                                                           JOIN users ON registrations.user_id = users.id 
                                                           JOIN events ON registrations.event_id = events.id 
                                                           WHERE LOWER(registrations.status) = 'pending'");
                        if (mysqli_num_rows($modal_reqs) > 0):
                            while ($mr = mysqli_fetch_assoc($modal_reqs)):
                        ?>
                            <div class="d-flex justify-content-between align-items-center p-2 mb-2 rounded-3 border bg-light">
                                <div>
                                    <div class="fw-semibold small text-dark"><?php echo htmlspecialchars($mr['full_name']); ?></div>
                                    <div class="text-muted" style="font-size: 12px;">Wants to join: <strong><?php echo htmlspecialchars($mr['event_name']); ?></strong></div>
                                </div>
                                <a href="dashboard.php?approve_id=<?php echo $mr['id']; ?>" class="btn btn-success btn-sm rounded-pill px-3">
                                    <i class="bi bi-check-lg"></i> Approve
                                </a>
                            </div>
                        <?php
                            endwhile;
                        else:
                        ?>
                            <p class="small text-muted mb-3">No pending join requests.</p>
                        <?php endif; ?>

                        <hr>

                        <h6 class="fw-bold text-dark mb-2"><i class="bi bi-envelope-exclamation-fill text-danger me-1"></i> Unanswered Player Inquiries (<?php echo $unread_msgs; ?>)</h6>
                        <?php
                        $modal_msgs = mysqli_query($conn, "SELECT messages.id, messages.subject, users.full_name 
                                                           FROM messages 
                                                           JOIN users ON messages.user_id = users.id 
                                                           WHERE LOWER(messages.status) = 'pending'");
                        if (mysqli_num_rows($modal_msgs) > 0):
                            while ($mm = mysqli_fetch_assoc($modal_msgs)):
                        ?>
                            <div class="d-flex justify-content-between align-items-center p-2 mb-2 rounded-3 border bg-light">
                                <div>
                                    <div class="fw-semibold small text-dark"><?php echo htmlspecialchars($mm['full_name']); ?></div>
                                    <div class="text-muted" style="font-size: 12px;"><?php echo htmlspecialchars($mm['subject']); ?></div>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" data-bs-dismiss="modal" onclick="document.getElementById('inquiriesSection').scrollIntoView({behavior: 'smooth'});">
                                    Reply
                                </button>
                            </div>
                        <?php
                            endwhile;
                        else:
                        ?>
                            <p class="small text-muted mb-0">No unanswered inquiries.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h4 class="fw-bold mb-0"><i class="bi bi-trophy text-primary me-2"></i>Upcoming Tournaments</h4>
            <div class="d-flex gap-2">
                <input type="text" id="searchInput" class="form-control rounded-pill px-3" placeholder="Search tournament...">
                <a href="contact.php" class="btn btn-primary rounded-pill px-4 text-nowrap"><i class="bi bi-question-circle me-1"></i>Ask Admin</a>
            </div>
        </div>

        <div class="card card-modern">
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle" id="tournamentTable">
                    <thead class="table-dark">
                        <tr>
                            <th>Tournament Name</th>
                            <th>Date</th>
                            <th>Venue</th>
                            <th>Status</th>
                            <th>Action / Match Pass</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $events = mysqli_query($conn, "SELECT * FROM events ORDER BY event_date ASC");
                        while ($ev = mysqli_fetch_assoc($events)):
                            $ev_id = $ev['id'];
                            $reg_check = mysqli_query($conn, "SELECT id, status FROM registrations WHERE user_id = '$user_id' AND event_id = '$ev_id'");
                            $reg_data  = mysqli_fetch_assoc($reg_check);
                            $p_status  = $reg_data ? strtolower($reg_data['status']) : '';
                        ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($ev['event_name']); ?></td>
                                <td><?php echo date('d M, Y', strtotime($ev['event_date'])); ?></td>
                                <td><i class="bi bi-geo-alt-fill text-danger me-1"></i><?php echo htmlspecialchars($ev['venue']); ?></td>
                                <td>
                                    <?php if ($reg_data): ?>
                                        <span class="badge rounded-pill bg-<?php echo ($p_status == 'approved') ? 'success' : 'warning text-dark'; ?>">
                                            <?php echo ucfirst($p_status); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill bg-light text-dark border">Open</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($reg_data): ?>
                                        <?php if ($p_status == 'approved'): ?>
                                            <button class="btn btn-outline-primary btn-sm rounded-pill px-3"
                                                    data-bs-toggle="modal" data-bs-target="#passModal"
                                                    onclick="showPass('<?php echo htmlspecialchars($name, ENT_QUOTES); ?>', '<?php echo htmlspecialchars($ev['event_name'], ENT_QUOTES); ?>', '<?php echo date('d M, Y', strtotime($ev['event_date'])); ?>', '<?php echo htmlspecialchars($ev['venue'], ENT_QUOTES); ?>', 'PASS-<?php echo $reg_data['id']; ?>')">
                                                <i class="bi bi-ticket-perforated-fill me-1"></i> View Entry Pass
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted small">Awaiting Approval</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <a href="dashboard.php?join_event=<?php echo $ev['id']; ?>" class="btn btn-success btn-sm rounded-pill px-3">
                                            <i class="bi bi-plus-circle me-1"></i> Join Now
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Entry Pass Modal with QR Code -->
        <div class="modal fade" id="passModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header bg-primary text-white rounded-top-4">
                        <h5 class="modal-title fw-bold"><i class="bi bi-ticket-detailed me-2"></i>Official Player Entry Pass</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="pass-ticket p-4 text-center">
                            <span class="badge bg-success mb-2 px-3 py-1 rounded-pill">VERIFIED ENTRY</span>
                            <h4 class="fw-bold text-dark mb-1" id="passEvent"></h4>
                            <p class="text-muted small mb-3" id="passId"></p>
                            <hr>
                            <div class="text-start">
                                <p class="mb-1"><strong>Player:</strong> <span id="passPlayer"></span></p>
                                <p class="mb-1"><strong>Date:</strong> <span id="passDate"></span></p>
                                <p class="mb-0"><strong>Venue:</strong> <span id="passVenue"></span></p>
                            </div>
                            <div class="mt-3 pt-3 border-top text-center">
                                <img id="passQrImg" src="" alt="Entry Pass QR Code" class="p-2 bg-white rounded-3 border shadow-sm" width="130" height="130">
                                <div class="small text-muted fw-semibold mt-2">
                                    <i class="bi bi-qr-code-scan text-primary me-1"></i>Scan at Gate for Verification
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button onclick="window.print()" class="btn btn-primary rounded-pill px-4"><i class="bi bi-printer me-1"></i> Print Pass</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Admin Reply Notification Modal -->
        <div class="modal fade" id="replyNotifModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <div class="modal-header text-white rounded-top-4" style="background: linear-gradient(90deg, #1e1b4b, #312e81);">
                        <h5 class="modal-title fw-bold"><i class="bi bi-bell-fill text-warning me-2"></i>Admin Replies</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-3">
                        <?php if (isset($notif_q) && mysqli_num_rows($notif_q) > 0): ?>
                            <?php while ($m_rep = mysqli_fetch_assoc($notif_q)): ?>
                                <div class="p-3 mb-3 rounded-3 border bg-light">
                                    <div class="small text-muted"><strong>Subject:</strong> <?php echo htmlspecialchars($m_rep['subject']); ?></div>
                                    <div class="small text-secondary mb-2"><strong>Your Query:</strong> <?php echo htmlspecialchars($m_rep['message']); ?></div>
                                    <div class="p-2 bg-white rounded border-start border-4 border-primary">
                                        <span class="badge bg-primary mb-1"><i class="bi bi-reply-fill"></i> Admin Reply</span>
                                        <p class="mb-0 text-dark"><?php echo nl2br(htmlspecialchars($m_rep['admin_reply'])); ?></p>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                            <?php mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE user_id = '$user_id' AND admin_reply IS NOT NULL"); ?>
                        <?php else: ?>
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                No replies from admin yet.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    <?php if (!empty($alert)) echo $alert; ?>

    function confirmDelete(id) {
        Swal.fire({
            title: 'Delete Tournament?',
            text: "This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'dashboard.php?delete_event=' + id;
            }
        });
    }

    function showPass(player, eventName, date, venue, passId) {
        document.getElementById('passPlayer').innerText = player;
        document.getElementById('passEvent').innerText  = eventName;
        document.getElementById('passDate').innerText   = date;
        document.getElementById('passVenue').innerText  = venue;
        document.getElementById('passId').innerText     = 'Pass ID: #' + passId;

        const qrData = encodeURIComponent(`ProSports Arena | Pass: #${passId} | Player: ${player} | Event: ${eventName} | Date: ${date} | Status: VERIFIED`);
        document.getElementById('passQrImg').src = `https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=${qrData}`;
    }

    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('#tournamentTable tbody tr');
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    }
</script>
</body>
</html>