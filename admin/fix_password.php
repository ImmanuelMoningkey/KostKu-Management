<?php
require_once '../config/database.php';

$hashed = '$2y$10$YIjlrBQoMfDXULY7nILHKOF6s1E.xPx3gBs8eDKvr3C6LDK8mPeqy';

$stmt = $conn->prepare("UPDATE admins SET password = ? WHERE username = ?");
$stmt->bind_param('ss', $hashed, $username);
$username = 'admin';

if ($stmt->execute()) {
    echo '<h2 style="color:green;">✓ Password Updated!</h2>';
    echo '<p>Username: admin</p>';
    echo '<p>Password: password</p>';
    echo '<p><a href="../login.php">Go to Login</a></p>';
} else {
    echo '<h2 style="color:red;">✗ Error: ' . $conn->error . '</h2>';
}
$stmt->close();
?>
