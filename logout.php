<?php
require_once __DIR__ . '/includes/bootstrap.php';
logoutUser();
header('Location: ' . APP_URL . '/login.php');
exit;
