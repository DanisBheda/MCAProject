<?php
require_once __DIR__ . '/partials/auth.php';
http_response_code(403);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account unavailable | Aurelia Exports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css?v=10">
</head>
<body class="account-disabled-body">
    <main class="container py-5">
        <section class="account-disabled-card mx-auto text-center" style="max-width: 640px">
            <p class="text-uppercase text-secondary">Aurelia Exports</p>
            <h1 class="h2">Your account is unavailable</h1>
            <p class="lead">This account is disabled and cannot access the website while disabled. Please contact Aurelia Exports if you believe this is a mistake.</p>
            <form method="post" action="logout.php">
                <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                <button class="btn btn-outline-secondary" type="submit">Log out</button>
            </form>
        </section>
    </main>
</body>
</html>
