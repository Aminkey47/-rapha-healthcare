<?php
declare(strict_types=1);

$pageTitle = 'About Us';
$pageDescription = 'Learn about Rapha Healthcare, our mission and our approach to patient-focused care.';

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- About hero -->
<section class="relative isolate overflow-hidden bg-blue-950">

    <div class="absolute inset-0 -z-10">

       <img
    src="https://images.unsplash.com/photo-1586773860418-d37222d8fce3?auto=format&fit=crop&w=2000&q=85"
    alt="Modern hospital exterior"
    class="h-full w-full object-cover opacity-35"
>

        <div class="absolute inset-0 bg-gradient-to-r from-blue-950/95 via-blue-950/80 to-blue-950/45"></div>

    </div>

    <div class="relative mx-auto max-w-7xl px-6 py-28 lg:px-8 lg:py-36">

        <span class="font-semibold uppercase tracking-widest text-blue-200">
            Get to know us
        </span>

        <h1 class="mt-5 max-w-3xl text-4xl font-extrabold leading-tight text-white sm:text-5xl lg:text-6xl">
            About Rapha Healthcare
        </h1>

        <p class="mt-6 max-w-2xl text-lg leading-8 text-blue-100">
            We believe healthcare should be organised around people.
            Our goal is to make accessing and managing healthcare services
            a more convenient experience.
        </p>

        <a
            href="<?= e(APP_URL) ?>/services.php"
            class="mt-9 inline-flex rounded-lg bg-blue-600 px-7 py-3.5 font-semibold text-white transition hover:bg-blue-700"
        >
            Explore our services &rarr;
        </a>

    </div>

</section>


<!-- Who we are -->
<section class="bg-white px-6 py-20 lg:px-8">

    <div class="mx-auto grid max-w-7xl gap-14 lg:grid-cols-2 lg:items-center">

        <div>

            <span class="font-semibold uppercase tracking-widest text-blue-700">
                Who we are
            </span>

            <h2 class="mt-4 text-3xl font-bold leading-tight text-slate-900 sm:text-4xl">
                More than healthcare. A commitment to people.
            </h2>

            <p class="mt-6 leading-8 text-slate-600">
                Rapha Healthcare is a healthcare facility management
                platform designed to connect patients, doctors and
                administrators through a coordinated digital experience.
            </p>

            <p class="mt-5 leading-8 text-slate-600">
                We bring essential activities such as appointment
                management, medical records, prescriptions, notifications
                and payments into one organised system.
            </p>

            <p class="mt-5 leading-8 text-slate-600">
                Our approach is built around accessibility, organisation,
                responsible healthcare management and respect for every patient.
            </p>

        </div>

        <div class="relative">

            <!-- Existing doctor-and-patient photograph retained -->
            <img
                src="https://images.pexels.com/photos/39192384/pexels-photo-39192384/free-photo-of-doctor-consulting-patient-in-modern-office.jpeg?auto=compress&dpr=1&h=750&w=1260"
                alt="A doctor speaking with a patient during a consultation"
                class="h-[420px] w-full rounded-3xl object-cover shadow-xl"
            >

            <div class="absolute -bottom-6 -left-4 rounded-2xl bg-blue-700 p-6 text-white shadow-xl sm:-left-8">

                <p class="text-2xl font-bold">People first</p>

                <p class="mt-1 text-sm text-blue-100">
                    Care with purpose and compassion
                </p>

            </div>

        </div>

    </div>

</section>


<!-- Mission and vision -->
<section class="bg-slate-50 px-6 py-20 lg:px-8">

    <div class="mx-auto max-w-7xl">

        <div class="mb-12 text-center">

            <span class="font-semibold uppercase tracking-widest text-blue-700">
                Our direction
            </span>

            <h2 class="mt-3 text-3xl font-bold text-slate-900 sm:text-4xl">
                What guides us
            </h2>

        </div>

        <div class="grid gap-8 md:grid-cols-2">

            <article class="rounded-3xl bg-white p-9 shadow-sm">

                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-100 text-2xl font-bold text-blue-700">
                    M
                </div>

                <h3 class="mt-6 text-2xl font-bold text-slate-900">
                    Our Mission
                </h3>

                <p class="mt-4 leading-8 text-slate-600">
                    To support accessible and organised healthcare by
                    connecting patients, healthcare professionals and
                    facility administrators through reliable digital services.
                </p>

            </article>


            <article class="rounded-3xl bg-white p-9 shadow-sm">

                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-100 text-2xl font-bold text-blue-700">
                    V
                </div>

                <h3 class="mt-6 text-2xl font-bold text-slate-900">
                    Our Vision
                </h3>

                <p class="mt-4 leading-8 text-slate-600">
                    To contribute to a healthcare experience where
                    information, communication and essential services
                    are easier to access and manage.
                </p>

            </article>

        </div>

    </div>

</section>


<!-- Core values -->
<section class="bg-white px-6 py-20 lg:px-8">

    <div class="mx-auto max-w-7xl">

        <div class="text-center">

            <span class="font-semibold uppercase tracking-widest text-blue-700">
                Our principles
            </span>

            <h2 class="mt-3 text-3xl font-bold text-slate-900 sm:text-4xl">
                The values behind our work
            </h2>

        </div>


        <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">

            <article class="rounded-2xl border border-slate-100 p-7 transition hover:border-blue-200 hover:shadow-lg">
                <h3 class="text-xl font-bold text-blue-800">Compassion</h3>
                <p class="mt-3 leading-7 text-slate-600">
                    Treating every patient with dignity, empathy and respect.
                </p>
            </article>

            <article class="rounded-2xl border border-slate-100 p-7 transition hover:border-blue-200 hover:shadow-lg">
                <h3 class="text-xl font-bold text-blue-800">Integrity</h3>
                <p class="mt-3 leading-7 text-slate-600">
                    Valuing honesty, responsibility and trust in healthcare.
                </p>
            </article>

            <article class="rounded-2xl border border-slate-100 p-7 transition hover:border-blue-200 hover:shadow-lg">
                <h3 class="text-xl font-bold text-blue-800">Excellence</h3>
                <p class="mt-3 leading-7 text-slate-600">
                    Striving for quality and continuous improvement.
                </p>
            </article>

            <article class="rounded-2xl border border-slate-100 p-7 transition hover:border-blue-200 hover:shadow-lg">
                <h3 class="text-xl font-bold text-blue-800">Accessibility</h3>
                <p class="mt-3 leading-7 text-slate-600">
                    Making healthcare information and services easier to reach.
                </p>
            </article>

        </div>

    </div>

</section>


<!-- About CTA -->
<section class="bg-blue-800 px-6 py-16 text-center lg:px-8">

    <div class="mx-auto max-w-3xl">

        <h2 class="text-3xl font-bold text-white sm:text-4xl">
            Discover what Rapha can offer.
        </h2>

        <p class="mt-5 leading-7 text-blue-100">
            Explore our available healthcare services and take the next step.
        </p>

        <a
            href="<?= e(APP_URL) ?>/services.php"
            class="mt-8 inline-flex rounded-lg bg-white px-8 py-4 font-bold text-blue-800 transition hover:bg-blue-50"
        >
            View Our Services &rarr;
        </a>

    </div>

</section>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
