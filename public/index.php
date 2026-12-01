<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

$statement = db()->query(
    "SELECT id, name, description, price
     FROM medical_services
     WHERE is_active = 1
     ORDER BY id ASC
     LIMIT 3"
);

$featuredServices = $statement->fetchAll();

$pageTitle = 'Home';
$pageDescription = 'Welcome to Rapha Healthcare. Explore our healthcare services and patient-centred digital care.';

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Home hero -->
<section class="relative isolate min-h-[620px] overflow-hidden bg-blue-950">

    <div class="absolute inset-0">
        <img
            src="https://www.elevancehealth.com/content/dam/elevance-health-non-index/articles/think-anthem-assets/NCQA_2024.jpg"
            alt="Smiling nurse talking with a patient during a healthcare consultation"
            class="h-full w-full object-cover object-center"
        >

        <div class="absolute inset-0 bg-gradient-to-r from-blue-950/95 via-blue-950/75 to-blue-950/30"></div>
    </div>

    <div class="relative mx-auto flex min-h-[620px] max-w-7xl items-center px-6 py-24 lg:px-8">

        <div class="max-w-3xl">

            <span class="inline-block rounded-full border border-blue-200/40 bg-white/10 px-5 py-2 text-sm font-semibold uppercase tracking-widest text-blue-100">
                Welcome to Rapha Healthcare
            </span>

            <h1 class="mt-7 text-4xl font-extrabold leading-tight text-white sm:text-5xl lg:text-7xl">
                Your health deserves
                <span class="text-blue-300">exceptional care.</span>
            </h1>

            <p class="mt-7 max-w-2xl text-lg leading-8 text-blue-100">
                Discover accessible healthcare services, connect with
                healthcare professionals and manage your healthcare journey
                through one convenient platform.
            </p>

            <div class="mt-10 flex flex-col gap-4 sm:flex-row">

                <a
                    href="<?= e(APP_URL) ?>/auth/register.php"
                    class="rounded-lg bg-blue-600 px-8 py-4 text-center font-bold text-white shadow-lg transition hover:bg-blue-700"
                >
                    Get Started &rarr;
                </a>

                <a
                    href="<?= e(APP_URL) ?>/services.php"
                    class="rounded-lg border border-white/60 bg-white/10 px-8 py-4 text-center font-semibold text-white backdrop-blur-sm transition hover:bg-white hover:text-blue-900"
                >
                    Explore Our Services
                </a>

            </div>

        </div>

    </div>

</section>


<!-- Welcome section -->
<section class="bg-white px-6 py-20 lg:px-8">

    <div class="mx-auto grid max-w-7xl gap-14 lg:grid-cols-2 lg:items-center">

        <div>

            <span class="font-semibold uppercase tracking-widest text-blue-700">
                About Rapha Healthcare
            </span>

            <h2 class="mt-4 text-3xl font-bold leading-tight text-slate-900 sm:text-4xl">
                Healthcare management with people at its heart.
            </h2>

            <p class="mt-6 leading-8 text-slate-600">
                Rapha Healthcare is designed to bring patients, doctors
                and administrators together through an organised digital
                healthcare experience.
            </p>

            <p class="mt-4 leading-8 text-slate-600">
                From appointment booking to medical records and payments,
                our platform makes essential healthcare activities easier
                to manage.
            </p>

            <a
                href="<?= e(APP_URL) ?>/about.php"
                class="mt-8 inline-flex font-bold text-blue-700 hover:text-blue-900"
            >
                Learn more about us &rarr;
            </a>

        </div>

        <div class="overflow-hidden rounded-3xl shadow-xl">

            <img
                src="https://cdn-m1.pri-med.com/-/media/2026/virtual-conference/april%20pcn/april-pcn-overview-500-500.jpg?h=500&hash=24F413150014D89EA92B57436A06F391&la=en&rev=ab941039a55241abb7f7b53d323fda35&w=500"
                alt="Smiling nurse having a friendly conversation with a patient"
                class="h-[420px] w-full object-cover object-center"
            >

        </div>

    </div>

</section>


