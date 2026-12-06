<?php
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$alert   = "";

if (isset($_POST['update_profile'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    mysqli_query($conn, "UPDATE users SET full_name = '$full_name' WHERE id = '$user_id'");
    $_SESSION['full_name'] = $full_name;

    if (!empty($_POST['new_password'])) {
        $hashed = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET password = '$hashed' WHERE id = '$user_id'");
    }
    $alert = "Swal.fire('Updated!', 'Your profile has been updated successfully.', 'success');";
}

$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id = '$user_id'"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - ProSports Arena</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f0f2f5; }
        .card-modern { border: none; border-radius: 18px; box-shadow: 0 6px 20px rgba(0,0,0,0.06); }
    </style>
</head>
<body>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold mb-0"><i class="bi bi-person-circle text-primary me-2"></i>Account Settings</h4>
                <a href="dashboard.php" class="btn btn-dark btn-sm rounded-pill px-3"><i class="bi bi-arrow-left me-1"></i> Dashboard</a>
            </div>
            <div class="card card-modern p-4">
                <div class="text-center mb-4">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold fs-2" style="width:72px;height:72px;">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                    <h5 class="fw-bold mt-2 mb-0"><?php echo htmlspecialchars($user['full_name']); ?></h5>
                    <span class="badge bg-secondary rounded-pill"><?php echo ucfirst($user['role']); ?></span>
                </div>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="full_name" class="form-control rounded-3" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email (Read-only)</label>
                        <input type="email" class="form-control rounded-3 bg-light" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">New Password <span class="text-muted fw-normal">(Leave blank to keep current)</span></label>
                        <input type="password" name="new_password" class="form-control rounded-3" placeholder="Enter new password">
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary w-100 rounded-pill py-2 fw-semibold">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script><?php if ($alert) echo $alert; ?></script>
</body>
</html>