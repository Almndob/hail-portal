<?php
/**
 * صفحة الأسئلة الشائعة - 
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = 'الأسئلة الشائعة';
$currentPage = 'faq';

$faqs = getFAQs();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo getSetting('site_name'); ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Scripts -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        }
                    },
                    fontFamily: { cairo: ['Cairo', 'sans-serif'] },
                }
            }
        }
    </script>
    <script src="https://unpkg.com/feather-icons"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <style>
        body { font-family: 'Cairo', sans-serif; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        
        .bg-pattern {
            background-color: #f8fafc;
            background-image: radial-gradient(#e2e8f0 0.5px, transparent 0.5px);
            background-size: 24px 24px;
        }

        .hover-lift {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -8px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="bg-pattern min-h-screen flex flex-col text-slate-900 antialiased">

    <!-- Header -->
    <header class="bg-white/80 backdrop-blur-md sticky top-0 z-50 border-b border-slate-200">
        <nav class="container mx-auto px-4 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <a href="../index.php" class="flex items-center gap-4 group">
                    <div class="w-11 h-11 bg-primary-800 rounded-2xl flex items-center justify-center shadow-lg shadow-primary-900/20 group-hover:rotate-6 transition-transform">
                        <i data-feather="shield" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <h1 class="text-lg font-black text-primary-900 leading-none"><?php echo getSetting('site_name', 'بوابة أمانة حائل'); ?></h1>
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">مركز المساعدة والمعلومات</p>
                    </div>
                </a>
                <div class="flex items-center gap-3">
                    <?php if (isLoggedIn()): ?>
                        <a href="citizen/my-requests.php" class="hidden sm:flex items-center gap-2 px-4 py-2 text-sm font-bold text-slate-600 hover:text-primary-800 rounded-xl transition-all">
                            طلباتي
                        </a>
                        <a href="../api/auth.php?action=logout" class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-all">
                            <i data-feather="log-out" class="w-5 h-5"></i>
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="px-6 py-2 text-sm font-black text-primary-800 hover:bg-primary-50 rounded-xl transition-all">دخول</a>
                        <a href="register.php" class="px-8 py-2.5 bg-primary-800 text-white rounded-xl hover:bg-primary-900 transition-all font-black text-sm shadow-lg shadow-primary-900/20">حساب جديد</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <!-- Page Header Section -->
    <section class="bg-primary-900 relative py-20 overflow-hidden">
        <div class="absolute inset-0 opacity-10">
            <svg width="100%" height="100%" viewBox="0 0 100 100" preserveAspectRatio="none">
                <path d="M0 100 C 20 0 50 0 100 100 Z" fill="white"></path>
            </svg>
        </div>
        <div class="container mx-auto px-4 relative z-10">
            <div class="max-w-3xl mx-auto text-center">
                <div class="w-20 h-20 bg-white/10 backdrop-blur-md rounded-[2rem] flex items-center justify-center mx-auto mb-8 border border-white/10 shadow-xl">
                    <i data-feather="help-circle" class="w-10 h-10 text-white"></i>
                </div>
                <h1 class="text-3xl md:text-5xl font-black text-white mb-6 leading-tight">الأسئلة الشائعة</h1>
                <p class="text-primary-100/70 text-lg font-medium leading-relaxed">كل ما تحتاج لمعرفته حول خدمات بوابة أمانة حائل الرقمية في مكان واحد.</p>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <main class="flex-grow py-16">
        <div class="container mx-auto px-4 lg:px-8 max-w-4xl">
            
            <!-- FAQ Accordion -->
            <div x-data="{ open: null }" class="space-y-4">
                <?php foreach ($faqs as $index => $faq): ?>
                    <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden hover-lift transition-all duration-300"
                         :class="{ 'ring-2 ring-primary-100 border-primary-200 shadow-xl': open === <?php echo $index; ?> }">
                        
                        <button @click="open === <?php echo $index; ?> ? open = null : open = <?php echo $index; ?>"
                                class="w-full px-8 py-6 flex items-center justify-between text-right group">
                            <span class="text-lg font-black text-slate-800 group-hover:text-primary-800 transition-colors"><?php echo $faq['question']; ?></span>
                            <div class="w-10 h-10 bg-slate-50 rounded-xl flex items-center justify-center text-slate-400 group-hover:bg-primary-50 group-hover:text-primary-700 transition-all"
                                 :class="{ 'rotate-180 bg-primary-800 text-white': open === <?php echo $index; ?> }">
                                <i data-feather="chevron-down" class="w-5 h-5"></i>
                            </div>
                        </button>

                        <div x-show="open === <?php echo $index; ?>"
                             x-collapse
                             x-cloak>
                            <div class="px-8 pb-8">
                                <div class="p-6 bg-slate-50 rounded-3xl border border-slate-100 text-slate-600 font-medium leading-relaxed">
                                    <?php echo nl2br($faq['answer']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Contact Support Section -->
            <div class="mt-20 bg-primary-800 rounded-[3rem] p-10 md:p-16 text-white relative overflow-hidden shadow-2xl shadow-primary-900/20">
                <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(white 1px, transparent 1px); background-size: 20px 20px;"></div>
                <div class="relative z-10 text-center max-w-2xl mx-auto">
                    <h3 class="text-2xl md:text-3xl font-black mb-6">لم تجد الإجابة التي تبحث عنها؟</h3>
                    <p class="text-primary-100/70 text-lg mb-10 font-medium">فريق الدعم الفني لدينا جاهز لمساعدتك في أي وقت. تواصل معنا وسنرد على استفسارك في أقرب وقت ممكن.</p>
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                        <a href="contact.php" class="w-full sm:w-auto px-10 py-4 bg-white text-primary-900 rounded-2xl font-black text-sm hover:bg-slate-100 transition-all shadow-xl shadow-black/10 active:scale-95 flex items-center justify-center gap-3">
                            <i data-feather="message-circle" class="w-5 h-5"></i>
                            تواصل معنا الآن
                        </a>
                        <a href="tel:016XXXXXXX" class="w-full sm:w-auto px-10 py-4 bg-primary-700 text-white rounded-2xl font-black text-sm hover:bg-primary-950 transition-all border border-white/10 flex items-center justify-center gap-3">
                            <i data-feather="phone" class="w-5 h-5"></i>
                            اتصل بنا
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-950 text-slate-500 py-10 mt-auto border-t border-white/5">
        <div class="container mx-auto px-4 text-center">
            <p class="text-[10px] font-black uppercase tracking-[0.2em]">© <?php echo date('Y'); ?> <?php echo getSetting('site_name'); ?> • مركز المساعدة الرقمي</p>
        </div>
    </footer>

    <script>
        feather.replace();
    </script>
</body>
</html>
