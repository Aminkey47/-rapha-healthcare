<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

require_role('admin');

$pdo = db();

// Main dashboard statistics
$statistics = [
    'patients' => 0,
    'doctors' => 0,
    'appointments' => 0,
    'services' => 0,
    'payments' => 0
];

$statistics['patients'] = (int) $pdo->query("
    SELECT COUNT(*)
    FROM users
    INNER JOIN roles ON users.role_id = roles.id
    WHERE roles.name = 'patient'
")->fetchColumn();

$statistics['doctors'] = (int) $pdo->query("
    SELECT COUNT(*)
    FROM users
    INNER JOIN roles ON users.role_id = roles.id
    WHERE roles.name = 'doctor'
")->fetchColumn();

$statistics['appointments'] = (int) $pdo->query("
    SELECT COUNT(*) FROM appointments
")->fetchColumn();

$statistics['services'] = (int) $pdo->query("
    SELECT COUNT(*) FROM medical_services
    WHERE is_active = 1
")->fetchColumn();

$statistics['payments'] = (int) $pdo->query("
    SELECT COUNT(*) FROM payments
    WHERE status = 'success'
")->fetchColumn();

// Appointment status summary
$appointmentStatuses = $pdo->query("
    SELECT status, COUNT(*) AS total
    FROM appointments
    GROUP BY status
    ORDER BY total DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Recent appointments
$recentAppointments = $pdo->query("
    SELECT
        appointments.id,
        appointments.appointment_date,
        appointments.appointment_time,
        appointments.status,
        patients.full_name AS patient_name,
        doctors.full_name AS doctor_name
    FROM appointments
    INNER JOIN users AS patients
        ON appointments.patient_id = patients.id
    LEFT JOIN users AS doctors
        ON appointments.doctor_id = doctors.id
    ORDER BY appointments.id DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Admin Dashboard';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Rapha Healthcare</title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <style>
        body {
            margin: 0;
            min-height: 100vh;
            background: #f1f5f9;
            color: #1e293b;
        }

        .admin-main {
            margin-left: 260px;
            width: calc(100% - 260px);
            min-height: 100vh;
            transition: margin-left 0.25s ease, width 0.25s ease;
        }

        body:has(.admin-sidebar.collapsed) .admin-main {
            margin-left: 76px;
            width: calc(100% - 76px);
        }

        @media (max-width: 768px) {
            .admin-main,
            body:has(.admin-sidebar.collapsed) .admin-main {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<main class="admin-main bg-slate-100">
    <div class="w-full px-5 py-8 sm:px-7 lg:px-10 xl:px-12">

        <!-- Page heading -->
        <div class="mb-10 flex flex-col justify-between gap-5 sm:flex-row sm:items-center">

            <div>
                <p class="text-sm font-semibold uppercase tracking-widest text-cyan-700">
                    Administration
                </p>

                <h1 class="mt-2 text-3xl font-extrabold text-slate-900">
                    Admin Dashboard
                </h1>

                <p class="mt-2 text-slate-600">
                    Welcome to your Rapha Healthcare management centre.
                </p>
            </div>

            <span class="inline-flex w-fit items-center rounded-full bg-cyan-100 px-4 py-2 text-sm font-semibold text-cyan-800">
                Administrator
            </span>

        </div>

        <!-- Statistics -->
        <section>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5">

                <?php
                $cards = [
                    [
                        'Patients',
                        $statistics['patients'],
                        'Total registered patients',
                        '01'
                    ],
                    [
                        'Doctors',
                        $statistics['doctors'],
                        'Registered medical professionals',
                        '02'
                    ],
                    [
                        'Appointments',
                        $statistics['appointments'],
                        'All appointment bookings',
                        '03'
                    ],
                    [
                        'Services',
                        $statistics['services'],
                        'Active medical services',
                        '04'
                    ],
                    [
                        'Successful Payments',
                        $statistics['payments'],
                        'Verified successful transactions',
                        '05'
                    ]
                ];
                ?>

                <?php foreach ($cards as [$label, $value, $description, $number]): ?>

                    <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md">

                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-medium text-slate-500">
                                <?= e($label) ?>
                            </p>

                            <span class="text-xs font-bold text-cyan-700">
                                <?= e($number) ?>
                            </span>
                        </div>

                        <p class="mt-4 text-3xl font-extrabold text-slate-900">
                            <?= e($value) ?>
                        </p>

                        <p class="mt-2 text-xs leading-5 text-slate-500">
                            <?= e($description) ?>
                        </p>

                    </div>

                <?php endforeach; ?>

            </div>
        </section>

        <!-- Management centre -->
        <section class="mt-12">

            <div>
                <h2 class="text-xl font-bold text-slate-900">
                    Management Centre
                </h2>

                <p class="mt-2 text-sm text-slate-600">
                    Manage the different areas of your healthcare facility.
                </p>
            </div>

            <?php
            $managementLinks = [
                [
                    'number' => '01',
                    'title' => 'Manage Patients',
                    'description' => 'View patient accounts and manage account access.',
                    'link' => APP_URL . '/admin/manage-patients.php',
                    'action' => 'Open patients'
                ],
                [
                    'number' => '02',
                    'title' => 'Manage Doctors',
                    'description' => 'Create and manage doctor accounts and profiles.',
                    'link' => APP_URL . '/admin/manage-doctors.php',
                    'action' => 'Open doctors'
                ],
                [
                    'number' => '03',
                    'title' => 'Manage Services',
                    'description' => 'Maintain the healthcare services offered.',
                    'link' => APP_URL . '/admin/manage-services.php',
                    'action' => 'Open services'
                ],
                [
                    'number' => '04',
                    'title' => 'Appointments',
                    'description' => 'Monitor and manage patient bookings.',
                    'link' => APP_URL . '/admin/appointments.php',
                    'action' => 'Open appointments'
                ],
                [
                    'number' => '05',
                    'title' => 'Payments',
                    'description' => 'Review payment transactions and statuses.',
                    'link' => APP_URL . '/admin/payments.php',
                    'action' => 'Open payments'
                ],
                [
                    'number' => '06',
                    'title' => 'Statistics',
                    'description' => 'Review facility activity and performance.',
                    'link' => APP_URL . '/admin/statistics.php',
                    'action' => 'View statistics'
                ]
            ];
            ?>

            <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">

                <?php foreach ($managementLinks as $item): ?>

                    <a
                        href="<?= e($item['link']) ?>"
                        class="group min-w-0 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:border-cyan-200 hover:shadow-lg"
                    >

                        <div class="flex items-center justify-between">
                            <span class="text-2xl font-bold text-cyan-700">
                                <?= e($item['number']) ?>
                            </span>

                            <span class="text-slate-300 transition group-hover:translate-x-1 group-hover:text-cyan-700">
                                &rarr;
                            </span>
                        </div>

                        <h3 class="mt-5 text-lg font-bold text-slate-900">
                            <?= e($item['title']) ?>
                        </h3>

                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            <?= e($item['description']) ?>
                        </p>

                        <span class="mt-5 inline-block text-sm font-semibold text-cyan-700">
                            <?= e($item['action']) ?> &rarr;
                        </span>

                    </a>

                <?php endforeach; ?>

            </div>

        </section>

        <!-- Appointment overview -->
        <section class="mt-12 grid grid-cols-1 gap-6 xl:grid-cols-2">

            <!-- Appointment statuses -->
            <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-slate-900">
                    Appointment Overview
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Current appointment statuses.
                </p>

                <div class="mt-6 space-y-4">

                    <?php if (empty($appointmentStatuses)): ?>

                        <p class="text-sm text-slate-500">
                            No appointments recorded yet.
                        </p>

                    <?php else: ?>

                        <?php foreach ($appointmentStatuses as $status): ?>

                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">

                                <span class="text-sm font-medium capitalize text-slate-700">
                                    <?= e($status['status']) ?>
                                </span>

                                <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-bold text-slate-800">
                                    <?= e($status['total']) ?>
                                </span>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </div>

            <!-- Recent appointments -->
            <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

                <div class="flex items-center justify-between gap-3">

                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            Recent Appointments
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            The five most recently created bookings.
                        </p>
                    </div>

                    <a
                        href="<?= e(APP_URL) ?>/admin/appointments.php"
                        class="shrink-0 text-sm font-semibold text-cyan-700 hover:text-cyan-900"
                    >
                        View all
                    </a>

                </div>

                <div class="mt-6 space-y-4">

                    <?php if (empty($recentAppointments)): ?>

                        <p class="text-sm text-slate-500">
                            No appointments recorded yet.
                        </p>

                    <?php else: ?>

                        <?php foreach ($recentAppointments as $appointment): ?>

                            <div class="border-b border-slate-100 pb-4 last:border-0">

                                <div class="flex flex-wrap items-center justify-between gap-2">

                                    <p class="font-semibold text-slate-800">
                                        <?= e($appointment['patient_name']) ?>
                                    </p>

                                    <span class="rounded-full bg-cyan-50 px-3 py-1 text-xs font-semibold capitalize text-cyan-800">
                                        <?= e($appointment['status']) ?>
                                    </span>

                                </div>

                                <p class="mt-1 text-sm text-slate-500">
                                    Doctor:
                                    <?= e($appointment['doctor_name'] ?? 'Not assigned') ?>
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    <?= e($appointment['appointment_date']) ?>
                                    at <?= e($appointment['appointment_time']) ?>
                                </p>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </div>

        </section>

        <div class="h-8"></div>

    </div>
</main>

</body>
</html>
