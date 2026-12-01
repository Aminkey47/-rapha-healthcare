<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$pageTitle = 'Our Doctors';
$pageDescription = 'Meet the healthcare team behind Rapha Healthcare and book an appointment with us.';

$teamImage = 'https://vstatic.vietnam.vn/vietnam/resource/IMAGE/2026/02/16/1771236602330_img-5420.jpeg';

// A separate image for the top hero section.
$heroImage = 'https://images.unsplash.com/photo-1551601651-2a8555f1a136?auto=format&fit=crop&w=2000&q=85';

$appointmentUrl = has_role('patient')
    ? APP_URL . '/patient/appointments.php'
    : APP_URL . '/auth/login.php?redirect=patient/appointments.php';

require dirname(__DIR__) . '/includes/header.php';
?>

<!-- Hero section -->
<section class="relative isolate min-h-[520px] overflow-hidden bg-slate-950">
    <div class="absolute inset-0">
        <img
            src="<?= e($heroImage) ?>"
            alt="Healthcare professionals providing quality medical care"
            class="h-full w-full object-cover object-center"
        >
        <div class="absolute inset-0 bg-gradient-to-r from-slate-950/95 via-slate-950/75 to-slate-950/30"></div>
    </div>

    <div class="relative mx-auto flex min-h-[520px] max-w-7xl items-center px-6 py-20 lg:px-8">
        <div class="max-w-2xl">
            <p class="mb-5 text-sm font-bold uppercase tracking-[0.25em] text-cyan-300">
                Rapha Healthcare
            </p>

            <h1 class="text-4xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl lg:text-6xl">
                Expert Care.
                <span class="text-cyan-300">Compassionate Hearts.</span>
            </h1>

            <p class="mt-6 max-w-xl text-lg leading-8 text-slate-200">
                Your health deserves attention, understanding and professional care.
                At Rapha Healthcare, we put your wellbeing at the centre of everything we do.
            </p>

            <div class="mt-9">
                <a
                    href="<?= e($appointmentUrl) ?>"
                    class="inline-flex items-center justify-center rounded-lg bg-cyan-500 px-7 py-4 text-sm font-bold text-white shadow-lg transition hover:bg-cyan-600"
                >
                    Book an Appointment
                    <span class="ml-3" aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Introduction -->
<section class="bg-white px-6 py-20">
    <div class="mx-auto max-w-4xl text-center">
        <p class="text-sm font-bold uppercase tracking-[0.2em] text-cyan-700">
            Your Health, Our Priority
        </p>

        <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
            Healthcare Built Around You
        </h2>

        <p class="mx-auto mt-6 max-w-3xl text-lg leading-8 text-slate-600">
            Quality healthcare is more than treatment. It is about listening,
            understanding every patient's needs and providing care with dignity
            and compassion. We are committed to making your healthcare experience
            comfortable and accessible.
        </p>
    </div>
</section>

<!-- Medical team section -->
<section class="bg-slate-50 px-6 py-20">
    <div class="mx-auto max-w-7xl">
        <div class="mx-auto mb-12 max-w-3xl text-center">
            <p class="text-sm font-bold uppercase tracking-[0.2em] text-cyan-700">
                The People Behind Your Care
            </p>

            <h2 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                Our Medical Team
            </h2>

            <p class="mt-5 text-lg leading-8 text-slate-600">
                Healthcare takes teamwork. Doctors, nurses and other medical
                professionals work together to support patients and deliver
                quality care.
            </p>
        </div>

        <div class="overflow-hidden rounded-2xl bg-white shadow-xl">
            <img
                src="<?= e($teamImage) ?>"
                alt="A large group of doctors and nurses standing together"
                class="max-h-[650px] min-h-[280px] w-full object-cover object-center"
                loading="lazy"
            >

            <div class="px-6 py-8 text-center sm:px-12 sm:py-10">
                <h3 class="text-2xl font-bold text-slate-900">
                    Working Together for Better Health
                </h3>

                <p class="mx-auto mt-4 max-w-3xl leading-7 text-slate-600">
                    Behind every successful healthcare experience is a team
                    committed to professional excellence, teamwork and
                    compassionate patient care.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Appointment call to action -->
<section class="bg-slate-950 px-6 py-20">
    <div class="mx-auto max-w-4xl text-center">
        <p class="text-sm font-bold uppercase tracking-[0.2em] text-cyan-300">
            Take the Next Step
        </p>

        <h2 class="mt-4 text-3xl font-extrabold leading-tight text-white sm:text-4xl">
            Your Health Matters. Let Us Help.
        </h2>

        <p class="mx-auto mt-6 max-w-2xl text-lg leading-8 text-slate-300">
            Take charge of your wellbeing by booking an appointment.
            Access our patient portal to get started.
        </p>

        <div class="mt-9">
            <a
                href="<?= e($appointmentUrl) ?>"
                class="inline-flex items-center justify-center rounded-lg bg-cyan-500 px-8 py-4 font-bold text-white shadow-lg transition hover:bg-cyan-600"
            >
                Book Your Appointment
                <span class="ml-3" aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </div>
</section>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
