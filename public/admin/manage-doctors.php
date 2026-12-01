<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/validation.php';

require_role('admin');

$pdo = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();

    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_status') {
        $doctorId = filter_input(INPUT_POST, 'doctor_id', FILTER_VALIDATE_INT);
        $newStatus = filter_input(INPUT_POST, 'new_status', FILTER_VALIDATE_INT);

        if ($doctorId && in_array($newStatus, [0, 1], true)) {
            $statement = $pdo->prepare("
                UPDATE users
                INNER JOIN roles ON users.role_id = roles.id
                SET users.is_active = :status
                WHERE users.id = :id AND roles.name = 'doctor'
            ");
            $statement->execute([
                'status' => $newStatus,
                'id' => $doctorId
            ]);

            set_flash_message('success', 'Doctor account status updated.');
        } else {
            set_flash_message('error', 'Invalid doctor account action.');
        }

        redirect(APP_URL . '/admin/manage-doctors.php');
    }

    if ($action === 'create_doctor') {
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $qualification = trim($_POST['qualification'] ?? '');
        $specialization = trim($_POST['specialization'] ?? '');
        $experience = trim($_POST['experience'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $fee = trim($_POST['consultation_fee'] ?? '');

        if ($name === '' || mb_strlen($name) > 150) {
            $errors[] = 'Enter a valid doctor name.';
        }

        if (!is_valid_email($email)) {
            $errors[] = 'Enter a valid email address.';
        }

        if ($phone !== '' && !is_valid_phone($phone)) {
            $errors[] = 'Enter a valid Kenyan phone number.';
        }

        if (!is_valid_password($password)) {
            $errors[] = 'Password must contain at least 8 characters.';
        }

        if ($qualification === '') {
            $errors[] = 'Enter the doctor qualification.';
        }

        if ($specialization === '') {
            $errors[] = 'Enter the doctor specialization.';
        }

        if ($experience !== '' && (!ctype_digit($experience) || (int) $experience < 0)) {
            $errors[] = 'Experience must be a non-negative whole number.';
        }

        if (!is_valid_amount($fee)) {
            $errors[] = 'Enter a valid consultation fee greater than zero.';
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();

                $check = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
                $check->execute(['email' => $email]);

                if ($check->fetch()) {
                    throw new RuntimeException('An account with this email already exists.');
                }

                $roleStatement = $pdo->prepare("SELECT id FROM roles WHERE name = 'doctor' LIMIT 1");
                $roleStatement->execute();
                $roleId = $roleStatement->fetchColumn();

                if (!$roleId) {
                    throw new RuntimeException('Doctor role was not found.');
                }

                $insertUser = $pdo->prepare("
                    INSERT INTO users (role_id, full_name, email, phone, password)
                    VALUES (:role_id, :name, :email, :phone, :password)
                ");

                $insertUser->execute([
                    'role_id' => $roleId,
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone !== '' ? $phone : null,
                    'password' => password_hash($password, PASSWORD_DEFAULT)
                ]);

                $userId = (int) $pdo->lastInsertId();

                // Match profile fields to the columns actually present in the table.
                $availableColumns = $pdo->query("SHOW COLUMNS FROM doctor_profiles")
                    ->fetchAll(PDO::FETCH_COLUMN);

                $possibleValues = [
                    'user_id' => $userId,
                    'specialization' => $specialization,
                    'qualification' => $qualification,
                    'years_experience' => $experience !== '' ? (int) $experience : 0,
                    'qualifications' => $qualification,
                    'experience' => $experience !== '' ? (int) $experience : 0,
                    'experience_years' => $experience !== '' ? (int) $experience : 0,
                    'years_of_experience' => $experience !== '' ? (int) $experience : 0,
                    'bio' => $bio,
                    'biography' => $bio,
                    'consultation_fee' => (float) $fee
                ];

                $insertData = [];

                foreach ($possibleValues as $column => $value) {
                    if (in_array($column, $availableColumns, true)) {
                        $insertData[$column] = $value;
                    }
                }

                if (!isset($insertData['user_id'])) {
                    throw new RuntimeException('The doctor profile table is missing its user_id column.');
                }

                $columns = array_keys($insertData);
                $placeholders = array_map(
                    static fn($column) => ':' . $column,
                    $columns
                );

                $sql = "INSERT INTO doctor_profiles (" .
                    implode(', ', $columns) . ") VALUES (" .
                    implode(', ', $placeholders) . ")";

                $profileStatement = $pdo->prepare($sql);
                $profileStatement->execute($insertData);

                $pdo->commit();

                set_flash_message(
                    'success',
                    'Doctor account created successfully. Share the temporary password securely and ask the doctor to change it.'
                );

                redirect(APP_URL . '/admin/manage-doctors.php');

            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $errors[] = $exception instanceof PDOException
                    ? 'Unable to create the doctor account. Check the doctor profile table requirements.'
                    : $exception->getMessage();
            }
        }
    }
}

$doctors = $pdo->query("
    SELECT users.id, users.full_name, users.email, users.phone, users.is_active,
           doctor_profiles.*
    FROM users
    INNER JOIN roles ON users.role_id = roles.id
    LEFT JOIN doctor_profiles ON doctor_profiles.user_id = users.id
    WHERE roles.name = 'doctor'
    ORDER BY users.id DESC
")->fetchAll();

$pageTitle = 'Manage Doctors';
$dashboardLayout = true;
require dirname(__DIR__, 2) . '/includes/header.php';
$flash = get_flash_message();

function doctor_field(array $doctor, array $keys, string $default = 'Not provided'): string
{
    foreach ($keys as $key) {
        if (isset($doctor[$key]) && $doctor[$key] !== '') {
            return (string) $doctor[$key];
        }
    }
    return $default;
}
?>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<div class="min-h-screen bg-slate-100 px-6 py-10">
    <div class="mx-auto max-w-7xl">
        <a href="<?= e(APP_URL) ?>/admin/index.php" class="text-sm font-semibold text-cyan-700">
            &larr; Back to Dashboard
        </a>

        <div class="my-6">
            <p class="text-sm font-bold uppercase tracking-widest text-cyan-700">Administration</p>
            <h1 class="mt-2 text-3xl font-extrabold text-slate-900">Manage Doctors</h1>
            <p class="mt-2 text-slate-600">Create and manage medical professional accounts.</p>
        </div>

        <?php if ($flash): ?>
            <div class="mb-5 rounded-lg p-4 text-sm <?= $flash['type'] === 'success' ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800' ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <section class="mb-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold text-slate-900">Create Doctor Account</h2>
            <p class="mt-1 text-sm text-slate-500">Create a login and professional profile for a doctor.</p>

            <form method="POST" class="mt-6 grid gap-5 md:grid-cols-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_doctor">

                <div>
                    <label class="mb-2 block text-sm font-semibold">Full Name *</label>
                    <input name="full_name" required maxlength="150" class="w-full rounded-lg border border-slate-300 px-4 py-3">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold">Email Address *</label>
                    <input type="email" name="email" required class="w-full rounded-lg border border-slate-300 px-4 py-3">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold">Phone Number</label>
                    <input name="phone" placeholder="+2547XXXXXXXX" class="w-full rounded-lg border border-slate-300 px-4 py-3">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold">Temporary Password *</label>
                    <input type="password" name="password" minlength="8" required class="w-full rounded-lg border border-slate-300 px-4 py-3">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold">Qualification *</label>
                    <input name="qualification" required placeholder="e.g. MBChB" class="w-full rounded-lg border border-slate-300 px-4 py-3">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold">Specialisation *</label>
                    <input name="specialization" required maxlength="120" placeholder="e.g. Cardiology" class="w-full rounded-lg border border-slate-300 px-4 py-3">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold">Years of Experience</label>
                    <input type="number" name="experience" min="0" class="w-full rounded-lg border border-slate-300 px-4 py-3">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold">Consultation Fee (KSh) *</label>
                    <input type="number" name="consultation_fee" min="0.01" step="0.01" required class="w-full rounded-lg border border-slate-300 px-4 py-3">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold">Professional Biography</label>
                    <textarea name="bio" rows="3" class="w-full rounded-lg border border-slate-300 px-4 py-3"></textarea>
                </div>

                <div class="md:col-span-2">
                    <button class="rounded-lg bg-slate-900 px-6 py-3 font-semibold text-white hover:bg-slate-700">
                        Create Doctor Account
                    </button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-6">
                <h2 class="text-lg font-bold">Registered Doctors</h2>
                <p class="mt-1 text-sm text-slate-500"><?= count($doctors) ?> doctor account(s)</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[850px] text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Doctor</th>
                            <th class="px-6 py-4">Qualification</th>
                            <th class="px-6 py-4">Experience</th>
                            <th class="px-6 py-4">Consultation Fee</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($doctors as $doctor): ?>
                            <tr>
                                <td class="px-6 py-5">
                                    <p class="font-semibold"><?= e($doctor['full_name']) ?></p>
                                    <p class="text-xs text-slate-500"><?= e($doctor['email']) ?></p>
                                </td>
                                <td class="px-6 py-5 text-sm"><?= e(doctor_field($doctor, ['qualification', 'qualifications'])) ?></td>
                                <td class="px-6 py-5 text-sm"><?= e(doctor_field($doctor, ['experience', 'experience_years', 'years_of_experience'])) ?></td>
                                <td class="px-6 py-5 text-sm">
                                    <?= isset($doctor['consultation_fee']) ? e(format_currency($doctor['consultation_fee'])) : 'Not provided' ?>
                                </td>
                                <td class="px-6 py-5">
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold <?= (int) $doctor['is_active'] === 1 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                        <?= (int) $doctor['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td class="px-6 py-5 text-right">
                                    <form method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="doctor_id" value="<?= e($doctor['id']) ?>">
                                        <input type="hidden" name="new_status" value="<?= (int) $doctor['is_active'] === 1 ? 0 : 1 ?>">
                                        <button class="rounded-lg border px-4 py-2 text-xs font-semibold <?= (int) $doctor['is_active'] === 1 ? 'border-red-200 text-red-700 hover:bg-red-50' : 'border-green-200 text-green-700 hover:bg-green-50' ?>">
                                            <?= (int) $doctor['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$doctors): ?>
                            <tr><td colspan="6" class="px-6 py-10 text-center text-slate-500">No doctors registered yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
