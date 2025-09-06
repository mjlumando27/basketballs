<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Auth.php';

Auth::logout();
header('Location: ' . BASE_URL . '/public/index.php');
exit;