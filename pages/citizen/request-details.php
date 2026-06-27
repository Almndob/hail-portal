<?php
/**
 * صفحة تفاصيل الطلب
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireLogin();

$requestId = intval($_GET['id'] ?? 0);
if (!$requestId) {
    redirectWithMessage('my-requests.php', 'رقم الطلب غير صالح', 'error');
}

$db = db();

// Get request
$stmt = $db->prepare("
    SELECT r.*, s.title as service_title, s.category_id
    FROM requests r
    JOIN services s ON r.service_id = s.id
    WHERE r.id = ? AND r.citizen_id = ?
");
$stmt->execute([$requestId, $_SESSION['citizen_id']]);
$request = $stmt->fetch();

if (!$request) {
    redirectWithMessage('my-requests.php', 'الطلب غير موجود', 'error');
}

// Get attachments
$stmt = $db->prepare("SELECT * FROM attachments WHERE request_id = ?");
$stmt->execute([$requestId]);
$attachments = $stmt->fetchAll();

// Get status history
$stmt = $db->prepare("
    SELECT sh.*, a.name as admin_name
    FROM status_histories sh
    LEFT JOIN admins a ON sh.changed_by = a.id
    WHERE sh.request_id = ?
    ORDER BY sh.created_at DESC
");
$stmt->execute([$requestId]);
$history = $stmt->fetchAll();

$statusLabels = REQUEST_STATUS;
$statusColors = [
    'received' => ['bg' => 'bg-gray-100', 'text' => 'text-gray-700', 'border' => 'border-gray-300', 'icon' => 'inbox'],
    'under_review' => ['bg' => 'bg-yellow-50', 'text' => 'text-yellow-700', 'border' => 'border-yellow-300', 'icon' => 'search'],
    'in_progress' => ['bg' => 'bg-blue-50', 'text' => 'text-blue-700', 'border' => 'border-blue-300', 'icon' => 'loader'],
    'completed' => ['bg' => 'bg-green-50', 'text' => 'text-green-700', 'border' => 'border-green-300', 'icon' => 'check-circle'],
    'rejected' => ['bg' => 'bg-red-50', 'text' => 'text-red-700', 'border' => 'border-red-300', 'icon' => 'x-circle'],
    'postponed' => ['bg' => 'bg-orange-50', 'text' => 'text-orange-700', 'border' => 'border-orange-300', 'icon' => 'pause-circle']
];

$currentStatus = $statusColors[$request['status']];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل الطلب - <?php echo getSetting('site_name'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/feather-icons"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        * { font-family: 'Cairo', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex flex-col">

    <!-- Header -->
    <header class="bg-white shadow-sm">
        <nav class="container mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <a href="../../index.php" class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-primary-800 rounded-lg flex items-center justify-center">
                        <i data-feather="shield" class="w-7 h-7 text-white"></i>
                    </div>
                    <div>
                        <h1 class="text-lg font-bold text-primary-800"><?php echo getSetting('site_name'); ?></h1>
                    </div>
                </a>
                <div class="flex items-center gap-4">
                    <a href="my-requests.php" class="px-4 py-2 text-gray-600 hover:text-primary-700">طلباتي</a>
                    <a href="profile.php" class="flex items-center gap-2">
                        <div class="w-8 h-8 bg-primary-100 rounded-full flex items-center justify-center">
                            <i data-feather="user" class="w-4 h-4 text-primary-700"></i>
                        </div>
                    </a>
                    <a href="../../api/auth.php?action=logout" class="text-gray-500 hover:text-red-600">
                        <i data-feather="log-out" class="w-5 h-5"></i>
                    </a>
                </div>
            </div>
        </nav>
    </header>

    <!-- Breadcrumb -->
    <div class="bg-white border-b">
        <div class="container mx-auto px-4 py-3">
            <nav class="flex items-center gap-2 text-sm text-gray-600">
                <a href="../../index.php" class="hover:text-primary-700">الرئيسية</a>
                <i data-feather="chevron-left" class="w-4 h-4"></i>
                <a href="my-requests.php" class="hover:text-primary-700">طلباتي</a>
                <i data-feather="chevron-left" class="w-4 h-4"></i>
                <span class="text-gray-800"><?php echo $request['request_number']; ?></span>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <main class="flex-grow py-8">
        <div class="container mx-auto px-4 max-w-4xl">
            <!-- Request Header -->
            <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-6">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-800 mb-2"><?php echo $request['title']; ?></h1>
                        <p class="text-gray-500 flex items-center gap-2">
                            <span class="font-mono text-primary-700"><?php echo $request['request_number']; ?></span>
                            <span>•</span>
                            <span><?php echo $request['service_title']; ?></span>
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-medium border <?php echo $currentStatus['bg']; ?> <?php echo $currentStatus['text']; ?>">
                        <i data-feather="<?php echo $currentStatus['icon']; ?>" class="w-4 h-4"></i>
                        <?php echo $statusLabels[$request['status']]['label']; ?>
                    </span>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-xs text-gray-500 mb-1">تاريخ التقديم</p>
                        <p class="font-medium text-gray-800"><?php echo formatDate($request['created_at']); ?></p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-xs text-gray-500 mb-1">آخر تحديث</p>
                        <p class="font-medium text-gray-800"><?php echo formatDate($request['updated_at']); ?></p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-xs text-gray-500 mb-1">مدة المعالجة</p>
                        <p class="font-medium text-gray-800"><?php echo timeAgo($request['created_at']); ?></p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-xs text-gray-500 mb-1">رقم الطلب</p>
                        <p class="font-mono font-medium text-primary-700"><?php echo $request['request_number']; ?></p>
                    </div>
                </div>
            </div>

            <div class="grid lg:grid-cols-3 gap-6">
                <!-- Main Info -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Description -->
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                            <i data-feather="file-text" class="w-5 h-5 text-primary-600"></i>
                            تفاصيل الطلب
                        </h2>
                        <p class="text-gray-700 leading-relaxed whitespace-pre-wrap"><?php echo $request['description']; ?></p>
                        <?php if ($request['location']): ?>
                            <div class="mt-4 p-4 bg-gray-50 rounded-lg flex items-center gap-3">
                                <i data-feather="map-pin" class="w-5 h-5 text-gray-500"></i>
                                <span class="text-gray-700"><?php echo $request['location']; ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Notes -->
                    <?php if ($request['notes']): ?>
                        <div class="bg-white rounded-xl shadow-sm p-6">
                            <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                                <i data-feather="message-circle" class="w-5 h-5 text-yellow-600"></i>
                                ملاحظات الإدارة
                            </h2>
                            <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                                <p class="text-gray-700"><?php echo $request['notes']; ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Attachments -->
                    <?php if (!empty($attachments)): ?>
                        <div class="bg-white rounded-xl shadow-sm p-6">
                            <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                                <i data-feather="paperclip" class="w-5 h-5 text-primary-600"></i>
                                المرفقات
                            </h2>
                            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                                <?php foreach ($attachments as $att): ?>
                                    <a href="../../<?php echo $att['file_path']; ?>" target="_blank"
                                       class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                                        <i data-feather="file" class="w-5 h-5 text-gray-500"></i>
                                        <div>
                                            <p class="text-sm text-gray-800 truncate"><?php echo $att['file_name']; ?></p>
                                            <p class="text-xs text-gray-500"><?php echo formatFileSize($att['file_size']); ?></p>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Status History -->
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                            <i data-feather="git-branch" class="w-5 h-5 text-primary-600"></i>
                            سجل التحديثات
                        </h2>

                        <?php if (empty($history)): ?>
                            <p class="text-center text-gray-500 py-8">لا توجد تحديثات حتى الآن</p>
                        <?php else: ?>
                            <div class="relative">
                                <div class="absolute right-5 top-0 bottom-0 w-0.5 bg-gray-200"></div>
                                <div class="space-y-4">
                                    <?php foreach ($history as $h): ?>
                                        <?php $hStatus = $statusColors[$h['new_status']]; ?>
                                        <div class="relative flex gap-4">
                                            <div class="w-10 h-10 rounded-full flex items-center justify-center bg-primary-800 text-white z-10">
                                                <i data-feather="<?php echo $hStatus['icon']; ?>" class="w-5 h-5"></i>
                                            </div>
                                            <div class="flex-1 bg-gray-50 rounded-lg p-4">
                                                <div class="flex items-center justify-between mb-2">
                                                    <span class="font-medium text-gray-800"><?php echo $statusLabels[$h['new_status']]['label']; ?></span>
                                                    <span class="text-xs text-gray-500"><?php echo formatDateTime($h['created_at']); ?></span>
                                                </div>
                                                <?php if ($h['note']): ?>
                                                    <p class="text-sm text-gray-600"><?php echo $h['note']; ?></p>
                                                <?php endif; ?>
                                                <?php if ($h['admin_name']): ?>
                                                    <p class="text-xs text-gray-500 mt-2">بواسطة: <?php echo $h['admin_name']; ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-xl shadow-sm p-6 sticky top-24">
                        <h3 class="font-bold text-gray-800 mb-4">معلومات الطلب</h3>
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-500">رقم الطلب</span>
                                <span class="font-mono font-medium"><?php echo $request['request_number']; ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">الخدمة</span>
                                <span class="font-medium text-left"><?php echo $request['service_title']; ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">تاريخ التقديم</span>
                                <span class="text-left"><?php echo formatDate($request['created_at']); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">آخر تحديث</span>
                                <span class="text-left"><?php echo formatDate($request['updated_at']); ?></span>
                            </div>
                        </div>

                        <hr class="my-4 border-gray-100">

                        <div class="space-y-3">
                            <a href="track-request.php?number=<?php echo $request['request_number']; ?>"
                               class="w-full py-2 bg-primary-800 text-white rounded-lg hover:bg-primary-900 transition text-center block text-sm">
                                <i data-feather="external-link" class="w-4 h-4 inline ml-1"></i>
                                مشاركة رابط التتبع
                            </a>
                            <a href="new-request.php"
                               class="w-full py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-center block text-sm">
                                <i data-feather="plus-circle" class="w-4 h-4 inline ml-1"></i>
                                طلب جديد
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-900 text-gray-300 py-8 mt-auto">
        <div class="container mx-auto px-4 text-center">
            <p class="text-sm">© <?php echo date('Y'); ?> <?php echo getSetting('site_name'); ?>. جميع الحقوق محفوظة.</p>
        </div>
    </footer>

    <script src="https://unpkg.com/feather-icons"></script>
    <script>feather.replace();</script>
</body>
</html>