<?php
require_once __DIR__ . '/partials/admin-auth.php';

admin_redirect(admin_is_authenticated() ? 'admin/dashboard.php' : 'admin/login.php');
