<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/role-guard.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

require_role('doctor');

$doctor_id = current_user_id();
$pdo = db();

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        u.id,
        u.full_name,
        u.email,
        u.phone,
        pp.date_of_birth,
        pp.gender,
        pp.blood_group,
        pp.address,
        COUNT(a.id) AS appointment_count,
        MAX(a.appointment_date) AS last_appointment
    FROM appointments a
    INNER JOIN users u ON u.id = a.patient_id
    LEFT JOIN patient_profiles pp ON pp.user_id = u.id
    WHERE a.doctor_id = :doctor_id
";

$params = ['doctor_id' => $doctor_id];

if ($search !== '') {
    $sql .= "
        AND (
            u.full_name LIKE :search_name
            OR u.email LIKE :search_email
            OR u.phone LIKE :search_phone
        )
    ";

    $term = '%' . $search . '%';

    $params['search_name'] = $term;
    $params['search_email'] = $term;
    $params['search_phone'] = $term;
}

$sql .= "
    GROUP BY
        u.id, u.full_name, u.email, u.phone,
        pp.date_of_birth, pp.gender, pp.blood_group, pp.address
    ORDER BY u.full_name ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll();

$countStmt = $pdo->prepare(
    "SELECT COUNT(DISTINCT patient_id)
     FROM appointments
     WHERE doctor_id = :doctor_id"
);
$countStmt->execute(['doctor_id' => $doctor_id]);
$totalPatients = (int) $countStmt->fetchColumn();

$initials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $result = '';

    foreach (array_slice($parts ?: [], 0, 2) as $part) {
        $result .= strtoupper(substr($part, 0, 1));
    }

    return $result ?: 'P';
};

$page_title = 'My Patients';
require __DIR__ . '/header.php';
?>

<section class="patients-page">

    <div class="patients-welcome">
        <div>
            <span class="patients-eyebrow">PATIENT MANAGEMENT</span>
            <h2>My Patients</h2>
            <p>Manage your patients, review their medical history and monitor their care.</p>
        </div>

        <div class="patients-total-card">
            <span class="patients-total-icon">♙</span>
            <div>
                <strong><?= $totalPatients ?></strong>
                <span>Total patients</span>
            </div>
        </div>
    </div>

    <div class="patients-summary-grid">
        <div class="patients-summary-card">
            <span class="summary-icon">♙</span>
            <div>
                <span class="summary-label">Total patients</span>
                <strong><?= $totalPatients ?></strong>
                <small>Patients assigned to you</small>
            </div>
        </div>

        <div class="patients-summary-card">
            <span class="summary-icon">⌕</span>
            <div>
                <span class="summary-label">Search results</span>
                <strong><?= count($patients) ?></strong>
                <small><?= $search !== '' ? 'Matching patients' : 'Currently displayed' ?></small>
            </div>
        </div>
    </div>

    <div class="patients-directory">

        <div class="patients-directory-heading">
            <div>
                <h3>Patient directory</h3>
                <p>View and manage patients who have appointments with you.</p>
            </div>
        </div>

        <form method="GET" action="" class="patients-search-form">
            <div class="patients-search-box">
                <span>⌕</span>
                <input
                    type="search"
                    name="search"
                    value="<?= e($search) ?>"
                    placeholder="Search by patient name, email or phone..."
                >
            </div>

            <button type="submit" class="patients-search-button">
                Search
            </button>

            <?php if ($search !== ''): ?>
                <a href="patients.php" class="patients-clear-button">Clear</a>
            <?php endif; ?>
        </form>

        <?php if (!$patients): ?>

            <div class="patients-empty-state">
                <div class="empty-icon">♙</div>

                <?php if ($search !== ''): ?>
                    <h3>No matching patients</h3>
                    <p>Try searching with another name, email address or phone number.</p>
                <?php else: ?>
                    <h3>No patients yet</h3>
                    <p>Patients assigned to your appointments will appear here.</p>
                <?php endif; ?>
            </div>

        <?php else: ?>

            <div class="patients-list">

                <div class="patients-list-header">
                    <span>Patient</span>
                    <span>Contact information</span>
                    <span>Blood group</span>
                    <span>Appointments</span>
                    <span>Last appointment</span>
                    <span>Action</span>
                </div>

                <?php foreach ($patients as $patient): ?>

                    <div class="patient-row">

                        <div class="patient-identity">
                            <div class="patient-avatar">
                                <?= e($initials($patient['full_name'])) ?>
                            </div>

                            <div>
                                <strong><?= e($patient['full_name']) ?></strong>
                                <span>
                                    <?= e(ucfirst($patient['gender'] ?? 'Not provided')) ?>
                                    <?php if ($patient['date_of_birth']): ?>
                                        · <?= e(date('d M Y', strtotime($patient['date_of_birth']))) ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>

                        <div class="patient-contact">
                            <span><?= e($patient['email']) ?></span>
                            <small><?= e($patient['phone'] ?? 'No phone provided') ?></small>
                        </div>

                        <div>
                            <span class="patient-blood-group">
                                <?= e($patient['blood_group'] ?? 'Not provided') ?>
                            </span>
                        </div>

                        <div class="patient-appointment-count">
                            <?= (int) $patient['appointment_count'] ?>
                        </div>

                        <div class="patient-last-appointment">
                            <?= $patient['last_appointment']
                                ? e(date('d M Y', strtotime($patient['last_appointment'])))
                                : '—' ?>
                        </div>

                        <div>
                            <a
                                href="patient-view.php?id=<?= (int) $patient['id'] ?>"
                                class="patient-view-button"
                            >
                                View Patient <span>→</span>
                            </a>
                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <div class="patients-directory-footer">
            Showing <?= count($patients) ?> of <?= $totalPatients ?> patients
        </div>

    </div>

</section>

<?php require __DIR__ . '/footer.php'; ?>
