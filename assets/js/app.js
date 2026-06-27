/**
 * JavaScript - التطبيق الرئيسي
 * بوابة أمانة حائل الرقمية
 */

// Wait for DOM to be ready
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Feather Icons
    if (typeof feather !== 'undefined') {
        feather.replace();
    }

    // Auto dismiss alerts
    const alerts = document.querySelectorAll('[data-auto-dismiss]');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.3s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });

    // Form validation
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const required = form.querySelectorAll('[required]');
            let isValid = true;

            required.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('border-red-500');
                } else {
                    field.classList.remove('border-red-500');
                }
            });

            if (!isValid) {
                e.preventDefault();
                showNotification('يرجى ملء جميع الحقول المطلوبة', 'error');
            }
        });
    });

    // File upload preview
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const container = this.closest('.file-upload-container');
            if (container) {
                const fileName = this.files[0]?.name || 'لم يتم اختيار ملف';
                const nameEl = container.querySelector('.file-name');
                if (nameEl) {
                    nameEl.textContent = fileName;
                }
            }
        });
    });

    // Search debounce
    const searchInputs = document.querySelectorAll('[data-search]');
    let searchTimeout;
    searchInputs.forEach(input => {
        input.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                // Trigger search after 300ms of no typing
                const form = this.closest('form');
                if (form && this.dataset.search === 'debounce') {
                    form.submit();
                }
            }, 300);
        });
    });

    // Confirm dialogs
    const confirmButtons = document.querySelectorAll('[data-confirm]');
    confirmButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const message = this.dataset.confirm || 'هل أنت متأكد؟';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // Copy to clipboard
    const copyButtons = document.querySelectorAll('[data-copy]');
    copyButtons.forEach(button => {
        button.addEventListener('click', function() {
            const text = this.dataset.copy;
            if (text) {
                navigator.clipboard.writeText(text).then(() => {
                    showNotification('تم نسخ النص', 'success');
                });
            }
        });
    });

    // Mobile menu close on outside click
    const mobileMenu = document.querySelector('[data-mobile-menu]');
    if (mobileMenu) {
        document.addEventListener('click', function(e) {
            if (!mobileMenu.contains(e.target) && !e.target.closest('[data-mobile-toggle]')) {
                mobileMenu.classList.remove('active');
            }
        });
    }

    // Print functionality
    const printButtons = document.querySelectorAll('[data-print]');
    printButtons.forEach(button => {
        button.addEventListener('click', function() {
            window.print();
        });
    });
});

/**
 * Show notification toast
 */
function showNotification(message, type = 'info') {
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        warning: 'bg-yellow-500',
        info: 'bg-blue-500'
    };

    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 left-4 right-4 md:left-auto md:w-96 p-4 rounded-lg shadow-xl text-white z-50 ${colors[type]} animate-slide-down`;
    toast.textContent = message;

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.transition = 'opacity 0.3s ease';
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

/**
 * Format number with commas
 */
function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

/**
 * Format date to Arabic
 */
function formatArabicDate(date) {
    const arabicDays = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    const arabicMonths = ['', 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    const d = new Date(date);
    const dayName = arabicDays[d.getDay()];
    const day = d.getDate();
    const month = arabicMonths[d.getMonth() + 1];
    const year = d.getFullYear();

    return `${dayName}، ${day} ${month} ${year}`;
}

/**
 * Time ago in Arabic
 */
function timeAgo(date) {
    const seconds = Math.floor((new Date() - new Date(date)) / 1000);

    const intervals = [
        { label: 'سنة', seconds: 31536000 },
        { label: 'شهر', seconds: 2592000 },
        { label: 'أسبوع', seconds: 604800 },
        { label: 'يوم', seconds: 86400 },
        { label: 'ساعة', seconds: 3600 },
        { label: 'دقيقة', seconds: 60 }
    ];

    for (const interval of intervals) {
        const count = Math.floor(seconds / interval.seconds);
        if (count >= 1) {
            return `منذ ${count} ${interval.label}${count > 1 && interval.label !== 'سنة' ? '' : ''}`;
        }
    }

    return 'الآن';
}

/**
 * Validate email
 */
function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

/**
 * Validate Saudi phone
 */
function isValidPhone(phone) {
    return /^(05|5)[0-9]{8}$/.test(phone);
}

/**
 * Validate National ID
 */
function isValidNationalId(id) {
    return /^[0-9]{10}$/.test(id);
}

// Export functions for use in other scripts
window.HailPortal = {
    showNotification,
    formatNumber,
    formatArabicDate,
    timeAgo,
    isValidEmail,
    isValidPhone,
    isValidNationalId
};