<?php
require_once '../config.php';

// Kullanıcı oturumunu sonlandır
unset($_SESSION['user_id']);
unset($_SESSION['user_username']);
unset($_SESSION['user_fullname']);

// Login sayfasına yönlendir
redirect('login.php');
?>

