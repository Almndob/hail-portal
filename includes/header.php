<?php
/**
 * Header - التضمين الرئيسي
 * بوابة أمانة حائل الرقمية
 */

if (!defined('HAIL_PORTAL')) {
    die('Direct access not permitted');
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo getSetting('site_description', 'بوابة أمانة حائل الرقمية - خدمات إلكترونية موحدة'); ?>">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo getSetting('site_name', 'بوابة أمانة حائل'); ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a'
                        },
                        secondary: {
                            50: '#f8fafc',
                            100: '#f1f5f9',
                            200: '#e2e8f0',
                            300: '#cbd5e1',
                            400: '#94a3b8',
                            500: '#64748b',
                            600: '#475569',
                            700: '#334155',
                            800: '#1e293b',
                            900: '#0f172a'
                        },
                        accent: {
                            500: '#D97706',
                            600: '#B45309'
                        }
                    },
                    fontFamily: {
                        'cairo': ['Cairo', 'sans-serif']
                    }
                }
            }
        }
    </script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo getSetting('site_url', ''); ?>/assets/css/custom.css">

    <!-- Heroicons -->
    <script src="https://unpkg.com/feather-icons"></script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        * {
            font-family: 'Cairo', sans-serif;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #94a3b8;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #64748b;
        }

        /* RTL Fixes */
        [dir="rtl"] .mr-auto { margin-left: auto; margin-right: 0; }
        [dir="rtl"] .ml-auto { margin-right: auto; margin-left: 0; }
        [dir="rtl"] .text-left { text-align: right; }
        [dir="rtl"] .text-right { text-align: left; }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in {
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-slide-down {
            animation: slideDown 0.3s ease-out;
        }

        /* Card Hover Effect */
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -8px rgba(0, 0, 0, 0.15);
        }

        /* Gradient Background */
        .gradient-primary {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
        }

        /* Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* Mobile Menu */
        .mobile-menu {
            transform: translateX(100%);
            transition: transform 0.3s ease;
        }
        .mobile-menu.active {
            transform: translateX(0);
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-cairo min-h-screen flex flex-col">
    <?php
    // Flash messages
    $flash = getFlashMessage();
    if ($flash): ?>
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="fixed top-4 right-4 left-4 md:left-auto md:w-96 z-50 animate-slide-down">
        <?php echo showMessage($flash['text'], $flash['type']); ?>
    </div>
    <?php endif; ?>

    <!-- Header -->
    <header class="bg-white shadow-sm sticky top-0 z-40">
        <!-- Top Bar -->
        <div class="bg-primary-800 text-white py-2">
            <div class="container mx-auto px-4 flex justify-between items-center text-sm">
                <div class="flex items-center gap-4">
                    <span class="flex items-center gap-1">
                        <i data-feather="phone" class="w-4 h-4"></i>
                        <?php echo getSetting('contact_phone', '016-XXX-XXXX'); ?>
                    </span>
                    <span class="hidden md:flex items-center gap-1">
                        <i data-feather="mail" class="w-4 h-4"></i>
                        <?php echo getSetting('contact_email', 'info@hail.gov.sa'); ?>
                    </span>
                </div>
                <div class="flex items-center gap-4">
                    <?php if (isLoggedIn()): ?>
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" class="flex items-center gap-2 hover:text-primary-200 transition">
                                <i data-feather="bell" class="w-4 h-4"></i>
                                <?php $unreadCount = getUnreadNotificationsCount($_SESSION['citizen_id']); ?>
                                <?php if ($unreadCount > 0): ?>
                                    <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs w-5 h-5 rounded-full flex items-center justify-center"><?php echo $unreadCount; ?></span>
                                <?php endif; ?>
                            </button>
                            <div x-show="open" @click.away="open = false" x-transition
                                 class="absolute left-0 mt-2 w-80 bg-white rounded-lg shadow-xl overflow-hidden animate-slide-down">
                                <div class="p-3 border-b bg-gray-50">
                                    <span class="text-sm text-gray-600">الإشعارات</span>
                                </div>
                                <div class="max-h-80 overflow-y-auto">
                                    <?php $notifications = getNotifications($_SESSION['citizen_id'], true); ?>
                                    <?php if (empty($notifications)): ?>
                                        <div class="p-4 text-center text-gray-500">
                                            <i data-feather="bell-off" class="w-8 h-8 mx-auto mb-2 opacity-50"></i>
                                            <p>لا توجد إشعارات جديدة</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach (array_slice($notifications, 0, 5) as $notif): ?>
                                            <a href="<?php echo $notif['link'] ?? '#'; ?>"
                                               class="block p-3 hover:bg-gray-50 border-b border-gray-100 transition">
                                                <p class="text-sm text-gray-700"><?php echo $notif['title']; ?></p>
                                                <p class="text-xs text-gray-500 mt-1"><?php echo timeAgo($notif['created_at']); ?></p>
                                            </a>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($notifications)): ?>
                                    <div class="p-2 bg-gray-50 text-center">
                                        <a href="pages/citizen/notifications.php" class="text-sm text-primary-600 hover:text-primary-800">
                                            عرض جميع الإشعارات
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Main Navigation -->
        <nav class="container mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <!-- Logo -->
                <a href="<?php echo getSetting('site_url', ''); ?>/index.php" class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-primary-800 rounded-lg flex items-center justify-center">
                        <i data-feather="shield" class="w-7 h-7 text-white"></i>
                    </div>
                    <div>
                        <h1 class="text-lg md:text-xl font-bold text-primary-800 leading-tight"><?php echo getSetting('site_name', 'بوابة أمانة حائل'); ?></h1>
                        <p class="text-xs text-gray-500 hidden sm:block">خدمات إلكترونية موحدة</p>
                    </div>
                </a>

                <!-- Desktop Menu -->
                <div class="hidden lg:flex items-center gap-8">
                    <a href="<?php echo getSetting('site_url', ''); ?>/index.php" class="nav-link <?php echo ($currentPage ?? '') === 'home' ? 'active' : ''; ?>">
                        الرئيسية
                    </a>
                    <a href="<?php echo getSetting('site_url', ''); ?>/pages/citizen/services.php" class="nav-link <?php echo ($currentPage ?? '') === 'services' ? 'active' : ''; ?>">
                        الخدمات
                    </a>
                    <a href="<?php echo getSetting('site_url', ''); ?>/pages/citizen/track-request.php" class="nav-link <?php echo ($currentPage ?? '') === 'track' ? 'active' : ''; ?>">
                        تتبع الطلب
                    </a>
                    <a href="<?php echo getSetting('site_url', ''); ?>/pages/faq.php" class="nav-link <?php echo ($currentPage ?? '') === 'faq' ? 'active' : ''; ?>">
                        الأسئلة الشائعة
                    </a>
                    <a href="<?php echo getSetting('site_url', ''); ?>/pages/contact.php" class="nav-link <?php echo ($currentPage ?? '') === 'contact' ? 'active' : ''; ?>">
                        اتصل بنا
                    </a>
                </div>

                <!-- Auth Buttons -->
                <div class="hidden lg:flex items-center gap-3">
                    <?php if (isLoggedIn()): ?>
                        <div class="relative" x-data="{ open: false }">
                            <button @click="open = !open" class="flex items-center gap-2 px-4 py-2 rounded-lg hover:bg-gray-100 transition">
                                <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center">
                                    <i data-feather="user" class="w-4 h-4 text-primary-700"></i>
                                </div>
                                <span class="text-gray-600"><?php echo getCurrentCitizen()['full_name']; ?></span>
                                <i data-feather="chevron-down" class="w-4 h-4 text-gray-500"></i>
                            </button>
                            <div x-show="open" @click.away="open = false" x-transition
                                 class="absolute left-0 mt-2 w-48 bg-white rounded-lg shadow-xl overflow-hidden animate-slide-down">
                                <a href="<?php echo getSetting('site_url', ''); ?>/pages/citizen/profile.php" class="flex items-center gap-2 px-4 py-3 hover:bg-gray-50 transition">
                                    <i data-feather="user" class="w-4 h-4 text-gray-500"></i>
                                    الملف الشخصي
                                </a>
                                <a href="<?php echo getSetting('site_url', ''); ?>/pages/citizen/my-requests.php" class="flex items-center gap-2 px-4 py-3 hover:bg-gray-50 transition">
                                    <i data-feather="file-text" class="w-4 h-4 text-gray-500"></i>
                                    طلباتي
                                </a>
                                <hr class="border-gray-100">
                                <a href="<?php echo getSetting('site_url', ''); ?>/api/auth.php?action=logout" class="flex items-center gap-2 px-4 py-3 hover:bg-gray-50 text-red-600 transition">
                                    <i data-feather="log-out" class="w-4 h-4"></i>
                                    تسجيل الخروج
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="<?php echo getSetting('site_url', ''); ?>/pages/login.php" class="px-4 py-2 text-primary-700 hover:text-primary-800 font-medium transition">
                            تسجيل الدخول
                        </a>
                        <a href="<?php echo getSetting('site_url', ''); ?>/pages/register.php" class="px-6 py-2 bg-primary-800 text-white rounded-lg hover:bg-primary-900 font-medium transition">
                            إنشاء حساب
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Mobile Menu Button -->
                <button @click="mobileMenu = !mobileMenu" class="lg:hidden p-2 rounded-lg hover:bg-gray-100 transition">
                    <i data-feather="menu" class="w-6 h-6 text-gray-600"></i>
                </button>
            </div>
        </nav>

        <!-- Mobile Menu -->
        <div x-data="{ mobileMenu: false }" @keydown.escape="mobileMenu = false">
            <div x-show="mobileMenu" x-transition.opacity class="fixed inset-0 bg-black bg-opacity-50 z-50 lg:hidden"
                 @click="mobileMenu = false"></div>
            <div x-show="mobileMenu" x-transition.transform="slideDown"
                 class="mobile-menu fixed top-0 right-0 w-80 h-full bg-white shadow-xl z-50 lg:hidden">
                <div class="p-4 border-b flex items-center justify-between">
                    <h2 class="font-bold text-lg text-primary-800">القائمة</h2>
                    <button @click="mobileMenu = false" class="p-2 rounded-lg hover:bg-gray-100">
                        <i data-feather="x" class="w-6 h-6"></i>
                    </button>
                </div>
                <div class="p-4">
                    <nav class="space-y-2">
                        <a href="<?php echo getSetting('site_url', ''); ?>/index.php" class="block px-4 py-3 rounded-lg hover:bg-gray-100 transition">
                            الرئيسية
                        </a>
                        <a href="<?php echo getSetting('site_url', ''); ?>/pages/citizen/services.php" class="block px-4 py-3 rounded-lg hover:bg-gray-100 transition">
                            الخدمات
                        </a>
                        <a href="<?php echo getSetting('site_url', ''); ?>/pages/citizen/track-request.php" class="block px-4 py-3 rounded-lg hover:bg-gray-100 transition">
                            تتبع الطلب
                        </a>
                        <a href="<?php echo getSetting('site_url', ''); ?>/pages/faq.php" class="block px-4 py-3 rounded-lg hover:bg-gray-100 transition">
                            الأسئلة الشائعة
                        </a>
                        <a href="<?php echo getSetting('site_url', ''); ?>/pages/contact.php" class="block px-4 py-3 rounded-lg hover:bg-gray-100 transition">
                            اتصل بنا
                        </a>
                    </nav>
                    <hr class="my-4 border-gray-200">
                    <?php if (isLoggedIn()): ?>
                        <div class="space-y-2">
                            <a href="<?php echo getSetting('site_url', ''); ?>/pages/citizen/profile.php" class="block px-4 py-3 rounded-lg hover:bg-gray-100 transition">
                                الملف الشخصي
                            </a>
                            <a href="<?php echo getSetting('site_url', ''); ?>/pages/citizen/my-requests.php" class="block px-4 py-3 rounded-lg hover:bg-gray-100 transition">
                                طلباتي
                            </a>
                            <a href="<?php echo getSetting('site_url', ''); ?>/api/auth.php?action=logout" class="block px-4 py-3 rounded-lg hover:bg-gray-100 text-red-600 transition">
                                تسجيل الخروج
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="space-y-2">
                            <a href="<?php echo getSetting('site_url', ''); ?>/pages/login.php" class="block px-4 py-3 rounded-lg bg-primary-50 text-primary-700 hover:bg-primary-100 transition text-center">
                                تسجيل الدخول
                            </a>
                            <a href="<?php echo getSetting('site_url', ''); ?>/pages/register.php" class="block px-4 py-3 rounded-lg bg-primary-800 text-white hover:bg-primary-900 transition text-center">
                                إنشاء حساب
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow">
