<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

require_role('admin');

$pdo = db();

$totalPatients = (int) $pdo->query("
    SELECT COUNT(*)
    FROM users
    INNER JOIN roles ON users.role_id = roles.id
    WHERE roles.name = 'patient'
")->fetchColumn();

$totalDoctors = (int) $pdo->query("
    SELECT COUNT(*)
    FROM users
    INNER JOIN roles ON users.role_id = roles.id
    WHERE roles.name = 'doctor'
")->fetchColumn();

$totalAppointments = (int) $pdo->query("
    SELECT COUNT(*) FROM appointments
")->fetchColumn();

$completedAppointments = (int) $pdo->query("
    SELECT COUNT(*) FROM appointments WHERE status = 'completed'
")->fetchColumn();

$pendingAppointments = (int) $pdo->query("
    SELECT COUNT(*) FROM appointments WHERE status = 'pending'
")->fetchColumn();

$cancelledAppointments = (int) $pdo->query("
    SELECT COUNT(*) FROM appointments WHERE status = 'cancelled'
")->fetchColumn();

$paymentSummary = $pdo->query("
    SELECT
        COUNT(*) AS attempts,
        SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) AS successful,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed,
        COALESCE(SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END), 0) AS revenue
    FROM payments
")->fetch();

$serviceSummary = $pdo->query("
    SELECT COUNT(*) AS total_services
    FROM medical_services
    WHERE is_active = 1
")->fetch();

$appointmentBreakdown = $pdo->query("
    SELECT status, COUNT(*) AS total
    FROM appointments
    GROUP BY status
    ORDER BY total DESC
")->fetchAll();

$popularServices = $pdo->query("
    SELECT
        medical_services.name,
        COUNT(appointments.id) AS bookings
    FROM medical_services
    LEFT JOIN appointments ON appointments.service_id = medical_services.id
    GROUP BY medical_services.id, medical_services.name
    ORDER BY bookings DESC, medical_services.name ASC
    LIMIT 5
")->fetchAll();

$pageTitle = 'Facility Statistics';
$dashboardLayout = true;
require dirname(__DIR__, 2) . '/includes/header.php';
?>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<div class="min-h-screen bg-slate-100 px-6 py-10">
    <div class="mx-auto max-w-7xl">
        <a href="<?= e(APP_URL) ?>/admin/index.php" class="text-sm font-semibold text-cyan-700">&larr; Back to Dashboard</a>

        <div class="my-6">
            <p class="text-sm font-bold uppercase tracking-widest text-cyan-700">Administration</p>
            <h1 class="mt-2 text-3xl font-extrabold text-slate-900">Facility Statistics</h1>
            <p class="mt-2 text-slate-600">An overview of Rapha Healthcare's activity and performance.</p>
        </div>

        <section class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <?php
            $cards = [
                ['Registered Patients', $totalPatients],
                ['Registered Doctors', $totalDoctors],
                ['Total Appointments', $totalAppointments],
                ['Active Services', $serviceSummary['total_services'] ?? 0]
            ];
            ?>
            <?php foreach ($cards as [$label, $value]): ?>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-slate-500"><?= e($label) ?></p>
                    <p class="mt-3 text-3xl font-extrabold text-slate-900"><?= e($value) ?></p>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="mt-8 grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Appointment Performance</h2>
                <p class="mt-1 text-sm text-slate-500">Summary of appointment outcomes.</p>

                <div class="mt-6 space-y-5">
                    <?php
                    $appointmentMetrics = [
                        ['Completed', $completedAppointments, 'bg-green-500'],
                        ['Pending', $pendingAppointments, 'bg-amber-500'],
                        ['Cancelled', $cancelledAppointments, 'bg-red-500']
                    ];
                    ?>
                    <?php foreach ($appointmentMetrics as [$label, $value, $barClass]): ?>
                        <?php $percentage = $totalAppointments > 0 ? ($value / $totalAppointments) * 100 : 0; ?>
                        <div>
                            <div class="mb-2 flex justify-between text-sm">
                                <span class="font-medium text-slate-700"><?= e($label) ?></span>
                                <span class="font-bold text-slate-900"><?= e($value) ?></span>
                            </div>
                            <div class="h-3 overflow-hidden rounded-full bg-slate-100">
                                <div class="<?= $barClass ?> h-full rounded-full" style="width: <?= e($percentage) ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Payment Performance</h2>
                <p class="mt-1 text-sm text-slate-500">Payment attempts and verified revenue.</p>

                <div class="mt-6 grid grid-cols-2 gap-4">
                    <div class="rounded-xl bg-green-50 p-4">
                        <p class="text-sm text-green-700">Successful</p>
                        <p class="mt-2 text-2xl font-extrabold text-green-800"><?= e($paymentSummary['successful'] ?? 0) ?></p>
                    </div>
                    <div class="rounded-xl bg-amber-50 p-4">
                        <p class="text-sm text-amber-700">Pending</p>
                        <p class="mt-2 text-2xl font-extrabold text-amber-800"><?= e($paymentSummary['pending'] ?? 0) ?></p>
                    </div>
                    <div class="rounded-xl bg-red-50 p-4">
                        <p class="text-sm text-red-700">Failed</p>
                        <p class="mt-2 text-2xl font-extrabold text-red-800"><?= e($paymentSummary['failed'] ?? 0) ?></p>
                    </div>
                    <div class="rounded-xl bg-slate-100 p-4">
                        <p class="text-sm text-slate-600">Total Attempts</p>
                        <p class="mt-2 text-2xl font-extrabold text-slate-900"><?= e($paymentSummary['attempts'] ?? 0) ?></p>
                    </div>
                </div>

                <div class="mt-5 border-t border-slate-100 pt-5">
                    <p class="text-sm text-slate-500">Verified Payment Revenue</p>
                    <p class="mt-1 text-3xl font-extrabold text-slate-900">
                        <?= e(format_currency($paymentSummary['revenue'] ?? 0)) ?>
                    </p>
                </div>
            </div>
        </section>

        <section class="mt-8 grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Appointment Status Breakdown</h2>

                <div class="mt-5 space-y-3">
                    <?php foreach ($appointmentBreakdown as $item): ?>
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <span class="text-sm font-medium capitalize text-slate-700"><?= e($item['status']) ?></span>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-bold"><?= e($item['total']) ?></span>
                        </div>
                    <?php endforeach; ?>

                    <?php if (!$appointmentBreakdown): ?>
                        <p class="text-sm text-slate-500">No appointment data available yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Most Requested Services</h2>
                <p class="mt-1 text-sm text-slate-500">Services ranked by appointment count.</p>

                <div class="mt-5 space-y-4">
                    <?php foreach ($popularServices as $index => $service): ?>
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-cyan-50 text-sm font-bold text-cyan-800">
                                    <?= $index + 1 ?>
                                </span>
                                <span class="text-sm font-medium text-slate-800"><?= e($service['name']) ?></span>
                            </div>
                            <span class="text-sm font-bold text-slate-900"><?= e($service['bookings']) ?> bookings</span>
                        </div>
                    <?php endforeach; ?>

                    <?php if (!$popularServices): ?>
                        <p class="text-sm text-slate-500">No service data available yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>
</div>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
