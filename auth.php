<?php
function isAuthenticated() {
    return isset($_SESSION['user_id']);
}

function redirectIfNotAuthenticated($redirectTo = 'sign.php') {
    if (!isAuthenticated()) {
        header("Location: $redirectTo");
        exit();
    }
}
?>