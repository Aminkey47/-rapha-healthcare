<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

$services = db()->query(
    "SELECT id, name, description, price
     FROM medical_services
     WHERE is_active = 1
     ORDER BY id ASC"
)->fetchAll();

$pageTitle = 'Our Services';
$pageDescription = 'Explore the healthcare services available at Rapha Healthcare.';

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Services hero -->
<section class="relative isolate overflow-hidden bg-blue-950">

    <div class="absolute inset-0 -z-10">

        <img
    src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&w=2000&q=85"
    alt="Modern hospital reception"
    class="h-full w-full object-cover opacity-35"
>

        <div class="absolute inset-0 bg-gradient-to-r from-blue-950/95 via-blue-950/80 to-blue-950/40"></div>

    </div>

    <div class="mx-auto max-w-7xl px-6 py-24 lg:px-8 lg:py-32">

        <span class="font-semibold uppercase tracking-widest text-blue-200">
            Healthcare services
        </span>

        <h1 class="mt-4 max-w-3xl text-4xl font-extrabold leading-tight text-white sm:text-5xl">
            Care and services designed around your wellbeing.
        </h1>

        <p class="mt-6 max-w-2xl text-lg leading-8 text-blue-100">
            Explore the healthcare services available at Rapha Healthcare.
            Find the service you need and take the next step towards
            managing your healthcare journey.
        </p>

        <a
            href="<?= e(APP_URL) ?>/about.php"
            class="mt-8 inline-flex rounded-lg bg-white px-7 py-3.5 font-semibold text-blue-800 transition hover:bg-blue-50"
        >
            About Rapha &rarr;
        </a>

    </div>

</section>


<!-- Services listing -->
<section class="bg-slate-50 px-6 py-20 lg:px-8">

    <div class="mx-auto max-w-7xl">

        <div class="mb-12 flex flex-col justify-between gap-5 sm:flex-row sm:items-end">

            <div>

                <span class="font-semibold uppercase tracking-widest text-blue-700">
                    Available services
                </span>

                <h2 class="mt-3 text-3xl font-bold text-slate-900 sm:text-4xl">
                    Explore our healthcare services
                </h2>

                <p class="mt-4 max-w-2xl leading-7 text-slate-600">
                    Browse the services currently available through our facility.
                </p>

            </div>

            <div class="rounded-xl bg-blue-100 px-5 py-3 text-blue-900">
                <span class="font-bold">
                    <?= count($services) ?>
                </span>
                <span class="ml-1 text-sm">
                    available services
                </span>
            </div>

        </div>


        <?php if (!empty($services)): ?>

            <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-3">

                <?php foreach ($services as $index => $service): ?>

                    <article class="group flex flex-col overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:border-blue-200 hover:shadow-xl">

                        <div class="flex h-36 items-center justify-center bg-gradient-to-br from-blue-950 to-blue-600">

                            <div class="flex h-16 w-16 items-center justify-center rounded-2xl border border-white/30 bg-white/15 text-4xl font-bold text-white">
                                +
                            </div>

                        </div>

                        <div class="flex flex-grow flex-col p-7">

                            <div class="flex items-center justify-between">

                                <span class="text-sm font-semibold text-slate-400">
                                    SERVICE <?= e((string) ($index + 1)) ?>
                                </span>

                                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                                    Available
                                </span>

                            </div>


                            <h3 class="mt-5 text-xl font-bold text-slate-900">
                                <?= e($service['name']) ?>
                            </h3>


                            <p class="mt-3 flex-grow leading-7 text-slate-600">
                                <?= e(
                                    $service['description'] !== null && trim($service['description']) !== ''
                                        ? $service['description']
                                        : 'Contact our facility for more information about this service.'
                                ) ?>
                            </p>


                            <div class="mt-7 border-t border-slate-100 pt-5">

                                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                                    Service fee
                                </p>

                                <p class="mt-1 text-xl font-bold text-blue-800">
                                    <?= e(format_currency($service['price'])) ?>
                                </p>

                                <a
                                    href="<?= e(APP_URL) ?>/auth/register.php"
                                    class="mt-6 flex w-full items-center justify-center rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white transition hover:bg-blue-800"
                                >
                                    Get Started
                                    <span class="ml-2">&rarr;</span>
                                </a>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="rounded-2xl border border-slate-200 bg-white px-6 py-16 text-center">

                <h3 class="text-xl font-bold text-slate-900">
                    No services currently available
                </h3>

                <p class="mt-3 text-slate-600">
                    Please check again later or contact our facility for assistance.
                </p>

            </div>

        <?php endif; ?>

    </div>

</section>


<!-- Booking information -->
<section class="bg-white px-6 py-20 lg:px-8">

    <div class="mx-auto grid max-w-7xl gap-10 rounded-3xl bg-blue-50 p-8 md:grid-cols-2 md:items-center md:p-12">

        <div>

            <span class="font-semibold uppercase tracking-widest text-blue-700">
                Your next step
            </span>

            <h2 class="mt-4 text-3xl font-bold leading-tight text-slate-900">
                Found the service you need?
            </h2>

            <p class="mt-5 leading-8 text-slate-600">
                Create a patient account to access the appointment booking
                system, manage your requests and follow their progress.
            </p>

        </div>

        <div class="flex flex-col gap-4 sm:flex-row md:justify-end">

            <a
                href="<?= e(APP_URL) ?>/auth/register.php"
                class="rounded-lg bg-blue-700 px-7 py-4 text-center font-semibold text-white transition hover:bg-blue-800"
            >
                Register as a Patient
            </a>

            <a
                href="<?= e(APP_URL) ?>/index.php"
                class="rounded-lg border border-blue-200 bg-white px-7 py-4 text-center font-semibold text-blue-800 transition hover:bg-blue-100"
            >
                Back to Home
            </a>

        </div>

    </div>

</section>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
