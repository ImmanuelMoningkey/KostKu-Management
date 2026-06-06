<?php
/* ============================================================
   FILE: project/logout.php
   Menghapus session dan redirect ke login
   ============================================================ */
session_start();
session_unset();
session_destroy();
header('Location: login.php');
exit;
