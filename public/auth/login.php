<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/session.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/validation.php';

if (is_logged_in()) {
    redirect_to_dashboard();
}

$errors = [];
$email = '';
$flashMessage = get_flash_message();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!is_required($email) || !is_valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (!is_required($password)) {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        try {
            $statement = db()->prepare(
                'SELECT
                    users.id,
                    users.full_name,
                    users.email,
                    users.password,
                    users.is_active,
                    roles.name AS role
                 FROM users
                 INNER JOIN roles ON users.role_id = roles.id
                 WHERE users.email = :email
                 LIMIT 1'
            );

            $statement->execute(['email' => $email]);
            $user = $statement->fetch();

            if (!$user || !password_verify($password, $user['password'])) {
                $errors[] = 'Incorrect email or password.';
            } elseif ((int) $user['is_active'] !== 1) {
                $errors[] = 'Your account is currently inactive. Please contact the administrator.';
            } elseif (!in_array($user['role'], ['admin', 'doctor', 'patient'], true)) {
                $errors[] = 'Your account has an invalid role. Please contact the administrator.';
            } else {
                session_regenerate_id(true);

                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];

                redirect_to_dashboard();
            }
        } catch (Throwable $exception) {
            error_log('Login failed: ' . $exception->getMessage());

            if (empty($errors)) {
                $errors[] = 'Unable to log in at the moment. Please try again.';
            }
        }
    }
}

$pageTitle = 'Login';
$pageDescription = 'Log in to your Rapha Healthcare account.';
require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="px-4 py-16">
    <div class="mx-auto max-w-md rounded-2xl bg-white p-8 shadow-lg sm:p-10">
        <div class="mb-8 text-center">
            <h1 class="text-3xl font-bold text-blue-900">Welcome Back</h1>
            <p class="mt-2 text-gray-600">Log in to your Rapha Healthcare account.</p>
        </div>

        <?php if ($flashMessage): ?>
            <div class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700">
                <?= e($flashMessage['message']) ?>
            </div>
        <?php endif; ?>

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
                <label for="password" class="mb-2 block text-sm font-medium text-gray-700">
                    Password
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                    placeholder="Enter your password"
                >
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white transition hover:bg-blue-800"
            >
                Login
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-600">
            Don't have an account?
            <a href="<?= e(APP_URL) ?>/auth/register.php" class="font-semibold text-blue-700 hover:underline">
                Register as a patient
            </a>
        </p>
    </div>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
