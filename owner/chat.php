<?php
// owner/chat.php — Chat disabled, redirecting to owner dashboard
session_start();
require_once '../config/config.php';
header('Location: ' . BASE_URL . '/owner/dashboard.php');
exit;
