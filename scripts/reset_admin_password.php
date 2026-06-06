<?php
/*
 * CLI script untuk mereset password admin.
 * Penggunaan (dari root project):
 *   php scripts/reset_admin_password.php passwordbaru
 * Catatan: script ini hanya dijalankan melalui CLI untuk menghindari paparan ke web.
 */

if (php_sapi_name() !== 'cli') {
    echo "Script ini harus dijalankan hanya melalui command line.\n";
    exit(1);
}

require_once __DIR__ . '/../config/database.php';

$new = $argv[1] ?? null;
if (!$new) {
    echo "Usage: php scripts/reset_admin_password.php NEWPASSWORD\n";
    exit(1);
}

$hash = password_hash($new, PASSWORD_BCRYPT);

$stmt = $conn->prepare("UPDATE admins SET password = ? WHERE username = 'admin'");
if (!$stmt) {
    echo "Prepare failed: " . $conn->error . "\n";
    exit(1);
}
$stmt->bind_param('s', $hash);
if ($stmt->execute()) {
    echo "Admin password updated successfully for username 'admin'.\n";
} else {
    echo "Update failed: " . $stmt->error . "\n";
}
$stmt->close();
$conn->close();
