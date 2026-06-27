<?php
/**
 * صفحة تفاصيل الخدمة - 
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$slug = sanitize($_GET['slug'] ?? '');
$service = getServiceBySlug($slug);

if (!$service) {
    redirectWithMessage('services.php', 'الخدمة غير موجودة', 'error');
}

// Update view count
$db = db();
$db->prepare("UPDATE services SET view_count = view_count + 1 WHERE id = ?")->execute([$service['id']]);

// Parse requirements and steps
$requirements = $service['requirements'] ? json_decode($service['requirements'], true) : [];
$steps = $service['steps'] ? json_decode($service['steps'], true) : [];
$documents = $service['documents'] ? json_decode($service['documents'], true) : [];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $service['title']; ?> - تفاصيل الخدمة - <?php echo getSetting('site_name'); ?></title>
    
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

        .step-line::after {
            content: '';
            position: absolute;
            right: 15px;
            top: 40px;
            width: 2px;
            height: calc(100% - 30px);
            background: #e2e8f0;
            z-index: 0;
        }
        .step-line:last-child::after { display: none; }
    </style>
</head>
<body class="bg-pattern min-h-screen flex flex-col text-slate-900 antialiased">

    <!-- Header -->
    <header class="bg-white/80 backdrop-blur-md sticky top-0 z-50 border-b border-slate-200">
        <nav class="container mx-auto px-4 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <a href="../../index.php" class="flex items-center gap-4 group">
                    <div class="w-11 h-11 bg-primary-800 rounded-2xl flex items-center justify-center shadow-lg shadow-primary-900/20 group-hover:rotate-6 transition-transform">
                        <i data-feather="shield" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <h1 class="text-lg font-black text-primary-900 leading-none"><?php echo getSetting('site_name', 'بوابة أمانة حائل'); ?></h1>
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">تفاصيل الخدمة الرقمية</p>
                    </div>
                </a>
                <div class="flex items-center gap-3">
                    <?php if (isLoggedIn()): ?>
                        <a href="my-requests.php" class="hidden sm:flex items-center gap-2 px-4 py-2 text-sm font-bold text-slate-600 hover:text-primary-800 rounded-xl transition-all">
                            طلباتي
                        </a>
                        <a href="../../api/auth.php?action=logout" class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-all">
                            <i data-feather="log-out" class="w-5 h-5"></i>
                        </a>
                    <?php else: ?>
                        <a href="../login.php" class="px-6 py-2 text-sm font-black text-primary-800 hover:bg-primary-50 rounded-xl transition-all">دخول</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <!-- Breadcrumb -->
    <div class="bg-white/50 border-b border-slate-100">
        <div class="container mx-auto px-4 lg:px-8 py-4">
            <nav class="flex items-center gap-3 text-xs font-bold text-slate-400">
                <a href="../../index.php" class="hover:text-primary-800 transition-colors">الرئيسية</a>
                <i data-feather="chevron-left" class="w-3.5 h-3.5"></i>
                <a href="services.php" class="hover:text-primary-800 transition-colors">دليل الخدمات</a>
                <i data-feather="chevron-left" class="w-3.5 h-3.5"></i>
                <?php if ($service['category_name']): ?>
                    <a href="services.php?category=<?php echo $service['category_slug']; ?>" class="hover:text-primary-800 transition-colors">
                        <?php echo $service['category_name']; ?>
                    </a>
                    <i data-feather="chevron-left" class="w-3.5 h-3.5"></i>
                <?php endif; ?>
                <span class="text-primary-900 truncate"><?php echo $service['title']; ?></span>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <main class="flex-grow py-12">
        <div class="container mx-auto px-4 lg:px-8">
            <div class="grid lg:grid-cols-3 gap-10 items-start">
                
                <!-- Right Side: Service Content -->
                <div class="lg:col-span-2 space-y-8">
                    
                    <!-- Service Header Card -->
                    <div class="bg-white rounded-[3rem] shadow-sm border border-slate-100 p-8 md:p-12 relative overflow-hidden">
                        <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-primary-600 to-sky-400"></div>
                        <div class="flex flex-wrap items-center gap-4 mb-8">
                            <span class="px-4 py-1.5 bg-primary-50 text-primary-700 rounded-full text-[10px] font-black uppercase tracking-widest">
                                <?php echo $service['category_name'] ?? 'عام'; ?>
                            </span>
                            <?php if ($service['is_featured']): ?>
                                <span class="px-4 py-1.5 bg-amber-50 text-amber-600 rounded-full text-[10px] font-black uppercase tracking-widest flex items-center gap-2 shadow-sm border border-amber-100">
                                    <i data-feather="star" class="w-3 h-3 fill-current"></i>
                                    خدمة مميزة
                                </span>
                            <?php endif; ?>
                        </div>
                        <h1 class="text-3xl md:text-4xl font-black text-slate-900 mb-6 leading-tight"><?php echo $service['title']; ?></h1>
                        <p class="text-slate-500 text-lg leading-relaxed font-medium"><?php echo $service['description']; ?></p>
                    </div>

                    <!-- Requirements Section -->
                    <?php if (!empty($requirements)): ?>
                        <div class="bg-white rounded-[3rem] shadow-sm border border-slate-100 p-8 md:p-12">
                            <h2 class="text-xl font-black text-slate-900 mb-8 flex items-center gap-4">
                                <div class="w-10 h-10 bg-emerald-50 rounded-2xl flex items-center justify-center text-emerald-600 shadow-sm">
                                    <i data-feather="check-circle" class="w-5 h-5"></i>
                                </div>
                                شروط ومتطلبات الخدمة
                            </h2>
                            <div class="grid sm:grid-cols-2 gap-6">
                                <?php foreach ($requirements as $req): ?>
                                    <div class="flex items-start gap-4 p-5 bg-slate-50 rounded-3xl border border-slate-100 hover:border-emerald-100 transition-colors group">
                                        <div class="w-6 h-6 bg-white rounded-lg flex items-center justify-center text-emerald-500 shadow-sm group-hover:scale-110 transition-transform">
                                            <i data-feather="check" class="w-4 h-4"></i>
                                        </div>
                                        <span class="text-slate-700 font-bold text-sm leading-relaxed"><?php echo $req; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Steps Section -->
                    <?php if (!empty($steps)): ?>
                        <div class="bg-white rounded-[3rem] shadow-sm border border-slate-100 p-8 md:p-12">
                            <h2 class="text-xl font-black text-slate-900 mb-10 flex items-center gap-4">
                                <div class="w-10 h-10 bg-primary-50 rounded-2xl flex items-center justify-center text-primary-700 shadow-sm">
                                    <i data-feather="activity" class="w-5 h-5"></i>
                                </div>
                                آلية تنفيذ الخدمة
                            </h2>
                            <div class="space-y-0">
                                <?php foreach ($steps as $index => $step): ?>
                                    <div class="relative flex gap-8 pb-10 step-line">
                                        <div class="relative z-10">
                                            <div class="w-8 h-8 bg-primary-800 text-white rounded-xl flex items-center justify-center font-black text-xs shadow-lg shadow-primary-900/20">
                                                <?php echo str_pad($index + 1, 2, '0', STR_PAD_LEFT); ?>
                                            </div>
                                        </div>
                                        <div class="flex-1 pt-1">
                                            <p class="text-slate-700 font-black text-base leading-relaxed"><?php echo $step; ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Documents Section -->
                    <?php if (!empty($documents)): ?>
                        <div class="bg-white rounded-[3rem] shadow-sm border border-slate-100 p-8 md:p-12">
                            <h2 class="text-xl font-black text-slate-900 mb-8 flex items-center gap-4">
                                <div class="w-10 h-10 bg-amber-50 rounded-2xl flex items-center justify-center text-amber-600 shadow-sm">
                                    <i data-feather="paperclip" class="w-5 h-5"></i>
                                </div>
                                المستندات والوثائق المطلوبة
                            </h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <?php foreach ($documents as $doc): ?>
                                    <div class="flex items-center gap-4 p-4 bg-slate-50 rounded-2xl border border-slate-100 group hover:bg-white hover:shadow-md transition-all">
                                        <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-slate-400 group-hover:text-amber-600 shadow-sm transition-colors">
                                            <i data-feather="file-text" class="w-5 h-5"></i>
                                        </div>
                                        <span class="text-sm text-slate-700 font-bold"><?php echo $doc; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Left Side: Sidebar Info -->
                <div class="lg:col-span-1 space-y-6 sticky top-28">
                    
                    <!-- Service Info Card -->
                    <div class="bg-white rounded-[3rem] shadow-xl shadow-slate-200/50 border border-slate-100 p-8">
                        <h3 class="text-lg font-black text-slate-900 mb-8 pb-4 border-b border-slate-50">بطاقة الخدمة</h3>
                        
                        <div class="space-y-6 mb-10">
                            <div class="flex items-center gap-5">
                                <div class="w-12 h-12 bg-slate-50 rounded-2xl flex items-center justify-center text-slate-400 shadow-sm">
                                    <i data-feather="clock" class="w-6 h-6"></i>
                                </div>
                                <div>
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">مدة الإنجاز</p>
                                    <p class="font-black text-slate-800"><?php echo $service['duration'] ?: 'فوري'; ?></p>
                                </div>
                            </div>

                            <div class="flex items-center gap-5">
                                <div class="w-12 h-12 bg-slate-50 rounded-2xl flex items-center justify-center text-slate-400 shadow-sm">
                                    <i data-feather="credit-card" class="w-6 h-6"></i>
                                </div>
                                <div>
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">رسوم الخدمة</p>
                                    <p class="font-black <?php echo $service['fees'] > 0 ? 'text-amber-600' : 'text-emerald-600'; ?>">
                                        <?php echo $service['fees'] > 0 ? number_format($service['fees'], 2) . ' ر.س' : 'خدمة مجانية'; ?>
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-5">
                                <div class="w-12 h-12 bg-slate-50 rounded-2xl flex items-center justify-center text-slate-400 shadow-sm">
                                    <i data-feather="activity" class="w-6 h-6"></i>
                                </div>
                                <div>
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">مستوى التفاعل</p>
                                    <p class="font-black text-slate-800"><?php echo number_format($service['view_count']); ?> مشاهدة</p>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="space-y-4">
                            <?php if (isLoggedIn()): ?>
                                <a href="new-request.php?service=<?php echo $service['id']; ?>"
                                   class="flex items-center justify-center gap-3 w-full py-5 bg-primary-800 text-white rounded-[2rem] font-black text-sm hover:bg-primary-950 transition-all shadow-xl shadow-primary-900/20 active:scale-95">
                                    <i data-feather="plus-circle" class="w-5 h-5"></i>
                                    ابدأ الخدمة الآن
                                </a>
                            <?php else: ?>
                                <a href="../login.php?redirect=pages/citizen/new-request.php?service=<?php echo $service['id']; ?>"
                                   class="flex items-center justify-center gap-3 w-full py-5 bg-primary-800 text-white rounded-[2rem] font-black text-sm hover:bg-primary-950 transition-all shadow-xl shadow-primary-900/20 active:scale-95">
                                    <i data-feather="log-in" class="w-5 h-5"></i>
                                    سجل الدخول للتقديم
                                </a>
                            <?php endif; ?>

                            <a href="services.php"
                               class="flex items-center justify-center gap-3 w-full py-4 bg-slate-100 text-slate-600 rounded-[2rem] font-black text-sm hover:bg-slate-200 transition-all">
                                <i data-feather="arrow-right" class="w-4 h-4"></i>
                                العودة للدليل
                            </a>
                        </div>
                    </div>

                    <!-- Help Card -->
                    <div class="bg-primary-900 rounded-[3rem] p-8 text-white relative overflow-hidden group">
                        <div class="absolute -top-10 -right-10 w-32 h-32 bg-white/5 rounded-full blur-2xl group-hover:scale-150 transition-transform duration-700"></div>
                        <h4 class="text-lg font-black mb-4 relative z-10">تحتاج مساعدة؟</h4>
                        <p class="text-primary-100/70 text-sm font-medium mb-8 leading-relaxed relative z-10">فريق الدعم الفني متواجد لمساعدتك في إتمام طلبك على مدار الساعة.</p>
                        <a href="#" class="flex items-center gap-3 text-white font-black text-xs uppercase tracking-widest hover:text-sky-300 transition-colors relative z-10">
                            تواصل معنا
                            <i data-feather="message-circle" class="w-4 h-4"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 py-10 mt-auto border-t border-white/5">
        <div class="container mx-auto px-4 text-center">
            <p class="text-xs font-bold">© <?php echo date('Y'); ?> <?php echo getSetting('site_name'); ?>. كافة الحقوق محفوظة.</p>
        </div>
    </footer>

    <script>
        feather.replace();
    </script>
</body>
</html>
