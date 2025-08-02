#!/bin/bash

# سكريبت النشر السريع للمشروع
# Quick Deployment Script for Laravel API Project

echo "🚀 بدء عملية النشر - Starting Deployment Process"
echo "==========================================="

# التحقق من وجود Composer
if ! command -v composer &> /dev/null; then
    echo "❌ خطأ: Composer غير مثبت - Error: Composer not installed"
    exit 1
fi

# التحقق من وجود PHP
if ! command -v php &> /dev/null; then
    echo "❌ خطأ: PHP غير مثبت - Error: PHP not installed"
    exit 1
fi

# التحقق من إصدار PHP
PHP_VERSION=$(php -r "echo PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;")
REQUIRED_VERSION="8.2"
if [ "$(printf '%s\n' "$REQUIRED_VERSION" "$PHP_VERSION" | sort -V | head -n1)" != "$REQUIRED_VERSION" ]; then
    echo "❌ خطأ: يتطلب PHP 8.2 أو أحدث - Error: PHP 8.2+ required"
    exit 1
fi

echo "✅ PHP $PHP_VERSION متوفر - PHP $PHP_VERSION available"

# إنشاء ملف .env إذا لم يكن موجوداً
if [ ! -f .env ]; then
    echo "📝 إنشاء ملف .env - Creating .env file"
    if [ -f .env.production ]; then
        cp .env.production .env
        echo "✅ تم نسخ .env.production إلى .env"
    elif [ -f .env.example ]; then
        cp .env.example .env
        echo "✅ تم نسخ .env.example إلى .env"
    else
        echo "❌ خطأ: لا يوجد ملف .env.example أو .env.production"
        exit 1
    fi
    echo "⚠️  تذكر تعديل إعدادات قاعدة البيانات في ملف .env"
fi

# تثبيت Dependencies
echo "📦 تثبيت Dependencies - Installing Dependencies"
composer install --optimize-autoloader --no-dev --no-interaction

if [ $? -ne 0 ]; then
    echo "❌ خطأ في تثبيت Composer dependencies"
    exit 1
fi

echo "✅ تم تثبيت Dependencies بنجاح"

# إنشاء مفتاح التطبيق
echo "🔑 إنشاء مفتاح التطبيق - Generating Application Key"
php artisan key:generate --force

if [ $? -ne 0 ]; then
    echo "❌ خطأ في إنشاء مفتاح التطبيق"
    exit 1
fi

echo "✅ تم إنشاء مفتاح التطبيق بنجاح"

# تشغيل المايجريشن
echo "🗄️  تشغيل المايجريشن - Running Migrations"
read -p "هل تريد تشغيل المايجريشن؟ (y/n): " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    php artisan migrate --force
    
    if [ $? -ne 0 ]; then
        echo "❌ خطأ في تشغيل المايجريشن"
        exit 1
    fi
    
    echo "✅ تم تشغيل المايجريشن بنجاح"
else
    echo "⏭️  تم تخطي المايجريشن"
fi

# تحسين الأداء
echo "⚡ تحسين الأداء - Optimizing Performance"

# مسح الكاش القديم
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

# إنشاء كاش جديد
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "✅ تم تحسين الأداء بنجاح"

# إعداد الصلاحيات
echo "🔒 إعداد الصلاحيات - Setting Permissions"

# التحقق من نظام التشغيل
if [[ "$OSTYPE" == "linux-gnu"* ]] || [[ "$OSTYPE" == "darwin"* ]]; then
    # Linux/macOS
    chmod -R 775 storage/
    chmod -R 775 bootstrap/cache/
    
    # تغيير المالك إذا كان المستخدم root
    if [ "$EUID" -eq 0 ]; then
        chown -R www-data:www-data storage/
        chown -R www-data:www-data bootstrap/cache/
    fi
    
    echo "✅ تم إعداد الصلاحيات بنجاح"
else
    echo "⚠️  يرجى إعداد الصلاحيات يدوياً على Windows"
fi

# التحقق من إعدادات الأمان
echo "🛡️  فحص إعدادات الأمان - Security Check"

APP_DEBUG=$(grep "^APP_DEBUG=" .env | cut -d '=' -f2)
APP_ENV=$(grep "^APP_ENV=" .env | cut -d '=' -f2)

if [ "$APP_DEBUG" = "true" ] && [ "$APP_ENV" = "production" ]; then
    echo "⚠️  تحذير: APP_DEBUG=true في بيئة الإنتاج!"
    echo "   يرجى تعديل APP_DEBUG=false في ملف .env"
fi

if [ "$APP_ENV" = "production" ] && [ "$APP_DEBUG" = "false" ]; then
    echo "✅ إعدادات الأمان صحيحة"
fi

# اختبار الاتصال بقاعدة البيانات
echo "🔍 اختبار الاتصال بقاعدة البيانات - Testing Database Connection"
php artisan migrate:status > /dev/null 2>&1

if [ $? -eq 0 ]; then
    echo "✅ الاتصال بقاعدة البيانات ناجح"
else
    echo "❌ خطأ في الاتصال بقاعدة البيانات"
    echo "   يرجى التحقق من إعدادات قاعدة البيانات في ملف .env"
fi

# إنشاء رابط symbolic للتخزين (إذا لزم الأمر)
if [ -d "public/storage" ]; then
    echo "✅ رابط التخزين موجود بالفعل"
else
    echo "🔗 إنشاء رابط التخزين - Creating Storage Link"
    php artisan storage:link
fi

echo ""
echo "🎉 تم الانتهاء من عملية النشر بنجاح!"
echo "==========================================="
echo "📋 الخطوات التالية:"
echo "1. تحقق من إعدادات .env"
echo "2. تأكد من إعدادات قاعدة البيانات"
echo "3. اختبر API endpoints"
echo "4. إعداد SSL certificate"
echo "5. إعداد النسخ الاحتياطي"
echo ""
echo "📚 للمزيد من المعلومات، راجع ملف DEPLOYMENT_GUIDE.md"
echo ""
echo "🌐 نقاط النهاية الأساسية للـ API:"
echo "   POST /api/register - تسجيل مستخدم جديد"
echo "   POST /api/login - تسجيل الدخول"
echo "   GET /api/statistics - الإحصائيات (يتطلب authentication)"
echo ""
echo "✨ حظاً موفقاً!"