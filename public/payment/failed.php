<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

require_role('patient');

$page_title = 'Payment Not Completed';

require_once dirname(__DIR__) . '/patient/header.php';
?>

<div class="mx-auto max-w-3xl">
    <div class="rounded-xl border border-gray-200 bg-white p-8 text-center shadow-sm">

        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-red-100 text-3xl text-red-600">
            !
        </div>

        <h1 class="mt-5 text-2xl font-bold text-gray-900">
            Payment not completed
        </h1>

        <p class="mx-auto mt-3 max-w-xl text-gray-600">
            Your payment was not completed or could not be confirmed.
            You can check your payment history before attempting another payment.
        </p>

        <div class="mt-7 flex flex-wrap justify-center gap-3">
            <a href="<?= e(APP_URL) ?>/patient/appointments.php"
               class="rounded-lg bg-blue-600 px-5 py-3 font-medium text-white hover:bg-blue-700">
                Back to Appointments
            </a>

            <a href="<?= e(APP_URL) ?>/payment/history.php"
               class="rounded-lg border border-gray-300 px-5 py-3 font-medium text-gray-700 hover:bg-gray-50">
                Payment History
            </a>
        </div>

    </div>
</div>

<?php require_once dirname(__DIR__) . '/patient/footer.php'; ?>