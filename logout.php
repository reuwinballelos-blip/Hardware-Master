<?php
session_start();

// Burahin lahat ng session variables
$_SESSION = array();

// I-destroy ang session sa server
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// I-redirect pabalik sa login page
header("Location: loginn.php");
exit;
?>