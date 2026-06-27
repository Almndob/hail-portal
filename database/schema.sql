-- =====================================================
-- بوابة أمانة حائل الرقمية - مخطط قاعدة البيانات
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- إنشاء قاعدة البيانات
CREATE DATABASE IF NOT EXISTS hail_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hail_portal;

-- =====================================================
-- جدول المواطنين
-- =====================================================
DROP TABLE IF EXISTS citizens;
CREATE TABLE citizens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL COMMENT 'الاسم الكامل',
    national_id VARCHAR(10) NOT NULL UNIQUE COMMENT 'رقم الهوية',
    email VARCHAR(255) NOT NULL UNIQUE COMMENT 'البريد الإلكتروني',
    phone VARCHAR(15) NOT NULL COMMENT 'رقم الجوال',
    password VARCHAR(255) NOT NULL COMMENT 'كلمة المرور المشفرة',
    avatar VARCHAR(255) DEFAULT NULL COMMENT 'صورة الملف الشخصي',
    is_active TINYINT(1) DEFAULT 1 COMMENT 'حالة الحساب',
    email_verified_at TIMESTAMP NULL COMMENT 'تأكيد البريد',
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_national_id (national_id),
    INDEX idx_email (email),
    INDEX idx_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول المواطنين';

-- =====================================================
-- جدول الأدمن
-- =====================================================
DROP TABLE IF EXISTS admins;
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL COMMENT 'اسم الأدمن',
    email VARCHAR(255) NOT NULL UNIQUE COMMENT 'البريد الإلكتروني',
    password VARCHAR(255) NOT NULL COMMENT 'كلمة المرور',
    role ENUM('super_admin', 'admin', 'editor') DEFAULT 'admin' COMMENT 'الصلاحية',
    is_active TINYINT(1) DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول الأدمن';

-- =====================================================
-- جدول التصنيفات
-- =====================================================
DROP TABLE IF EXISTS categories;
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL COMMENT 'اسم التصنيف',
    slug VARCHAR(255) NOT NULL UNIQUE COMMENT 'الرابط المختصر',
    description TEXT NULL COMMENT 'وصف التصنيف',
    icon VARCHAR(100) DEFAULT 'folder' COMMENT 'الأيقونة',
    color VARCHAR(7) DEFAULT '#3B82F6' COMMENT 'لون التصنيف',
    sort_order INT DEFAULT 0 COMMENT 'ترتيب العرض',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug),
    INDEX idx_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول التصنيفات';

