<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

require_role('admin');

$pdo = db();

// Handle patient account activation and deactivation.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();

    $patientId = filter_input(INPUT_POST, 'patient_id', FILTER_VALIDATE_INT);
    $newStatus = filter_input(INPUT_POST, 'new_status', FILTER_VALIDATE_INT);

    if (!$patientId || !in_array($newStatus, [0, 1], true)) {
        set_flash_message('error', 'Invalid patient account action.');
    } else {
        $statement = $pdo->prepare("
            UPDATE users
            INNER JOIN roles ON users.role_id = roles.id
            SET users.is_active = :new_status
            WHERE users.id = :patient_id
              AND roles.name = 'patient'
        ");

        $statement->execute([
            'new_status' => $newStatus,
            'patient_id' => $patientId
        ]);

        if ($statement->rowCount() > 0) {
            set_flash_message(
                'success',
                $newStatus === 1
                    ? 'Patient account activated successfully.'
                    : 'Patient account deactivated successfully.'
            );
        } else {
            set_flash_message('error', 'No patient account was updated.');
        }
    }

    redirect(APP_URL . '/admin/manage-patients.php');
}

// Search patients
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        users.id,
        users.full_name,
        users.email,
        users.phone,
        users.is_active
    FROM users
    INNER JOIN roles ON users.role_id = roles.id
    WHERE roles.name = 'patient'
";

$params = [];

if ($search !== '') {
    $sql .= " AND (users.full_name LIKE :search_name OR users.email LIKE :search_email)";
    $params['search_name'] = '%' . $search . '%';
    $params['search_email'] = '%' . $search . '%';
}

$sql .= " ORDER BY users.id DESC";

$statement = $pdo->prepare($sql);
$statement->execute($params);
$patients = $statement->fetchAll();

$pageTitle = 'Manage Patients';
$dashboardLayout = true;

require dirname(__DIR__, 2) . '/includes/header.php';

$flash = get_flash_message();
?>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<div class="min-h-screen bg-slate-100 px-6 py-10">
    <div class="mx-auto max-w-7xl">

        <div class="mb-8">
            <a href="<?= e(APP_URL) ?>/admin/index.php"
               class="text-sm font-semibold text-cyan-700 hover:text-cyan-900">
                &larr; Back to Dashboard
            </a>

            <div class="mt-5">
                <p class="text-sm font-bold uppercase tracking-widest text-cyan-700">
                    Administration
                </p>
                <h1 class="mt-2 text-3xl font-extrabold text-slate-900">
                    Manage Patients
                </h1>
                <p class="mt-2 text-slate-600">
                    View registered patients and manage their account access.
                </p>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="mb-6 rounded-lg border px-4 py-3 text-sm
                <?= $flash['type'] === 'success'
                    ? 'border-green-200 bg-green-50 text-green-800'
                    : 'border-red-200 bg-red-50 text-red-800' ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <!-- Search -->
        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <form method="GET" action="" class="flex flex-col gap-3 sm:flex-row">
                <input
                    type="search"
                    name="search"
                    value="<?= e($search) ?>"
                    placeholder="Search by patient name or email..."
                    class="min-w-0 flex-1 rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none focus:border-cyan-600 focus:ring-2 focus:ring-cyan-100"
                >

                <button
                    type="submit"
                    class="rounded-lg bg-slate-900 px-6 py-3 text-sm font-semibold text-white transition hover:bg-slate-700"
                >
                    Search Patients
                </button>

                <?php if ($search !== ''): ?>
                    <a
                        href="<?= e(APP_URL) ?>/admin/manage-patients.php"
                        class="rounded-lg border border-slate-300 px-6 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Clear
                    </a>
                <?php endif; ?>
            </form>
        </section>

        <!-- Patient table -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="flex flex-col justify-between gap-2 border-b border-slate-200 px-6 py-5 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">
                        Registered Patients
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        <?= count($patients) ?> patient account(s) found.
                    </p>
                </div>
            </div>

            <?php if (!$patients): ?>
                <div class="px-6 py-16 text-center">
                    <h3 class="text-lg font-bold text-slate-800">
                        No patients found
                    </h3>
                    <p class="mt-2 text-sm text-slate-500">
                        Try another search or wait for patients to register.
                    </p>
                </div>
            <?php else: ?>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[750px] text-left">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-6 py-4">Patient</th>
                                <th class="px-6 py-4">Email</th>
                                <th class="px-6 py-4">Phone</th>
                                <th class="px-6 py-4">Account Status</th>
                                <th class="px-6 py-4 text-right">Action</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($patients as $patient): ?>
                                <tr class="transition hover:bg-slate-50">

                                    <td class="px-6 py-5">
                                        <div class="font-semibold text-slate-900">
                                            <?= e($patient['full_name']) ?>
                                        </div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            Patient ID: #<?= e($patient['id']) ?>
                                        </div>
                                    </td>

                                    <td class="px-6 py-5 text-sm text-slate-600">
                                        <?= e($patient['email']) ?>
                                    </td>

                                    <td class="px-6 py-5 text-sm text-slate-600">
                                        <?= e($patient['phone'] ?: 'Not provided') ?>
                                    </td>

                                    <td class="px-6 py-5">
                                        <?php if ((int) $patient['is_active'] === 1): ?>
                                            <span class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">
                                                Active
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">
                                                Inactive
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="px-6 py-5 text-right">
                                        <form method="POST" action="" class="inline">
                                            <?= csrf_field() ?>

                                            <input
                                                type="hidden"
                                                name="patient_id"
                                                value="<?= e($patient['id']) ?>"
                                            >

                                            <?php if ((int) $patient['is_active'] === 1): ?>
                                                <input type="hidden" name="new_status" value="0">
                                                <button
                                                    type="submit"
                                                    onclick="return confirm('Deactivate this patient account?');"
                                                    class="rounded-lg border border-red-200 px-4 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-50"
                                                >
                                                    Deactivate
                                                </button>
                                            <?php else: ?>
                                                <input type="hidden" name="new_status" value="1">
                                                <button
                                                    type="submit"
                                                    class="rounded-lg border border-green-200 px-4 py-2 text-xs font-semibold text-green-700 transition hover:bg-green-50"
                                                >
                                                    Activate
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    </td>

                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php endif; ?>
        </section>

    </div>
</div>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
