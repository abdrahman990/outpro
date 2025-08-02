# قائمة التحقق قبل النشر
## Pre-Deployment Checklist

## ✅ قائمة التحقق الأساسية - Basic Checklist

### 🔧 إعدادات التطبيق - Application Settings
- [ ] تم تعديل `APP_ENV=production` في ملف .env
- [ ] تم تعديل `APP_DEBUG=false` في ملف .env
- [ ] تم تعديل `APP_URL` ليطابق رابط الموقع الفعلي
- [ ] تم إنشاء `APP_KEY` جديد باستخدام `php artisan key:generate`
- [ ] تم تعديل `APP_NAME` ليطابق اسم التطبيق

### 🗄️ إعدادات قاعدة البيانات - Database Settings
- [ ] تم إنشاء قاعدة بيانات جديدة على الخادم
- [ ] تم تعديل `DB_HOST` في ملف .env
- [ ] تم تعديل `DB_DATABASE` في ملف .env
- [ ] تم تعديل `DB_USERNAME` في ملف .env
- [ ] تم تعديل `DB_PASSWORD` في ملف .env
- [ ] تم اختبار الاتصال بقاعدة البيانات
- [ ] تم تشغيل المايجريشن `php artisan migrate --force`

### 📧 إعدادات البريد الإلكتروني - Email Settings
- [ ] تم تعديل `MAIL_MAILER=smtp`
- [ ] تم تعديل `MAIL_HOST`
- [ ] تم تعديل `MAIL_PORT`
- [ ] تم تعديل `MAIL_USERNAME`
- [ ] تم تعديل `MAIL_PASSWORD`
- [ ] تم تعديل `MAIL_FROM_ADDRESS`
- [ ] تم اختبار إرسال البريد الإلكتروني

### 🔒 إعدادات الأمان - Security Settings
- [ ] تم التأكد من `APP_DEBUG=false` في الإنتاج
- [ ] تم إعداد SSL Certificate
- [ ] تم إعداد HTTPS redirect
- [ ] تم حماية ملف .env من الوصول العام
- [ ] تم حماية المجلدات الحساسة (storage/logs, bootstrap/cache)
- [ ] تم تعديل كلمات المرور الافتراضية

### 📁 إعدادات الملفات والصلاحيات - File Permissions
- [ ] تم إعطاء صلاحيات 775 لمجلد storage/
- [ ] تم إعطاء صلاحيات 775 لمجلد bootstrap/cache/
- [ ] تم التأكد من أن مجلد public هو Document Root
- [ ] تم إنشاء رابط symbolic للتخزين `php artisan storage:link`

### 🚀 إعدادات الخادم - Server Configuration
- [ ] تم التأكد من إصدار PHP >= 8.2
- [ ] تم تثبيت جميع PHP Extensions المطلوبة
- [ ] تم تثبيت Composer
- [ ] تم تفعيل mod_rewrite (Apache) أو إعداد Nginx
- [ ] تم رفع جميع ملفات المشروع
- [ ] تم تشغيل `composer install --optimize-autoloader --no-dev`

### ⚡ تحسين الأداء - Performance Optimization
- [ ] تم تشغيل `php artisan config:cache`
- [ ] تم تشغيل `php artisan route:cache`
- [ ] تم تشغيل `php artisan view:cache`
- [ ] تم إعداد ضغط Gzip
- [ ] تم إعداد Cache Headers للملفات الثابتة

### 🧪 اختبار الوظائف - Functionality Testing
- [ ] تم اختبار تسجيل مستخدم جديد `POST /api/register`
- [ ] تم اختبار تسجيل الدخول `POST /api/login`
- [ ] تم اختبار الحصول على الإحصائيات `GET /api/statistics`
- [ ] تم اختبار إنشاء فاتورة شراء `POST /api/purchase-invoices`
- [ ] تم اختبار إنشاء فاتورة بيع `POST /api/sale-invoices`
- [ ] تم اختبار إدارة المخزون `GET /api/items`
- [ ] تم اختبار التقارير `GET /api/reports/sales`
- [ ] تم اختبار الإشعارات `GET /api/notifications`

### 🔍 اختبار CORS - CORS Testing
- [ ] تم اختبار طلبات OPTIONS
- [ ] تم اختبار الطلبات من مختلف الدومينات
- [ ] تم التأكد من Headers المطلوبة

### 📊 مراقبة السجلات - Log Monitoring
- [ ] تم فحص ملف `storage/logs/laravel.log`
- [ ] تم فحص سجلات الخادم (Apache/Nginx)
- [ ] تم إعداد تنبيهات للأخطاء

### 💾 النسخ الاحتياطي - Backup Setup
- [ ] تم إعداد نسخ احتياطي يومي لقاعدة البيانات
- [ ] تم إعداد نسخ احتياطي للملفات
- [ ] تم اختبار استعادة النسخ الاحتياطية

### 📈 مراقبة الأداء - Performance Monitoring
- [ ] تم إعداد مراقبة استخدام الذاكرة
- [ ] تم إعداد مراقبة استخدام المعالج
- [ ] تم إعداد مراقبة مساحة القرص الصلب
- [ ] تم إعداد مراقبة أوقات الاستجابة

## 🚨 اختبارات ما بعد النشر - Post-Deployment Tests

### اختبار API Endpoints:
```bash
# تسجيل مستخدم جديد
curl -X POST https://yourdomain.com/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test User",
    "email": "test@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'

# تسجيل الدخول
curl -X POST https://yourdomain.com/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "password123"
  }'

# الحصول على الإحصائيات (استبدل TOKEN بالرمز المميز)
curl -X GET https://yourdomain.com/api/statistics \
  -H "Authorization: Bearer TOKEN"
```

### فحص الأمان:
```bash
# التأكد من عدم إمكانية الوصول لملف .env
curl https://yourdomain.com/.env
# يجب أن يعطي خطأ 403 أو 404

# التأكد من عدم إمكانية الوصول لمجلد storage
curl https://yourdomain.com/storage/logs/
# يجب أن يعطي خطأ 403 أو 404
```

## 📞 معلومات الدعم - Support Information

### في حالة وجود مشاكل:
1. **فحص السجلات:**
   - `storage/logs/laravel.log`
   - `/var/log/apache2/error.log` (Apache)
   - `/var/log/nginx/error.log` (Nginx)

2. **أوامر مفيدة للتشخيص:**
   ```bash
   # فحص حالة التطبيق
   php artisan about
   
   # فحص إعدادات قاعدة البيانات
   php artisan migrate:status
   
   # مسح جميع أنواع الكاش
   php artisan optimize:clear
   ```

3. **معلومات الاتصال:**
   - المطور: [اسم المطور]
   - البريد الإلكتروني: [email@example.com]
   - الهاتف: [رقم الهاتف]

---

**ملاحظة:** تأكد من إكمال جميع النقاط في هذه القائمة قبل إعلان المشروع جاهزاً للاستخدام في بيئة الإنتاج.