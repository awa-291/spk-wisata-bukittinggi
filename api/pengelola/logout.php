<?php
require_once __DIR__ . '/../config.php';
clear_admin_auth();
header('Location: login.php');
exit;