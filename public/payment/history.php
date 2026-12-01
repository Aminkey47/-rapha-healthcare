<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

require_role('patient');

$page_title = 'Payment History';

$payments = [];
$load_error = false;

$total_paid = 0.0;
$total_transactions = 0;
$pending_count = 0;

try {
    $statement = db()->prepare("
        SELECT
            p.id,
            p.appointment_id,
            p.method,
            p.amount,
            p.reference,
            p.status,
            p.mpesa_receipt_number,
            p.created_at,
            a.appointment_date,
            a.appointment_time,
            s.name AS service_name
        FROM payments p
        INNER JOIN appointments a ON a.id = p.appointment_id
        INNER JOIN medical_services s ON s.id = a.service_id
        WHERE p.patient_id = :patient_id
        ORDER BY p.created_at DESC, p.id DESC
    ");

    $statement->execute([
        'patient_id' => current_user_id()
    ]);

    $payments = $statement->fetchAll(PDO::FETCH_ASSOC);

    $total_transactions = count($payments);

    foreach ($payments as $payment) {
        if ($payment['status'] === 'success') {
            $total_paid += (float) $payment['amount'];
        }

        if ($payment['status'] === 'pending') {
            $pending_count++;
        }
    }

} catch (Throwable $exception) {
    error_log('Payment history error: ' . $exception->getMessage());
    $load_error = true;
}

require_once dirname(__DIR__) . '/patient/header.php';

?>

<style>
    .payment-page {
        color: #172554;
    }

    .payment-overview {
        background: linear-gradient(115deg, #142b59 0%, #1d4788 60%, #2563a9 100%);
        border-radius: 15px;
        color: white;
        overflow: hidden;
        position: relative;
    }

    .payment-overview::after {
        content: "";
        position: absolute;
        width: 240px;
        height: 240px;
        right: -90px;
        top: -130px;
        border: 1px solid rgba(255,255,255,.12);
        border-radius: 50%;
        box-shadow: 0 0 0 35px rgba(255,255,255,.035),
                    0 0 0 70px rgba(255,255,255,.025);
        pointer-events: none;
    }

    .overview-stat {
        position: relative;
        z-index: 1;
        padding: 5px 20px;
    }

    .overview-stat + .overview-stat {
        border-left: 1px solid rgba(255,255,255,.2);
    }

    .payment-table th {
        background: #f7f9fc;
        color: #64748b;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .045em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .payment-table th,
    .payment-table td {
        padding: 15px 17px;
        text-align: left;
    }

    .payment-table tbody tr {
        border-top: 1px solid #edf0f5;
        transition: background .15s ease;
    }

    .payment-table tbody tr:hover {
        background: #f8faff;
    }

    .payment-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border-radius: 20px;
        padding: 5px 10px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .payment-status::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .status-success {
        color: #15803d;
        background: #ecfdf3;
    }

    .status-pending {
        color: #a16207;
        background: #fffbeb;
    }

    .status-failed {
        color: #b91c1c;
        background: #fef2f2;
    }

    .status-cancelled {
        color: #64748b;
        background: #f1f5f9;
    }

    .method-mark {
        display: inline-flex;
        width: 29px;
        height: 29px;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 800;
        flex-shrink: 0;
    }

    .method-mpesa {
        background: #e9f8ef;
        color: #168044;
    }

    .method-paystack {
        background: #eef0ff;
        color: #4855bd;
    }

    .payment-search {
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        outline: none;
        transition: border-color .15s, box-shadow .15s;
    }

    .payment-search:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .1);
    }

    @media (max-width: 640px) {
        .overview-stat {
            padding: 8px 5px;
        }

        .overview-stat + .overview-stat {
            border-left: 0;
        }
    }
</style>

<div class="payment-page mx-auto max-w-7xl space-y-6">

    <!-- Page heading -->
    <div class="flex flex-wrap items-center justify-between gap-4">

        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-blue-600">
                PATIENT FINANCIAL RECORDS
            </p>

            <h1 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">
                Payment History
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                View your payments and appointment transactions.
            </p>
        </div>

        <a href="<?= e(APP_URL) ?>/patient/appointments.php"
           class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
            <span aria-hidden="true">&larr;</span>
            My Appointments
        </a>

    </div>

    <?php if ($load_error): ?>

        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            Unable to load payment history. Please try again later.
        </div>

    <?php else: ?>

        <!-- Blue payment dashboard -->
        <section class="payment-overview p-6 shadow-sm sm:p-8">

            <div class="relative z-10">

                <p class="text-xs font-bold uppercase tracking-widest text-blue-200">
                    PAYMENT OVERVIEW
                </p>

                <div class="mt-7 grid grid-cols-3 gap-2 sm:gap-5">

                    <div class="overview-stat">
                        <p class="text-xs font-medium text-blue-100 sm:text-sm">
                            Total Paid
                        </p>

                        <h2 class="mt-2 text-xl font-extrabold tracking-tight sm:text-3xl">
                            <?= e(format_currency($total_paid)) ?>
                        </h2>

                        <p class="mt-2 text-[10px] text-blue-200 sm:text-xs">
                            Confirmed payments
                        </p>
                    </div>

                    <div class="overview-stat">
                        <p class="text-xs font-medium text-blue-100 sm:text-sm">
                            Transactions
                        </p>

                        <h2 class="mt-2 text-xl font-extrabold tracking-tight sm:text-3xl">
                            <?= number_format($total_transactions) ?>
                        </h2>

                        <p class="mt-2 text-[10px] text-blue-200 sm:text-xs">
                            Total payment attempts
                        </p>
                    </div>

                    <div class="overview-stat">
                        <p class="text-xs font-medium text-blue-100 sm:text-sm">
                            Pending
                        </p>

                        <h2 class="mt-2 text-xl font-extrabold tracking-tight sm:text-3xl">
                            <?= number_format($pending_count) ?>
                        </h2>

                        <p class="mt-2 text-[10px] text-blue-200 sm:text-xs">
                            Awaiting confirmation
                        </p>
                    </div>

                </div>

            </div>

        </section>

        <!-- Payment history -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">

            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 p-5">

                <div>
                    <h2 class="text-base font-bold text-slate-900">
                        Transaction History
                    </h2>

                    <p class="mt-1 text-xs text-slate-500">
                        Your payment records, newest first.
                    </p>
                </div>

                <?php if (!empty($payments)): ?>

                    <div class="w-full sm:w-72">
                        <input
                            type="search"
                            id="paymentSearch"
                            placeholder="Search transactions..."
                            class="payment-search w-full bg-white px-3 py-2.5 text-sm text-slate-700 placeholder:text-slate-400"
                        >
                    </div>

                <?php endif; ?>

            </div>

            <?php if (empty($payments)): ?>

                <div class="px-6 py-14 text-center">

                    <div class="text-3xl text-slate-300">▤</div>

                    <h3 class="mt-3 font-semibold text-slate-800">
                        No transactions yet
                    </h3>

                    <p class="mt-1 text-sm text-slate-500">
                        Your appointment payments will appear here.
                    </p>

                    <a href="<?= e(APP_URL) ?>/patient/appointments.php"
                       class="mt-5 inline-block rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                        View Appointments
                    </a>

                </div>

            <?php else: ?>

                <div class="overflow-x-auto">

                    <table class="payment-table w-full min-w-[850px]">

                        <thead>
                            <tr>
                                <th>Service</th>
                                <th>Reference</th>
                                <th>Payment Method</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody id="paymentTableBody">

                            <?php foreach ($payments as $payment): ?>

                                <?php

                                $status_config = match ($payment['status']) {
                                    'success' => [
                                        'label' => 'Successful',
                                        'class' => 'status-success'
                                    ],
                                    'pending' => [
                                        'label' => 'Pending',
                                        'class' => 'status-pending'
                                    ],
                                    'failed' => [
                                        'label' => 'Failed',
                                        'class' => 'status-failed'
                                    ],
                                    'cancelled' => [
                                        'label' => 'Cancelled',
                                        'class' => 'status-cancelled'
                                    ],
                                    default => [
                                        'label' => ucfirst($payment['status']),
                                        'class' => 'status-cancelled'
                                    ]
                                };

                                $is_mpesa = $payment['method'] === 'mpesa';

                                $method_label = match ($payment['method']) {
                                    'mpesa' => 'M-Pesa',
                                    'paystack' => 'Paystack',
                                    default => ucfirst($payment['method'])
                                };

                                ?>

                                <tr class="payment-row">

                                    <td>
                                        <p class="text-sm font-semibold text-slate-800">
                                            <?= e($payment['service_name']) ?>
                                        </p>

                                        <p class="mt-1 text-xs text-slate-400">
                                            Appointment #<?= (int) $payment['appointment_id'] ?>
                                        </p>
                                    </td>

                                    <td>
                                        <p class="text-xs font-medium text-slate-700">
                                            <?= e($payment['reference']) ?>
                                        </p>

                                        <?php if (!empty($payment['mpesa_receipt_number'])): ?>
                                            <p class="mt-1 text-xs text-green-700">
                                                Receipt:
                                                <?= e($payment['mpesa_receipt_number']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <div class="flex items-center gap-2.5">

                                            <span class="method-mark <?= $is_mpesa ? 'method-mpesa' : 'method-paystack' ?>">
                                                <?= $is_mpesa ? 'M' : 'P' ?>
                                            </span>

                                            <span class="text-sm font-medium <?= $is_mpesa ? 'text-green-700' : 'text-indigo-700' ?>">
                                                <?= e($method_label) ?>
                                            </span>

                                        </div>
                                    </td>

                                    <td>
                                        <p class="whitespace-nowrap text-sm text-slate-700">
                                            <?= e(date('d M Y', strtotime($payment['created_at']))) ?>
                                        </p>

                                        <p class="mt-1 whitespace-nowrap text-xs text-slate-400">
                                            <?= e(date('h:i A', strtotime($payment['created_at']))) ?>
                                        </p>
                                    </td>

                                    <td>
                                        <span class="whitespace-nowrap text-sm font-bold text-slate-900">
                                            <?= e(format_currency((float) $payment['amount'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="payment-status <?= e($status_config['class']) ?>">
                                            <?= e($status_config['label']) ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <div id="paymentNoResults" class="hidden border-t border-slate-100 px-5 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-700">
                        No matching transactions found.
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        Try another reference or service name.
                    </p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3">

                    <p class="text-xs text-slate-500">
                        Showing <?= number_format($total_transactions) ?> transaction(s)
                    </p>

                    <p class="text-xs text-slate-400">
                        Rapha Healthcare
                    </p>

                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('paymentSearch');
    const rows = document.querySelectorAll('.payment-row');
    const noResults = document.getElementById('paymentNoResults');

    if (!search) {
        return;
    }

    search.addEventListener('input', function () {
        const query = search.value.trim().toLowerCase();
        let visible = 0;

        rows.forEach(function (row) {
            const matches = row.textContent.toLowerCase().includes(query);

            row.style.display = matches ? '' : 'none';

            if (matches) {
                visible++;
            }
        });

        if (noResults) {
            noResults.classList.toggle('hidden', visible > 0);
        }
    });
});
</script>

<?php require_once dirname(__DIR__) . '/patient/footer.php'; ?>
