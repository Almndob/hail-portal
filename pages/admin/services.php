<?php
/**
 * إدارة الخدمات - الأدمن
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdmin();

$admin = getCurrentAdmin();
$db = db();

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Filters
$categoryFilter = sanitize($_GET['category'] ?? '');
$search = sanitize($_GET['search'] ?? '');

// Build query
$where = [];
$params = [];

if ($categoryFilter) {
    $where[] = "s.category_id = ?";
    $params[] = $categoryFilter;
}

if ($search) {
    $where[] = "(s.title LIKE ? OR c.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total services
$stmt = $db->prepare("SELECT COUNT(*) FROM services s LEFT JOIN categories c ON s.category_id = c.id $whereClause");
$stmt->execute($params);
$totalServices = $stmt->fetchColumn();
$totalPages = ceil($totalServices / $perPage);

// Get services with category info
$sql = "
    SELECT s.*, c.name as category_name
    FROM services s
    LEFT JOIN categories c ON s.category_id = c.id
    $whereClause
    ORDER BY s.created_at DESC
    LIMIT $perPage OFFSET $offset
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

// Get all categories for filter dropdown
$categories = $db->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY sort_order, name")->fetchAll();

// Get pending requests count for sidebar badge
$pendingCount = $db->query("SELECT COUNT(*) FROM requests WHERE status IN ('received', 'under_review')")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الخدمات - <?php echo getSetting('site_name'); ?></title>
    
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
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-50 font-cairo" x-data="serviceManager()">
    
    <!-- Header -->
    <header class="bg-white shadow-sm sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-gray-900">إدارة الخدمات</h1>
                </div>
                
                <div class="flex items-center gap-4">
                    <span class="text-sm text-gray-600">مرحباً، <?php echo sanitize($admin['name']); ?></span>
                    <a href="logout.php" class="text-sm text-red-600 hover:text-red-700">تسجيل الخروج</a>
                </div>
            </div>
        </div>
    </header>

    <div class="flex h-[calc(100vh-73px)]">
        <!-- Sidebar -->
        <aside class="w-64 bg-gray-900 text-white flex-shrink-0 overflow-y-auto">
            <nav class="p-4 space-y-2">
                <!-- الرئيسية Section -->
                <div class="mb-4">
                    <h3 class="text-xs font-semibold text-gray-400 uppercase mb-2">الرئيسية</h3>
                    <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-gray-300 hover:bg-gray-800 transition">
                        <i data-feather="home" class="w-5 h-5"></i>
                        <span>لوحة التحكم</span>
                    </a>
                    <a href="requests.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-gray-300 hover:bg-gray-800 transition relative">
                        <i data-feather="inbox" class="w-5 h-5"></i>
                        <span>الطلبات</span>
                        <?php if ($pendingCount > 0): ?>
                            <span class="absolute left-2 top-1/2 -translate-y-1/2 bg-red-500 text-white text-xs rounded-full w-6 h-6 flex items-center justify-center"><?php echo $pendingCount; ?></span>
                        <?php endif; ?>
                    </a>
                </div>

                <!-- إدارة Section -->
                <div class="mb-4">
                    <h3 class="text-xs font-semibold text-gray-400 uppercase mb-2">إدارة</h3>
                    <a href="services.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-gray-800 text-white transition">
                        <i data-feather="grid" class="w-5 h-5"></i>
                        <span>الخدمات</span>
                    </a>
                    <a href="categories.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-gray-300 hover:bg-gray-800 transition">
                        <i data-feather="folder" class="w-5 h-5"></i>
                        <span>التصنيفات</span>
                    </a>
                    <a href="citizens.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-gray-300 hover:bg-gray-800 transition">
                        <i data-feather="users" class="w-5 h-5"></i>
                        <span>المواطنون</span>
                    </a>
                    <a href="notifications.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-gray-300 hover:bg-gray-800 transition">
                        <i data-feather="bell" class="w-5 h-5"></i>
                        <span>الإشعارات</span>
                    </a>
                    <a href="faqs.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-gray-300 hover:bg-gray-800 transition">
                        <i data-feather="help-circle" class="w-5 h-5"></i>
                        <span>الأسئلة الشائعة</span>
                    </a>
                </div>

                <!-- الإعدادات Section -->
                <div>
                    <h3 class="text-xs font-semibold text-gray-400 uppercase mb-2">الإعدادات</h3>
                    <a href="settings.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-gray-300 hover:bg-gray-800 transition">
                        <i data-feather="settings" class="w-5 h-5"></i>
                        <span>إعدادات النظام</span>
                    </a>
                </div>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                
                <?php if (isset($_SESSION['flash_message'])): ?>
                    <div class="mb-6 p-4 rounded-lg <?php echo $_SESSION['flash_type'] === 'error' ? 'bg-red-50 text-red-800' : 'bg-green-50 text-green-800'; ?>">
                        <?php 
                        echo sanitize($_SESSION['flash_message']);
                        unset($_SESSION['flash_message']);
                        unset($_SESSION['flash_type']);
                        ?>
                    </div>
                <?php endif; ?>

                <!-- Page Header -->
                <div class="mb-6 flex justify-between items-center">
                    <div>
                        <h2 class="text-3xl font-bold text-gray-900">إدارة الخدمات</h2>
                        <p class="text-gray-600 mt-1">عرض وإدارة جميع الخدمات البلدية</p>
                    </div>
                    <button 
                        @click="openServiceModal()"
                        class="px-6 py-3 bg-primary-800 text-white rounded-lg hover:bg-primary-900 transition flex items-center gap-2">
                        <i data-feather="plus" class="w-5 h-5"></i>
                        إضافة خدمة
                    </button>
                </div>

                <!-- Filters -->
                <div class="bg-white rounded-xl shadow-sm border p-6 mb-6">
                    <form method="GET" class="flex flex-wrap gap-4">
                        <!-- Search -->
                        <div class="flex-1 min-w-[250px]">
                            <label class="block text-sm font-medium text-gray-700 mb-2">البحث</label>
                            <input 
                                type="text" 
                                name="search" 
                                value="<?php echo sanitize($search); ?>"
                                placeholder="ابحث بالعنوان أو التصنيف..."
                                class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                            >
                        </div>

                        <!-- Category Filter -->
                        <div class="w-64">
                            <label class="block text-sm font-medium text-gray-700 mb-2">التصنيف</label>
                            <select 
                                name="category" 
                                class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                            >
                                <option value="">جميع التصنيفات</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo $categoryFilter == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo sanitize($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Filter Button -->
                        <div class="flex items-end">
                            <button type="submit" class="px-6 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition flex items-center gap-2">
                                <i data-feather="filter" class="w-4 h-4"></i>
                                تصفية
                            </button>
                        </div>

                        <!-- Reset Button -->
                        <?php if ($search || $categoryFilter): ?>
                        <div class="flex items-end">
                            <a href="services.php" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                                إعادة تعيين
                            </a>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Services Table -->
                <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">العنوان</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">التصنيف</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">مميزة</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المشاهدات</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($services)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                            <i data-feather="inbox" class="w-12 h-12 mx-auto mb-2 text-gray-400"></i>
                                            <p>لا توجد خدمات</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($services as $service): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center">
                                                    <?php if ($service['image']): ?>
                                                        <img src="../../<?php echo sanitize($service['image']); ?>" alt="" class="w-10 h-10 rounded-lg object-cover ml-3">
                                                    <?php else: ?>
                                                        <div class="w-10 h-10 rounded-lg bg-primary-100 flex items-center justify-center ml-3">
                                                            <i data-feather="file-text" class="w-5 h-5 text-primary-600"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <div class="text-sm font-medium text-gray-900"><?php echo sanitize($service['title']); ?></div>
                                                        <div class="text-sm text-gray-500"><?php echo sanitize($service['slug']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php if ($service['category_name']): ?>
                                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                                        <?php echo sanitize($service['category_name']); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-sm text-gray-400">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $service['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                                    <?php echo $service['is_active'] ? 'نشط' : 'غير نشط'; ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <?php if ($service['is_featured']): ?>
                                                    <i data-feather="star" class="w-5 h-5 text-yellow-500 fill-current inline-block"></i>
                                                <?php else: ?>
                                                    <span class="text-gray-300">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <div class="flex items-center gap-1">
                                                    <i data-feather="eye" class="w-4 h-4"></i>
                                                    <?php echo number_format($service['view_count']); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex items-center gap-2">
                                                    <button @click="openServiceModal(<?php echo $service['id']; ?>)" class="text-primary-600 hover:text-primary-900" title="تعديل">
                                                        <i data-feather="edit" class="w-4 h-4"></i>
                                                    </button>
                                                    <button @click="deleteService(<?php echo $service['id']; ?>)" class="text-red-600 hover:text-red-900" title="حذف">
                                                        <i data-feather="trash-2" class="w-4 h-4"></i>
                                                    </button>
                                                    <button @click="toggleStatus(<?php echo $service['id']; ?>)" class="text-gray-600 hover:text-gray-900" title="تبديل الحالة">
                                                        <i data-feather="power" class="w-4 h-4"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="bg-gray-50 px-6 py-4 flex items-center justify-between border-t">
                            <div class="text-sm text-gray-700">
                                عرض <span class="font-medium"><?php echo (($page - 1) * $perPage) + 1; ?></span>
                                إلى <span class="font-medium"><?php echo min($page * $perPage, $totalServices); ?></span>
                                من <span class="font-medium"><?php echo $totalServices; ?></span> خدمة
                            </div>
                            
                            <div class="flex gap-2">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $categoryFilter ? '&category=' . $categoryFilter : ''; ?>" 
                                       class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                                        السابق
                                    </a>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                    <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $categoryFilter ? '&category=' . $categoryFilter : ''; ?>" 
                                       class="px-4 py-2 rounded-lg <?php echo $i === $page ? 'bg-primary-800 text-white' : 'bg-white border border-gray-300 hover:bg-gray-50'; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                    <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $categoryFilter ? '&category=' . $categoryFilter : ''; ?>" 
                                       class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                                        التالي
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </main>
    </div>

    <!-- Service Modal -->
    <div x-show="showModal" 
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto" 
         style="display: none;">
        <!-- Overlay -->
        <div class="fixed inset-0 bg-black bg-opacity-50 transition-opacity" 
             @click="closeModal()"></div>
        
        <!-- Modal Content -->
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="relative bg-white rounded-xl shadow-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto" 
                 @click.stop>
                
                <!-- Modal Header -->
                <div class="sticky top-0 bg-white border-b px-6 py-4 flex justify-between items-center rounded-t-xl">
                    <h3 class="text-xl font-bold text-gray-900" x-text="editMode ? 'تعديل الخدمة' : 'إضافة خدمة جديدة'"></h3>
                    <button @click="closeModal()" class="text-gray-400 hover:text-gray-600">
                        <i data-feather="x" class="w-6 h-6"></i>
                    </button>
                </div>

                <!-- Modal Body -->
                <form @submit.prevent="saveService()" class="p-6">
                    <div class="space-y-4">
                        
                        <!-- Row 1: Title and Slug -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Title -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    عنوان الخدمة <span class="text-red-500">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    x-model="formData.title"
                                    required
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                    placeholder="مثال: رخصة بناء"
                                >
                            </div>

                            <!-- Slug -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    الرابط المختصر (Slug) <span class="text-red-500">*</span>
                                </label>
                                <input 
                                    type="text" 
                                    x-model="formData.slug"
                                    required
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                    placeholder="building-license"
                                    pattern="[a-z0-9-]+"
                                    title="يجب أن يحتوي على أحرف إنجليزية صغيرة وأرقام وشرطات فقط"
                                >
                            </div>
                        </div>

                        <!-- Row 2: Category and Duration -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Category -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    التصنيف <span class="text-red-500">*</span>
                                </label>
                                <select 
                                    x-model="formData.category_id"
                                    required
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                >
                                    <option value="">اختر التصنيف</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>">
                                            <?php echo sanitize($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Duration -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    مدة الإنجاز
                                </label>
                                <input 
                                    type="text" 
                                    x-model="formData.duration"
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                    placeholder="مثال: 3-5 أيام عمل"
                                >
                            </div>
                        </div>

                        <!-- Row 3: Fees and Sort Order -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Fees -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    الرسوم (ريال سعودي)
                                </label>
                                <input 
                                    type="number" 
                                    x-model="formData.fees"
                                    step="0.01"
                                    min="0"
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                    placeholder="0.00"
                                >
                            </div>

                            <!-- Sort Order -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    ترتيب العرض
                                </label>
                                <input 
                                    type="number" 
                                    x-model="formData.sort_order"
                                    min="0"
                                    class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                    placeholder="0"
                                >
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                وصف الخدمة
                            </label>
                            <textarea 
                                x-model="formData.description"
                                rows="3"
                                class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="وصف مختصر للخدمة..."
                            ></textarea>
                        </div>

                        <!-- Requirements -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                المتطلبات
                            </label>
                            <textarea 
                                x-model="formData.requirements"
                                rows="3"
                                class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="المتطلبات اللازمة لتقديم الطلب..."
                            ></textarea>
                        </div>

                        <!-- Steps -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                خطوات التقديم
                            </label>
                            <textarea 
                                x-model="formData.steps"
                                rows="3"
                                class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="الخطوات المطلوبة لإتمام الخدمة..."
                            ></textarea>
                        </div>

                        <!-- Documents -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                المستندات المطلوبة
                            </label>
                            <textarea 
                                x-model="formData.documents"
                                rows="3"
                                class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="قائمة المستندات المطلوبة..."
                            ></textarea>
                        </div>

                        <!-- Image Upload -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                صورة الخدمة
                            </label>
                            <input 
                                type="file" 
                                @change="handleFileChange($event)"
                                accept="image/jpeg,image/jpg,image/png,image/gif"
                                class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                            >
                            <p class="text-xs text-gray-500 mt-1">الصيغ المسموحة: JPG, PNG, GIF. الحد الأقصى: 5 ميجابايت</p>
                            
                            <!-- Image Preview -->
                            <div x-show="formData.image && !formData.imageFile" class="mt-3">
                                <img :src="'../../' + formData.image" alt="معاينة الصورة" class="w-32 h-32 object-cover rounded-lg border">
                            </div>
                        </div>

                        <!-- Toggles Row -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Is Active -->
                            <div class="flex items-center gap-3">
                                <input 
                                    type="checkbox" 
                                    id="is_active"
                                    x-model="formData.is_active"
                                    class="w-5 h-5 text-primary-600 rounded border-gray-300 focus:ring-2 focus:ring-primary-500"
                                >
                                <label for="is_active" class="text-sm font-medium text-gray-700">
                                    خدمة نشطة
                                </label>
                            </div>

                            <!-- Is Featured -->
                            <div class="flex items-center gap-3">
                                <input 
                                    type="checkbox" 
                                    id="is_featured"
                                    x-model="formData.is_featured"
                                    class="w-5 h-5 text-primary-600 rounded border-gray-300 focus:ring-2 focus:ring-primary-500"
                                >
                                <label for="is_featured" class="text-sm font-medium text-gray-700">
                                    خدمة مميزة
                                </label>
                            </div>
                        </div>

                    </div>

                    <!-- Modal Footer -->
                    <div class="flex justify-end gap-3 mt-6 pt-4 border-t">
                        <button 
                            type="button"
                            @click="closeModal()"
                            class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition"
                        >
                            إلغاء
                        </button>
                        <button 
                            type="submit"
                            :disabled="isSubmitting"
                            class="px-6 py-2 bg-primary-800 text-white rounded-lg hover:bg-primary-900 transition disabled:opacity-50"
                            x-text="isSubmitting ? 'جاري الحفظ...' : 'حفظ'"
                        >
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <!-- Feather Icons -->
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <script>
        function serviceManager() {
            return {
                showModal: false,
                editMode: false,
                isSubmitting: false,
                formData: {
                    id: null,
                    title: '',
                    slug: '',
                    category_id: '',
                    description: '',
                    requirements: '',
                    steps: '',
                    duration: '',
                    fees: 0,
                    documents: '',
                    image: '',
                    imageFile: null,
                    is_active: true,
                    is_featured: false,
                    sort_order: 0
                },

                openServiceModal(serviceId = null) {
                    if (serviceId) {
                        // Edit mode - fetch service data
                        this.editMode = true;
                        this.fetchServiceData(serviceId);
                    } else {
                        // Add mode - reset form
                        this.editMode = false;
                        this.resetForm();
                    }
                    this.showModal = true;
                    // Re-initialize Feather icons after modal opens
                    setTimeout(() => feather.replace(), 100);
                },

                closeModal() {
                    this.showModal = false;
                    this.resetForm();
                },

                resetForm() {
                    this.formData = {
                        id: null,
                        title: '',
                        slug: '',
                        category_id: '',
                        description: '',
                        requirements: '',
                        steps: '',
                        duration: '',
                        fees: 0,
                        documents: '',
                        image: '',
                        imageFile: null,
                        is_active: true,
                        is_featured: false,
                        sort_order: 0
                    };
                },

                async fetchServiceData(serviceId) {
                    try {
                        const response = await fetch(`../../api/services.php?action=get&id=${serviceId}`);
                        const result = await response.json();
                        
                        if (result.success) {
                            const service = result.data;
                            this.formData = {
                                id: service.id,
                                title: service.title || '',
                                slug: service.slug || '',
                                category_id: service.category_id || '',
                                description: service.description || '',
                                requirements: service.requirements || '',
                                steps: service.steps || '',
                                duration: service.duration || '',
                                fees: service.fees || 0,
                                documents: service.documents || '',
                                image: service.image || '',
                                imageFile: null,
                                is_active: service.is_active == 1,
                                is_featured: service.is_featured == 1,
                                sort_order: service.sort_order || 0
                            };
                        } else {
                            alert('فشل تحميل بيانات الخدمة');
                        }
                    } catch (error) {
                        console.error('Error fetching service:', error);
                        alert('حدث خطأ أثناء تحميل البيانات');
                    }
                },

                handleFileChange(event) {
                    const file = event.target.files[0];
                    if (file) {
                        // Validate file size (5MB max)
                        if (file.size > 5 * 1024 * 1024) {
                            alert('حجم الملف يتجاوز 5 ميجابايت');
                            event.target.value = '';
                            return;
                        }
                        
                        // Validate file type
                        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                        if (!allowedTypes.includes(file.type)) {
                            alert('نوع الملف غير مسموح. الصيغ المسموحة: JPG, PNG, GIF');
                            event.target.value = '';
                            return;
                        }
                        
                        this.formData.imageFile = file;
                    }
                },

                async saveService() {
                    if (this.isSubmitting) return;
                    
                    this.isSubmitting = true;
                    
                    try {
                        const formDataToSend = new FormData();
                        formDataToSend.append('action', this.editMode ? 'update' : 'create');
                        
                        if (this.editMode && this.formData.id) {
                            formDataToSend.append('id', this.formData.id);
                        }
                        
                        formDataToSend.append('title', this.formData.title);
                        formDataToSend.append('slug', this.formData.slug);
                        formDataToSend.append('category_id', this.formData.category_id);
                        formDataToSend.append('description', this.formData.description);
                        formDataToSend.append('requirements', this.formData.requirements);
                        formDataToSend.append('steps', this.formData.steps);
                        formDataToSend.append('duration', this.formData.duration);
                        formDataToSend.append('fees', this.formData.fees);
                        formDataToSend.append('documents', this.formData.documents);
                        formDataToSend.append('is_active', this.formData.is_active ? 1 : 0);
                        formDataToSend.append('is_featured', this.formData.is_featured ? 1 : 0);
                        formDataToSend.append('sort_order', this.formData.sort_order);
                        
                        if (this.formData.imageFile) {
                            formDataToSend.append('image', this.formData.imageFile);
                        }

                        const response = await fetch('../../api/services.php', {
                            method: 'POST',
                            body: formDataToSend
                        });

                        const result = await response.json();
                        
                        if (result.success) {
                            // Success - reload page to show updated data
                            window.location.reload();
                        } else {
                            alert(result.message || 'حدث خطأ أثناء حفظ البيانات');
                        }
                    } catch (error) {
                        console.error('Error saving service:', error);
                        alert('حدث خطأ أثناء حفظ البيانات');
                    } finally {
                        this.isSubmitting = false;
                    }
                },

                async toggleStatus(serviceId) {
                    if (!confirm('هل أنت متأكد من تبديل حالة الخدمة؟')) {
                        return;
                    }

                    try {
                        const formData = new FormData();
                        formData.append('action', 'toggle_status');
                        formData.append('id', serviceId);

                        const response = await fetch('../../api/services.php', {
                            method: 'POST',
                            body: formData
                        });

                        const result = await response.json();
                        
                        if (result.success) {
                            // Success - reload page to show updated status
                            window.location.reload();
                        } else {
                            alert(result.error || 'حدث خطأ أثناء تحديث الحالة');
                        }
                    } catch (error) {
                        console.error('Error toggling status:', error);
                        alert('حدث خطأ أثناء تحديث الحالة');
                    }
                },

                async deleteService(serviceId) {
                    if (!confirm('هل أنت متأكد من حذف هذه الخدمة؟ لا يمكن التراجع عن هذا الإجراء.')) {
                        return;
                    }

                    try {
                        const formData = new FormData();
                        formData.append('action', 'delete');
                        formData.append('id', serviceId);

                        const response = await fetch('../../api/services.php', {
                            method: 'POST',
                            body: formData
                        });

                        const result = await response.json();
                        
                        if (result.success) {
                            // Success - reload page to show updated list
                            window.location.reload();
                        } else {
                            alert(result.error || 'حدث خطأ أثناء حذف الخدمة');
                        }
                    } catch (error) {
                        console.error('Error deleting service:', error);
                        alert('حدث خطأ أثناء حذف الخدمة');
                    }
                }
            };
        }

        feather.replace();
    </script>

    <style>
        [x-cloak] { display: none !important; }
    </style>
</body>
</html>
