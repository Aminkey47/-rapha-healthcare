<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/validation.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/email.php';

$errors = [];
$successMessage = '';
$name = '';
$email = '';
$subject = '';
$message = '';

$flashMessage = get_flash_message();

if ($flashMessage && ($flashMessage['type'] ?? '') === 'success') {
    $successMessage = $flashMessage['message'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || mb_strlen($name) > 150) {
        $errors[] = 'Please enter your name (maximum 150 characters).';
    }

    if (!is_valid_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if ($subject === '' || mb_strlen($subject) > 200) {
        $errors[] = 'Please enter a subject (maximum 200 characters).';
    }

    if ($message === '' || mb_strlen($message) < 10 || mb_strlen($message) > 5000) {
        $errors[] = 'Your message must contain between 10 and 5,000 characters.';
    }

    if (empty($errors)) {
        $facilityEmail = env_value('MAIL_FROM_ADDRESS', '');

        if (empty($facilityEmail)) {
            $facilityEmail = env_value('MAIL_USERNAME', '');
        }

        if (empty($facilityEmail) || !filter_var($facilityEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'The contact email is not configured yet. Please try again later.';
        } else {
            $safeName = e($name);
            $safeEmail = e($email);
            $safeSubject = e($subject);
            $safeMessage = nl2br(e($message));

            $htmlBody = "
                <h2>New Contact Enquiry - Rapha Healthcare</h2>
                <p><strong>Sender name:</strong> {$safeName}</p>
                <p><strong>Sender email:</strong> {$safeEmail}</p>
                <p><strong>Subject:</strong> {$safeSubject}</p>
                <hr>
                <h3>Message</h3>
                <p>{$safeMessage}</p>
            ";

            $plainText = "New Contact Enquiry - Rapha Healthcare\n\n"
                . "Sender name: {$name}\n"
                . "Sender email: {$email}\n"
                . "Subject: {$subject}\n\n"
                . "Message:\n{$message}";

            $sent = send_email(
                $facilityEmail,
                'Rapha Healthcare',
                'Contact Enquiry: ' . $subject,
                $htmlBody,
                $plainText
            );

            if ($sent) {
                set_flash_message(
                    'success',
                    'Thank you for contacting Rapha Healthcare. Your message has been sent successfully.'
                );

                redirect(APP_URL . '/contact.php');
            } else {
                $errors[] = 'We could not send your message at the moment. Please try again later.';
            }
        }
    }
}

$pageTitle = 'Contact Us';
$pageDescription = 'Get in touch with Rapha Healthcare for enquiries and assistance.';

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Contact hero -->
<section class="relative isolate overflow-hidden bg-blue-950">
    <div class="absolute inset-0">
        <img
            src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&w=2000&q=85"
            alt="Modern hospital reception"
            class="h-full w-full object-cover object-center"
        >
        <div class="absolute inset-0 bg-blue-950/80"></div>
    </div>

    <div class="relative mx-auto max-w-7xl px-6 py-24 text-center lg:px-8">
        <p class="mb-4 text-sm font-semibold uppercase tracking-widest text-blue-200">
            We Are Here to Help
        </p>
        <h1 class="text-4xl font-bold text-white sm:text-5xl">
            Contact Rapha Healthcare
        </h1>
        <p class="mx-auto mt-5 max-w-2xl text-lg leading-8 text-blue-100">
            Have a question or need assistance? Get in touch with our team.
            We would be happy to hear from you.
        </p>
    </div>
</section>

<!-- Contact details and form -->
<section class="bg-gray-50 px-6 py-20 lg:px-8">
    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-12 lg:grid-cols-5">

        <!-- Contact information -->
        <div class="lg:col-span-2">
            <h2 class="text-3xl font-bold text-gray-900">
                Get in Touch
            </h2>

            <p class="mt-4 leading-7 text-gray-600">
                Reach out to Rapha Healthcare for general enquiries,
                information about our services or assistance with your visit.
            </p>

            <div class="mt-10 space-y-7">

                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                        <span class="text-xl">✉</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900">Email Address</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            info@raphahealthcare.com
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                        <span class="text-xl">☎</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900">Phone Number</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            +254 700 000 000
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                        <span class="text-xl">⌖</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900">Our Facility</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Rapha Healthcare Facility
                        </p>
                    </div>
                </div>

            </div>

            <div class="mt-10 rounded-2xl bg-blue-900 p-6 text-white">
                <h3 class="text-lg font-semibold">
                    Your Health Matters
                </h3>
                <p class="mt-2 text-sm leading-6 text-blue-100">
                    Our team is committed to making your healthcare experience
                    comfortable, accessible and reliable.
                </p>
            </div>
        </div>

        <!-- Contact form -->
        <div class="rounded-2xl bg-white p-8 shadow-sm lg:col-span-3 sm:p-10">
            <h2 class="text-2xl font-bold text-gray-900">
                Send Us a Message
            </h2>

            <p class="mt-2 text-sm text-gray-600">
                Complete the form below and our team will receive your enquiry.
            </p>

            <?php if ($successMessage !== ''): ?>
                <div class="mt-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
                    <?= e($successMessage) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-inside list-disc space-y-1">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="mt-8 space-y-6">
                <?= csrf_field() ?>

                <div>
                    <label for="name" class="mb-2 block text-sm font-medium text-gray-700">
                        Full Name
                    </label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="<?= e($name) ?>"
                        maxlength="150"
                        autocomplete="name"
                        required
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                        placeholder="Enter your full name"
                    >
                </div>

                <div>
                    <label for="email" class="mb-2 block text-sm font-medium text-gray-700">
                        Email Address
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e($email) ?>"
                        maxlength="150"
                        autocomplete="email"
                        required
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                        placeholder="you@example.com"
                    >
                </div>

                <div>
                    <label for="subject" class="mb-2 block text-sm font-medium text-gray-700">
                        Subject
                    </label>
                    <input
                        type="text"
                        id="subject"
                        name="subject"
                        value="<?= e($subject) ?>"
                        maxlength="200"
                        required
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                        placeholder="What is your enquiry about?"
                    >
                </div>

                <div>
                    <label for="message" class="mb-2 block text-sm font-medium text-gray-700">
                        Your Message
                    </label>
                    <textarea
                        id="message"
                        name="message"
                        rows="6"
                        maxlength="5000"
                        required
                        class="w-full resize-y rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-100"
                        placeholder="Write your message here..."
                    ><?= e($message) ?></textarea>
                </div>

                <button
                    type="submit"
                    class="w-full rounded-lg bg-blue-700 px-6 py-3 font-semibold text-white transition hover:bg-blue-800 sm:w-auto"
                >
                    Send Message
                </button>
            </form>
        </div>
    </div>
</section>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
