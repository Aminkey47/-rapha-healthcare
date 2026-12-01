<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/payment-functions.php';

require_role('patient');

$page_title = 'Payment Status';

$reference = trim($_GET['reference'] ?? '');
$payment = null;

if ($reference !== '') {
    $payment = payment_find_by_reference($reference);

    if (
        !$payment ||
        (int) $payment['patient_id'] !== current_user_id()
    ) {
        $payment = null;
    }
}

require_once dirname(__DIR__) . '/patient/header.php';
?>

<div class="mx-auto max-w-3xl space-y-6">
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <?php if (!$payment): ?>

            <div class="text-center">
                <h1 class="text-2xl font-bold text-gray-900">
                    Payment not found
                </h1>
                <p class="mt-2 text-gray-600">
                    We could not find this payment under your account.
                </p>
            </div>

        <?php elseif ($payment['status'] === 'success'): ?>

            <div class="text-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-100 text-3xl text-green-700">
                    ✓
                </div>

                <h1 class="mt-4 text-2xl font-bold text-gray-900">
                    Payment successful!
                </h1>

                <p class="mt-2 text-gray-600">
                    Your appointment payment has been confirmed.
                </p>
            </div>

            <div class="mt-6 space-y-3 rounded-lg bg-gray-50 p-5">
                <div class="flex justify-between gap-4">
                    <span class="text-gray-600">Reference</span>
                    <span class="break-all font-medium text-gray-900">
                        <?= e($payment['reference']) ?>
                    </span>
                </div>

                <div class="flex justify-between">
                    <span class="text-gray-600">Amount</span>
                    <span class="font-semibold text-gray-900">
                        <?= e(format_currency((float) $payment['amount'])) ?>
                    </span>
                </div>

                <div class="flex justify-between">
                    <span class="text-gray-600">Payment method</span>
                    <span class="font-medium text-gray-900">
                        <?= e(strtoupper($payment['method'])) ?>
                    </span>
                </div>

                <div class="flex justify-between">
                    <span class="text-gray-600">Status</span>
                    <span class="font-semibold text-green-700">Paid</span>
                </div>

                <?php if (!empty($payment['mpesa_receipt_number'])): ?>
                    <div class="flex justify-between gap-4">
                        <span class="text-gray-600">M-Pesa receipt</span>
                        <span class="font-medium text-gray-900">
                            <?= e($payment['mpesa_receipt_number']) ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>

        <?php else: ?>

            <div class="text-center">
                <h1 class="text-2xl font-bold text-gray-900">
                    Payment is <?= e(ucfirst($payment['status'])) ?>
                </h1>

                <p class="mt-2 text-gray-600">
                    Your payment has not yet been confirmed. Please check your payment history before trying again.
                </p>
            </div>

        <?php endif; ?>

        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="<?= e(APP_URL) ?>/patient/appointments.php"
               class="rounded-lg bg-blue-600 px-5 py-3 font-medium text-white hover:bg-blue-700">
                My Appointments
            </a>

            <a href="<?= e(APP_URL) ?>/payment/history.php"
               class="rounded-lg border border-gray-300 px-5 py-3 font-medium text-gray-700 hover:bg-gray-50">
                Payment History
            </a>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/patient/footer.php'; ?>