<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

require_role('doctor');

$doctor_id = current_user_id();
$pdo = db();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();

    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $experience = filter_var($_POST['years_experience'] ?? '0', FILTER_VALIDATE_INT);
    $bio = trim($_POST['bio'] ?? '');
    $fee = filter_var($_POST['consultation_fee'] ?? '', FILTER_VALIDATE_FLOAT);

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid name and email address.';
    } elseif ($specialization === '' || $experience === false || $experience < 0 || $fee === false || $fee < 0) {
        $error = 'Check your professional details and consultation fee.';
    } else {
        try {
            $pdo->beginTransaction();

            $user_stmt = $pdo->prepare(
                "UPDATE users
                 SET full_name = :name, email = :email, phone = :phone
                 WHERE id = :id"
            );
            $user_stmt->execute([
                'name' => $name,
                'email' => $email,
                'phone' => $phone ?: null,
                'id' => $doctor_id
            ]);

            $profile_stmt = $pdo->prepare(
                "INSERT INTO doctor_profiles
                 (user_id, specialization, qualification, years_experience, bio, consultation_fee)
                 VALUES
                 (:id, :specialization, :qualification, :experience, :bio, :fee)
                 ON DUPLICATE KEY UPDATE
                    specialization = VALUES(specialization),
                    qualification = VALUES(qualification),
                    years_experience = VALUES(years_experience),
                    bio = VALUES(bio),
                    consultation_fee = VALUES(consultation_fee)"
            );
            $profile_stmt->execute([
                'id' => $doctor_id,
                'specialization' => $specialization,
                'qualification' => $qualification ?: null,
                'experience' => $experience,
                'bio' => $bio ?: null,
                'fee' => $fee
            ]);

            $pdo->commit();

            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;

            $message = 'Your profile has been updated.';
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($exception->getCode() === '23000') {
                $error = 'That email address is already in use.';
            } else {
                error_log('Doctor profile update failed: ' . $exception->getMessage());
                $error = 'Unable to update your profile.';
            }
        }
    }
}

$stmt = $pdo->prepare(
    "SELECT u.full_name, u.email, u.phone,
            dp.specialization, dp.qualification,
            dp.years_experience, dp.bio, dp.consultation_fee
     FROM users u
     LEFT JOIN doctor_profiles dp ON dp.user_id = u.id
     WHERE u.id = :id AND u.role_id = 2
     LIMIT 1"
);
$stmt->execute(['id' => $doctor_id]);
$profile = $stmt->fetch();

if (!$profile) {
    http_response_code(404);
    exit('Doctor profile not found.');
}

$page_title = 'My Profile';
require __DIR__ . '/header.php';
?>

<section class="dashboard-panel">
    <div class="panel-heading">
        <div>
            <h2>Professional profile</h2>
            <p>Manage your account and professional information.</p>
        </div>
    </div>

    <?php if ($message): ?>
        <p class="dashboard-alert"><?= e($message) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="dashboard-alert dashboard-alert-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="POST" class="doctor-form">
        <?= csrf_field() ?>

        <label for="full_name">Full name</label>
        <input type="text" id="full_name" name="full_name"
               value="<?= e($profile['full_name']) ?>" maxlength="150" required>

        <label for="email">Email address</label>
        <input type="email" id="email" name="email"
               value="<?= e($profile['email']) ?>" maxlength="150" required>

        <label for="phone">Phone number</label>
        <input type="text" id="phone" name="phone"
               value="<?= e($profile['phone'] ?? '') ?>" maxlength="20">

        <label for="specialization">Specialization</label>
        <input type="text" id="specialization" name="specialization"
               value="<?= e($profile['specialization'] ?? '') ?>" maxlength="120" required>

        <label for="qualification">Qualification</label>
        <input type="text" id="qualification" name="qualification"
               value="<?= e($profile['qualification'] ?? '') ?>" maxlength="150">

        <label for="years_experience">Years of experience</label>
        <input type="number" id="years_experience" name="years_experience"
               min="0" value="<?= e($profile['years_experience'] ?? 0) ?>" required>

        <label for="consultation_fee">Consultation fee (KSh)</label>
        <input type="number" id="consultation_fee" name="consultation_fee"
               min="0" step="0.01"
               value="<?= e($profile['consultation_fee'] ?? '0.00') ?>" required>

        <label for="bio">Professional biography</label>
        <textarea id="bio" name="bio" rows="5"><?= e($profile['bio'] ?? '') ?></textarea>

        <button type="submit">Save profile changes</button>
    </form>
</section>

<?php require __DIR__ . '/footer.php'; ?>
