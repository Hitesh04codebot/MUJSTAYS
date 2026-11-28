<?php
// user/chat.php — Chat disabled, redirecting to student dashboard
session_start();
require_once '../config/config.php';
header('Location: ' . BASE_URL . '/user/dashboard.php');
exit;
