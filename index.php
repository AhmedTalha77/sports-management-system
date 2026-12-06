<?php
include 'db.php';
$events = mysqli_query($conn, "SELECT * FROM events ORDER BY event_date ASC LIMIT 6");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sports Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7fe; }
        .hero-section {
            background: linear-gradient(135deg, rgba(13, 27, 62, 0.9), rgba(29, 78, 216, 0.85)),
                        url('https://images.unsplash.com/photo-1461896836934-ffe607ba8211?auto=format&fit=crop&w=1350&q=80') center/cover;
            color: white;
            padding: 100px 0;
            border-bottom-left-radius: 40px;
            border-bottom-right-radius: 40px;
        }
        .event-card { transition: transform 0.25s ease, box-shadow 0.25s ease; border: none; border-radius: 16px; }
        .event-card:hover { transform: translateY(-6px); box-shadow: 0 12px 24px rgba(0,0,0,0.1); }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark py-3 px-4 sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-trophy-fill text-warning me-2"></i>ProSports Arena</a>
        <div class="d-flex gap-2">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php" class="btn btn-warning fw-semibold px-4 rounded-pill">Go to Dashboard</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline-light px-4 rounded-pill">Login</a>
                <a href="register.php" class="btn btn-primary px-4 rounded-pill">Register</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<section class="hero-section text-center">
    <div class="container">
        <span class="badge bg-warning text-dark px-3 py-2 rounded-pill mb-3 fw-semibold">Official Tournament Portal</span>
        <h1 class="display-4 fw-bold mb-3">Compete, Conquer & Manage Tournaments</h1>
        <p class="lead mb-4 mx-auto" style="max-width: 650px;">Register as a player, join upcoming championships, receive instant email alerts, and get your digital match pass.</p>
        <div class="d-flex justify-content-center gap-3">
            <a href="register.php" class="btn btn-warning btn-lg fw-semibold px-4 rounded-pill"><i class="bi bi-person-plus-fill me-2"></i>Join as Player</a>
            <a href="#tournaments" class="btn btn-outline-light btn-lg px-4 rounded-pill">Explore Events</a>
        </div>
    </div>
</section>

<section id="tournaments" class="container my-5 py-3">
    <div class="text-center mb-5">
        <h2 class="fw-bold">Upcoming Tournaments</h2>
        <p class="text-muted">Log in to your player account to reserve your spot</p>
    </div>

    <div class="row g-4">
        <?php if (mysqli_num_rows($events) > 0): ?>
            <?php while ($ev = mysqli_fetch_assoc($events)): ?>
                <div class="col-md-4">
                    <div class="card event-card shadow-sm h-100 p-3">
                        <div class="card-body">
                            <span class="badge bg-primary-subtle text-primary mb-2 px-3 py-1 rounded-pill">
                                <i class="bi bi-calendar-event me-1"></i> <?php echo date('d M, Y', strtotime($ev['event_date'])); ?>
                            </span>
                            <h5 class="card-title fw-bold mt-2"><?php echo htmlspecialchars($ev['event_name']); ?></h5>
                            <p class="text-muted mb-4"><i class="bi bi-geo-alt-fill text-danger me-1"></i> <?php echo htmlspecialchars($ev['venue']); ?></p>
                            <a href="login.php" class="btn btn-outline-primary w-100 rounded-pill">Login to Join</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="text-center text-muted">No upcoming tournaments scheduled yet.</p>
        <?php endif; ?>
    </div>
</section>

<footer class="bg-dark text-white text-center py-4 mt-5">
    <p class="mb-0 small">&copy; <?php echo date('Y'); ?> Sports Management System. All Rights Reserved.</p>
</footer>

</body>
</html>