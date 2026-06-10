<?php
require_once __DIR__ . '/includes/auth.php';
logoutUser();
header('Location: '.BASE.'/login.php');
exit;
