<?php
include 'db.php';
include 'mail_config.php';

$msg = "";
if (isset($_POST['register'])) {
    $name = $_POST['full_name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    $code = bin2hex(random_bytes(16));

    // আগে থেকে এই ইমেইল আছে কি না চেক করা হচ্ছে
    $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
    if (mysqli_num_rows($check) > 0) {
        $msg = "<div class='alert alert-danger'>This email is already registered! Please <a href='login.php'>Login here</a>.</div>";
    } else {
        $sql = "INSERT INTO users (full_name, email, password, role, verification_code) VALUES ('$name', '$email', '$password', '$role', '$code')";
        if (mysqli_query($conn, $sql)) {
            if (sendVerificationEmail($email, $name, $code)) {
                $msg = "<div class='alert alert-success'>Registration successful! Please check your email to verify your account.</div>";
            } else {
                $msg = "<div class='alert alert-warning'>Registered, but failed to send email. Check SMTP settings in mail_config.php.</div>";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register - Sports Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5" style="max-width: 500px;">
    <div class="card p-4 shadow">
        <h3 class="text-center mb-3">Sports Registration</h3>
        <?php echo $msg; ?>
        <form method="POST">
            <div class="mb-3">
                <label>Full Name</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Role</label>
                <select name="role" class="form-control">
                    <option value="player">Player</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <button type="submit" name="register" class="btn btn-primary w-100">Register</button>
        </form>
        <p class="mt-3 text-center">Already have an account? <a href="login.php">Login here</a></p>
    </div>
</div>
</body>
</html>