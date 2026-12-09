<?php
require_once dirname(__DIR__) . '/partials/admin-auth.php';
admin_require_login();

$pdo = null;
$errors = [];
$editingUser = null;
$userValues = [
    'name' => '',
    'job_title' => '',
    'company' => '',
    'business_type' => '',
    'email' => '',
    'phone' => '',
    'country' => '',
    'website' => '',
    'requirements' => '',
];
$userId = isset($_GET['edit']) && is_string($_GET['edit']) && ctype_digit($_GET['edit'])
    ? (int) $_GET['edit']
    : 0;

try {
    $pdo = database_connection();
    ensure_user_status_column($pdo);

    if ($userId > 0) {
        $findUser = $pdo->prepare(
            'SELECT id, name, job_title, company, business_type, email, phone, country, website, requirements
             FROM users WHERE id = :id'
        );
        $findUser->execute(['id' => $userId]);
        $editingUser = $findUser->fetch();
        if ($editingUser !== false) {
            foreach ($userValues as $field => $value) {
                $userValues[$field] = (string) ($editingUser[$field] ?? '');
            }
        } else {
            $errors[] = 'That registered user could not be found.';
            $userId = 0;
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Your form session expired. Please reload and try again.';
        } else {
            $action = form_value('action');
            $postedId = form_value('id');
            if ($action === 'toggle_status' && ctype_digit($postedId) && (int) $postedId > 0) {
                $requestedStatus = form_value('is_active');
                if ($requestedStatus !== '0' && $requestedStatus !== '1') {
                    $errors[] = 'Choose a valid account status.';
                } else {
                    $findStatus = $pdo->prepare('SELECT id FROM users WHERE id = :id');
                    $findStatus->execute(['id' => (int) $postedId]);
                    if ($findStatus->fetchColumn() === false) {
                        admin_set_flash('danger', 'That user no longer exists.');
                    } else {
                        $updateStatus = $pdo->prepare(
                            'UPDATE users SET is_active = :is_active WHERE id = :id'
                        );
                        $updateStatus->execute([
                            'is_active' => (int) $requestedStatus,
                            'id' => (int) $postedId,
                        ]);
                        admin_set_flash('success', $requestedStatus === '1'
                            ? 'The user account was enabled.'
                            : 'The user account was disabled.');
                    }
                    admin_redirect('users.php');
                }
            }

            if ($action === 'delete' && ctype_digit($postedId) && (int) $postedId > 0) {
                $deleteUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $deleteUser->execute(['id' => (int) $postedId]);
                admin_set_flash('success', $deleteUser->rowCount() > 0
                    ? 'The user was deleted.'
                    : 'That user no longer exists.');
                admin_redirect('users.php');
            }

            if ($action === 'save') {
                foreach (array_keys($userValues) as $field) {
                    $userValues[$field] = form_value($field);
                }
                $userId = ctype_digit($postedId) ? (int) $postedId : 0;
                $editingUser = $userId > 0 ? ['id' => $userId] : null;

                $limits = [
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
                foreach (['name', 'job_title', 'company', 'business_type', 'email', 'phone', 'country'] as $requiredField) {
                    if ($userValues[$requiredField] === '') {
                        $errors[] = ucfirst(str_replace('_', ' ', $requiredField)) . ' is required.';
                    }
                }
                foreach ($limits as $field => $limit) {
                    if (mb_strlen($userValues[$field], 'UTF-8') > $limit) {
                        $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' must be no longer than ' . $limit . ' characters.';
                    }
                }
                if ($userValues['email'] !== '' && !filter_var($userValues['email'], FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Enter a valid email address.';
                }
                if ($userValues['website'] !== '') {
                    $scheme = parse_url($userValues['website'], PHP_URL_SCHEME);
                    if (!filter_var($userValues['website'], FILTER_VALIDATE_URL)
                        || !in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
                        $errors[] = 'Enter a website address beginning with http:// or https://.';
                    }
                }

                if ($errors === []) {
                    try {
                        if ($userId > 0) {
                            $updateUser = $pdo->prepare(
                                'UPDATE users SET name = :name, job_title = :job_title, company = :company,
                                    business_type = :business_type, email = :email, phone = :phone, country = :country,
                                    website = :website, requirements = :requirements WHERE id = :id'
                            );
                            $updateUser->execute([
                                'name' => $userValues['name'],
                                'job_title' => $userValues['job_title'],
                                'company' => $userValues['company'],
                                'business_type' => $userValues['business_type'],
                                'email' => strtolower($userValues['email']),
                                'phone' => $userValues['phone'],
                                'country' => $userValues['country'],
                                'website' => $userValues['website'] !== '' ? $userValues['website'] : null,
                                'requirements' => $userValues['requirements'] !== '' ? $userValues['requirements'] : null,
                                'id' => $userId,
                            ]);
                            admin_set_flash('success', 'User details were updated.');
                        } else {
                            $errors[] = 'Choose an existing registered user to update.';
                        }
                        if ($errors === []) {
                            admin_redirect('users.php');
                        }
                    } catch (PDOException $exception) {
                        if ($exception->getCode() === '23000') {
                            $errors[] = 'That email address is already registered.';
                        } else {
                            throw $exception;
                        }
                    }
                }
            }
        }
    }

    $users = $pdo->query(
        'SELECT id, name, job_title, company, business_type, email, phone, country, created_at, is_active
         FROM users ORDER BY created_at DESC, id DESC'
    )->fetchAll();
} catch (PDOException $exception) {
    error_log('Aurelia admin users database error: ' . $exception->getMessage());
    $users = [];
    $errors[] = 'Registered users could not be loaded. Check the database connection.';
}

$adminPageTitle = 'Registered users';
$adminActivePage = 'users';
require dirname(__DIR__) . '/partials/admin-header.php';
?>
<?php if ($errors !== [] && $editingUser === null): ?>
    <div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= escape_html($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php if ($editingUser !== null): ?>
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <p class="admin-overline mb-1">UPDATE PROFILE</p>
                    <h2 class="modal-title fs-5" id="editUserModalTitle">Edit registered user</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= escape_html($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>
                <p>Passwords are never displayed or changed from this form.</p>
    <form method="post" action="users.php<?= $editingUser !== null ? '?edit=' . (int) $editingUser['id'] : '' ?>" class="row g-3">
        <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) $editingUser['id'] ?>">
        <?php
        $userFields = [
            'name' => ['Full name', 'text'],
            'job_title' => ['Job title', 'text'],
            'company' => ['Company', 'text'],
            'business_type' => ['Business type', 'text'],
            'email' => ['Email', 'email'],
            'phone' => ['Phone', 'tel'],
            'country' => ['Country / region', 'text'],
            'website' => ['Website (optional)', 'url'],
        ];
        foreach ($userFields as $field => [$label, $type]):
        ?>
            <div class="col-md-6">
                <label class="form-label" for="user-<?= escape_html($field) ?>"><?= escape_html($label) ?></label>
                <input class="form-control" id="user-<?= escape_html($field) ?>" type="<?= escape_html($type) ?>" name="<?= escape_html($field) ?>" maxlength="<?= $field === 'email' ? 254 : ($field === 'company' ? 160 : 255) ?>" value="<?= escape_html($userValues[$field]) ?>"<?= in_array($field, ['name', 'job_title', 'company', 'business_type', 'email', 'phone', 'country'], true) ? ' required' : '' ?>>
            </div>
        <?php endforeach; ?>
        <div class="col-12">
            <label class="form-label" for="user-requirements">Sourcing requirements (optional)</label>
            <textarea class="form-control" id="user-requirements" name="requirements" rows="3" maxlength="5000"><?= escape_html($userValues['requirements']) ?></textarea>
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-admin" type="submit">Save changes</button>
            <a class="btn btn-outline-secondary" href="users.php">Cancel</a>
        </div>
    </form>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('editUserModal')).show();
});
</script>
<?php endif; ?>

