<?php
require_once __DIR__ . '/partials/auth.php';
require_once __DIR__ . '/partials/database.php';

if (authenticated_user() !== null) {
    header('Location: index.php');
    exit;
}

$activePage = 'register';
$pageTitle = 'Register / Log in | Aurelia Exports';
$errors = [];
$values = [];
$selectedInterests = [];
$businessTypes = ['Importer', 'Distributor', 'Wholesaler', 'Manufacturer', 'Retailer', 'Other'];
$availableInterests = ['Rice', 'Cotton', 'Organic Fertilizers'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please reload the page and try again.';
    } else {
        $fieldNames = [
            'name',
            'job_title',
            'company',
            'business_type',
            'email',
            'phone',
            'country',
            'website',
            'requirements',
        ];
        foreach ($fieldNames as $fieldName) {
            $values[$fieldName] = form_value($fieldName);
        }
        foreach ([
            'name' => 'Full name',
            'job_title' => 'Job title',
            'company' => 'Company name',
            'business_type' => 'Business type',
            'email' => 'Business email',
            'phone' => 'Business phone',
            'country' => 'Country / region',
        ] as $field => $label) {
            if ($values[$field] === '') {
                $errors[] = $label . ' is required.';
            }
        }

        $lengthLimits = [
            'name' => 120,
            'job_title' => 120,
            'company' => 160,
            'business_type' => 40,
            'email' => 254,
            'phone' => 30,
            'country' => 100,
            'website' => 255,
            'requirements' => 5000,
        ];
        foreach ($lengthLimits as $field => $maxLength) {
            if (mb_strlen($values[$field], 'UTF-8') > $maxLength) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' must be no longer than ' . $maxLength . ' characters.';
            }
        }

        if (
            $values['business_type'] !== ''
            && !in_array($values['business_type'], $businessTypes, true)
        ) {
            $errors[] = 'Choose a valid business type.';
        }
        if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid business email address.';
        }
        if ($values['phone'] !== '' && !preg_match('/^\+?[0-9\s().-]{7,29}$/', $values['phone'])) {
            $errors[] = 'Enter a valid phone number, including country code if available.';
        }
        if ($values['website'] !== '') {
            $websiteScheme = parse_url($values['website'], PHP_URL_SCHEME);
            if (
                !filter_var($values['website'], FILTER_VALIDATE_URL)
                || !in_array(strtolower((string) $websiteScheme), ['http', 'https'], true)
            ) {
                $errors[] = 'Enter a valid website address beginning with http:// or https://.';
            }
        }

        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $passwordConfirmation = isset($_POST['password_confirmation']) && is_string($_POST['password_confirmation'])
            ? $_POST['password_confirmation']
            : '';
        if (strlen($password) < 4 || strlen($password) > 72) {
            $errors[] = 'Password must be at least 4 characters and no more than 72 bytes.';
        }
        if ($password !== $passwordConfirmation) {
            $errors[] = 'Password confirmation does not match.';
        }
        if (isset($_POST['interest'])) {
            if (!is_array($_POST['interest'])) {
                $errors[] = 'Choose product interests using the available options.';
            } else {
                foreach ($_POST['interest'] as $interest) {
                    if (!is_string($interest) || !in_array($interest, $availableInterests, true)) {
                        $errors[] = 'One or more selected product interests are invalid.';
                        break;
                    }

                    if (!in_array($interest, $selectedInterests, true)) {
                        $selectedInterests[] = $interest;
                    }
                }
            }
        }

        if ($errors === []) {
            try {
                $pdo = database_connection();
                $pdo->beginTransaction();
                $insertUser = $pdo->prepare(
                    'INSERT INTO users
                        (name, job_title, company, business_type, email, phone, country, website, requirements, password)
                     VALUES
                        (:name, :job_title, :company, :business_type, :email, :phone, :country, :website, :requirements, :password)'
                );
                $insertUser->execute([
                    'name' => $values['name'],
                    'job_title' => $values['job_title'],
                    'company' => $values['company'],
                    'business_type' => $values['business_type'],
                    'email' => strtolower($values['email']),
                    'phone' => $values['phone'],
                    'country' => $values['country'],
                    'website' => $values['website'] !== '' ? $values['website'] : null,
                    'requirements' => $values['requirements'] !== '' ? $values['requirements'] : null,
                    'password' => $password,
                ]);
                $userId = (int) $pdo->lastInsertId();
                if ($selectedInterests !== []) {
                    $insertInterest = $pdo->prepare(
                        'INSERT INTO user_interests (user_id, product) VALUES (:user_id, :product)'
                    );
                    foreach ($selectedInterests as $interest) {
                        $insertInterest->execute(['user_id' => $userId, 'product' => $interest]);
                    }
                }
                $pdo->commit();

                $_SESSION['flash_success'] = 'Your buyer profile has been created. Please log in.';
                header('Location: index.php?login=1');
                exit;
            } catch (PDOException $exception) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($exception->getCode() === '23000' && (int) ($exception->errorInfo[1] ?? 0) === 1062) {
                    $errors[] = 'An account with this email address already exists. Please log in instead.';
                } else {
                    error_log('Aurelia registration database error: ' . $exception->getMessage());
                    $errors[] = 'Registration is temporarily unavailable. Please try again later.';
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Create a buyer profile with Aurelia Exports.">
    <title><?= escape_html($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css?v=10">
</head>
<body>
    <div class="page-shell">
        <?php require __DIR__ . '/partials/site-header.php'; ?>
        <main class="container py-4 py-lg-5">
            <div class="row g-4 align-items-start">
                <section class="col-lg-4">
                    <div class="card h-100 border-0 bg-success text-white shadow-sm">
                        <div class="card-body p-4 p-lg-5">
                            <p class="small text-uppercase fw-semibold mb-2">Aurelia Exports · Buyer profile</p>
                            <h1 class="h2 fw-bold mb-3">Start with the details that move trade forward.</h1>
                            <p class="mb-4">Tell us about your business and sourcing plans. A clear profile makes it easier to discuss the right products, specifications, and markets.</p>
                            <div class="border-top border-light pt-3 mb-3">
                                <p class="fw-semibold mb-1">1. Share your business details</p>
                                <p class="small mb-0">Tell us who you are and how to reach you.</p>
                            </div>
                            <div class="border-top border-light pt-3">
                                <p class="fw-semibold mb-1">2. Tell us what you need</p>
                                <p class="small mb-0">Choose products and describe your sourcing plans.</p>
                            </div>
                        </div>
                    </div>
                </section>
                <section class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4 p-lg-5">
                            <p class="small text-uppercase text-success fw-semibold mb-2">Buyer registration</p>
                            <h2 class="h3 fw-bold mb-2">Create your buyer profile</h2>
                            <p class="text-secondary mb-4">Fill in the details below to get started. Fields marked required must be completed.</p>
                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger" role="alert">
                        <p class="fw-semibold mb-1">Please review the following:</p>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= escape_html($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <form method="post" action="register.php">
                    <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="name">Full name <span class="text-danger">*</span></label>
                            <input class="form-control" type="text" id="name" name="name" autocomplete="name" maxlength="120" placeholder="Your full name" value="<?= escape_html($values['name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="job_title">Job title <span class="text-danger">*</span></label>
                            <input class="form-control" type="text" id="job_title" name="job_title" autocomplete="organization-title" maxlength="120" placeholder="e.g. Procurement Manager" value="<?= escape_html($values['job_title'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="company">Company name <span class="text-danger">*</span></label>
                            <input class="form-control" type="text" id="company" name="company" autocomplete="organization" maxlength="160" placeholder="Registered company name" value="<?= escape_html($values['company'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="business_type">Business type <span class="text-danger">*</span></label>
                            <select class="form-select" id="business_type" name="business_type" required>
                                <option value="">Choose business type</option>
                                <?php foreach ($businessTypes as $businessType): ?>
                                    <option value="<?= escape_html($businessType) ?>"<?= ($values['business_type'] ?? '') === $businessType ? ' selected' : '' ?>><?= escape_html($businessType) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">Business email <span class="text-danger">*</span></label>
                            <input class="form-control" type="email" id="email" name="email" autocomplete="email" maxlength="254" placeholder="name@company.com" value="<?= escape_html($values['email'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">Business phone <span class="text-danger">*</span></label>
                            <input class="form-control" type="tel" id="phone" name="phone" autocomplete="tel" maxlength="30" pattern="\+?[0-9\s().-]{7,29}" placeholder="Country code and number" value="<?= escape_html($values['phone'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="country">Country / region <span class="text-danger">*</span></label>
                            <input class="form-control" type="text" id="country" name="country" autocomplete="country-name" maxlength="100" placeholder="Where your business operates" value="<?= escape_html($values['country'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="website">Company website <span class="text-secondary fw-normal">(optional)</span></label>
                            <input class="form-control" type="url" id="website" name="website" autocomplete="url" maxlength="255" placeholder="https://company.com" value="<?= escape_html($values['website'] ?? '') ?>">
                        </div>
                        <fieldset class="col-12">
                            <legend class="fs-6 fw-semibold mb-2">Products of interest <span class="text-secondary fw-normal">(optional)</span></legend>
                            <div class="d-flex flex-wrap gap-3">
                                <?php foreach ($availableInterests as $index => $interest): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="interest-<?= $index ?>" name="interest[]" value="<?= escape_html($interest) ?>"<?= in_array($interest, $selectedInterests, true) ? ' checked' : '' ?>>
                                        <label class="form-check-label" for="interest-<?= $index ?>"><?= escape_html($interest) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                        <div class="col-12">
                            <label class="form-label" for="requirements">Sourcing requirements <span class="text-secondary fw-normal">(optional)</span></label>
                            <textarea class="form-control" id="requirements" name="requirements" rows="4" maxlength="5000" placeholder="Products, specifications, approximate volume, destination market, or timing"><?= escape_html($values['requirements'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password">Password <span class="text-danger">*</span></label>
                            <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" minlength="4" maxlength="72" placeholder="At least 4 characters" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password_confirmation">Confirm password <span class="text-danger">*</span></label>
                            <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="4" maxlength="72" placeholder="Re-enter your password" required>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-success btn-lg w-100" type="submit">Create buyer profile</button>
                        </div>
                    </div>
                </form>
                            <div class="border-top mt-4 pt-3 text-center">
                                <p class="mb-1">Already registered?</p>
                                <button class="btn btn-link link-success fw-semibold p-0" type="button" data-bs-toggle="modal" data-bs-target="#loginModal">Log in here</button>
                            </div>
                            <p class="small text-secondary text-center mt-3 mb-0">This local educational demo stores passwords as entered. Do not reuse a real password.</p>
                        </div>
                    </div>
                </section>
            </div>
        </main>
        <?php require __DIR__ . '/partials/site-footer.php'; ?>
    </div>
</body>
</html>