<!-- Featured services -->
<section class="bg-slate-50 px-6 py-20 lg:px-8">

    <div class="mx-auto max-w-7xl">

        <div class="text-center">

            <span class="font-semibold uppercase tracking-widest text-blue-700">
                What we offer
            </span>

            <h2 class="mt-3 text-3xl font-bold text-slate-900 sm:text-4xl">
                Explore our healthcare services
            </h2>

            <p class="mx-auto mt-4 max-w-2xl leading-7 text-slate-600">
                Discover some of the healthcare services available through
                Rapha Healthcare.
            </p>

        </div>


        <?php if (!empty($featuredServices)): ?>

            <div class="mt-12 grid gap-7 md:grid-cols-3">

                <?php foreach ($featuredServices as $service): ?>

                    <article class="rounded-2xl border border-slate-100 bg-white p-8 shadow-sm transition hover:-translate-y-1 hover:shadow-xl">

                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-100 text-2xl font-bold text-blue-700">
                            +
                        </div>

                        <h3 class="mt-6 text-xl font-bold text-slate-900">
                            <?= e($service['name']) ?>
                        </h3>

                        <p class="mt-3 leading-7 text-slate-600">
                            <?= e(
                                $service['description'] !== null && trim($service['description']) !== ''
                                    ? $service['description']
                                    : 'Contact our facility for more information about this service.'
                            ) ?>
                        </p>

                        <p class="mt-5 font-bold text-blue-800">
                            <?= e(format_currency($service['price'])) ?>
                        </p>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p class="mt-10 text-center text-slate-600">
                Our healthcare services will be available shortly.
            </p>

        <?php endif; ?>


        <div class="mt-12 text-center">

            <a
                href="<?= e(APP_URL) ?>/services.php"
                class="inline-flex rounded-lg bg-blue-700 px-8 py-4 font-semibold text-white transition hover:bg-blue-800"
            >
                View All Services &rarr;
            </a>

        </div>

    </div>

</section>


<!-- Why choose us -->
<section class="bg-white px-6 py-20 lg:px-8">

    <div class="mx-auto max-w-7xl">

        <div class="text-center">

            <span class="font-semibold uppercase tracking-widest text-blue-700">
                Our commitment
            </span>

            <h2 class="mt-3 text-3xl font-bold text-slate-900 sm:text-4xl">
                A better organised healthcare experience
            </h2>

        </div>

        <div class="mt-12 grid gap-7 md:grid-cols-3">

            <article class="rounded-2xl border border-slate-100 p-8">
                <h3 class="text-xl font-bold text-blue-800">Patient focused</h3>
                <p class="mt-4 leading-7 text-slate-600">
                    An organised experience designed around patient needs
                    and convenience.
                </p>
            </article>

            <article class="rounded-2xl border border-slate-100 p-8">
                <h3 class="text-xl font-bold text-blue-800">Connected care</h3>
                <p class="mt-4 leading-7 text-slate-600">
                    Bringing patients and healthcare professionals together
                    through coordinated services.
                </p>
            </article>

            <article class="rounded-2xl border border-slate-100 p-8">
                <h3 class="text-xl font-bold text-blue-800">Convenient management</h3>
                <p class="mt-4 leading-7 text-slate-600">
                    Manage appointments, medical information and payments
                    through one platform.
                </p>
            </article>

        </div>

    </div>

</section>


<!-- Call to action -->
<section class="bg-blue-900 px-6 py-16 text-center lg:px-8">

    <div class="mx-auto max-w-3xl">

        <h2 class="text-3xl font-bold text-white sm:text-4xl">
            Take the next step in your healthcare journey.
        </h2>

        <p class="mt-5 leading-8 text-blue-100">
            Create your patient account and explore the services available
            through Rapha Healthcare.
        </p>

        <a
            href="<?= e(APP_URL) ?>/auth/register.php"
            class="mt-8 inline-flex rounded-lg bg-white px-8 py-4 font-bold text-blue-900 transition hover:bg-blue-50"
        >
            Register Today &rarr;
        </a>

    </div>

</section>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