<section class="admin-table-card">
    <div class="table-heading"><div><p class="admin-overline">BUYER ACCOUNTS</p><h2>All registered users</h2></div><span class="count-pill"><?= count($users) ?> total</span></div>
    <div class="table-responsive">
        <table class="table align-middle admin-table">
            <thead><tr><th>ID</th><th>Name / company</th><th>Email</th><th>Phone</th><th>Registered</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= (int) $user['id'] ?></td>
                    <td><strong><?= escape_html($user['name']) ?></strong><small><?= escape_html($user['company']) ?></small></td>
                    <td><?= escape_html($user['email']) ?></td>
                    <td><?= escape_html($user['phone']) ?></td>
                    <td><?= escape_html(date('M j, Y', strtotime($user['created_at']))) ?></td>
                    <td>
                        <span class="badge text-bg-<?= (int) $user['is_active'] === 1 ? 'success' : 'secondary' ?>">
                            <?= (int) $user['is_active'] === 1 ? 'Enabled' : 'Disabled' ?>
                        </span>
                    </td>
                    <td><div class="table-actions">
                        <form method="post" action="users.php">
                            <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                            <input type="hidden" name="action" value="toggle_status">
                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                            <input type="hidden" name="is_active" value="<?= (int) $user['is_active'] === 1 ? '0' : '1' ?>">
                            <button class="btn btn-sm <?= (int) $user['is_active'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?>" type="submit">
                                <?= (int) $user['is_active'] === 1 ? 'Disable' : 'Enable' ?>
                            </button>
                        </form>
                        <a class="btn btn-sm btn-outline-secondary" href="users.php?edit=<?= (int) $user['id'] ?>">Edit</a>
                        <form method="post" action="users.php" onsubmit="return confirm('Delete this registered user? This also removes their saved product interests.');">
                            <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($users === []): ?><tr><td colspan="7" class="empty-table">No registered users found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require dirname(__DIR__) . '/partials/admin-footer.php'; ?>
