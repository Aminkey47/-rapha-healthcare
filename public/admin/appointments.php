<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

require_role('admin');

$pdo = db();
$allowedStatuses = ['pending', 'approved', 'rejected', 'completed', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();

    $appointmentId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';

    if (!$appointmentId || !in_array($status, $allowedStatuses, true)) {
        set_flash_message('error', 'Invalid appointment update.');
    } else {
        $statement = $pdo->prepare("
            UPDATE appointments
            SET status = :status
            WHERE id = :id
        ");

        $statement->execute([
            'status' => $status,
            'id' => $appointmentId
        ]);

        set_flash_message(
            'success',
            $statement->rowCount() > 0
                ? 'Appointment status updated.'
                : 'No appointment changes were made.'
        );
    }

    redirect(APP_URL . '/admin/appointments.php');
}

$statusFilter = $_GET['status'] ?? '';

$sql = "
    SELECT
        appointments.id,
        appointments.appointment_date,
        appointments.appointment_time,
        appointments.status,
        appointments.amount_due,
        appointments.payment_status,
        patients.full_name AS patient_name,
        patients.email AS patient_email,
        doctors.full_name AS doctor_name,
        medical_services.name AS service_name
    FROM appointments
    INNER JOIN users AS patients ON appointments.patient_id = patients.id
    LEFT JOIN users AS doctors ON appointments.doctor_id = doctors.id
    LEFT JOIN medical_services ON appointments.service_id = medical_services.id
";

$params = [];

if (in_array($statusFilter, $allowedStatuses, true)) {
    $sql .= " WHERE appointments.status = :status";
    $params['status'] = $statusFilter;
}

$sql .= " ORDER BY appointments.appointment_date DESC, appointments.appointment_time DESC";

$statement = $pdo->prepare($sql);
$statement->execute($params);
$appointments = $statement->fetchAll();

$pageTitle = 'Manage Appointments';
$dashboardLayout = true;
require dirname(__DIR__, 2) . '/includes/header.php';
$flash = get_flash_message();
?>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<div class="min-h-screen bg-slate-100 px-6 py-10">
    <div class="mx-auto max-w-7xl">
        <a href="<?= e(APP_URL) ?>/admin/index.php" class="text-sm font-semibold text-cyan-700">&larr; Back to Dashboard</a>

        <div class="my-6">
            <p class="text-sm font-bold uppercase tracking-widest text-cyan-700">Administration</p>
            <h1 class="mt-2 text-3xl font-extrabold text-slate-900">Appointments</h1>
            <p class="mt-2 text-slate-600">Monitor bookings and manage appointment statuses.</p>
        </div>

        <?php if ($flash): ?>
            <div class="mb-5 rounded-lg p-4 text-sm <?= $flash['type'] === 'success' ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800' ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <label for="status" class="text-sm font-semibold text-slate-700">Filter by status</label>
                <select id="status" name="status" class="rounded-lg border border-slate-300 px-4 py-3 text-sm">
                    <option value="">All appointments</option>
                    <?php foreach ($allowedStatuses as $status): ?>
                        <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>>
                            <?= e(ucfirst($status)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="rounded-lg bg-slate-900 px-5 py-3 text-sm font-semibold text-white">Apply Filter</button>
                <a href="<?= e(APP_URL) ?>/admin/appointments.php" class="text-sm font-semibold text-cyan-700">Clear filter</a>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-6">
                <h2 class="text-lg font-bold">All Appointments</h2>
                <p class="mt-1 text-sm text-slate-500"><?= count($appointments) ?> appointment(s) found</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1100px] text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-4">Booking</th>
                            <th class="px-5 py-4">Patient</th>
                            <th class="px-5 py-4">Doctor</th>
                            <th class="px-5 py-4">Service</th>
                            <th class="px-5 py-4">Date & Time</th>
                            <th class="px-5 py-4">Fee</th>
                            <th class="px-5 py-4">Payment</th>
                            <th class="px-5 py-4">Status</th>
                            <th class="px-5 py-4">Update</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($appointments as $appointment): ?>
                            <tr>
                                <td class="px-5 py-5 text-sm font-semibold">#<?= e($appointment['id']) ?></td>
                                <td class="px-5 py-5">
                                    <p class="text-sm font-semibold"><?= e($appointment['patient_name']) ?></p>
                                    <p class="text-xs text-slate-500"><?= e($appointment['patient_email']) ?></p>
                                </td>
                                <td class="px-5 py-5 text-sm"><?= e($appointment['doctor_name'] ?? 'Not assigned') ?></td>
                                <td class="px-5 py-5 text-sm"><?= e($appointment['service_name'] ?? 'Not specified') ?></td>
                                <td class="px-5 py-5 text-sm">
                                    <?= e($appointment['appointment_date']) ?><br>
                                    <span class="text-xs text-slate-500"><?= e($appointment['appointment_time']) ?></span>
                                </td>
                                <td class="px-5 py-5 text-sm"><?= e(format_currency($appointment['amount_due'])) ?></td>
                                <td class="px-5 py-5 text-sm capitalize"><?= e($appointment['payment_status']) ?></td>
                                <td class="px-5 py-5">
                                    <span class="rounded-full bg-cyan-50 px-3 py-1 text-xs font-semibold capitalize text-cyan-800">
                                        <?= e($appointment['status']) ?>
                                    </span>
                                </td>
                                <td class="px-5 py-5">
                                    <form method="POST" class="flex items-center gap-2">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="appointment_id" value="<?= e($appointment['id']) ?>">
                                        <select name="status" class="rounded-lg border border-slate-300 px-2 py-2 text-xs">
                                            <?php foreach ($allowedStatuses as $status): ?>
                                                <option value="<?= e($status) ?>" <?= $appointment['status'] === $status ? 'selected' : '' ?>>
                                                    <?= e(ucfirst($status)) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white">Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$appointments): ?>
                            <tr><td colspan="9" class="px-5 py-10 text-center text-slate-500">No appointments found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
