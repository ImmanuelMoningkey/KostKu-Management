<?php
/* ============================================================
   FILE: project/includes/auth_admin.php
   Middleware autentikasi Admin — include di semua halaman admin/
   ============================================================ */
session_start();

if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . ($basePath ?? '../') . 'login.php?error=unauthorized');
    exit;
}
