<?php
session_start();

$_SESSION['user_id'] = 'guest';
$_SESSION['user_name'] = 'Guest User';
$_SESSION['is_guest'] = true;


header("Location: dashboard.php");
exit();
?>