
<?php

require_once __DIR__ . '/csrf.php';

$dashboardLinks = [
    'admin' => APP_URL . '/admin/index.php',
    'doctor' => APP_URL . '/doctor/index.php',
    'patient' => APP_URL . '/patient/index.php'
];

$user = current_user();
$userRole = $user['role'] ?? '';

$dashboardUrl = $dashboardLinks[$userRole] ?? null;
?>

<header class="bg-white shadow-sm">
    <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="flex items-center justify-between h-20">

            <!-- Brand -->
            <a href="<?= e(APP_URL) ?>/index.php"
               class="text-2xl font-bold text-blue-800">
                Rapha Healthcare
            </a>

            <!-- Desktop Navigation -->
            <div class="hidden md:flex items-center gap-7">

                <a href="<?= e(APP_URL) ?>/index.php"
                   class="text-gray-700 hover:text-blue-700">
                    Home
                </a>

                <a href="<?= e(APP_URL) ?>/about.php"
                   class="text-gray-700 hover:text-blue-700">
                    About Us
                </a>

                <a href="<?= e(APP_URL) ?>/services.php"
                   class="text-gray-700 hover:text-blue-700">
                    Services
                </a>

                <a href="<?= e(APP_URL) ?>/doctors.php"
                   class="text-gray-700 hover:text-blue-700">
                    Our Doctors
                </a>

                <a href="<?= e(APP_URL) ?>/contact.php"
                   class="text-gray-700 hover:text-blue-700">
                    Contact Us
                </a>

            </div>

            <!-- Desktop Account Actions -->
            <div class="hidden md:flex items-center gap-3">

                <?php if (is_logged_in()): ?>

                    <?php if ($dashboardUrl !== null): ?>
                        <a href="<?= e($dashboardUrl) ?>"
                           class="bg-blue-700 text-white px-5 py-2 rounded-lg hover:bg-blue-800">
                            Dashboard
                        </a>
                    <?php endif; ?>

                    <form method="POST"
                          action="<?= e(APP_URL) ?>/auth/logout.php">
                        <?= csrf_field() ?>

                        <button type="submit"
                                class="text-gray-700 hover:text-red-600">
                            Logout
                        </button>
                    </form>

                <?php else: ?>

                    <a href="<?= e(APP_URL) ?>/auth/login.php"
                       class="text-blue-700 font-medium hover:text-blue-900">
                        Login
                    </a>

                    <a href="<?= e(APP_URL) ?>/auth/register.php"
                       class="bg-blue-700 text-white px-5 py-2 rounded-lg hover:bg-blue-800">
                        Register
                    </a>

                <?php endif; ?>

            </div>

            <!-- Mobile Navigation -->
            <details class="md:hidden relative">

                <summary class="cursor-pointer list-none text-gray-700 font-medium">
                    Menu ☰
                </summary>

                <div class="absolute right-0 top-10 w-64 bg-white shadow-lg rounded-lg p-5 z-50 flex flex-col gap-4">

                    <a href="<?= e(APP_URL) ?>/index.php">Home</a>
                    <a href="<?= e(APP_URL) ?>/about.php">About Us</a>
                    <a href="<?= e(APP_URL) ?>/services.php">Services</a>
                    <a href="<?= e(APP_URL) ?>/doctors.php">Our Doctors</a>
                    <a href="<?= e(APP_URL) ?>/contact.php">Contact Us</a>

                    <hr>

                    <?php if (is_logged_in()): ?>

                        <?php if ($dashboardUrl !== null): ?>
                            <a href="<?= e($dashboardUrl) ?>">
                                Dashboard
                            </a>
                        <?php endif; ?>

                        <form method="POST"
                              action="<?= e(APP_URL) ?>/auth/logout.php">
                            <?= csrf_field() ?>

                            <button type="submit"
                                    class="text-gray-700 hover:text-red-600">
                                Logout
                            </button>
                        </form>

                    <?php else: ?>

                        <a href="<?= e(APP_URL) ?>/auth/login.php">
                            Login
                        </a>

                        <a href="<?= e(APP_URL) ?>/auth/register.php">
                            Register
                        </a>

                    <?php endif; ?>

                </div>

            </details>

        </div>

    </nav>
</header>
