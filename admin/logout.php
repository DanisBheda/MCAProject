<?php
require_once dirname(__DIR__) . '/partials/admin-auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Invalid logout request.');
}

unset($_SESSION['admin_authenticated'], $_SESSION['admin_flash']);
unset($_SESSION['csrf_token']);
session_regenerate_id(true);
admin_redirect('login.php');
