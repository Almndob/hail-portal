<?php
/**
 * صفحة تتبع الطلب - 
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = 'track';
$requestNumber = sanitize($_GET['number'] ?? '');
$request = null;
$history = [];
$searched = false;

if ($requestNumber) {
    $searched = true;
    $db = db();

    // Search by request number
    $stmt = $db->prepare("
        SELECT r.*, s.title as service_title, c.full_name as citizen_name
        FROM requests r
        JOIN services s ON r.service_id = s.id
        JOIN citizens c ON r.citizen_id = c.id
        WHERE r.request_number = ?
    ");
    $stmt->execute([$requestNumber]);
    $request = $stmt->fetch();

    if ($request) {
        // If logged in, verify ownership
        if (isLoggedIn() && $request['citizen_id'] != $_SESSION['citizen_id']) {
            $request = null;
            $error = 'لا يمكنك عرض تفاصيل هذا الطلب';
        } else {
            // Get status history
            $stmt = $db->prepare("
                SELECT sh.*, a.name as admin_name
                FROM status_histories sh
                LEFT JOIN admins a ON sh.changed_by = a.id
                WHERE sh.request_id = ?
                ORDER BY sh.created_at DESC
            ");
            $stmt->execute([$request['id']]);
            $history = $stmt->fetchAll();
        }
    }
}

// Status colors and icons
$statusConfig = [
    'received' => ['label' => 'تم الاستلام', 'color' => 'bg-slate-100 text-slate-700 border-slate-200', 'icon' => 'inbox', 'bg' => 'bg-slate-500', 'ring' => 'ring-slate-100'],
    'under_review' => ['label' => 'تحت المراجعة', 'color' => 'bg-amber-50 text-amber-700 border-amber-100', 'icon' => 'search', 'bg' => 'bg-amber-500', 'ring' => 'ring-amber-100'],
    'in_progress' => ['label' => 'قيد التنفيذ', 'color' => 'bg-sky-50 text-sky-700 border-sky-100', 'icon' => 'loader', 'bg' => 'bg-sky-500', 'ring' => 'ring-sky-100'],
    'completed' => ['label' => 'مكتمل', 'color' => 'bg-emerald-50 text-emerald-700 border-emerald-100', 'icon' => 'check-circle', 'bg' => 'bg-emerald-500', 'ring' => 'ring-emerald-100'],
    'rejected' => ['label' => 'مرفوض', 'color' => 'bg-rose-50 text-rose-700 border-rose-100', 'icon' => 'x-circle', 'bg' => 'bg-rose-500', 'ring' => 'ring-rose-100'],
    'postponed' => ['label' => 'مؤجل', 'color' => 'bg-orange-50 text-orange-700 border-orange-100', 'icon' => 'pause-circle', 'bg' => 'bg-orange-500', 'ring' => 'ring-orange-100']
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تتبع الطلب - <?php echo getSetting('site_name'); ?></title>
    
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

        .timeline-line::before {
            content: '';
            position: absolute;
            right: 31px;
            top: 40px;
            bottom: 0;
            width: 2px;
            background: #e2e8f0;
            z-index: 0;
        }
        .timeline-item:last-child .timeline-line::before { display: none; }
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
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">نظام تتبع المعاملات</p>
                    </div>
                </a>
                <div class="flex items-center gap-3">
                    <?php if (isLoggedIn()): ?>
                        <a href="my-requests.php" class="hidden sm:flex items-center gap-2 px-4 py-2 text-sm font-bold text-slate-600 hover:text-primary-800 rounded-xl transition-all">
                            طلباتي
                        </a>
                        <a href="profile.php" class="w-10 h-10 bg-primary-50 rounded-xl flex items-center justify-center text-primary-700 hover:bg-primary-100 transition-all">
                            <i data-feather="user" class="w-5 h-5"></i>
                        </a>
                    <?php else: ?>
                        <a href="../login.php" class="px-6 py-2 text-sm font-black text-primary-800 hover:bg-primary-50 rounded-xl transition-all">دخول</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main class="flex-grow py-12">
        <div class="container mx-auto px-4 lg:px-8 max-w-4xl">
            
            <!-- Tracking Hero Section -->
            <div class="bg-primary-900 rounded-[3rem] p-8 md:p-16 text-center relative overflow-hidden mb-12 shadow-2xl shadow-primary-900/20">
                <div class="absolute inset-0 opacity-10">
                    <svg width="100%" height="100%" viewBox="0 0 100 100" preserveAspectRatio="none">
                        <path d="M0 100 C 20 0 50 0 100 100 Z" fill="white"></path>
                    </svg>
                </div>
                <div class="relative z-10">
                    <div class="w-20 h-20 bg-white/10 backdrop-blur-md rounded-[2rem] flex items-center justify-center mx-auto mb-8 border border-white/10 shadow-xl">
                        <i data-feather="search" class="w-10 h-10 text-white"></i>
                    </div>
                    <h1 class="text-3xl md:text-4xl font-black text-white mb-6 leading-tight">تتبع حالة معاملتك</h1>
                    <p class="text-primary-100/70 text-lg mb-10 font-medium max-w-xl mx-auto">أدخل رقم الطلب الخاص بك لمتابعة آخر المستجدات والجدول الزمني للإجراءات.</p>

                    <!-- Search Form -->
                    <form action="" method="GET" class="max-w-md mx-auto relative group">
                        <div class="absolute inset-0 bg-primary-400/20 blur-2xl rounded-3xl group-focus-within:bg-primary-400/40 transition-all"></div>
                        <div class="relative flex gap-3 p-2 bg-white rounded-[2rem] shadow-2xl">
                            <div class="flex-1 relative flex items-center">
                                <i data-feather="hash" class="w-5 h-5 text-slate-400 absolute right-5"></i>
                                <input type="text" name="number" value="<?php echo $requestNumber; ?>"
                                       placeholder="مثال: REQ-2024..."
                                       class="w-full pr-14 pl-6 py-4 rounded-2xl border-0 focus:ring-0 text-slate-800 font-black placeholder:text-slate-400 font-mono text-sm"
                                       required>
                            </div>
                            <button type="submit" class="px-8 py-4 bg-primary-800 text-white rounded-[1.5rem] hover:bg-primary-950 transition-all font-black shadow-lg">
                                تتبع
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Results Section -->
            <?php if ($searched && !$request): ?>
                <div class="bg-white rounded-[3rem] shadow-sm border border-slate-100 p-12 text-center animate-fade-in">
                    <div class="w-24 h-24 bg-rose-50 rounded-[2.5rem] flex items-center justify-center mx-auto mb-8 text-rose-500 shadow-sm">
                        <i data-feather="alert-circle" class="w-12 h-12"></i>
                    </div>
                    <h3 class="text-2xl font-black text-slate-800 mb-4">عذراً، الطلب غير موجود</h3>
                    <p class="text-slate-500 font-medium mb-8 max-w-sm mx-auto">لم نتمكن من العثور على أي بيانات مرتبطة برقم الطلب <span class="font-mono text-slate-800 font-black"><?php echo $requestNumber; ?></span>. يرجى التأكد من الرقم والمحاولة مرة أخرى.</p>
                </div>
            <?php elseif ($request): ?>
                <?php $status = $statusConfig[$request['status']]; ?>

                <div class="space-y-8 animate-fade-in">
                    
                    <!-- Request Summary Card -->
                    <div class="bg-white rounded-[3rem] shadow-sm border border-slate-100 p-8 md:p-12">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-8 mb-10 pb-10 border-b border-slate-50">
                            <div>
                                <h2 class="text-2xl font-black text-slate-900 mb-3"><?php echo $request['service_title']; ?></h2>
                                <div class="flex items-center gap-3">
                                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">رقم المعاملة</span>
                                    <span class="px-4 py-1 bg-slate-100 text-slate-700 rounded-full font-mono font-black text-xs"><?php echo $request['request_number']; ?></span>
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-3">
                                <span class="inline-flex items-center gap-3 px-6 py-3 rounded-2xl text-sm font-black shadow-sm border <?php echo $status['color']; ?>">
                                    <div class="w-2 h-2 rounded-full <?php echo $status['bg']; ?> animate-pulse"></div>
                                    <?php echo $status['label']; ?>
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                            <div class="space-y-2">
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">صاحب الطلب</p>
                                <p class="font-black text-slate-800 text-sm"><?php echo $request['citizen_name']; ?></p>
                            </div>
                            <div class="space-y-2">
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">تاريخ التقديم</p>
                                <p class="font-black text-slate-800 text-sm"><?php echo formatDate($request['created_at']); ?></p>
                            </div>
                            <div class="space-y-2">
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">آخر تحديث</p>
                                <p class="font-black text-slate-800 text-sm"><?php echo formatDate($request['updated_at']); ?></p>
                            </div>
                            <div class="space-y-2">
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">مدة المعاملة</p>
                                <p class="font-black text-primary-700 text-sm"><?php echo timeAgo($request['created_at']); ?></p>
                            </div>
                        </div>

                        <?php if ($request['notes']): ?>
                            <div class="mt-10 p-6 bg-amber-50 rounded-3xl border border-amber-100 flex gap-5">
                                <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-amber-600 shadow-sm flex-shrink-0">
                                    <i data-feather="info" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <p class="text-[10px] font-black text-amber-600 uppercase tracking-widest mb-1">ملاحظة هامة من الإدارة</p>
                                    <p class="text-sm text-amber-900 font-bold leading-relaxed"><?php echo $request['notes']; ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Timeline Section -->
                    <div class="bg-white rounded-[3rem] shadow-sm border border-slate-100 p-8 md:p-12">
                        <h3 class="text-xl font-black text-slate-900 mb-10 flex items-center gap-4">
                            <div class="w-10 h-10 bg-primary-50 rounded-2xl flex items-center justify-center text-primary-700 shadow-sm">
                                <i data-feather="activity" class="w-5 h-5"></i>
                            </div>
                            الجدول الزمني للتحديثات
                        </h3>

                        <?php if (empty($history)): ?>
                            <div class="text-center py-12">
                                <p class="text-slate-400 font-bold">بانتظار بدء الإجراءات الإدارية على طلبك</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-0">
                                <?php foreach ($history as $index => $h): ?>
                                    <?php
                                    $newStatus = $statusConfig[$h['new_status']] ?? ['label' => $h['new_status'], 'bg' => 'bg-slate-400', 'icon' => 'circle', 'ring' => 'ring-slate-50'];
                                    ?>
                                    <div class="relative flex gap-8 pb-12 timeline-item">
                                        <div class="relative z-10 timeline-line">
                                            <div class="w-16 h-16 bg-white rounded-[1.5rem] shadow-xl shadow-slate-200/50 flex items-center justify-center border border-slate-50 ring-8 <?php echo $newStatus['ring']; ?>">
                                                <div class="w-10 h-10 rounded-xl flex items-center justify-center <?php echo $newStatus['bg']; ?> text-white shadow-lg">
                                                    <i data-feather="<?php echo $newStatus['icon']; ?>" class="w-5 h-5"></i>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex-1 pt-2">
                                            <div class="flex flex-wrap items-center justify-between gap-4 mb-3">
                                                <h4 class="text-lg font-black text-slate-800"><?php echo $newStatus['label']; ?></h4>
                                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest bg-slate-50 px-3 py-1 rounded-full"><?php echo formatDateTime($h['created_at']); ?></span>
                                            </div>
                                            <?php if ($h['note']): ?>
                                                <p class="text-slate-500 text-sm font-medium leading-relaxed bg-slate-50/50 p-4 rounded-2xl border border-slate-50"><?php echo $h['note']; ?></p>
                                            <?php endif; ?>
                                            <?php if ($h['admin_name']): ?>
                                                <div class="mt-3 flex items-center gap-2 text-[10px] font-black text-primary-700/50 uppercase tracking-widest">
                                                    <i data-feather="user" class="w-3 h-3"></i>
                                                    بواسطة: <?php echo $h['admin_name']; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- CTA Section for Non-Logged Users -->
                    <?php if (!isLoggedIn()): ?>
                        <div class="bg-primary-800 rounded-[3rem] p-10 text-white relative overflow-hidden shadow-2xl shadow-primary-900/20">
                            <div class="absolute inset-0 hero-pattern opacity-10"></div>
                            <div class="relative z-10 flex flex-col md:flex-row items-center justify-between gap-8">
                                <div class="text-center md:text-right">
                                    <h3 class="text-xl font-black mb-2">هل ترغب في إدارة أسهل لطلباتك؟</h3>
                                    <p class="text-primary-100/70 text-sm font-medium">سجل حسابك الآن لتلقي التنبيهات الفورية ومتابعة كافة معاملاتك من مكان واحد.</p>
                                </div>
                                <a href="../register.php" class="whitespace-nowrap px-10 py-4 bg-white text-primary-900 rounded-2xl font-black text-sm hover:bg-slate-100 transition-all shadow-xl shadow-black/10">
                                    إنشاء حساب جديد
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-950 text-slate-500 py-10 mt-auto border-t border-white/5">
        <div class="container mx-auto px-4 text-center">
            <p class="text-[10px] font-black uppercase tracking-[0.2em]">© <?php echo date('Y'); ?> <?php echo getSetting('site_name'); ?> • نظام المعاملات الرقمي</p>
        </div>
    </footer>

    <script>
        feather.replace();
    </script>
</body>
</html>
