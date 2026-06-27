<?php
/**
 * Footer - التذييل
 * بوابة أمانة حائل الرقمية
 */

if (!defined('HAIL_PORTAL')) {
    die('Direct access not permitted');
}
?>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-900 text-gray-300 mt-auto">
        <!-- Main Footer -->
        <div class="container mx-auto px-4 py-12">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <!-- About -->
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 bg-white rounded-lg flex items-center justify-center">
                            <i data-feather="shield" class="w-6 h-6 text-primary-800"></i>
                        </div>
                        <div>
                            <h3 class="text-white font-bold"><?php echo getSetting('site_name', 'بوابة أمانة حائل'); ?></h3>
                        </div>
                    </div>
                    <p class="text-sm leading-relaxed mb-4">
                        <?php echo getSetting('site_description', 'منصة إلكترونية موحدة لخدمات أمانة منطقة حائل'); ?>
                    </p>
                    <div class="flex gap-3">
                        <a href="#" class="w-9 h-9 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-primary-800 transition">
                            <i data-feather="twitter" class="w-4 h-4"></i>
                        </a>
                        <a href="#" class="w-9 h-9 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-primary-800 transition">
                            <i data-feather="instagram" class="w-4 h-4"></i>
                        </a>
                        <a href="#" class="w-9 h-9 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-primary-800 transition">
                            <i data-feather="youtube" class="w-4 h-4"></i>
                        </a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div>
                    <h4 class="text-white font-bold mb-4">روابط سريعة</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="<?php echo getSetting('site_url', ''); ?>/index.php" class="hover:text-primary-400 transition">الرئيسية</a></li>
                        <li><a href="<?php echo getSetting('site_url', ''); ?>/pages/citizen/services.php" class="hover:text-primary-400 transition">الخدمات</a></li>
                        <li><a href="<?php echo getSetting('site_url', ''); ?>/pages/citizen/track-request.php" class="hover:text-primary-400 transition">تتبع الطلب</a></li>
                        <li><a href="<?php echo getSetting('site_url', ''); ?>/pages/faq.php" class="hover:text-primary-400 transition">الأسئلة الشائعة</a></li>
                        <li><a href="<?php echo getSetting('site_url', ''); ?>/pages/contact.php" class="hover:text-primary-400 transition">اتصل بنا</a></li>
                    </ul>
                </div>

                <!-- Services -->
                <div>
                    <h4 class="text-white font-bold mb-4">أهم الخدمات</h4>
                    <ul class="space-y-2 text-sm">
                        <?php
                        $featuredServices = getFeaturedServices(4);
                        foreach ($featuredServices as $service): ?>
                            <li>
                                <a href="<?php echo getSetting('site_url', ''); ?>/pages/citizen/service-details.php?slug=<?php echo $service['slug']; ?>"
                                   class="hover:text-primary-400 transition">
                                    <?php echo $service['title']; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Contact -->
                <div>
                    <h4 class="text-white font-bold mb-4">تواصل معنا</h4>
                    <ul class="space-y-3 text-sm">
                        <li class="flex items-start gap-3">
                            <i data-feather="map-pin" class="w-5 h-5 text-primary-400 mt-0.5 flex-shrink-0"></i>
                            <span><?php echo getSetting('address', 'منطقة حائل، المملكة العربية السعودية'); ?></span>
                        </li>
                        <li class="flex items-center gap-3">
                            <i data-feather="phone" class="w-5 h-5 text-primary-400 flex-shrink-0"></i>
                            <span><?php echo getSetting('contact_phone', '016-XXX-XXXX'); ?></span>
                        </li>
                        <li class="flex items-center gap-3">
                            <i data-feather="mail" class="w-5 h-5 text-primary-400 flex-shrink-0"></i>
                            <span><?php echo getSetting('contact_email', 'info@hail.gov.sa'); ?></span>
                        </li>
                        <li class="flex items-center gap-3">
                            <i data-feather="clock" class="w-5 h-5 text-primary-400 flex-shrink-0"></i>
                            <span><?php echo getSetting('working_hours', 'الأحد - الخميس: 8:00 ص - 4:00 م'); ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Bottom Bar -->
        <div class="border-t border-gray-800">
            <div class="container mx-auto px-4 py-4">
                <div class="flex flex-col md:flex-row justify-between items-center gap-4 text-sm">
                    <p>© <?php echo date('Y'); ?> <?php echo getSetting('site_name', 'بوابة أمانة حائل الرقمية'); ?>. جميع الحقوق محفوظة.</p>
                    <div class="flex gap-4">
                        <a href="#" class="hover:text-primary-400 transition">سياسة الخصوصية</a>
                        <a href="#" class="hover:text-primary-400 transition">الشروط والأحكام</a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <button id="backToTop" class="fixed bottom-6 left-6 w-12 h-12 bg-primary-800 text-white rounded-full shadow-lg flex items-center justify-center hover:bg-primary-900 transition opacity-0 invisible z-50">
        <i data-feather="chevron-up" class="w-6 h-6"></i>
    </button>

    <!-- Scripts -->
    <script>
        // Initialize Feather Icons
        feather.replace();

        // Back to Top Button
        const backToTop = document.getElementById('backToTop');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 300) {
                backToTop.classList.remove('opacity-0', 'invisible');
                backToTop.classList.add('opacity-100', 'visible');
            } else {
                backToTop.classList.add('opacity-0', 'invisible');
                backToTop.classList.remove('opacity-100', 'visible');
            }
        });
        backToTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        // Auto dismiss alerts
        document.querySelectorAll('[x-data]').forEach(el => {
            if (el.__x) {
                const data = el.__x.$data;
                if (data.show !== undefined) {
                    setTimeout(() => { data.show = false; }, 5000);
                }
            }
        });
    </script>

    <!-- Custom JS -->
    <script src="<?php echo getSetting('site_url', ''); ?>/assets/js/app.js"></script>
</body>
</html>
