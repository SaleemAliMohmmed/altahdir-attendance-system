# دليل النشر والتشغيل للإنتاج (Production Deployment & Build Guide)
## نظام التحضير الذكي وإدارة الرواتب المؤتمتة (altahdir)

يوثق هذا الدليل كافة الأوامر والخطوات اللازمة لنشر بيئة الإنتاج لخادم لارافيل (Laravel Backend) وبناء تطبيق فلاتر للإنتاج (Flutter Mobile Release Build) باحترافية وأمان عاليين.

---

## 1. إعداد وتحسين خادم لارافيل للإنتاج (Laravel Production Setup)

### أ. ملف التكوين والبيئة (`.env.production`)
تأكد من ضبط القيم التالية في بيئة الإنتاج:

```ini
APP_NAME="التحضير الذكي"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.yourdomain.com

APP_LOCALE=ar
APP_FALLBACK_LOCALE=ar
APP_TIMEZONE=Asia/Riyadh

# تفعيل أمان الجلسات والكوكيز
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

# قاعدة بيانات الإنتاج (MySQL / MariaDB)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=altahdir_production
DB_USERNAME=altahdir_user
DB_PASSWORD=YourStrongPasswordHere!

# إعداد طابور المهام (Queues)
QUEUE_CONNECTION=database
```

---

### ب. أوامر تحسين الأداء والتخزين المؤقت (Performance & Caching)
قم بتنفيذ الأوامر التالية بعد رفع الكود إلى خادم الإنتاج:

```bash
# 1. تثبيت الاعتماديات للإنتاج فقط دون حزم التطوير
composer install --no-dev --optimize-autoloader

# 2. تشغيل الترحيلات البرمجية بأمان
php artisan migrate --force

# 3. تخزين ملفات الإعدادات والمسارات والقوالب مؤقتاً
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 4. إعادة تشغيل مشغلات الطوابير (Queue Workers)
php artisan queue:restart
```

---

### ج. إعداد المهام المجدولة اليومية التلقائية (Crontab Scheduler)
لتشغيل مهمة الغياب الآلي `attendance:process-absentees` عند الساعة 23:59 كل ليلة، أضف السطر التالي إلى ملف `crontab` على الخادم:

```bash
# افتح محرر الـ crontab
crontab -e

# أضف السطر التالي (استبدل المسار بالمسار الفعلي للمشروع):
* * * * * cd /var/www/altahdir && php artisan schedule:run >> /dev/null 2>&1
```

---

### د. تشغيل طابور المهام في الخلفية عبر Supervisor (Queue Worker)
أنشئ ملف إعدادات في `/etc/supervisor/conf.d/altahdir-worker.conf`:

```ini
[program:altahdir-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/altahdir/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/altahdir/storage/logs/worker.log
```

ثم فعّل المشرف:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start altahdir-worker:*
```

---

## 2. بناء تطبيق فلاتر للإنتاج (Flutter Mobile Production Build)

### أ. إنشاء مفتاح التوقيع (Keystore) لتطبيق أندرويد
قم بإنشاء مفتاح توقيع مشفر لتطبيق أندرويد:

```bash
keytool -genkey -v -keystore altahdir-release.jks -keyalg RSA -keysize 2048 -validity 10000 -alias altahdir
```

أنشئ ملف `android/key.properties`:
```ini
storePassword=YourKeystorePassword
keyPassword=YourKeyPassword
keyAlias=altahdir
storeFile=../altahdir-release.jks
```

---

### ب. أوامر بناء تطبيق أندرويد (Release APK & AAB)

```bash
cd altahdir_app

# 1. تنزيل الحزم وتحديثها
flutter pub get

# 2. بناء ملفات APK مقسمة حسب المعالجات (أصغر حجماً وأسرع تحميلاً للموظفين)
flutter build apk --release --split-per-abi

# ستجد الملفات الجاهزة في:
# build/app/outputs/flutter-apk/app-arm64-v8a-release.apk
# build/app/outputs/flutter-apk/app-armeabi-v7a-release.apk

# 3. بناء حزمة Google Play (App Bundle) مع تشويش الكود (Obfuscation) للأمان
flutter build appbundle --release --obfuscate --split-debug-info=./build/debug-info
```

---

### ج. أوامر بناء تطبيق آبل (iOS Release Build)

```bash
cd altahdir_app

# 1. بناء حزمة التثبيت لنظام iOS (IPA)
flutter build ipa --release

# 2. رفع الحزمة إلى App Store Connect عبر Xcode أو Transporter
```

---

## 3. التحقق الأمني والفحص الدوري (Security & Maintenance Checklist)

| البند | الإجراء المتبع |
|---|---|
| **توقيت السيرفر الحصري** | كافة عمليات التحضير والانصراف وفترات السماح تعتمد حصرياً على `now()` الخادم ولا تتأثر بتغيير ساعة هاتف الموظف. |
| **كشف تزييف الموقع** | يتم حظر أي محاولة تحضير تتم عبر تطبيقات الـ Fake GPS / Mock Location مع إشعار تحذيري فوري. |
| **قفل الأجهزة (Device Lock)** | لا يمكن للموظف التحضير إلا من خلال جهازه المسجل والمقفل بنجاح في قاعدة البيانات. |
| **الغياب الآلي المجدول** | يعمل تلقائياً كل ليلة (23:59) لحصر غير الحاضرين وتوليد قيود الخصم المرتبطة بالغياب. |
| **معدل الطلبات (Rate Limiting)** | محدد بـ 5 محاولات لكل دقيقة لمنع الهجمات المكررة. |
