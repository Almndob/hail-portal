# بوابة أمانة حائل الرقمية

منصة إلكترونية متكاملة لخدمات أمانة منطقة حائل، تتيح للمواطنين تقديم الطلبات ومتابعتها إلكترونياً.

## المتطلبات

- PHP 7.4+ أو PHP 8+
- MySQL 5.7+ أو MariaDB 10.3+
- Apache مع mod_rewrite أو Nginx
- PDO PHP Extension
- mbstring PHP Extension

## التثبيت

### 1. استنساخ المشروع

```bash
git clone <repo-url> hail-portal
cd hail-portal
```

### 2. إنشاء قاعدة البيانات

```bash
mysql -u root -p
CREATE DATABASE hail_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

ثم استورد ملف قاعدة البيانات:

```bash
mysql -u root -p hail_portal < database/schema.sql
```

### 3. تحديث إعدادات الاتصال

عدّل ملف `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'hail_portal');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

### 4. إعداد الصلاحيات

```bash
chmod -R 755 assets/
chmod -R 755 uploads/
```

### 5. تسجيل دخول الأدمن

- الرابط: `pages/admin/login.php`
- البريد: `admin@hail.gov.sa`
- كلمة المرور: `password` (يجب تغييرها بعد أول تسجيل)

## هيكل المشروع

```
hail-portal/
├── api/                  # API endpoints
│   ├── auth.php
│   └── services.php
├── assets/
│   ├── css/             # ملفات CSS
│   ├── js/              # ملفات JavaScript
│   └── images/          # الصور
├── config/
│   └── database.php     # إعدادات قاعدة البيانات
├── database/
│   └── schema.sql       # مخطط قاعدة البيانات
├── includes/
│   ├── functions.php    # الدوال المساعدة
│   ├── header.php       # الهيدر
│   └── footer.php       # الفوتر
├── pages/
│   ├── admin/           # صفحات الأدمن
│   ├── citizen/         # صفحات المواطن
│   ├── login.php        # تسجيل الدخول
│   ├── register.php     # إنشاء حساب
│   ├── faq.php          # الأسئلة الشائعة
│   └── contact.php      # اتصل بنا
├── index.php            # الصفحة الرئيسية
└── SPEC.md              # مواصفات المشروع
```

## الميزات الرئيسية

### للمواطن
- إنشاء حساب وتسجيل الدخول
- استعراض دليل الخدمات
- البحث والفلترة
- تقديم طلبات إلكترونية
- متابعة الطلبات (حساب أو رقم الطلب)
- الإشعارات
- الملف الشخصي

### للأدمن
- لوحة تحكم مع إحصائيات
- إدارة الطلبات وتحديث الحالات
- إدارة الخدمات والتصنيفات
- إدارة المواطنين
- الإشعارات
- التقارير

## التقنيات المستخدمة

- **Backend:** PHP 8
- **Frontend:** HTML5, Tailwind CSS, JavaScript
- **Database:** MySQL
- **Icons:** Feather Icons
- **JavaScript:** Alpine.js

## حال الطلب

| الحالة | الوصف |
|--------|-------|
| استلام | تم استلام الطلب |
| تحت المراجعة | قيد المراجعة |
| قيد التنفيذ | جاري العمل |
| مكتمل | تم الإنجاز |
| مرفوض | تم الرفض |
| مؤجل | مؤجل مؤقتاً |

## التخصيص

### تغيير الألوان
عدّل ملف `tailwind.config.js` أو `assets/css/custom.css`

### إضافة خدمات جديدة
استخدم لوحة تحكم الأدمن أو أضف مباشرة في قاعدة البيانات

### تغيير اللغات
يمكن تعديل النصوص في ملفات PHP

## الدعم

للاستفسارات أو المشاكل:
- البريد: info@hail.gov.sa
- الهاتف: 016-XXX-XXXX

## الترخيص

جميع الحقوق محفوظة © <?php echo date('Y'); ?> أمانة منطقة حائل