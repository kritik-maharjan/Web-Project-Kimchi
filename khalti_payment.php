<?php
session_name('admin_session');
session_start();
include 'adminauth.php';

// Just update the last check time to "now"
$_SESSION['last_notification_check'] = date('Y-m-d H:i:s');

header('Content-Type: application/json');
echo json_encode(['success' => true]);
?>