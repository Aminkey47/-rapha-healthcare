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
$editService = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();

    $action = $_POST['action'] ?? '';

    if ($action === 'save_service') {
        $id = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = trim($_POST['price'] ?? '');

        if ($name === '' || mb_strlen($name) > 150) {
            $errors[] = 'Enter a valid service name (maximum 150 characters).';
        }

        if (!is_valid_amount($price)) {
            $errors[] = 'Enter a valid price greater than zero.';
        }

        if (!$errors) {
            if ($id) {
                $statement = $pdo->prepare("
                    UPDATE medical_services
                    SET name = :name, description = :description, price = :price
                    WHERE id = :id
                ");
                $statement->execute([
                    'name' => $name,
                    'description' => $description,
                    'price' => $price,
                    'id' => $id
                ]);

                set_flash_message('success', 'Service updated successfully.');
            } else {
                $statement = $pdo->prepare("
                    INSERT INTO medical_services (name, description, price)
                    VALUES (:name, :description, :price)
                ");
                $statement->execute([
                    'name' => $name,
                    'description' => $description,
                    'price' => $price
                ]);

                set_flash_message('success', 'New service added successfully.');
            }

            redirect(APP_URL . '/admin/manage-services.php');
        }
    }

    if ($action === 'toggle_service') {
        $id = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);
        $status = filter_input(INPUT_POST, 'new_status', FILTER_VALIDATE_INT);

        if ($id && in_array($status, [0, 1], true)) {
            $statement = $pdo->prepare("
                UPDATE medical_services SET is_active = :status WHERE id = :id
            ");
            $statement->execute(['status' => $status, 'id' => $id]);
            set_flash_message('success', 'Service status updated.');
        } else {
            set_flash_message('error', 'Invalid service action.');
        }

        redirect(APP_URL . '/admin/manage-services.php');
    }
}

if (isset($_GET['edit'])) {
    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

    if ($editId) {
        $statement = $pdo->prepare("SELECT * FROM medical_services WHERE id = :id LIMIT 1");
        $statement->execute(['id' => $editId]);
        $editService = $statement->fetch() ?: null;
    }
}

$services = $pdo->query("
    SELECT id, name, description, price, is_active
    FROM medical_services
    ORDER BY id DESC
")->fetchAll();

$pageTitle = 'Manage Services';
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
            <h1 class="mt-2 text-3xl font-extrabold text-slate-900">Manage Services</h1>
            <p class="mt-2 text-slate-600">Add, update and manage healthcare services.</p>
        </div>

        <?php if ($flash): ?>
            <div class="mb-5 rounded-lg p-4 text-sm <?= $flash['type'] === 'success' ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800' ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-800">
                <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <section class="mb-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold"><?= $editService ? 'Edit Service' : 'Add New Service' ?></h2>

            <form method="POST" class="mt-5 grid gap-5 md:grid-cols-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_service">
                <input type="hidden" name="service_id" value="<?= e($editService['id'] ?? '') ?>">

                <div>
                    <label class="mb-2 block text-sm font-semibold">Service Name *</label>
                    <input name="name" required maxlength="150" value="<?= e($editService['name'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-4 py-3">
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold">Price (KSh) *</label>
                    <input type="number" name="price" min="0.01" step="0.01" required value="<?= e($editService['price'] ?? '') ?>" class="w-full rounded-lg border border-slate-300 px-4 py-3">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-2 block text-sm font-semibold">Description</label>
                    <textarea name="description" rows="3" class="w-full rounded-lg border border-slate-300 px-4 py-3"><?= e($editService['description'] ?? '') ?></textarea>
                </div>

                <div class="flex flex-wrap gap-3 md:col-span-2">
                    <button class="rounded-lg bg-slate-900 px-6 py-3 font-semibold text-white hover:bg-slate-700">
                        <?= $editService ? 'Save Changes' : 'Add Service' ?>
                    </button>

                    <?php if ($editService): ?>
                        <a href="<?= e(APP_URL) ?>/admin/manage-services.php" class="rounded-lg border border-slate-300 px-6 py-3 text-sm font-semibold text-slate-700">Cancel Editing</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 p-6">
                <h2 class="text-lg font-bold">Healthcare Services</h2>
                <p class="mt-1 text-sm text-slate-500"><?= count($services) ?> service(s) listed</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[750px] text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Service</th>
                            <th class="px-6 py-4">Description</th>
                            <th class="px-6 py-4">Price</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($services as $service): ?>
                            <tr>
                                <td class="px-6 py-5 font-semibold"><?= e($service['name']) ?></td>
                                <td class="max-w-sm px-6 py-5 text-sm text-slate-600"><?= e($service['description'] ?: 'No description') ?></td>
                                <td class="px-6 py-5 text-sm font-semibold"><?= e(format_currency($service['price'])) ?></td>
                                <td class="px-6 py-5">
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold <?= (int) $service['is_active'] === 1 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                        <?= (int) $service['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td class="px-6 py-5 text-right">
                                    <div class="flex justify-end gap-2">
                                        <a href="?edit=<?= e($service['id']) ?>" class="rounded-lg border border-cyan-200 px-3 py-2 text-xs font-semibold text-cyan-700 hover:bg-cyan-50">Edit</a>
                                        <form method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_service">
                                            <input type="hidden" name="service_id" value="<?= e($service['id']) ?>">
                                            <input type="hidden" name="new_status" value="<?= (int) $service['is_active'] === 1 ? 0 : 1 ?>">
                                            <button class="rounded-lg border px-3 py-2 text-xs font-semibold <?= (int) $service['is_active'] === 1 ? 'border-red-200 text-red-700' : 'border-green-200 text-green-700' ?>">
                                                <?= (int) $service['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$services): ?>
                            <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">No services found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
