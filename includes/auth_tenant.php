<?php
/* ============================================================
   FILE: project/includes/auth_tenant.php
   Middleware autentikasi Penghuni — include di semua halaman tenant/
   Juga mengecek account_status & memperbarui rent_status
   ============================================================ */
session_start();

if (!isset($_SESSION['tenant_id']) || $_SESSION['role'] !== 'tenant') {
    header('Location: ' . ($basePath ?? '../') . 'login.php?error=unauthorized');
    exit;
}

// Cek account_status di database (bisa nonaktif setelah session dibuat)
require_once ($basePath ?? '../') . 'config/database.php';

$tid  = (int)$_SESSION['tenant_id'];
$stmt = $conn->prepare("SELECT account_status, due_date FROM tenants WHERE id = ?");
$stmt->bind_param('i', $tid);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row || $row['account_status'] !== 'aktif') {
    session_destroy();
    header('Location: ' . ($basePath ?? '../') . 'login.php?error=nonaktif');
    exit;
}

// Hitung & update rent_status otomatis
$due  = new DateTime($row['due_date']);
$now  = new DateTime('today');
$diff = (int)$now->diff($due)->days * ($now <= $due ? 1 : -1);

if ($diff < 0) {
    $newStatus = 'menunggak';
} elseif ($diff <= 3) {
    $newStatus = 'h3';
} else {
    $newStatus = 'aktif';
}

$upd = $conn->prepare("UPDATE tenants SET rent_status = ? WHERE id = ?");
$upd->bind_param('si', $newStatus, $tid);
$upd->execute();
$upd->close();

$_SESSION['tenant_rent_status'] = $newStatus;
