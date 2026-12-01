<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

require_role('admin');

$pdo = db();

$statusFilter = $_GET['status'] ?? '';
$allowedStatuses = ['pending', 'success', 'failed'];

$sql = "
    SELECT
        payments.id,
        payments.appointment_id,
        payments.patient_id,
        payments.method,
        payments.amount,
        payments.reference,
        payments.status,
        payments.mpesa_receipt_number,
        payments.phone,
        users.full_name AS patient_name,
        users.email AS patient_email
    FROM payments
    INNER JOIN users ON payments.patient_id = users.id
";

$params = [];

if (in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= " WHERE payments.status = :status";
    $params['status'] = $statusFilter;
}

$sql .= " ORDER BY payments.id DESC";

$statement = $pdo->prepare($sql);
$statement->execute($params);
$payments = $statement->fetchAll();

$summary = $pdo->query("
    SELECT
        COUNT(*) AS total_attempts,
        SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) AS successful,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed,
        COALESCE(SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END), 0) AS revenue
    FROM payments
")->fetch();

$pageTitle = 'Manage Payments';
$dashboardLayout = true;
require dirname(__DIR__, 2) . '/includes/header.php';
?>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<div class="min-h-screen bg-slate-100 px-6 py-10">
    <div class="mx-auto max-w-7xl">
        <a href="<?= e(APP_URL) ?>/admin/index.php" class="text-sm font-semibold text-cyan-700">&larr; Back to Dashboard</a>

        <div class="my-6">
            <p class="text-sm font-bold uppercase tracking-widest text-cyan-700">Administration</p>
            <h1 class="mt-2 text-3xl font-extrabold text-slate-900">Payments</h1>
            <p class="mt-2 text-slate-600">Monitor transactions and payment verification statuses.</p>
        </div>

        <div class="mb-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Total Attempts</p>
                <p class="mt-2 text-3xl font-extrabold"><?= e($summary['total_attempts'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Successful</p>
                <p class="mt-2 text-3xl font-extrabold text-green-700"><?= e($summary['successful'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Pending</p>
                <p class="mt-2 text-3xl font-extrabold text-amber-600"><?= e($summary['pending'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">Verified Revenue</p>
                <p class="mt-2 text-2xl font-extrabold text-slate-900"><?= e(format_currency($summary['revenue'] ?? 0)) ?></p>
            </div>
        </div>

        <section class="mb-6 rounded-2xl bg-white p-5 shadow-sm">
            <form method="GET" class="flex flex-wrap items-center gap-3">
                <label for="status" class="text-sm font-semibold">Filter transactions</label>
                <select id="status" name="status" class="rounded-lg border border-slate-300 px-4 py-3 text-sm">
                    <option value="">All statuses</option>
                    <?php foreach ($allowedStatuses as $status): ?>
                        <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>>
                            <?= e(ucfirst($status)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="rounded-lg bg-slate-900 px-5 py-3 text-sm font-semibold text-white">Filter</button>
                <a href="<?= e(APP_URL) ?>/admin/payments.php" class="text-sm font-semibold text-cyan-700">Clear</a>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-6">
                <h2 class="text-lg font-bold">Transaction Records</h2>
                <p class="mt-1 text-sm text-slate-500"><?= count($payments) ?> transaction(s) found</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1050px] text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-4">Transaction</th>
                            <th class="px-5 py-4">Patient</th>
                            <th class="px-5 py-4">Appointment</th>
                            <th class="px-5 py-4">Method</th>
                            <th class="px-5 py-4">Amount</th>
                            <th class="px-5 py-4">Reference</th>
                            <th class="px-5 py-4">Receipt</th>
                            <th class="px-5 py-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td class="px-5 py-5 text-sm font-semibold">#<?= e($payment['id']) ?></td>
                                <td class="px-5 py-5">
                                    <p class="text-sm font-semibold"><?= e($payment['patient_name']) ?></p>
                                    <p class="text-xs text-slate-500"><?= e($payment['patient_email']) ?></p>
                                </td>
                                <td class="px-5 py-5 text-sm">#<?= e($payment['appointment_id']) ?></td>
                                <td class="px-5 py-5 text-sm uppercase"><?= e($payment['method']) ?></td>
                                <td class="px-5 py-5 text-sm font-semibold"><?= e(format_currency($payment['amount'])) ?></td>
                                <td class="px-5 py-5 text-xs"><?= e($payment['reference']) ?></td>
                                <td class="px-5 py-5 text-xs"><?= e($payment['mpesa_receipt_number'] ?: '—') ?></td>
                                <td class="px-5 py-5">
                                    <?php
                                    $statusClass = match ($payment['status']) {
                                        'success' => 'bg-green-100 text-green-800',
                                        'failed' => 'bg-red-100 text-red-800',
                                        default => 'bg-amber-100 text-amber-800'
                                    };
                                    ?>
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold <?= $statusClass ?>">
                                        <?= e(ucfirst($payment['status'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$payments): ?>
                            <tr><td colspan="8" class="px-5 py-10 text-center text-slate-500">No payment records found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
