<?php
/**
 * صفحة دليل الخدمات 
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = 'الخدمات';
$currentPage = 'services';

$search = sanitize($_GET['search'] ?? '');
$categorySlug = sanitize($_GET['category'] ?? '');
$category = $categorySlug ? getCategoryBySlug($categorySlug) : null;

$db = db();

// Get categories with service count
$categories = $db->query("
    SELECT c.*, COUNT(s.id) as service_count
    FROM categories c
    LEFT JOIN services s ON c.id = s.category_id AND s.is_active = 1
    WHERE c.is_active = 1
    GROUP BY c.id
    ORDER BY c.sort_order
")->fetchAll();

// Get services
if ($search) {
    $stmt = $db->prepare("
        SELECT s.*, c.name as category_name
        FROM services s
        LEFT JOIN categories c ON s.category_id = c.id
        WHERE s.is_active = 1 AND (
            s.title LIKE ? OR s.description LIKE ? OR c.name LIKE ?
        )
        ORDER BY s.is_featured DESC, s.view_count DESC
    ");
    $searchTerm = '%' . $search . '%';
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $services = $stmt->fetchAll();
} elseif ($category) {
    $services = getServicesByCategory($category['id']);
} else {
    $services = $db->query("
        SELECT s.*, c.name as category_name
        FROM services s
        LEFT JOIN categories c ON s.category_id = c.id
        WHERE s.is_active = 1
        ORDER BY s.is_featured DESC, s.sort_order
    ")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $category ? $category['name'] : 'دليل الخدمات الرقمية'; ?> - <?php echo getSetting('site_name'); ?></title>
    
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
            transform: translateY(-8px);
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="bg-pattern min-h-screen flex flex-col text-slate-900 antialiased">

    <!-- Navbar -->
    <header class="bg-white/80 backdrop-blur-md sticky top-0 z-50 border-b border-slate-200">
        <div class="container mx-auto px-4 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <a href="../../index.php" class="flex items-center gap-4 group">
                    <div class="w-11 h-11 bg-primary-800 rounded-2xl flex items-center justify-center shadow-lg shadow-primary-900/20 group-hover:rotate-6 transition-transform">
                        <i data-feather="shield" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <h1 class="text-lg font-black text-primary-900 leading-none"><?php echo getSetting('site_name', 'بوابة أمانة حائل'); ?></h1>
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">دليل الخدمات الرقمية</p>
                    </div>
                </a>
                
                <div class="flex items-center gap-3">
                    <?php if (isLoggedIn()): ?>
                        <a href="my-requests.php" class="hidden sm:flex items-center gap-2 px-4 py-2 text-sm font-bold text-slate-600 hover:text-primary-800 hover:bg-primary-50 rounded-xl transition-all">
                            <i data-feather="list" class="w-4 h-4"></i>
                            طلباتي
                        </a>
                        <a href="profile.php" class="w-10 h-10 bg-primary-50 rounded-xl flex items-center justify-center text-primary-700 hover:bg-primary-100 transition-all">
                            <i data-feather="user" class="w-5 h-5"></i>
                        </a>
                        <a href="../../api/auth.php?action=logout" class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-all">
                            <i data-feather="log-out" class="w-5 h-5"></i>
                        </a>
                    <?php else: ?>
                        <a href="../login.php" class="px-6 py-2 text-sm font-black text-primary-800 hover:bg-primary-50 rounded-xl transition-all">دخول</a>
                        <a href="../register.php" class="px-8 py-2.5 bg-primary-800 text-white rounded-xl hover:bg-primary-900 transition-all font-black text-sm shadow-lg shadow-primary-900/20">حساب جديد</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <main class="flex-grow">
        <!-- Hero Section -->
        <section class="bg-primary-900 relative py-20 overflow-hidden">
            <div class="absolute inset-0 opacity-10">
                <svg width="100%" height="100%" viewBox="0 0 100 100" preserveAspectRatio="none">
                    <path d="M0 100 C 20 0 50 0 100 100 Z" fill="white"></path>
                </svg>
            </div>
            <div class="container mx-auto px-4 relative z-10">
                <div class="max-w-3xl mx-auto text-center">
                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-white/10 backdrop-blur-md rounded-full text-primary-100 text-[10px] font-black uppercase tracking-[0.2em] mb-6 border border-white/10">
                        <i data-feather="grid" class="w-3 h-3"></i>
                        دليل الخدمات الموحد
                    </div>
                    <h1 class="text-4xl md:text-5xl font-black text-white mb-6 leading-tight">
                        <?php echo $category ? $category['name'] : 'كيف يمكننا مساعدتك اليوم؟'; ?>
                    </h1>
                    <p class="text-primary-100/70 text-lg mb-10 font-medium leading-relaxed">
                        <?php echo $category ? $category['description'] : 'تصفح أكثر من ' . count($services) . ' خدمة إلكترونية مصممة لتسهيل معاملاتك في منطقة حائل.'; ?>
                    </p>

                    <!-- Enhanced Search Bar -->
                    <form action="" method="GET" class="relative group max-w-2xl mx-auto">
                        <?php if ($categorySlug): ?>
                            <input type="hidden" name="category" value="<?php echo $categorySlug; ?>">
                        <?php endif; ?>
                        <div class="absolute inset-0 bg-primary-400/20 blur-2xl rounded-3xl group-focus-within:bg-primary-400/40 transition-all"></div>
                        <div class="relative flex flex-col sm:flex-row gap-3 p-2.5 bg-white rounded-[2rem] shadow-2xl">
                            <div class="flex-1 relative flex items-center">
                                <i data-feather="search" class="w-5 h-5 text-slate-400 absolute right-5"></i>
                                <input type="text" name="search" value="<?php echo $search; ?>"
                                       placeholder="ابحث باسم الخدمة أو الكلمات المفتاحية..."
                                       class="w-full pr-14 pl-6 py-4 rounded-2xl border-0 focus:ring-0 text-slate-800 font-bold placeholder:text-slate-400">
                            </div>
                            <button type="submit" class="px-10 py-4 bg-primary-800 text-white rounded-[1.5rem] hover:bg-primary-950 transition-all font-black shadow-lg shadow-primary-900/20">
                                بحث
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <!-- Categories Ribbon -->
        <section class="bg-white border-b border-slate-200 sticky top-[73px] z-40">
            <div class="container mx-auto px-4 py-4">
                <div class="flex items-center gap-4 overflow-x-auto no-scrollbar pb-1">
                    <a href="services.php"
                       class="whitespace-nowrap px-6 py-2.5 rounded-2xl text-sm font-black transition-all <?php echo !$categorySlug ? 'bg-primary-800 text-white shadow-lg shadow-primary-900/20' : 'bg-slate-50 text-slate-500 hover:bg-slate-100'; ?>">
                        الكل
                    </a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="?category=<?php echo $cat['slug']; ?>"
                           class="whitespace-nowrap px-6 py-2.5 rounded-2xl text-sm font-black transition-all flex items-center gap-3 <?php echo $categorySlug === $cat['slug'] ? 'bg-primary-800 text-white shadow-lg shadow-primary-900/20' : 'bg-slate-50 text-slate-500 hover:bg-slate-100'; ?>">
                            <?php echo $cat['name']; ?>
                            <span class="text-[10px] opacity-60 font-bold bg-black/10 px-2 py-0.5 rounded-full"><?php echo $cat['service_count']; ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Services Grid -->
        <section class="py-16">
            <div class="container mx-auto px-4 lg:px-8">
                <?php if (empty($services)): ?>
                    <div class="max-w-md mx-auto text-center py-20">
                        <div class="w-32 h-32 bg-slate-100 rounded-[3rem] flex items-center justify-center mx-auto mb-8 text-slate-300">
                            <i data-feather="search" class="w-16 h-16"></i>
                        </div>
                        <h3 class="text-2xl font-black text-slate-800 mb-4">لا توجد نتائج</h3>
                        <p class="text-slate-500 font-medium mb-8">عذراً، لم نتمكن من العثور على أي خدمات تطابق بحثك الحالي. جرب كلمات مفتاحية أخرى.</p>
                        <a href="services.php" class="inline-flex items-center gap-3 px-8 py-3 bg-primary-800 text-white rounded-2xl font-black text-sm hover:bg-primary-900 transition-all">
                            <i data-feather="refresh-cw" class="w-4 h-4"></i>
                            إعادة ضبط البحث
                        </a>
                    </div>
                <?php else: ?>
                    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-10">
                        <?php foreach ($services as $service): ?>
                            <div class="group bg-white rounded-[3rem] shadow-sm border border-slate-100 p-8 hover-lift flex flex-col">
                                <div class="flex items-center justify-between mb-6">
                                    <span class="px-4 py-1.5 bg-primary-50 text-primary-700 rounded-full text-[10px] font-black uppercase tracking-widest">
                                        <?php echo $service['category_name'] ?? 'عام'; ?>
                                    </span>
                                    <?php if ($service['is_featured']): ?>
                                        <div class="w-8 h-8 bg-amber-50 rounded-xl flex items-center justify-center text-amber-600 shadow-sm">
                                            <i data-feather="star" class="w-4 h-4 fill-current"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <h3 class="text-xl font-black text-slate-800 mb-4 leading-relaxed group-hover:text-primary-800 transition-colors">
                                    <?php echo $service['title']; ?>
                                </h3>
                                <p class="text-slate-500 text-sm leading-relaxed mb-8 line-clamp-2 font-medium">
                                    <?php echo $service['description']; ?>
                                </p>

                                <div class="mt-auto space-y-6">
                                    <div class="flex items-center gap-6 text-[11px] font-black text-slate-400 uppercase tracking-widest border-t border-slate-50 pt-6">
                                        <div class="flex items-center gap-2">
                                            <i data-feather="clock" class="w-3.5 h-3.5"></i>
                                            <?php echo $service['duration'] ?: 'فوري'; ?>
                                        </div>
                                        <div class="flex items-center gap-2 <?php echo $service['fees'] > 0 ? 'text-amber-600' : 'text-emerald-600'; ?>">
                                            <i data-feather="credit-card" class="w-3.5 h-3.5"></i>
                                            <?php echo $service['fees'] > 0 ? number_format($service['fees'], 2) . ' ر.س' : 'خدمة مجانية'; ?>
                                        </div>
                                    </div>

                                    <a href="service-details.php?slug=<?php echo $service['slug']; ?>"
                                       class="flex items-center justify-center gap-3 w-full py-4 bg-slate-50 text-slate-600 rounded-2xl font-black text-sm group-hover:bg-primary-800 group-hover:text-white transition-all shadow-sm">
                                        تفاصيل الخدمة
                                        <i data-feather="arrow-left" class="w-4 h-4 transition-transform group-hover:-translate-x-1"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 py-12 mt-10">
        <div class="container mx-auto px-4 text-center">
            <div class="flex flex-col items-center gap-4">
                <div class="w-10 h-10 bg-white/5 rounded-xl flex items-center justify-center mb-2">
                    <i data-feather="shield" class="w-5 h-5 text-white/50"></i>
                </div>
                <p class="text-sm font-bold">© <?php echo date('Y'); ?> <?php echo getSetting('site_name'); ?>. كافة الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <script>
        feather.replace();
    </script>
</body>
</html>