-- =====================================================
-- جدول الخدمات
-- =====================================================
DROP TABLE IF EXISTS services;
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NULL COMMENT 'التصنيف',
    title VARCHAR(255) NOT NULL COMMENT 'عنوان الخدمة',
    slug VARCHAR(255) NOT NULL UNIQUE COMMENT 'الرابط المختصر',
    description TEXT NULL COMMENT 'وصف الخدمة',
    requirements TEXT NULL COMMENT 'المتطلبات',
    steps TEXT NULL COMMENT 'خطوات التقديم',
    duration VARCHAR(255) NULL COMMENT 'مدة الإنجاز',
    fees DECIMAL(10,2) DEFAULT 0.00 COMMENT 'الرسوم',
    documents TEXT NULL COMMENT 'المستندات المطلوبة',
    image VARCHAR(255) DEFAULT NULL COMMENT 'صورة الخدمة',
    is_active TINYINT(1) DEFAULT 1 COMMENT 'حالة التفعيل',
    is_featured TINYINT(1) DEFAULT 0 COMMENT 'خدمة مميزة',
    view_count INT DEFAULT 0 COMMENT 'عدد المشاهدات',
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_slug (slug),
    INDEX idx_category (category_id),
    INDEX idx_featured (is_featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول الخدمات';

-- =====================================================
-- جدول الطلبات
-- =====================================================
DROP TABLE IF EXISTS requests;
CREATE TABLE requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_number VARCHAR(20) NOT NULL UNIQUE COMMENT 'رقم الطلب',
    citizen_id INT NOT NULL COMMENT 'صاحب الطلب',
    service_id INT NOT NULL COMMENT 'الخدمة المطلوبة',
    title VARCHAR(255) NOT NULL COMMENT 'عنوان الطلب',
    description TEXT NULL COMMENT 'وصف الطلب',
    location VARCHAR(500) NULL COMMENT 'الموقع',
    latitude DECIMAL(10,8) NULL COMMENT 'خط العرض',
    longitude DECIMAL(11,8) NULL COMMENT 'خط الطول',
    status ENUM('received', 'under_review', 'in_progress', 'completed', 'rejected', 'postponed') DEFAULT 'received' COMMENT 'حالة الطلب',
    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
    assigned_to INT NULL COMMENT 'مسؤول المعالجة',
    notes TEXT NULL COMMENT 'ملاحظات الإدارة',
    admin_notes TEXT NULL COMMENT 'ملاحظات داخلية',
    completion_date DATE NULL COMMENT 'تاريخ الإنجاز المتوقع',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (citizen_id) REFERENCES citizens(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT,
    FOREIGN KEY (assigned_to) REFERENCES admins(id) ON DELETE SET NULL,
    INDEX idx_request_number (request_number),
    INDEX idx_citizen (citizen_id),
    INDEX idx_service (service_id),
    INDEX idx_status (status),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول الطلبات';

-- =====================================================
-- جدول المرفقات
-- =====================================================
DROP TABLE IF EXISTS attachments;
CREATE TABLE attachments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL COMMENT 'الطلب المرتبط',
    file_name VARCHAR(255) NOT NULL COMMENT 'اسم الملف',
    file_path VARCHAR(500) NOT NULL COMMENT 'مسار الملف',
    file_type VARCHAR(50) NOT NULL COMMENT 'نوع الملف',
    file_size INT NOT NULL COMMENT 'حجم الملف بالبايت',
    uploaded_by INT NULL COMMENT 'من رفع الملف',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    INDEX idx_request (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول المرفقات';

-- =====================================================
-- جدول سجل حالات الطلب
-- =====================================================
DROP TABLE IF EXISTS status_histories;
CREATE TABLE status_histories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL COMMENT 'الطلب',
    old_status VARCHAR(50) NULL COMMENT 'الحالة السابقة',
    new_status VARCHAR(50) NOT NULL COMMENT 'الحالة الجديدة',
    note TEXT NULL COMMENT 'ملاحظة التحديث',
    changed_by INT NULL COMMENT 'من قام بالتغيير',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES admins(id) ON DELETE SET NULL,
    INDEX idx_request (request_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول سجل الحالات';

-- =====================================================
-- جدول الإشعارات
-- =====================================================
DROP TABLE IF EXISTS notifications;
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    citizen_id INT NOT NULL COMMENT 'المواطن',
    request_id INT NULL COMMENT 'الطلب المرتبط',
    title VARCHAR(255) NOT NULL COMMENT 'عنوان الإشعار',
    message TEXT NOT NULL COMMENT 'نص الإشعار',
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0 COMMENT 'هل تم القراءة',
    link VARCHAR(500) NULL COMMENT 'رابط الإشعار',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (citizen_id) REFERENCES citizens(id) ON DELETE CASCADE,
    FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE SET NULL,
    INDEX idx_citizen (citizen_id),
    INDEX idx_read (is_read),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول الإشعارات';

-- =====================================================
-- جدول الأسئلة الشائعة
-- =====================================================
DROP TABLE IF EXISTS faqs;
CREATE TABLE faqs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question VARCHAR(500) NOT NULL COMMENT 'السؤال',
    answer TEXT NOT NULL COMMENT 'الإجابة',
    category VARCHAR(100) DEFAULT 'عام' COMMENT 'التصنيف',
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active),
    INDEX idx_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول الأسئلة الشائعة';

-- =====================================================
-- جدول الإعدادات
-- =====================================================
DROP TABLE IF EXISTS settings;
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE COMMENT 'المفتاح',
    setting_value TEXT NULL COMMENT 'القيمة',
    group_name VARCHAR(50) DEFAULT 'general' COMMENT 'المجموعة',
    type VARCHAR(20) DEFAULT 'text' COMMENT 'النوع',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='جدول الإعدادات';

-- =====================================================
-- إدراج البيانات الأولية
-- =====================================================

-- أدمن افتراضي (كلمة المرور: admin123)
INSERT INTO admins (name, email, password, role) VALUES
('مدير النظام', 'admin@hail.gov.sa', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin');

-- التصنيفات
INSERT INTO categories (name, slug, description, icon, color, sort_order) VALUES
('رخص البناء', 'building-permits', 'رخص البناء والتراخيص municipal', 'building', '#3B82F6', 1),
('البلدية', 'municipal-services', 'الخدمات البلدية المختلفة', 'home', '#059669', 2),
('الحدائق والمتنزهات', 'parks', 'حدائق ومتنزهات المدينة', 'tree', '#10B981', 3),
('النظافة', 'cleanliness', 'خدمات النظافة والتجميل', 'trash', '#F59E0B', 4),
('المرور', 'traffic', 'مواقف السيارات والأنظمة المرورية', 'car', '#6366F1', 5),
('البيئة', 'environment', 'الشؤون البيئية', 'leaf', '#22C55E', 6);

-- الخدمات
INSERT INTO services (category_id, title, slug, description, requirements, steps, duration, fees, is_featured) VALUES
(1, 'رخصة بناء سكني', 'residential-building-permit', 'رخصة لبناء مبنى سكني خاص', '["صورة الهوية", "صك الملكية", "مخططات معمارية", "تقرير التربة"]', '["تقديم الطلب", "مراجعة المخططات", "زيارة الموقع", "إصدار الرخصة"]', '15 يوم عمل', 500.00, 1),
(1, 'رخصة بناء تجاري', 'commercial-building-permit', 'رخصة لبناء مبنى تجاري', '["صورة الهوية", "صك الملكية", "مخططات معمارية", "رخصة النشاط التجاري"]', '["تقديم الطلب", "مراجعة المخططات", "الزيارة الميدانية", "إصدار الرخصة"]', '30 يوم عمل', 1000.00, 1),
(2, 'تجديد رخصة نشاط تجاري', 'renew-commercial-license', 'تجديد رخصة مزاولة نشاط تجاري', '["صورة الرخصة السابقة", "صورة الهوية", "تحديث السجل التجاري"]', '["تقديم الطلب", "مراجعة المستندات", "السداد", "إصدار التجديد"]', '7 أيام عمل', 300.00, 1),
(3, 'طلب زراعة أشجار', 'tree-planting-request', 'طلب زراعة أشجار في الأماكن العامة', '["موقع الزراعة المطلوب", "عدد الأشجار المطلوب"]', '["تقديم الطلب", "زيارة الموقع", "الموافقة", "الزراعة"]', '14 يوم عمل', 0.00, 0),
(4, 'الإبلاغ عن مخالفة نظافة', 'cleanliness-violation-report', 'الإبلاغ عن مخالفة نظافة أو بيئة', '["صورة المخالفة", "الموقع الدقيق"]', '["تقديم البلاغ", "المراجعة", "الزيارة", "الإجراء"]', '3 أيام عمل', 0.00, 1),
(5, 'طلب مواقف خاصة', 'special-parking-request', 'طلب تخصيص موقف خاص', '["صورة الهوية", "موقع الموقف", "نوع الاستخدام"]', '["تقديم الطلب", "دراسة الطلب", "الموافقة المبدئية", "السداد", "الإصدار"]', '10 أيام عمل', 200.00, 0);

-- الأسئلة الشائعة
INSERT INTO faqs (question, answer, category, sort_order) VALUES
('كيف يمكنني تقديم طلب جديد؟', 'يمكنك تقديم طلب جديد من خلال تسجيل الدخول إلى حسابك، ثم اختيار الخدمة المطلوبة من دليل الخدمات، والضغط على زر "تقديم طلب" وملء النموذج المطلوب.', 'عام', 1),
('كم تستغرق معالجة الطلب؟', 'تختلف مدة معالجة الطلب حسب نوع الخدمة. يمكنك معرفة المدة المتوقعة من صفحة تفاصيل كل خدمة.', 'الطلبات', 2),
('كيف يمكنني متابعة حالة طلبي؟', 'يمكنك متابعة حالة طلبك من خلال صفحة "طلباتي" في حسابك، أو من خلال إدخال رقم الطلب في صفحة تتبع الطلب.', 'الطلبات', 3),
('ماذا أفعل إذا تم رفض طلبي؟', 'يمكنك التواصل مع الأمانة من خلال معلومات الاتصال المتاحة للحصول على تفاصيل أسباب الرفض وكيفية إعادة التقديم.', 'الطلبات', 4),
('هل يمكنني إلغاء طلبي؟', 'نعم، يمكنك إلغاء الطلب إذا كان لا يزال في حالة "استلام" ولم يبدأ العمل عليه بعد.', 'الطلبات', 5),
('كيف أتواصل مع الأمانة؟', 'يمكنك التواصل مع الأمانة من خلال صفحة "اتصل بنا" أو من خلال زيارة مقر الأمانة.', 'عام', 6);

-- الإعدادات
INSERT INTO settings (setting_key, setting_value, group_name) VALUES
('site_name', 'بوابة أمانة حائل الرقمية', 'general'),
('site_description', 'منصة إلكترونية موحدة لخدمات أمانة منطقة حائل', 'general'),
('contact_email', 'info@hail.gov.sa', 'contact'),
('contact_phone', '016-XXX-XXXX', 'contact'),
('address', 'منطقة حائل، المملكة العربية السعودية', 'contact'),
('working_hours', 'الأحد - الخميس: 8:00 ص - 4:00 م', 'contact');

SET FOREIGN_KEY_CHECKS = 1;
