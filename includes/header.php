<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? APP_NAME;
$pageDescription = $pageDescription ?? 'Quality healthcare services at Rapha Healthcare.';

$dashboardLayout = $dashboardLayout ?? false;
$bodyClass = $dashboardLayout
    ? 'admin-dashboard min-h-screen bg-slate-100 text-slate-800'
    : 'min-h-screen bg-gray-50 text-gray-800 flex flex-col';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="<?= e($pageDescription) ?>">

    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <link rel="stylesheet" href="<?= e(APP_URL) ?>/assets/css/custom.css">
</head>

<body class="<?= e($bodyClass) ?>">

<?php if (!$dashboardLayout): ?>
    <?php require __DIR__ . '/navbar.php'; ?>
<?php endif; ?>

<main class="flex-grow">
