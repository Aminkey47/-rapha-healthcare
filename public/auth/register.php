<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/session.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/includes/validation.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

if (is_logged_in()) {
    redirect_to_dashboard();
}

$errors = [];
$fullName = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();

    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!is_required($fullName) || mb_strlen($fullName) > 150) {
        $errors[] = 'Please enter your full name (maximum 150 characters).';
    }

    if (!is_required($email) || !is_valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($phone !== '' && !is_valid_phone($phone)) {
        $errors[] = 'Please enter a valid Kenyan phone number, for example 0712345678.';
    }

    if (!is_valid_password($password)) {
        $errors[] = 'Your password must contain at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Your passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $pdo = db();

            $emailCheck = $pdo->prepare(
                'SELECT id FROM users WHERE email = :email LIMIT 1'
            );
            $emailCheck->execute(['email' => $email]);

            if ($emailCheck->fetch()) {
                $errors[] = 'An account with this email address already exists.';
            } else {
                $roleQuery = $pdo->prepare(
                    "SELECT id FROM roles WHERE name = 'patient' LIMIT 1"
                );
                $roleQuery->execute();
                $patientRole = $roleQuery->fetch();

                if (!$patientRole) {
                    throw new RuntimeException('The patient role has not been configured.');
                }

                $pdo->beginTransaction();

                $userInsert = $pdo->prepare(
                    'INSERT INTO users (role_id, full_name, email, phone, password)
                     VALUES (:role_id, :full_name, :email, :phone, :password)'
                );

                $userInsert->execute([
                    'role_id' => $patientRole['id'],
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone !== '' ? $phone : null,
                    'password' => password_hash($password, PASSWORD_DEFAULT)
                ]);

                $userId = (int) $pdo->lastInsertId();

                $profileInsert = $pdo->prepare(
                    'INSERT INTO patient_profiles (user_id) VALUES (:user_id)'
                );
                $profileInsert->execute(['user_id' => $userId]);

                $pdo->commit();

                set_flash_message(
                    'success',
                    'Your account has been created successfully. You can now log in.'
                );

                redirect(APP_URL . '/auth/login.php');
            }
        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Patient registration failed: ' . $exception->getMessage());

            if (empty($errors)) {
                $errors[] = 'Registration could not be completed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Patient Registration';
$pageDescription = 'Create your Rapha Healthcare patient account.';
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="px-4 py-16">
    <div class="mx-auto max-w-xl rounded-2xl bg-white p-8 shadow-lg sm:p-10">
        <div class="mb-8 text-center">
            <h1 class="text-3xl font-bold text-blue-900">Create Your Account</h1>
            <p class="mt-2 text-gray-600">Register as a patient at Rapha Healthcare.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <ul class="list-inside list-disc space-y-1">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-5">
            <?= csrf_field() ?>

            <div>
                <label for="full_name" class="mb-2 block text-sm font-medium text-gray-700">
                    Full Name
                </label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?= e($fullName) ?>"
                    maxlength="150"
                    autocomplete="name"
                    required
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                    placeholder="Enter your full name"
                >
            </div>

            <div>
                <label for="email" class="mb-2 block text-sm font-medium text-gray-700">
                    Email Address
                </label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e($email) ?>"
                    maxlength="150"
                    autocomplete="email"
                    required
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                    placeholder="you@example.com"
                >
            </div>

            <div>
                <label for="phone" class="mb-2 block text-sm font-medium text-gray-700">
                    Phone Number
                </label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    value="<?= e($phone) ?>"
                    autocomplete="tel"
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                    placeholder="0712345678"
                >
            </div>

            <div>
                <label for="password" class="mb-2 block text-sm font-medium text-gray-700">
                    Password
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                    placeholder="At least 8 characters"
                >
            </div>

            <div>
                <label for="confirm_password" class="mb-2 block text-sm font-medium text-gray-700">
                    Confirm Password
                </label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                    placeholder="Enter your password again"
                >
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white transition hover:bg-blue-800"
            >
                Create Account
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-600">
            Already have an account?
            <a href="<?= e(APP_URL) ?>/auth/login.php" class="font-semibold text-blue-700 hover:underline">
                Login here
            </a>
        </p>
    </div>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
