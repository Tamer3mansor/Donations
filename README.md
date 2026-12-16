# منصة التبرعات (Donations)

نظام لتنظيم وتوحيد تبرعات المؤسسات الصغيرة (جمعيات القرية، اللجان، الجمعيات الأهلية).
النظام **multi-tenant**: كل جهة عندها بياناتها المعزولة تمامًا، ومستخدمين بدورين
(مدير / مدخل بيانات)، وكل حركة مالية بتتسجل في سجل واحد وبتتحسب منه كل الإحصائيات.

- **Laravel 13** + **MySQL** + **Eloquent**
- **مفيش cache خارجي** (`CACHE_STORE=file`) و**مفيش queues/workers** (`QUEUE_CONNECTION=sync`)
- **مفيش npm/Vite** — Blade + CSS مكتوب بالإيد، فمفيش build step
- التنظيم: **Repository → Service → Controller**، والـ repository رقيق جدًا والمنطق في الـ service

---

## التشغيل محليًا

المتطلبات: PHP 8.3+ و Composer و MySQL 8 (أو MariaDB 10.6+).

```bash
composer install
cp .env.example .env
php artisan key:generate
```

عدّل بيانات الداتابيز في `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=donations
DB_USERNAME=root
DB_PASSWORD=
```

بعدها:

```bash
php artisan migrate --seed
php artisan serve
```

افتح `http://localhost:8000`.

### حسابات الـ seeder

| الإيميل | كلمة المرور | الدور |
| --- | --- | --- |
| admin@example.com | password | مدير |
| entry@example.com | password | مدخل بيانات |

الـ seeder بينشئ جهة اسمها «جمعية القرية» فيها حالة، صيدلية، دين، وأربع حركات مالية
عشان تشوف الداشبورد والتنبيهات شغالين من أول لحظة.

### الاختبارات

```bash
php artisan test
```

11 اختبار (Unit + Feature) بتغطي: تحويل المبالغ للقروش، عزل الجهات، صلاحيات
مدخل البيانات، تحديث رصيد الصندوق، عكس أثر الحركة عند الحذف، وسداد دين الصيدلية.
الاختبارات بتشتغل على SQLite in-memory (زي إعداد `phpunit.xml`) فمش محتاجة MySQL.

---

## الهيكل

```
app/
├── Http/
│   ├── Controllers/          # رقيقة: validation + authorize + نداء الـ service
│   └── Middleware/SetTenant.php
├── Models/                   # $fillable (مش guarded)
│   └── Concerns/BelongsToInstitution.php   # Global Scope + تعبئة institution_id
├── Policies/                 # منع أي وصول بين الجهات
├── Repositories/             # استعلامات بس، مفيش منطق أعمال
├── Services/                 # كل المنطق: المعاملات المالية، الإحصائيات، المرفقات، التنبيهات
└── Support/                  # Money + TenantContext
```

### الجداول

| الجدول | الغرض |
| --- | --- |
| `institutions` | الجهة (المؤسسة) |
| `users` | مستخدم تابع لجهة، `role` = admin / entry |
| `cases` | الحالة (بيانات + مرفقات اختيارية + دورية) |
| `case_attachments` | مرفقات الحالة |
| `transactions` | **كل** حركة مالية (المصدر الوحيد للمبالغ) |
| `pharmacies` | الصيدليات المتعامل معها |
| `pharmacy_debts` | ديون الصيدليات (المبلغ/المدفوع/الاستحقاق) |
| `funds` | رصيد الصندوق الحالي — صف واحد لكل جهة |

---

## قواعد لازم تعرفها قبل ما تعدّل

### ١. المبالغ بالقروش

كل المبالغ `bigint` بالقروش (١ جنيه = ١٠٠)، مفيش `float` في أي مكان.
التحويل من/إلى اللي المستخدم بيكتبه في `App\Support\Money`:

```php
Money::toMinor('1,250.75'); // 125075
Money::format(125075);      // "1,250.75 EGP"
```

### ٢. الرصيد مش بيتحسب، بيتحدّث

`funds.current_balance` بيتحدّث **في نفس الـ DB transaction** مع أي حركة، مع
`lockForUpdate()` على صف الصندوق، عشان طلبين في نفس اللحظة ما يضيعوش رصيد.
أنواع الحركات وتأثيرها:

| النوع | التأثير على الرصيد |
| --- | --- |
| `donation` | + |
| `deposit` | + |
| `withdraw_to_case` | − |
| `pharmacy_payment` | − |

الحذف **بيعكس** أثر الحركة على الرصيد (مفيش تعديل مباشر على مبالغ قديمة).

### ٣. عزل الجهات

- `App\Models\Concerns\BelongsToInstitution` بيضيف Global Scope على `institution_id`
  وبيقرأ الجهة من `TenantContext` (بيتحدد في `SetTenant` بعد تسجيل الدخول).
- الـ Policies بتتأكد إن المستخدم تابع لنفس الجهة.
- النتيجة: أي query بينسى شرط الجهة، بيرجع صفر صفوف، مش بيانات جهة تانية.
- في الـ console (seeders/commands) الـ scope مش بيتطبق تلقائيًا؛ استخدم
  `app(TenantContext::class)->run($institutionId, fn () => ...)` زي ما الـ seeder بيعمل.

### ٤. الصلاحيات

