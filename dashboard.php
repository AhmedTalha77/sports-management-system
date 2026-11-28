<?php
include 'db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$msg = "";

// জয়েন বা অ্যাপ্রুভ করার পর সাকসেস মেসেজ দেখানো
if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'joined') {
        $msg = "<div class='alert alert-success'>Successfully joined the event!</div>";
    } elseif ($_GET['msg'] == 'approved') {
        $msg = "<div class='alert alert-success'>Player registration approved!</div>";
    } elseif ($_GET['msg'] == 'event_added') {
        $msg = "<div class='alert alert-success'>New sports event added successfully!</div>";
    }
}

// Admin নতুন ইভেন্ট যোগ করলে
if (isset($_POST['add_event']) && $role == 'admin') {
    $ename = mysqli_real_escape_string($conn, $_POST['event_name']);
    $stype = mysqli_real_escape_string($conn, $_POST['sport_type']);
    $edate = $_POST['event_date'];
    $venue = mysqli_real_escape_string($conn, $_POST['venue']);
    mysqli_query($conn, "INSERT INTO events (event_name, sport_type, event_date, venue) VALUES ('$ename', '$stype', '$edate', '$venue')");
    header("Location: dashboard.php?msg=event_added");
    exit();
}

// Player ইভেন্টে জয়েন করলে
if (isset($_GET['join_id']) && $role == 'player') {
    $eid = (int)$_GET['join_id'];
    $check = mysqli_query($conn, "SELECT id FROM registrations WHERE user_id='$user_id' AND event_id='$eid'");
    if (mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "INSERT INTO registrations (user_id, event_id) VALUES ('$user_id', '$eid')");
    }
    header("Location: dashboard.php?msg=joined");
    exit();
}

// Admin কোনো প্লেয়ারের রিকোয়েস্ট Approve করলে
if (isset($_GET['approve_id']) && $role == 'admin') {
    $reg_id = (int)$_GET['approve_id'];
    mysqli_query($conn, "UPDATE registrations SET status='approved' WHERE id='$reg_id'");
    header("Location: dashboard.php?msg=approved");
    exit();
}

$events = mysqli_query($conn, "SELECT * FROM events ORDER BY event_date ASC");

// Player কোন কোন ইভেন্টে জয়েন করেছে তার তালিকা বের করা
$joined_events = [];
if ($role == 'player') {
    $res = mysqli_query($conn, "SELECT event_id, status FROM registrations WHERE user_id='$user_id'");
    while ($r = mysqli_fetch_assoc($res)) {
        $joined_events[$r['event_id']] = $r['status'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard - Sports Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark px-4">
    <span class="navbar-brand">Sports Management (<?php echo strtoupper($role); ?>)</span>
    <div>
        <span class="text-white me-3">Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
        <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>
</nav>

<div class="container mt-4">
    <?php echo $msg; ?>

    <?php if ($role == 'admin'): ?>
    <div class="card p-3 mb-4 shadow-sm">
        <h5>Add New Sports Event / Tournament</h5>
        <form method="POST" class="row g-2">
            <div class="col-md-3"><input type="text" name="event_name" placeholder="Tournament Name" class="form-control" required></div>
            <div class="col-md-3"><input type="text" name="sport_type" placeholder="Sport (Cricket/Football)" class="form-control" required></div>
            <div class="col-md-2"><input type="date" name="event_date" class="form-control" required></div>
            <div class="col-md-2"><input type="text" name="venue" placeholder="Venue/Ground" class="form-control" required></div>
            <div class="col-md-2"><button type="submit" name="add_event" class="btn btn-primary w-100">Add Event</button></div>
        </form>
    </div>
    <?php endif; ?>

    <h4>Upcoming Sports Events</h4>
    <table class="table table-bordered table-striped bg-white shadow-sm">
        <thead class="table-dark">
            <tr>
                <th>Event Name</th>
                <th>Sport</th>
                <th>Date</th>
                <th>Venue</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = mysqli_fetch_assoc($events)): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['event_name']); ?></td>
                <td><?php echo htmlspecialchars($row['sport_type']); ?></td>
                <td><?php echo htmlspecialchars($row['event_date']); ?></td>
                <td><?php echo htmlspecialchars($row['venue']); ?></td>
                <td>
                    <?php if ($role == 'player'): ?>
                        <?php if (isset($joined_events[$row['id']])): ?>
                            <span class="badge bg-secondary">
                                Joined (<?php echo ucfirst($joined_events[$row['id']]); ?>)
                            </span>
                        <?php else: ?>
                            <a href="?join_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-success">Join Event</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="badge bg-info text-dark">Admin View</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <?php if ($role == 'admin'): ?>
    <h4 class="mt-5">Player Event Registrations</h4>
    <table class="table table-bordered table-striped bg-white shadow-sm">
        <thead class="table-dark">
            <tr>
                <th>Player Name</th>
                <th>Email</th>
                <th>Event Name</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $regs = mysqli_query($conn, "SELECT registrations.id, users.full_name, users.email, events.event_name, registrations.status 
                                         FROM registrations 
                                         JOIN users ON registrations.user_id = users.id 
                                         JOIN events ON registrations.event_id = events.id");
            while ($reg = mysqli_fetch_assoc($regs)):
            ?>
            <tr>
                <td><?php echo htmlspecialchars($reg['full_name']); ?></td>
                <td><?php echo htmlspecialchars($reg['email']); ?></td>
                <td><?php echo htmlspecialchars($reg['event_name']); ?></td>
                <td>
                    <?php if ($reg['status'] == 'approved'): ?>
                        <span class="badge bg-success">Approved</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark">Pending</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($reg['status'] == 'pending'): ?>
                        <a href="?approve_id=<?php echo $reg['id']; ?>" class="btn btn-sm btn-primary">Approve</a>
                    <?php else: ?>
                        <span class="text-muted">Done</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
</body>
</html>