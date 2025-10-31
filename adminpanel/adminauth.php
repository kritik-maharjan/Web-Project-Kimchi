<?php
function isAuthenticated() {
    return isset($_SESSION['admin_email']);
}

function redirectIfNotAuthenticated($redirectTo = 'adminlogin.php') {
    if (!isAuthenticated()) {
        header("Location: $redirectTo");
        exit();
    }
}
?>