| | مدير | مدخل بيانات |
| --- | --- | --- |
| تسجيل تبرعات وحركات | ✅ | ✅ |
| حذف/عكس حركة | ✅ | ❌ |
| إدارة الحالات والصيدليات والديون | ✅ | ❌ |
| إدارة المستخدمين وبيانات الجهة | ✅ | ❌ |

المستخدم بيتوقف (`is_active = false`) مش بيتحذف، عشان الحركات القديمة تفضل مربوطة بيه.

### ٥. المرفقات والروابط المؤقتة

- التخزين على disk متغير: `ATTACHMENTS_DISK` (`local` افتراضي، أو `s3` لـ Cloudflare R2 / Backblaze B2).
- **مفيش رابط عام للملفات**: الروابط بتتصدر من `AttachmentService::temporaryUrl()`
  وصلاحيتها ١٠ دقايق. على S3/R2 بنستخدم Presigned URL، وعلى `local` بنستخدم
  route موقّع (`middleware('signed')` + `APP_KEY`).
- الحد الأقصى للملف الواحد: `ATTACHMENTS_MAX_KB` (٥ ميجا افتراضيًا).

### ٦. الحالات الدورية والتنبيهات (بدون scheduler إجباري)

التنبيهات بتتحسب **وقت فتح الصفحة** (`AlertService`)، مش بتحتاج cron:
- حالة دورية `next_due_on` خلص تاريخها.
- دين صيدلية متأخر، أو مستحق خلال ٧ أيام.

لو حبيت تشغل الجدولة (مثلًا تسجيل التنبيهات في اللوج يوميًا):

```bash
# في .env
SCHEDULER_TOKEN=توكن-طويل-عشوائي
```

وبعدها أي خدمة cron خارجية (زي cron-job.org) تضرب:

```
GET https://your-app.onrender.com/internal/run-scheduler?token=التوكن
```

الراوت ده بينفّذ `schedule:run` (فيه `donations:daily` الساعة ٨ الصبح).
**لو `SCHEDULER_TOKEN` فاضي، الراوت بيتقفل (404) تلقائيًا.**

---

## النشر على Render (الخطة المجانية)

Render Free مفيهاش MySQL ولا disk دائم ولا workers، فالخطة دي بتشتغل:

1. **قاعدة البيانات: MySQL خارجي.** Render الفري عندها PostgreSQL بس، والـ PostgreSQL
   الفري بيتمسح بعد ٣٠ يوم. استخدم Clever Cloud (خطة DEV مجانية) أو TiDB Cloud Starter
   (متوافق MySQL). حط بيانات الاتصال في Environment Variables.
2. **المرفقات: object storage.** أي ملف على filesystem السيرفر بيتمسح مع كل restart
   أو spin-down. حط `ATTACHMENTS_DISK=s3` مع بيانات Cloudflare R2 أو Backblaze B2
   (`AWS_*` + `AWS_ENDPOINT` + `AWS_USE_PATH_STYLE_ENDPOINT=true`).
3. **Build & Start على Render:**
   - Build: `composer install --no-dev --optimize-autoloader`
   - Start: `php artisan migrate --force && php artisan serve --host 0.0.0.0 --port $PORT`
   - `APP_KEY` لازم يكون متظبط في Environment (اعمله محليًا بـ `php artisan key:generate --show`).
   - `APP_ENV=production` و `APP_DEBUG=false` و `APP_URL=https://...`
4. **السيرفر بينام** بعد ١٥ دقيقة خمول وأول طلب بياخد ~دقيقة. ٧٥٠ ساعة شهريًا
   معناها سيرفر واحد شغال ٢٤/٧ بيستهلكها كلها — لو محتاج up دائم، ده مش هيحصل على الفري.
5. **الجدولة:** استخدم `SCHEDULER_TOKEN` + cron-job.org كما فوق.
6. **الـ sessions:** `SESSION_DRIVER=database` (الجدول موجود في الميجريشنز) — شغال على أكتر من instance.
7. **الكاش:** `CACHE_STORE=file`. لو حصلت مشاكل صلاحيات، حوّلها `database`.

### متغيرات البيئة المهمة

```env
APP_KEY=base64:...
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-app.onrender.com

DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=3306
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

CACHE_STORE=file
SESSION_DRIVER=database
QUEUE_CONNECTION=sync

FILESYSTEM_DISK=local
ATTACHMENTS_DISK=s3
ATTACHMENTS_MAX_KB=5120
DONATIONS_CURRENCY=EGP

SCHEDULER_TOKEN=...
```

---

## أفكار للخطوة اللي بعدها

- تصدير الحركات Excel/CSV لآخر الشهر.
- تقرير لكل حالة (تبرعات/مصروفات) كـ PDF.
- إشعار واتساب/إيميل للمتبرع برقم الحركة.
- سجل تدقيق (audit log) لتعديلات الحالات والديون — الحركات المالية نفسها مسجلة بالفعل.
- Rate limiting على `/login` (محتاج كاش مشترك لو أكتر من instance).

## ملاحظات

- كل النصوص في الواجهة عربي، والـ validation messages عربية (`lang/ar/validation.php`).
- مفيش أي كود JavaScript مكتوب بالإيد — الاعتماد على HTML/CSS فقط.
- `composer.json` فيه سكربت `composer setup` بيعمل install + .env + key + migrate --seed.
