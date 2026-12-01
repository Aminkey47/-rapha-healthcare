<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';

$page_title = 'My Profile';
require_once __DIR__ . '/header.php';

$patient_id = current_user_id();

$errors = [];
$success = '';

$statement = db()->prepare(
    "SELECT
        u.full_name,
        u.email,
        u.phone,
        pp.date_of_birth,
        pp.gender,
        pp.address,
        pp.blood_group,
        pp.emergency_contact
     FROM users u
     LEFT JOIN patient_profiles pp ON pp.user_id = u.id
     WHERE u.id = :patient_id
     LIMIT 1"
);

$statement->execute(['patient_id' => $patient_id]);
$profile = $statement->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    $profile = [
        'full_name' => '',
        'email' => '',
        'phone' => '',
        'date_of_birth' => '',
        'gender' => '',
        'address' => '',
        'blood_group' => '',
        'emergency_contact' => ''
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();

    $full_name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $date_of_birth = trim($_POST['date_of_birth'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $blood_group = trim($_POST['blood_group'] ?? '');
    $emergency_contact = trim($_POST['emergency_contact'] ?? '');

    if ($full_name === '' || strlen($full_name) > 150) {
        $errors[] = 'Please enter a valid full name.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($phone !== '' && strlen($phone) > 20) {
        $errors[] = 'Your phone number is too long.';
    }

    if ($date_of_birth !== '') {
        $dateObject = DateTime::createFromFormat('Y-m-d', $date_of_birth);

        if (
            !$dateObject ||
            $dateObject->format('Y-m-d') !== $date_of_birth ||
            $date_of_birth > date('Y-m-d')
        ) {
            $errors[] = 'Please enter a valid date of birth.';
        }
    }

    if (!in_array($gender, ['', 'male', 'female', 'other'], true)) {
        $errors[] = 'Please select a valid gender.';
    }

    if (!in_array($blood_group, ['', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], true)) {
        $errors[] = 'Please select a valid blood group.';
    }

    if (strlen($emergency_contact) > 20) {
        $errors[] = 'Emergency contact number is too long.';
    }

    if (strlen($address) > 5000) {
        $errors[] = 'Your address is too long.';
    }

    if (empty($errors)) {
        try {
            $duplicate = db()->prepare(
                'SELECT id FROM users
                 WHERE email = :email AND id != :patient_id
                 LIMIT 1'
            );

            $duplicate->execute([
                'email' => $email,
                'patient_id' => $patient_id
            ]);

            if ($duplicate->fetch()) {
                $errors[] = 'This email address is already in use.';
            } else {
                db()->beginTransaction();

                $updateUser = db()->prepare(
                    'UPDATE users
                     SET full_name = :full_name,
                         email = :email,
                         phone = :phone
                     WHERE id = :patient_id'
                );

                $updateUser->execute([
                    'full_name' => $full_name,
                    'email' => $email,
                    'phone' => $phone !== '' ? $phone : null,
                    'patient_id' => $patient_id
                ]);

                $updateProfile = db()->prepare(
                    "INSERT INTO patient_profiles
                        (user_id, date_of_birth, gender, address, blood_group, emergency_contact)
                     VALUES
                        (:user_id, :date_of_birth, :gender, :address, :blood_group, :emergency_contact)
                     ON DUPLICATE KEY UPDATE
                        date_of_birth = VALUES(date_of_birth),
                        gender = VALUES(gender),
                        address = VALUES(address),
                        blood_group = VALUES(blood_group),
                        emergency_contact = VALUES(emergency_contact)"
                );

                $updateProfile->execute([
                    'user_id' => $patient_id,
                    'date_of_birth' => $date_of_birth !== '' ? $date_of_birth : null,
                    'gender' => $gender !== '' ? $gender : null,
                    'address' => $address !== '' ? $address : null,
                    'blood_group' => $blood_group !== '' ? $blood_group : null,
                    'emergency_contact' => $emergency_contact !== '' ? $emergency_contact : null
                ]);

                db()->commit();

                $_SESSION['user_name'] = $full_name;
                $_SESSION['user_email'] = $email;

                $success = 'Your profile has been updated successfully.';

                $profile = [
                    'full_name' => $full_name,
                    'email' => $email,
                    'phone' => $phone,
                    'date_of_birth' => $date_of_birth,
                    'gender' => $gender,
                    'address' => $address,
                    'blood_group' => $blood_group,
                    'emergency_contact' => $emergency_contact
                ];
            }

        } catch (Throwable $exception) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }

            error_log('Patient profile update failed: ' . $exception->getMessage());
            $errors[] = 'Unable to update your profile. Please try again.';
        }
    }
}
?>

<div class="page-intro">
    <div>
        <span class="section-eyebrow">PERSONAL INFORMATION</span>
        <h2>My Profile</h2>
        <p>Keep your contact details and health information up to date.</p>
    </div>
</div>

<?php if ($success): ?>
    <div class="success-alert"><?= e($success) ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="form-alert">
        <?php foreach ($errors as $error): ?>
            <p><?= e($error) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="form-panel">

    <div class="form-panel-heading">
        <div class="profile-avatar-large">
            <?= e(strtoupper(substr($profile['full_name'], 0, 1))) ?>
        </div>

        <div>
            <h3><?= e($profile['full_name']) ?></h3>
            <p>Patient account information</p>
        </div>
    </div>

    <form method="POST" class="patient-form">
        <?= csrf_field() ?>

        <h3 class="form-section-title">Personal Details</h3>

        <div class="form-grid">

            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    maxlength="150"
                    value="<?= e($profile['full_name']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email Address *</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="150"
                    value="<?= e($profile['email']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    maxlength="20"
                    value="<?= e($profile['phone'] ?? '') ?>"
                >
            </div>

            <div class="form-group">
                <label for="date_of_birth">Date of Birth</label>
                <input
                    type="date"
                    id="date_of_birth"
                    name="date_of_birth"
                    max="<?= e(date('Y-m-d')) ?>"
                    value="<?= e($profile['date_of_birth'] ?? '') ?>"
                >
            </div>

            <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender">
                    <option value="">Select gender</option>
                    <option value="male" <?= ($profile['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                    <option value="female" <?= ($profile['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                    <option value="other" <?= ($profile['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                </select>
            </div>

            <div class="form-group">
                <label for="blood_group">Blood Group</label>
                <select id="blood_group" name="blood_group">
                    <option value="">Select blood group</option>
                    <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $group): ?>
                        <option value="<?= e($group) ?>" <?= ($profile['blood_group'] ?? '') === $group ? 'selected' : '' ?>>
                            <?= e($group) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group form-full">
                <label for="address">Residential Address</label>
                <textarea
                    id="address"
                    name="address"
                    rows="3"
                ><?= e($profile['address'] ?? '') ?></textarea>
            </div>

            <div class="form-group form-full">
                <label for="emergency_contact">Emergency Contact Number</label>
                <input
                    type="tel"
                    id="emergency_contact"
                    name="emergency_contact"
                    maxlength="20"
                    value="<?= e($profile['emergency_contact'] ?? '') ?>"
                >
            </div>

        </div>

        <div class="form-actions">
            <button type="submit" class="btn-primary">
                Save Changes
                <span>→</span>
            </button>
        </div>

    </form>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
