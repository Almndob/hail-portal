<?php
/**
 * إدارة الأسئلة الشائعة - الأدمن
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdmin();

$db = db();

// Filters
$search = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');

// Build query
$where = [];
$params = [];

if ($search) {
    $where[] = "(question LIKE ? OR answer LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category) {
    $where[] = "category = ?";
    $params[] = $category;
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get FAQs
$sql = "SELECT * FROM faqs $whereClause ORDER BY sort_order ASC, id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$faqs = $stmt->fetchAll();

// Get distinct categories for filter
$categories = $db->query("SELECT DISTINCT category FROM faqs ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

// Get pending requests count for badge
$pendingCount = $db->query("SELECT COUNT(*) FROM requests WHERE status IN ('received', 'under_review')")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأسئلة الشائعة - <?php echo getSetting('site_name'); ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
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
                    fontFamily: {
                        cairo: ['Cairo', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <script src="https://unpkg.com/feather-icons"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <style>
        body { font-family: 'Cairo', sans-serif; }
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        
        .sidebar-link.active {
            background: linear-gradient(to left, rgba(7, 89, 133, 0.1), transparent);
            border-right: 4px solid #075985;
            color: #075985;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased" x-data="{ sidebarOpen: true }">

    <div class="flex min-h-screen">
        
        <!-- Sidebar -->
        <aside 
            :class="sidebarOpen ? 'w-72' : 'w-20'"
            class="bg-slate-900 text-white flex flex-col fixed h-full transition-all duration-300 ease-in-out z-30 shadow-2xl">
            
            <div class="p-6 border-b border-slate-800/50 flex items-center gap-4 overflow-hidden whitespace-nowrap">
                <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center flex-shrink-0">
                    <i data-feather="shield" class="w-6 h-6 text-primary-800"></i>
                </div>
                <div x-show="sidebarOpen">
                    <h1 class="font-bold text-lg"><?php echo getSetting('site_name'); ?></h1>
                    <p class="text-[10px] text-slate-400 uppercase tracking-widest">لوحة التحكم</p>
                </div>
            </div>

            <nav class="flex-1 py-6 overflow-y-auto overflow-x-hidden">
                <div x-show="sidebarOpen" class="px-6 mb-4 text-[11px] font-bold text-slate-500 uppercase tracking-widest">الرئيسية</div>
                
                <a href="dashboard.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="layout" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">نظرة عامة</span>
                </a>

                <a href="requests.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="inbox" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium flex-1">الطلبات</span>
                    <?php if ($pendingCount > 0): ?>
                        <span x-show="sidebarOpen" class="bg-primary-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-lg"><?php echo $pendingCount; ?></span>
                    <?php endif; ?>
                </a>

                <div x-show="sidebarOpen" class="px-6 mt-8 mb-4 text-[11px] font-bold text-slate-500 uppercase tracking-widest">إدارة</div>
                
                <a href="services.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="grid" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">الخدمات</span>
                </a>

                <a href="categories.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="folder" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">التصنيفات</span>
                </a>

                <a href="citizens.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="users" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">المواطنين</span>
                </a>

                <a href="notifications.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="bell" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">الإشعارات</span>
                </a>

                <a href="faqs.php" class="sidebar-link active group flex items-center gap-4 px-6 py-3.5 transition-all">
                    <i data-feather="help-circle" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">الأسئلة الشائعة</span>
                </a>

                <div x-show="sidebarOpen" class="px-6 mt-8 mb-4 text-[11px] font-bold text-slate-500 uppercase tracking-widest">الإعدادات</div>
                
                <a href="settings.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="settings" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">إعدادات النظام</span>
                </a>
            </nav>

            <div class="p-6 border-t border-slate-800/50">
                <a href="logout.php" class="flex items-center gap-3 text-rose-400 hover:text-rose-300 text-xs font-bold transition-colors">
                    <i data-feather="power" class="w-4 h-4"></i>
                    <span x-show="sidebarOpen">خروج آمن</span>
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main 
            :class="sidebarOpen ? 'mr-72' : 'mr-20'"
            class="flex-1 transition-all duration-300 ease-in-out">
            
            <!-- Header -->
            <header class="bg-white/80 backdrop-blur-md sticky top-0 z-20 border-b border-slate-200">
                <div class="flex items-center justify-between px-8 py-4">
                    <div class="flex items-center gap-4">
                        <button @click="sidebarOpen = !sidebarOpen" class="p-2 hover:bg-slate-100 rounded-lg transition-colors text-slate-500">
                            <i data-feather="menu" class="w-5 h-5"></i>
                        </button>
                        <h1 class="text-xl font-extrabold text-slate-800">إدارة الأسئلة الشائعة</h1>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="bg-primary-50 text-primary-700 px-4 py-1.5 rounded-full text-xs font-black border border-primary-100">
                            إجمالي: <?php echo count($faqs); ?> سؤال
                        </div>
                    </div>
                </div>
            </header>

            <div class="p-8 max-w-[1600px] mx-auto">
                
                <!-- Filters Section -->
                <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 p-6 mb-8">
                    <form method="GET" class="flex flex-col md:flex-row gap-4 items-end">
                        <div class="flex-1 w-full space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-1">البحث الذكي</label>
                            <div class="relative group">
                                <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-primary-600 transition-colors">
                                    <i data-feather="search" class="w-4 h-4"></i>
                                </div>
                                <input type="text" name="search" value="<?php echo $search; ?>"
                                       placeholder="ابحث في السؤال أو الجواب..."
                                       class="w-full pr-11 pl-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 outline-none transition-all placeholder:text-slate-400 text-sm">
                            </div>
                        </div>
                        
                        <div class="w-full md:w-64 space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-1">فلترة حسب التصنيف</label>
                            <select name="category" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 outline-none transition-all text-sm appearance-none">
                                <option value="">جميع التصنيفات</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat; ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                                        <?php echo $cat; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="w-full md:w-auto px-8 py-3 bg-primary-800 text-white rounded-2xl hover:bg-primary-900 transition-all font-bold text-sm shadow-lg shadow-primary-900/20 flex items-center justify-center gap-2">
                            <span>تحديث النتائج</span>
                        </button>
                    </form>
                </div>

                <!-- FAQs Table Card -->
                <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
                    <?php if (empty($faqs)): ?>
                        <div class="text-center py-20">
                            <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i data-feather="help-circle" class="w-10 h-10 text-slate-300"></i>
                            </div>
                            <h3 class="text-lg font-bold text-slate-800">لا توجد أسئلة شائعة</h3>
                            <p class="text-slate-400 mt-1">لم نجد أي أسئلة تطابق معايير البحث الحالية.</p>
                            <a href="faqs.php" class="inline-block mt-4 text-primary-600 font-bold hover:underline">إعادة ضبط الفلاتر</a>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full text-right">
                                <thead>
                                    <tr class="text-slate-400 text-[11px] font-bold uppercase tracking-widest border-b border-slate-50 bg-slate-50/30">
                                        <th class="px-8 py-5">السؤال</th>
                                        <th class="px-8 py-5">الجواب</th>
                                        <th class="px-8 py-5">التصنيف</th>
                                        <th class="px-8 py-5 text-center">الحالة</th>
                                        <th class="px-8 py-5 text-center">الترتيب</th>
                                        <th class="px-8 py-5 text-left">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    <?php foreach ($faqs as $faq): ?>
                                        <tr class="hover:bg-slate-50/80 transition-colors group">
                                            <td class="px-8 py-6">
                                                <p class="text-sm font-bold text-slate-800 max-w-[300px]"><?php echo $faq['question']; ?></p>
                                            </td>
                                            <td class="px-8 py-6">
                                                <p class="text-sm text-slate-600 max-w-[400px] truncate"><?php echo mb_substr($faq['answer'], 0, 100, 'UTF-8'); ?><?php echo mb_strlen($faq['answer'], 'UTF-8') > 100 ? '...' : ''; ?></p>
                                            </td>
                                            <td class="px-8 py-6">
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wide text-slate-600 bg-slate-100">
                                                    <?php echo $faq['category']; ?>
                                                </span>
                                            </td>
                                            <td class="px-8 py-6 text-center">
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wide <?php echo $faq['is_active'] ? 'text-emerald-700 bg-emerald-50' : 'text-slate-500 bg-slate-100'; ?>">
                                                    <?php echo $faq['is_active'] ? 'نشط' : 'معطل'; ?>
                                                </span>
                                            </td>
                                            <td class="px-8 py-6 text-center">
                                                <span class="text-sm font-bold text-slate-800"><?php echo $faq['sort_order']; ?></span>
                                            </td>
                                            <td class="px-8 py-6">
                                                <div class="flex items-center justify-end gap-2">
                                                    <button onclick="viewAnswer(<?php echo htmlspecialchars(json_encode($faq['answer']), ENT_QUOTES); ?>)"
                                                            class="w-9 h-9 flex items-center justify-center text-blue-600 bg-blue-50 hover:bg-blue-600 hover:text-white rounded-xl transition-all shadow-sm" title="عرض الجواب الكامل">
                                                        <i data-feather="eye" class="w-4 h-4"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- View Answer Modal -->
    <div x-data="{ open: false, answer: '' }" 
         @view-answer.window="open = true; answer = $event.detail.answer"
         x-show="open" 
         class="fixed inset-0 z-[100] overflow-y-auto" 
         style="display: none;"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="flex items-center justify-center min-h-screen px-4 py-8">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="open = false"></div>
            
            <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-2xl p-8 relative z-10 border border-slate-100"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-4"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0">
                
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-blue-50 rounded-2xl flex items-center justify-center text-blue-600">
                            <i data-feather="message-square" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-black text-slate-800">الجواب الكامل</h3>
                            <p class="text-xs text-slate-400 mt-0.5 font-medium">عرض التفاصيل الكاملة للإجابة</p>
                        </div>
                    </div>
                    <button @click="open = false" class="text-slate-400 hover:text-slate-600 transition-colors">
                        <i data-feather="x" class="w-6 h-6"></i>
                    </button>
                </div>

                <div class="bg-slate-50 rounded-2xl p-6 mb-6">
                    <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-wrap" x-text="answer"></p>
                </div>

                <div class="flex justify-end">
                    <button @click="open = false"
                            class="px-8 py-3 bg-slate-800 text-white rounded-2xl hover:bg-slate-900 transition-all font-bold">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function viewAnswer(answer) {
            window.dispatchEvent(new CustomEvent('view-answer', { detail: { answer } }));
        }
        feather.replace();
    </script>
</body>
</html>
