<?php
/**
 * صفحة تقديم طلب جديد -
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireLogin();

$db = db();

// Get services
$services = $db->query("
    SELECT s.*, c.name as category_name
    FROM services s
    LEFT JOIN categories c ON s.category_id = c.id
    WHERE s.is_active = 1
    ORDER BY c.sort_order, s.title
")->fetchAll();

$selectedService = null;
if (isset($_GET['service'])) {
    $stmt = $db->prepare("SELECT * FROM services WHERE id = ? AND is_active = 1");
    $stmt->execute([$_GET['service']]);
    $selectedService = $stmt->fetch();
}

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    $service_id = (int)($_POST['service_id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $location = sanitize($_POST['location'] ?? '');

    // Validation
    if (empty($service_id)) {
        $errors['service_id'] = 'يرجى اختيار الخدمة';
    }
    if (empty($title)) {
        $errors['title'] = 'يرجى إدخال عنوان الطلب';
    }
    if (empty($description)) {
        $errors['description'] = 'يرجى إدخال وصف الطلب';
    }

    if (empty($errors)) {
        // Get service info
        $stmt = $db->prepare("SELECT * FROM services WHERE id = ?");
        $stmt->execute([$service_id]);
        $service = $stmt->fetch();

        // Create request
        $requestNumber = generateRequestNumber();
        $stmt = $db->prepare("
            INSERT INTO requests (request_number, citizen_id, service_id, title, description, location, status)
            VALUES (?, ?, ?, ?, ?, ?, 'received')
        ");
        $stmt->execute([$requestNumber, $_SESSION['citizen_id'], $service_id, $title, $description, $location]);
        $requestId = $db->lastInsertId();

        // Log status
        logStatusChange($requestId, null, 'received', 'تم استلام الطلب');

        // Create notification
        createNotification(
            $_SESSION['citizen_id'],
            'تم استلام طلبك',
            'تم استلام طلبك رقم ' . $requestNumber . ' بنجاح. يمكنك متابعة حالته من صفحة طلباتي.',
            $requestId,
            'success',
            'pages/citizen/request-details.php?id=' . $requestId
        );

        redirectWithMessage('request-details.php?id=' . $requestId, 'تم تقديم طلبك بنجاح! رقم الطلب: ' . $requestNumber, 'success');
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقديم طلب جديد - <?php echo getSetting('site_name'); ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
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
        .bg-pattern {
            background-color: #f8fafc;
            background-image: radial-gradient(#e2e8f0 0.5px, transparent 0.5px);
            background-size: 24px 24px;
        }
        .form-input-focus {
            @apply focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 focus:bg-white outline-none transition-all duration-200;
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
                        <h1 class="text-lg font-black text-primary-900 leading-none"><?php echo getSetting('site_name'); ?></h1>
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">الخدمات الإلكترونية</p>
                    </div>
                </a>
                
                <div class="flex items-center gap-3">
                    <a href="my-requests.php" class="hidden sm:flex items-center gap-2 px-4 py-2 text-sm font-bold text-slate-600 hover:text-primary-800 hover:bg-primary-50 rounded-xl transition-all">
                        <i data-feather="list" class="w-4 h-4"></i>
                        طلباتي
                    </a>
                    <div class="w-px h-6 bg-slate-200 hidden sm:block mx-2"></div>
                    <a href="../../api/auth.php?action=logout" class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-all">
                        <i data-feather="log-out" class="w-5 h-5"></i>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Page Content -->
    <main class="flex-grow py-10">
        <div class="container mx-auto px-4 lg:px-8">
            
            <!-- Breadcrumbs -->
            <nav class="flex items-center gap-2 text-[11px] font-black text-slate-400 uppercase tracking-widest mb-6 px-2">
                <a href="../../index.php" class="hover:text-primary-600 transition-colors">الرئيسية</a>
                <i data-feather="chevron-left" class="w-3 h-3"></i>
                <a href="my-requests.php" class="hover:text-primary-600 transition-colors">طلباتي</a>
                <i data-feather="chevron-left" class="w-3 h-3"></i>
                <span class="text-primary-800">تقديم طلب جديد</span>
            </nav>

            <div class="max-w-3xl mx-auto">
                <!-- Form Header -->
                <div class="text-center mb-10">
                    <div class="inline-flex items-center justify-center w-20 h-20 bg-primary-50 rounded-[2.5rem] mb-4">
                        <i data-feather="edit-3" class="w-10 h-10 text-primary-700"></i>
                    </div>
                    <h1 class="text-3xl font-black text-slate-800">بدء معاملة جديدة</h1>
                    <p class="text-slate-500 mt-2 font-medium">يرجى تزويدنا بالتفاصيل اللازمة لمعالجة طلبك بدقة</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="mb-8 p-6 bg-rose-50 border-r-4 border-rose-500 rounded-[2rem] shadow-sm animate-pulse">
                        <div class="flex items-center gap-3 text-rose-800 mb-3">
                            <i data-feather="alert-triangle" class="w-6 h-6"></i>
                            <span class="font-black text-lg">تنبيه: توجد أخطاء في المدخلات</span>
                        </div>
                        <ul class="text-sm text-rose-700 space-y-2 font-bold mr-9">
                            <?php foreach ($errors as $error): ?>
                                <li class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 bg-rose-400 rounded-full"></span>
                                    <?php echo $error; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" class="bg-white rounded-[3rem] shadow-xl shadow-slate-200/50 border border-slate-100 overflow-hidden">
                    <div class="p-8 md:p-12 space-y-8">
                        
                        <!-- Service Selection -->
                        <div class="space-y-3">
                            <label class="block text-sm font-black text-slate-700 mr-2 flex items-center gap-2">
                                <i data-feather="layers" class="w-4 h-4 text-primary-600"></i>
                                اختر الخدمة المطلوبة
                            </label>
                            <div class="relative group">
                                <select name="service_id" id="serviceSelect"
                                        class="w-full px-6 py-4 bg-slate-50 border <?php echo isset($errors['service_id']) ? 'border-rose-300 ring-4 ring-rose-500/5' : 'border-slate-200'; ?> rounded-[2rem] focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 focus:bg-white outline-none transition-all duration-200 appearance-none font-bold text-slate-700"
                                        required onchange="updateServiceInfo()">
                                    <option value="">-- اضغط للاختيار من القائمة --</option>
                                    <?php
                                    $currentCategory = '';
                                    foreach ($services as $svc):
                                        if ($svc['category_name'] !== $currentCategory):
                                            if ($currentCategory) echo '</optgroup>';
                                            echo '<optgroup label="📂 ' . $svc['category_name'] . '">';
                                            $currentCategory = $svc['category_name'];
                                        endif;
                                    ?>
                                        <option value="<?php echo $svc['id']; ?>" 
                                                data-duration="<?php echo $svc['duration']; ?>"
                                                data-fees="<?php echo $svc['fees']; ?>"
                                                <?php echo ($selectedService && $selectedService['id'] == $svc['id']) || ($old['service_id'] ?? 0) == $svc['id'] ? 'selected' : ''; ?>>
                                            <?php echo $svc['title']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <?php if ($currentCategory) echo '</optgroup>'; ?>
                                </select>
                                <div class="absolute inset-y-0 left-0 pl-6 flex items-center pointer-events-none text-slate-400 group-focus-within:text-primary-600">
                                    <i data-feather="chevron-down" class="w-5 h-5"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Dynamic Service Info -->
                        <div id="serviceInfo" class="hidden animate-fade-in">
                            <div class="flex flex-wrap gap-4 p-5 bg-primary-50/50 rounded-3xl border border-primary-100">
                                <div class="flex items-center gap-3 px-4 py-2 bg-white rounded-2xl shadow-sm">
                                    <div class="w-8 h-8 bg-primary-100 rounded-xl flex items-center justify-center text-primary-700">
                                        <i data-feather="clock" class="w-4 h-4"></i>
                                    </div>
                                    <div class="text-xs">
                                        <p class="text-slate-400 font-bold uppercase tracking-widest text-[9px]">مدة الإنجاز المتوقعة</p>
                                        <p id="serviceDuration" class="font-black text-primary-900"></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3 px-4 py-2 bg-white rounded-2xl shadow-sm">
                                    <div class="w-8 h-8 bg-amber-100 rounded-xl flex items-center justify-center text-amber-700">
                                        <i data-feather="credit-card" class="w-4 h-4"></i>
                                    </div>
                                    <div class="text-xs">
                                        <p class="text-slate-400 font-bold uppercase tracking-widest text-[9px]">الرسوم المقررة</p>
                                        <p id="serviceFees" class="font-black text-amber-900"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-8">
                            <!-- Title -->
                            <div class="space-y-3">
                                <label class="block text-sm font-black text-slate-700 mr-2 flex items-center gap-2">
                                    <i data-feather="type" class="w-4 h-4 text-primary-600"></i>
                                    عنوان الطلب
                                </label>
                                <input type="text" name="title" value="<?php echo $old['title'] ?? ''; ?>"
                                       class="w-full px-6 py-4 bg-slate-50 border <?php echo isset($errors['title']) ? 'border-rose-300 ring-4 ring-rose-500/5' : 'border-slate-200'; ?> rounded-[2rem] focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 focus:bg-white outline-none transition-all duration-200 font-bold text-slate-700 placeholder:text-slate-400"
                                       placeholder="مثال: طلب صيانة رصيف، استفسار عن رخصة..." required>
                            </div>

                            <!-- Description -->
                            <div class="space-y-3">
                                <label class="block text-sm font-black text-slate-700 mr-2 flex items-center gap-2">
                                    <i data-feather="align-right" class="w-4 h-4 text-primary-600"></i>
                                    تفاصيل الطلب
                                </label>
                                <textarea name="description" rows="5"
                                          class="w-full px-6 py-5 bg-slate-50 border <?php echo isset($errors['description']) ? 'border-rose-300 ring-4 ring-rose-500/5' : 'border-slate-200'; ?> rounded-[2.5rem] focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 focus:bg-white outline-none transition-all duration-200 font-medium text-slate-700 placeholder:text-slate-400"
                                          placeholder="يرجى شرح طلبك بالتفصيل لتمكيننا من خدمتك بشكل أفضل..." required><?php echo $old['description'] ?? ''; ?></textarea>
                            </div>

                            <!-- Location -->
                            <div class="space-y-3">
                                <label class="block text-sm font-black text-slate-700 mr-2 flex items-center gap-2">
                                    <i data-feather="map-pin" class="w-4 h-4 text-primary-600"></i>
                                    الموقع أو العنوان (اختياري)
                                </label>
                                <div class="relative group">
                                    <div class="absolute inset-y-0 right-0 pr-6 flex items-center pointer-events-none text-slate-400 group-focus-within:text-primary-600">
                                        <i data-feather="navigation" class="w-5 h-5"></i>
                                    </div>
                                    <input type="text" name="location" value="<?php echo $old['location'] ?? ''; ?>"
                                           class="w-full pr-14 pl-6 py-4 bg-slate-50 border border-slate-200 rounded-[2rem] focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 focus:bg-white outline-none transition-all duration-200 font-bold text-slate-700 placeholder:text-slate-400"
                                           placeholder="الحي، اسم الشارع، أو وصف المكان">
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex flex-col sm:flex-row items-center gap-4 pt-6">
                            <button type="submit" class="w-full sm:flex-1 py-5 bg-primary-800 text-white rounded-[2rem] hover:bg-primary-900 transition-all font-black text-lg shadow-xl shadow-primary-900/20 flex items-center justify-center gap-3 active:scale-[0.98]">
                                <i data-feather="send" class="w-6 h-6"></i>
                                إرسال الطلب الآن
                            </button>
                            <a href="my-requests.php" class="w-full sm:w-auto px-10 py-5 bg-slate-100 text-slate-600 rounded-[2rem] hover:bg-slate-200 transition-all font-black text-center">
                                إلغاء
                            </a>
                        </div>
                    </div>

                    <!-- Form Footer Tips -->
                    <div class="bg-slate-50/80 border-t border-slate-100 p-8 md:px-12">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 bg-white rounded-2xl flex items-center justify-center shadow-sm text-primary-600 flex-shrink-0">
                                <i data-feather="info" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h4 class="font-black text-slate-800 text-sm mb-1">تعليمات التقديم:</h4>
                                <ul class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-2">
                                    <li class="flex items-center gap-2 text-xs font-bold text-slate-500">
                                        <span class="w-1.5 h-1.5 bg-primary-400 rounded-full"></span>
                                        تأكد من اختيار الخدمة الصحيحة لتسريع المعالجة
                                    </li>
                                    <li class="flex items-center gap-2 text-xs font-bold text-slate-500">
                                        <span class="w-1.5 h-1.5 bg-primary-400 rounded-full"></span>
                                        سيصلك إشعار فوري عند تغيير حالة الطلب
                                    </li>
                                    <li class="flex items-center gap-2 text-xs font-bold text-slate-500">
                                        <span class="w-1.5 h-1.5 bg-primary-400 rounded-full"></span>
                                        يمكنك تعديل بياناتك الشخصية من صفحة الملف الشخصي
                                    </li>
                                    <li class="flex items-center gap-2 text-xs font-bold text-slate-500">
                                        <span class="w-1.5 h-1.5 bg-primary-400 rounded-full"></span>
                                        رقم الطلب هو مرجعك الأساسي عند المراجعة
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 py-12 mt-10">
        <div class="container mx-auto px-4 text-center">
            <div class="flex flex-col items-center gap-4">
                <div class="w-10 h-10 bg-white/5 rounded-xl flex items-center justify-center mb-2">
                    <i data-feather="shield" class="w-5 h-5 text-white/50"></i>
                </div>
                <p class="text-sm font-bold">© <?php echo date('Y'); ?> <?php echo getSetting('site_name'); ?>. كافة الحقوق محفوظة.</p>
                <div class="flex items-center gap-6 mt-2">
                    <a href="#" class="text-[10px] font-black uppercase tracking-widest hover:text-white transition-colors">الدعم الفني</a>
                    <a href="#" class="text-[10px] font-black uppercase tracking-widest hover:text-white transition-colors">الأسئلة الشائعة</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        feather.replace();

        function updateServiceInfo() {
            const select = document.getElementById('serviceSelect');
            const info = document.getElementById('serviceInfo');
            const duration = document.getElementById('serviceDuration');
            const fees = document.getElementById('serviceFees');

            const option = select.options[select.selectedIndex];
            if (option.value && !option.disabled) {
                const dur = option.dataset.duration || 'يتم تحديده لاحقاً';
                const fee = parseFloat(option.dataset.fees) || 0;

                duration.textContent = dur;
                fees.textContent = fee > 0 ? fee.toFixed(2) + ' ر.س' : 'خدمة مجانية';
                
                info.classList.remove('hidden');
                info.classList.add('animate-fade-in');
            } else {
                info.classList.add('hidden');
            }
        }

        // Initialize on load
        window.addEventListener('DOMContentLoaded', updateServiceInfo);
    </script>
</body>
</html>
