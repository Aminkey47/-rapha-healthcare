<?php if (empty($dashboardLayout)): ?>

<footer class="bg-gray-900 text-gray-300 mt-auto">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

        <div class="grid grid-cols-1 md:grid-cols-3 gap-10">

            <div>
                <h2 class="text-xl font-bold text-white mb-4">
                    Rapha Healthcare
                </h2>

                <p class="text-sm leading-7">
                    Providing accessible, reliable and quality healthcare
                    services with a commitment to patient wellbeing.
                </p>
            </div>

            <div>
                <h3 class="text-white font-semibold mb-4">Quick Links</h3>

                <ul class="space-y-3 text-sm">
                    <li><a href="<?= e(APP_URL) ?>/index.php" class="hover:text-white">Home</a></li>
                    <li><a href="<?= e(APP_URL) ?>/about.php" class="hover:text-white">About Us</a></li>
                    <li><a href="<?= e(APP_URL) ?>/services.php" class="hover:text-white">Services</a></li>
                    <li><a href="<?= e(APP_URL) ?>/doctors.php" class="hover:text-white">Our Doctors</a></li>
                    <li><a href="<?= e(APP_URL) ?>/contact.php" class="hover:text-white">Contact Us</a></li>
                </ul>
            </div>

            <div>
                <h3 class="text-white font-semibold mb-4">Contact Information</h3>

                <p class="text-sm leading-7">
                    Rapha Healthcare Facility<br>
                    Email: info@raphahealthcare.com<br>
                    Phone: +254 700 000 000
                </p>
            </div>

        </div>

        <div class="border-t border-gray-700 mt-10 pt-6 text-center text-sm">
            &copy; <?= date('Y') ?> Rapha Healthcare. All rights reserved.
        </div>

    </div>
</footer>

<?php endif; ?>

</main>

</body>
</html>
