<?php
include 'db.php';
$error = "";

if (isset($_POST['login'])) {
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $res = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email'");
    if (mysqli_num_rows($res) == 1) {
        $user = mysqli_fetch_assoc($res);
        if (password_verify($password, $user['password'])) {
            if ($user['is_verified'] == 1) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role']      = $user['role'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Please verify your email address first!";
            }
        } else {
            $error = "Invalid email or password!";
        }
    } else {
        $error = "No account found with this email!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - ProSports Arena</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(135deg, #0f172a, #1e3a8a); min-height: 100vh; display: flex; align-items: center; }
        .auth-card { border: none; border-radius: 20px; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.3); }
        .auth-banner { background: linear-gradient(135deg, #2563eb, #1d4ed8); color: white; padding: 40px; display: flex; flex-direction: column; justify-content: center; }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card auth-card">
                <div class="row g-0">
                    <div class="col-md-5 auth-banner text-center">
                        <i class="bi bi-trophy-fill text-warning display-3 mb-3"></i>
                        <h4 class="fw-bold">ProSports Arena</h4>
                        <p class="small opacity-75">Manage tournaments, track registrations, and get instant match passes.</p>
                        <a href="index.php" class="btn btn-outline-light btn-sm rounded-pill mt-3">Back to Home</a>
                    </div>
                    <div class="col-md-7 p-4 p-md-5 bg-white">
                        <h4 class="fw-bold mb-1">Welcome Back!</h4>
                        <p class="text-muted small mb-4">Sign in to access your dashboard</p>

                        <?php if ($error): ?>
                            <div class="alert alert-danger py-2 small rounded-3"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                                    <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-semibold">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                                </div>
                            </div>
                            <button type="submit" name="login" class="btn btn-primary w-100 rounded-pill py-2 fw-semibold">Login to Dashboard</button>
                        </form>
                        <p class="text-center small text-muted mt-4 mb-0">Don't have an account? <a href="register.php" class="fw-semibold text-decoration-none">Register here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>