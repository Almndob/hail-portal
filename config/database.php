<?php
/**
 * إعدادات قاعدة البيانات
 * بوابة أمانة حائل الرقمية
 */

// منع الوصول المباشر
if (!defined('HAIL_PORTAL')) {
    die('Direct access not permitted');
}

// إعدادات البيئة
define('ENVIRONMENT', 'development'); // development | production

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', 'hail_portal');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// إعدادات الموقع
define('SITE_NAME', 'بوابة أمانة حائل الرقمية');
define('SITE_URL', 'http://localhost:82/hail-portal');
define('SITE_EMAIL', 'info@hail.gov.sa');

// مسارات الملفات
define('ROOT_PATH', dirname(__DIR__) . '/');
define('INCLUDES_PATH', ROOT_PATH . 'includes/');
define('PAGES_PATH', ROOT_PATH . 'pages/');
define('ASSETS_PATH', ROOT_PATH . 'assets/');
define('UPLOADS_PATH', ROOT_PATH . 'uploads/');

// إعدادات الجلسة
define('SESSION_LIFETIME', 86400); // 24 ساعة
define('SESSION_NAME', 'hail_portal_session');

// إعدادات الأمان
define('HASH_ALGO', PASSWORD_BCRYPT);
define('HASH_COST', 12);

// إعدادات الرفع
define('MAX_FILE_SIZE', 5242880); // 5 MB
define('ALLOWED_EXTENSIONS', ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx']);
define('UPLOAD_DIR', UPLOADS_PATH . 'attachments/');

// إعدادات حالة الطلب
define('REQUEST_STATUS', [
    'received' => [
        'label' => 'تم الاستلام',
        'color' => 'secondary',
        'icon' => 'inbox'
    ],
    'under_review' => [
        'label' => 'تحت المراجعة',
        'color' => 'warning',
        'icon' => 'search'
    ],
    'in_progress' => [
        'label' => 'قيد التنفيذ',
        'color' => 'primary',
        'icon' => 'loader'
    ],
    'completed' => [
        'label' => 'مكتمل',
        'color' => 'success',
        'icon' => 'check-circle'
    ],
    'rejected' => [
        'label' => 'مرفوض',
        'color' => 'danger',
        'icon' => 'x-circle'
    ],
    'postponed' => [
        'label' => 'مؤجل',
        'color' => 'info',
        'icon' => 'pause-circle'
    ]
]);

/**
 * الاتصال بقاعدة البيانات
 */
class Database {
    private static $instance = null;
    private $connection;

    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
            ];
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (ENVIRONMENT === 'development') {
                die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
            } else {
                die("حدث خطأ في الاتصال بقاعدة البيانات. يرجى المحاولة لاحقاً.");
            }
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }
}

/**
 * الحصول على اتصال قاعدة البيانات
 */
function db() {
    return Database::getInstance()->getConnection();
}
