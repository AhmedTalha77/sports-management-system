<?php
include 'db.php';

if (isset($_GET['code'])) {
    $code = $_GET['code'];
    $query = mysqli_query($conn, "SELECT * FROM users WHERE verification_code='$code'");
    if (mysqli_num_rows($query) > 0) {
        mysqli_query($conn, "UPDATE users SET is_verified=1, verification_code='' WHERE verification_code='$code'");
        echo "<div style='text-align:center; margin-top:50px;'><h2>Email Verified Successfully!</h2><a href='login.php'>Click here to Login</a></div>";
    } else {
        echo "<div style='text-align:center; margin-top:50px;'><h2>Invalid or Expired Verification Link!</h2></div>";
    }
}
?>