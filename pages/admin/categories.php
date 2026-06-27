<?php
/**
 * إدارة التصنيفات - الأدمن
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

// Handle POST requests for category operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'create' || $action === 'update') {
        $errors = [];
        
        // Validate required fields
        $name = sanitize($_POST['name'] ?? '');
        $slug = strtolower(trim(sanitize($_POST['slug'] ?? '')));
        $color = strtoupper(trim(sanitize($_POST['color'] ?? '')));
        $description = sanitize($_POST['description'] ?? '');
        $icon = sanitize($_POST['icon'] ?? 'folder');
        $sort_order = intval($_POST['sort_order'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Validate name
        if (empty($name)) {
            $errors[] = 'اسم التصنيف مطلوب';
        }
        
        // Validate slug
        if (empty($slug)) {
            $errors[] = 'الرابط (Slug) مطلوب';
        } elseif (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            $errors[] = 'الرابط يجب أن يحتوي على حروف إنجليزية صغيرة وأرقام وشرطات فقط';
        }
        
        // Validate color hex format
        if (empty($color)) {
            $errors[] = 'اللون مطلوب';
        } elseif (!preg_match('/^#[0-9A-F]{6}$/i', $color)) {
            $errors[] = 'اللون يجب أن يكون بصيغة hex صحيحة (مثال: #3B82F6)';
        }
        
        // Check slug uniqueness
        if (empty($errors)) {
            $checkSql = "SELECT id FROM categories WHERE slug = ?";
            $params = [$slug];
            
            if ($action === 'update') {
                $id = intval($_POST['id'] ?? 0);
                $checkSql .= " AND id != ?";
                $params[] = $id;
            }
            
            $stmt = $db->prepare($checkSql);
            $stmt->execute($params);
            
            if ($stmt->fetch()) {
                $errors[] = 'الرابط (Slug) مستخدم بالفعل، يرجى اختيار رابط آخر';
            }
        }
        
        // If validation passed, proceed with database operation
        if (empty($errors)) {
            try {
                if ($action === 'create') {
                    // Insert new category
                    $sql = "INSERT INTO categories (name, slug, description, icon, color, sort_order, is_active, created_at, updated_at) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
                    $stmt = $db->prepare($sql);
                    $stmt->execute([
                        $name,
                        $slug,
                        $description,
                        $icon,
                        $color,
                        $sort_order,
                        $is_active
                    ]);
                    
                    $_SESSION['flash_message'] = 'تم إضافة التصنيف بنجاح';
                    $_SESSION['flash_type'] = 'success';
                    
                } else { // update
                    $id = intval($_POST['id'] ?? 0);
                    
                    if ($id <= 0) {
                        throw new Exception('معرف التصنيف غير صحيح');
                    }
                    
                    // Update existing category
                    $sql = "UPDATE categories 
                            SET name = ?, slug = ?, description = ?, icon = ?, color = ?, sort_order = ?, is_active = ?, updated_at = NOW()
                            WHERE id = ?";
                    $stmt = $db->prepare($sql);
                    $stmt->execute([
                        $name,
                        $slug,
                        $description,
                        $icon,
                        $color,
                        $sort_order,
                        $is_active,
                        $id
                    ]);
                    
                    $_SESSION['flash_message'] = 'تم تحديث التصنيف بنجاح';
                    $_SESSION['flash_type'] = 'success';
                }
                
                header('Location: categories.php' . ($search ? '?search=' . urlencode($search) : ''));
                exit;
                
            } catch (PDOException $e) {
                $_SESSION['flash_message'] = 'حدث خطأ أثناء حفظ البيانات';
                $_SESSION['flash_type'] = 'error';
                error_log('Category save error: ' . $e->getMessage());
            } catch (Exception $e) {
                $_SESSION['flash_message'] = $e->getMessage();
                $_SESSION['flash_type'] = 'error';
            }
        } else {
            // Display validation errors
            $_SESSION['flash_message'] = implode(', ', $errors);
            $_SESSION['flash_type'] = 'error';
        }
    } elseif ($action === 'delete') {
        // Validate category ID
        $id = intval($_POST['id'] ?? 0);
        
        if ($id <= 0) {
            $_SESSION['flash_message'] = 'معرف التصنيف غير صحيح';
            $_SESSION['flash_type'] = 'error';
        } else {
            try {
                // Check if any services are linked to this category
                $checkSql = "SELECT COUNT(*) FROM services WHERE category_id = ?";
                $stmt = $db->prepare($checkSql);
                $stmt->execute([$id]);
                $servicesCount = $stmt->fetchColumn();
                
                if ($servicesCount > 0) {
                    // Prevent deletion if linked services exist
                    $_SESSION['flash_message'] = "لا يمكن حذف التصنيف لوجود $servicesCount خدمة/خدمات مرتبطة به";
                    $_SESSION['flash_type'] = 'error';
                } else {
                    // Delete category using prepared statement
                    $deleteSql = "DELETE FROM categories WHERE id = ?";
                    $stmt = $db->prepare($deleteSql);
                    $stmt->execute([$id]);
                    
                    $_SESSION['flash_message'] = 'تم حذف التصنيف بنجاح';
                    $_SESSION['flash_type'] = 'success';
                }
                
                header('Location: categories.php' . ($search ? '?search=' . urlencode($search) : ''));
                exit;
                
            } catch (PDOException $e) {
                $_SESSION['flash_message'] = 'حدث خطأ أثناء حذف التصنيف';
                $_SESSION['flash_type'] = 'error';
                error_log('Category delete error: ' . $e->getMessage());
            }
        }
    }
}

// Search functionality
$search = sanitize($_GET['search'] ?? '');

// Build query
$where = [];
$params = [];

if ($search) {
    $where[] = "name LIKE ?";
    $params[] = "%$search%";
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get all categories
$sql = "
    SELECT c.*, 
           (SELECT COUNT(*) FROM services WHERE category_id = c.id) as services_count
    FROM categories c
    $whereClause
    ORDER BY c.sort_order, c.name
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$categories = $stmt->fetchAll();

// Get pending requests count for sidebar badge
$pendingCount = $db->query("SELECT COUNT(*) FROM requests WHERE status IN ('received', 'under_review')")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة التصنيفات - <?php echo getSetting('site_name'); ?></title>
    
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
<body class="bg-gray-50 font-cairo">
    
    <!-- Header -->
    <header class="bg-white shadow-sm sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-gray-900">إدارة التصنيفات</h1>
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
                    <a href="services.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-gray-300 hover:bg-gray-800 transition">
                        <i data-feather="grid" class="w-5 h-5"></i>
                        <span>الخدمات</span>
                    </a>
                    <a href="categories.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-gray-800 text-white transition">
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
                        <h2 class="text-3xl font-bold text-gray-900">إدارة التصنيفات</h2>
                        <p class="text-gray-600 mt-1">تنظيم وإدارة تصنيفات الخدمات</p>
                    </div>
                    <button 
                        @click="$refs.categoryModal.showModal('add')" 
                        class="px-6 py-3 bg-primary-800 text-white rounded-lg hover:bg-primary-900 transition flex items-center gap-2">
                        <i data-feather="plus" class="w-5 h-5"></i>
                        <span>إضافة تصنيف</span>
                    </button>
                </div>

                <!-- Search -->
                <div class="bg-white rounded-xl shadow-sm border p-6 mb-6">
                    <form method="GET" class="flex flex-wrap gap-4">
                        <!-- Search -->
                        <div class="flex-1 min-w-[250px]">
                            <label class="block text-sm font-medium text-gray-700 mb-2">البحث</label>
                            <input 
                                type="text" 
                                name="search" 
                                value="<?php echo sanitize($search); ?>"
                                placeholder="ابحث عن التصنيف..."
                                class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                            >
                        </div>

                        <!-- Filter Button -->
                        <div class="flex items-end">
                            <button type="submit" class="px-6 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition flex items-center gap-2">
                                <i data-feather="filter" class="w-4 h-4"></i>
                                تصفية
                            </button>
                        </div>

                        <!-- Reset Button -->
                        <?php if ($search): ?>
                        <div class="flex items-end">
                            <a href="categories.php" class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                                إعادة تعيين
                            </a>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Categories Table -->
                <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الاسم</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الرابط</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الأيقونة</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">اللون</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الترتيب</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الخدمات</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">إجراءات</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($categories)): ?>
                                    <tr>
                                        <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                            <i data-feather="inbox" class="w-12 h-12 mx-auto mb-2 text-gray-400"></i>
                                            <p>لا توجد تصنيفات</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($categories as $category): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center">
                                                    <div class="w-10 h-10 rounded-lg flex items-center justify-center ml-3" style="background-color: <?php echo sanitize($category['color']); ?>20;">
                                                        <i data-feather="<?php echo sanitize($category['icon']); ?>" class="w-5 h-5" style="color: <?php echo sanitize($category['color']); ?>;"></i>
                                                    </div>
                                                    <div>
                                                        <div class="text-sm font-medium text-gray-900"><?php echo sanitize($category['name']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="text-sm text-gray-500"><?php echo sanitize($category['slug']); ?></span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="text-sm text-gray-500"><?php echo sanitize($category['icon']); ?></span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center gap-2">
                                                    <div class="w-6 h-6 rounded-full border-2 border-gray-200" style="background-color: <?php echo sanitize($category['color']); ?>;"></div>
                                                    <span class="text-sm text-gray-500"><?php echo sanitize($category['color']); ?></span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo $category['sort_order']; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $category['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                                    <?php echo $category['is_active'] ? 'نشط' : 'غير نشط'; ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold">
                                                    <?php echo $category['services_count']; ?> خدمة
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <button 
                                                    @click="$refs.categoryModal.showModal('edit', <?php echo htmlspecialchars(json_encode($category), ENT_QUOTES, 'UTF-8'); ?>)" 
                                                    class="text-blue-600 hover:text-blue-900 ml-3"
                                                    title="تعديل">
                                                    <i data-feather="edit-2" class="w-4 h-4"></i>
                                                </button>
                                                <button 
                                                    @click="$refs.deleteModal.showDeleteModal(<?php echo $category['id']; ?>, '<?php echo sanitize($category['name']); ?>', <?php echo $category['services_count']; ?>)" 
                                                    class="text-red-600 hover:text-red-900"
                                                    title="حذف">
                                                    <i data-feather="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Category Modal Component -->
                <div x-data="categoryModalComponent()" x-ref="categoryModal">
                    <!-- Modal Overlay -->
                    <div 
                        x-show="isOpen" 
                        x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="fixed inset-0 bg-gray-900 bg-opacity-50 z-50 flex items-center justify-center p-4"
                        style="display: none;"
                        @click.self="closeModal()">
                        
                        <!-- Modal Content -->
                        <div 
                            x-show="isOpen"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 transform scale-90"
                            x-transition:enter-end="opacity-100 transform scale-100"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100 transform scale-100"
                            x-transition:leave-end="opacity-0 transform scale-90"
                            class="bg-white rounded-2xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                            
                            <!-- Modal Header -->
                            <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center sticky top-0 bg-white rounded-t-2xl">
                                <h3 class="text-xl font-bold text-gray-900" x-text="mode === 'add' ? 'إضافة تصنيف جديد' : 'تعديل التصنيف'"></h3>
                                <button @click="closeModal()" class="text-gray-400 hover:text-gray-600">
                                    <i data-feather="x" class="w-6 h-6"></i>
                                </button>
                            </div>

                            <!-- Modal Body -->
                            <form method="POST" class="p-6 space-y-6">
                                <input type="hidden" name="action" x-model="mode === 'add' ? 'create' : 'update'">
                                <input type="hidden" name="id" x-model="formData.id">

                                <!-- Name Field -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        اسم التصنيف <span class="text-red-500">*</span>
                                    </label>
                                    <input 
                                        type="text" 
                                        name="name" 
                                        x-model="formData.name"
                                        @input="generateSlug()"
                                        required
                                        class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                        placeholder="مثال: الخدمات البلدية"
                                    >
                                </div>

                                <!-- Slug Field -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        الرابط (Slug) <span class="text-red-500">*</span>
                                    </label>
                                    <input 
                                        type="text" 
                                        name="slug" 
                                        x-model="formData.slug"
                                        required
                                        pattern="[a-z0-9-]+"
                                        class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 font-mono"
                                        placeholder="مثال: municipal-services"
                                    >
                                    <p class="text-xs text-gray-500 mt-1">حروف إنجليزية صغيرة وشرطات فقط</p>
                                </div>

                                <!-- Description Field -->
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        الوصف
                                    </label>
                                    <textarea 
                                        name="description" 
                                        x-model="formData.description"
                                        rows="3"
                                        class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                        placeholder="وصف مختصر للتصنيف..."
                                    ></textarea>
                                </div>

                                <!-- Icon and Color Row -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <!-- Icon Field -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            الأيقونة (Feather Icon) <span class="text-red-500">*</span>
                                        </label>
                                        <input 
                                            type="text" 
                                            name="icon" 
                                            x-model="formData.icon"
                                            required
                                            class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 font-mono"
                                            placeholder="مثال: folder"
                                        >
                                        <p class="text-xs text-gray-500 mt-1">
                                            راجع <a href="https://feathericons.com/" target="_blank" class="text-primary-600 hover:underline">feathericons.com</a>
                                        </p>
                                        <!-- Icon Preview -->
                                        <div class="mt-2 flex items-center gap-2">
                                            <span class="text-sm text-gray-600">معاينة:</span>
                                            <div class="w-10 h-10 rounded-lg flex items-center justify-center" :style="`background-color: ${formData.color}20;`">
                                                <i :data-feather="formData.icon" class="w-5 h-5" :style="`color: ${formData.color};`"></i>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Color Field -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            اللون <span class="text-red-500">*</span>
                                        </label>
                                        <div class="flex gap-2">
                                            <input 
                                                type="color" 
                                                name="color" 
                                                x-model="formData.color"
                                                required
                                                class="h-12 w-16 rounded-lg border border-gray-300 cursor-pointer"
                                            >
                                            <input 
                                                type="text" 
                                                x-model="formData.color"
                                                pattern="^#[0-9A-Fa-f]{6}$"
                                                required
                                                class="flex-1 px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 font-mono uppercase"
                                                placeholder="#3B82F6"
                                            >
                                        </div>
                                        <!-- Color Preview -->
                                        <div class="mt-2 flex items-center gap-2">
                                            <span class="text-sm text-gray-600">معاينة:</span>
                                            <div class="w-8 h-8 rounded-full border-2 border-gray-200" :style="`background-color: ${formData.color};`"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Sort Order and Status Row -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <!-- Sort Order Field -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            الترتيب
                                        </label>
                                        <input 
                                            type="number" 
                                            name="sort_order" 
                                            x-model="formData.sort_order"
                                            min="0"
                                            class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                            placeholder="0"
                                        >
                                        <p class="text-xs text-gray-500 mt-1">الرقم الأقل يظهر أولاً</p>
                                    </div>

                                    <!-- Active Status Toggle -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            الحالة
                                        </label>
                                        <div class="flex items-center gap-3 h-12">
                                            <label class="relative inline-flex items-center cursor-pointer">
                                                <input 
                                                    type="checkbox" 
                                                    name="is_active" 
                                                    value="1"
                                                    x-model="formData.is_active"
                                                    class="sr-only peer"
                                                >
                                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                                                <span class="mr-3 text-sm font-medium text-gray-700" x-text="formData.is_active ? 'نشط' : 'غير نشط'"></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Modal Footer -->
                                <div class="flex gap-3 pt-4 border-t border-gray-200">
                                    <button 
                                        type="submit" 
                                        class="flex-1 px-6 py-3 bg-primary-800 text-white rounded-lg hover:bg-primary-900 transition font-medium">
                                        <span x-text="mode === 'add' ? 'إضافة التصنيف' : 'حفظ التعديلات'"></span>
                                    </button>
                                    <button 
                                        type="button" 
                                        @click="closeModal()"
                                        class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-medium">
                                        إلغاء
                                    </button>
                                </div>
                            </form>

                        </div>
                    </div>
                </div>

                <!-- Delete Confirmation Modal Component -->
                <div x-data="deleteModalComponent()" x-ref="deleteModal">
                    <!-- Modal Overlay -->
                    <div 
                        x-show="isOpen" 
                        x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="fixed inset-0 bg-gray-900 bg-opacity-50 z-50 flex items-center justify-center p-4"
                        style="display: none;"
                        @click.self="closeModal()">
                        
                        <!-- Modal Content -->
                        <div 
                            x-show="isOpen"
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 transform scale-90"
                            x-transition:enter-end="opacity-100 transform scale-100"
                            x-transition:leave="transition ease-in duration-200"
                            x-transition:leave-start="opacity-100 transform scale-100"
                            x-transition:leave-end="opacity-0 transform scale-90"
                            class="bg-white rounded-2xl shadow-xl max-w-md w-full">
                            
                            <!-- Modal Header -->
                            <div class="px-6 py-4 border-b border-gray-200 flex items-center gap-3">
                                <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center">
                                    <i data-feather="alert-triangle" class="w-6 h-6 text-red-600"></i>
                                </div>
                                <h3 class="text-xl font-bold text-gray-900">تأكيد حذف التصنيف</h3>
                            </div>

                            <!-- Modal Body -->
                            <div class="p-6">
                                <p class="text-gray-700 mb-4">
                                    هل أنت متأكد من حذف التصنيف "<span class="font-bold" x-text="categoryName"></span>"؟
                                </p>
                                
                                <!-- Warning if services exist -->
                                <div x-show="servicesCount > 0" class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                                    <div class="flex items-start gap-2">
                                        <i data-feather="alert-circle" class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5"></i>
                                        <div class="text-sm text-red-800">
                                            <p class="font-semibold mb-1">لا يمكن حذف هذا التصنيف</p>
                                            <p>يوجد <span class="font-bold" x-text="servicesCount"></span> خدمة/خدمات مرتبطة بهذا التصنيف. يجب حذف أو نقل الخدمات المرتبطة أولاً.</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div x-show="servicesCount === 0" class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                                    <div class="flex items-start gap-2">
                                        <i data-feather="info" class="w-5 h-5 text-yellow-600 flex-shrink-0 mt-0.5"></i>
                                        <p class="text-sm text-yellow-800">
                                            هذا الإجراء لا يمكن التراجع عنه. سيتم حذف التصنيف نهائياً.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Modal Footer -->
                            <div class="px-6 py-4 border-t border-gray-200 flex gap-3">
                                <button 
                                    type="button" 
                                    @click="closeModal()"
                                    class="flex-1 px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-medium">
                                    إلغاء
                                </button>
                                <form method="POST" class="flex-1" x-show="servicesCount === 0">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" x-model="categoryId">
                                    <button 
                                        type="submit"
                                        class="w-full px-6 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 transition font-medium">
                                        حذف التصنيف
                                    </button>
                                </form>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <script src="https://unpkg.com/feather-icons"></script>
    <script>
        feather.replace();
        
        // Alpine.js component for category modal
        function categoryModalComponent() {
            return {
                isOpen: false,
                mode: 'add', // 'add' or 'edit'
                formData: {
                    id: '',
                    name: '',
                    slug: '',
                    description: '',
                    icon: 'folder',
                    color: '#3B82F6',
                    sort_order: 0,
                    is_active: true
                },
                
                showModal(mode, category = null) {
                    this.mode = mode;
                    
                    if (mode === 'edit' && category) {
                        this.formData = {
                            id: category.id,
                            name: category.name,
                            slug: category.slug,
                            description: category.description || '',
                            icon: category.icon,
                            color: category.color,
                            sort_order: category.sort_order,
                            is_active: category.is_active == 1
                        };
                    } else {
                        // Reset form for add mode
                        this.formData = {
                            id: '',
                            name: '',
                            slug: '',
                            description: '',
                            icon: 'folder',
                            color: '#3B82F6',
                            sort_order: 0,
                            is_active: true
                        };
                    }
                    
                    this.isOpen = true;
                    
                    // Reinitialize feather icons after Alpine renders
                    setTimeout(() => {
                        feather.replace();
                    }, 100);
                },
                
                closeModal() {
                    this.isOpen = false;
                },
                
                generateSlug() {
                    if (this.mode === 'add' || !this.formData.slug) {
                        // Simple transliteration for Arabic to English
                        let slug = this.formData.name.toLowerCase();
                        
                        // Arabic to English transliteration map
                        const arabicToEnglish = {
                            'ا': 'a', 'أ': 'a', 'إ': 'i', 'آ': 'a',
                            'ب': 'b', 'ت': 't', 'ث': 'th', 'ج': 'j',
                            'ح': 'h', 'خ': 'kh', 'د': 'd', 'ذ': 'dh',
                            'ر': 'r', 'ز': 'z', 'س': 's', 'ش': 'sh',
                            'ص': 's', 'ض': 'd', 'ط': 't', 'ظ': 'z',
                            'ع': 'a', 'غ': 'gh', 'ف': 'f', 'ق': 'q',
                            'ك': 'k', 'ل': 'l', 'م': 'm', 'ن': 'n',
                            'ه': 'h', 'و': 'w', 'ي': 'y', 'ى': 'a',
                            'ة': 'h', 'ئ': 'e', 'ء': 'a'
                        };
                        
                        // Replace Arabic characters
                        slug = slug.split('').map(char => arabicToEnglish[char] || char).join('');
                        
                        // Remove special characters and replace spaces with hyphens
                        slug = slug.replace(/[^\w\s-]/g, '').replace(/[\s_]+/g, '-').replace(/^-+|-+$/g, '');
                        
                        this.formData.slug = slug;
                    }
                }
            }
        }
        
        // Alpine.js component for delete confirmation modal
        function deleteModalComponent() {
            return {
                isOpen: false,
                categoryId: null,
                categoryName: '',
                servicesCount: 0,
                
                showDeleteModal(id, name, servicesCount) {
                    this.categoryId = id;
                    this.categoryName = name;
                    this.servicesCount = servicesCount;
                    this.isOpen = true;
                    
                    // Reinitialize feather icons after Alpine renders
                    setTimeout(() => {
                        feather.replace();
                    }, 100);
                },
                
                closeModal() {
                    this.isOpen = false;
                }
            }
        }
        
        // Re-initialize feather icons on page load
        document.addEventListener('DOMContentLoaded', function() {
            feather.replace();
        });
    </script>

</body>
</html>
