<?php
require_once 'db.php';
if (isset($_SESSION['user_id'])) {
    log_activity($conn, $_SESSION['user_id'], "تسجيل خروج من النظام");
}
session_destroy();
header("Location: login.php");
exit();
?>