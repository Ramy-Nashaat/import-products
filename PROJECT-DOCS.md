# Products Import AI — توثيق المشروع الكامل

## نظرة عامة

إضافة ووردبريس لاستيراد المنتجات من ملفات Excel وتوليد صور احترافية لكل منتج باستخدام الذكاء الاصطناعي (OpenAI DALL-E) وعرضها بشكل جذاب على الموقع.

- **الإصدار:** 1.0.0
- **المؤلف:** LetsBot
- **PHP:** 8.0+
- **ووردبريس:** 6.0+
- **اللغة:** عربي (RTL) + إنجليزي

---

## البيئة والإعدادات

| البند | القيمة |
|---|---|
| رابط الموقع | `https://products-import.test` |
| لوحة التحكم | `https://products-import.test/wp-admin` |
| اسم المستخدم | `admin` |
| كلمة المرور | `Admin@123456` |
| البريد | `admin@products-import.test` |
| قاعدة البيانات | `products_import` |
| مستخدم DB | `root` / `root` |
| هوست DB | `127.0.0.1` |
| بادئة الجداول | `wp_` |
| خادم محلي | Laravel Herd 1.27.0 |
| PHP | 8.3.29 |
| MySQL | 8.0 |

> كل البيانات موجودة في ملف `.env.local` في جذر ووردبريس.

---

## هيكل ملفات الإضافة

```
products-import-ai/
├── products-import-ai.php          ← ملف البوت الرئيسي
├── composer.json                   ← تعريف المكتبات
├── composer.lock                   ← نسخ المكتبات المقفولة
├── PROJECT-DOCS.md                 ← هذا الملف
│
├── includes/
│   ├── class-product-cpt.php       ← Custom Post Type للمنتجات
│   ├── class-excel-reader.php      ← قراءة ملفات Excel/CSV
│   ├── class-ai-generator.php      ← توليد الصور بالذكاء الاصطناعي
│   ├── class-admin.php             ← صفحة الأدمن + AJAX handlers
│   └── class-shortcode.php         ← شورت كود عرض المنتجات
│
├── assets/
│   ├── css/
│   │   ├── admin.css               ← تنسيقات لوحة التحكم
│   │   └── frontend.css            ← تنسيقات الواجهة الأمامية
│   └── js/
│       ├── admin.js                ← جافاسكريبت لوحة التحكم
│       └── frontend.js             ← جافاسكريبت الواجهة (carousel + lightbox)
│
└── vendor/                         ← مكتبات Composer
```

---

## المكتبات المطلوبة (Composer)

| المكتبة | الإصدار | الغرض |
|---|---|---|
| `phpoffice/phpspreadsheet` | ^1.29 (مقفول 1.30.2) | قراءة وتحليل ملفات Excel و CSV |
| `composer/pcre` | 3.3.2 | مكتبة مساعدة (PCRE regex) |
| `ezyang/htmlpurifier` | 4.19.0 | تنقية HTML |

**تثبيت المكتبات:**
```bash
cd wp-content/plugins/products-import-ai
composer install
```

---

## شرح كل ملف بالتفصيل

### 1. `products-import-ai.php` — الملف الرئيسي

**الوظيفة:** نقطة الدخول للإضافة. يعرّف الثوابت ويحمّل كل الكلاسات.

**الثوابت المعرّفة:**

| الثابت | القيمة | الشرح |
|---|---|---|
| `PAI_VERSION` | `'1.0.0'` | رقم إصدار الإضافة |
| `PAI_PLUGIN_DIR` | مسار مجلد الإضافة | للوصول للملفات على السيرفر |
| `PAI_PLUGIN_URL` | رابط مجلد الإضافة | لتحميل CSS/JS |
| `PAI_PLUGIN_BASENAME` | `products-import-ai/products-import-ai.php` | اسم الإضافة |

**ماذا يفعل عند التشغيل:**
1. يحمّل `vendor/autoload.php` (مكتبات Composer)
2. يحمّل جميع ملفات `includes/`
3. يسجّل هوك `init` لتشغيل الإضافة
4. يسجّل هوك `admin_enqueue_scripts` لتحميل ملفات CSS/JS في لوحة التحكم
5. يسجّل هوك `wp_enqueue_scripts` لتحميل ملفات CSS/JS في الواجهة الأمامية
6. عند تفعيل الإضافة: يمسح rewrite rules

**الـ Namespace:** `PAI` (كل الكلاسات تحت هذا النطاق)

---

### 2. `includes/class-product-cpt.php` — نوع المنشور المخصص

**الكلاس:** `PAI\Product_CPT`

**ماذا يسجّل:**
- **نوع منشور (CPT):** `ai_product`
  - Labels بالعربي (المنتجات / منتج / إضافة منتج...)
  - `public: true` — يظهر في الموقع
  - `has_archive: true` — له صفحة أرشيف
  - `show_in_rest: true` — يدعم محرر Gutenberg
  - `menu_icon: dashicons-products`
  - `supports: title, editor, thumbnail, custom-fields`
  - `rewrite slug: products` → الرابط يبقى `/products/product-name`

- **تصنيف (Taxonomy):** `product_cat`
  - تصنيف هرمي (مثل الأقسام)
  - `show_in_rest: true`
  - `rewrite slug: product-category`

**حقول الميتا (Post Meta):**

| المفتاح | النوع | الشرح |
|---|---|---|
| `_pai_price` | string | سعر المنتج |
| `_pai_sku` | string | كود المنتج |
| `_pai_features` | text | مميزات / مواصفات المنتج |
| `_pai_gallery` | array | IDs صور المعرض المولّدة بالذكاء الاصطناعي |
| `_pai_images_status` | string | حالة توليد الصور: `pending` أو `done` |
| `_pai_raw_data` | JSON string | بيانات الصف الأصلية من ملف Excel |

**الميثودز:**

```php
Product_CPT::register()
// يسجّل الـ CPT والتصنيف — يُنادى على هوك init

Product_CPT::create_product(array $data): int|WP_Error
// ينشئ منتج جديد
// المدخلات: name, description, price, sku, features, category
// يرجّع ID المنشور أو خطأ
// يحفظ كل البيانات كـ post meta
// يضع images_status = 'pending'

Product_CPT::attach_image(int $post_id, string $image_url, int $index): int|WP_Error
// يحمّل صورة من URL ويربطها بالمنتج
// الصورة الأولى ($index=0) تبقى الصورة البارزة (featured image)
// باقي الصور تتحفظ في مصفوفة _pai_gallery
```

---

### 3. `includes/class-excel-reader.php` — قارئ ملفات Excel

**الكلاس:** `PAI\Excel_Reader`

**الوظيفة:** يقرأ ملفات `.xlsx` / `.xls` / `.csv` باستخدام مكتبة PhpSpreadsheet ويحوّلها لمصفوفة PHP.

**الميثود الرئيسي:**

```php
Excel_Reader::parse(string $file_path): array
// يرجّع: ['headers' => [...], 'rows' => [{...}, {...}]]
// الصف الأول لازم يكون أسماء الأعمدة (headers)
// يتخطى الصفوف الفارغة
```

**خريطة تحويل أسماء الأعمدة (عربي ↔ إنجليزي):**

هذا الجزء مهم جداً — الإضافة تقبل أسماء أعمدة بالعربي أو الإنجليزي وتحوّلها لمفاتيح داخلية موحدة:

| أسماء عربية مقبولة | أسماء إنجليزية مقبولة | المفتاح الداخلي |
|---|---|---|
| اسم المنتج، المنتج، الاسم | name, product, title, product name | `name` |
| الوصف، وصف المنتج | description, desc | `description` |
| السعر، التكلفة | price, cost | `price` |
| الكود، رقم المنتج | sku, code | `sku` |
| القسم، التصنيف | category, cat | `category` |
| المميزات، التفاصيل، المواصفات | features, details, specs | `features` |

**مثال ملف Excel:**

| اسم المنتج | الوصف | السعر | الكود | القسم | المميزات |
|---|---|---|---|---|---|
| آيفون 15 | هاتف ذكي من أبل | 45000 | IPH-15 | هواتف | شاشة 6.1 بوصة, كاميرا 48 ميجا |
| سماعة AirPods | سماعة لاسلكية | 8500 | AIR-3 | إكسسوارات | بلوتوث 5.3, عزل ضوضاء |

---

### 4. `includes/class-ai-generator.php` — مولّد الصور بالذكاء الاصطناعي

**الكلاس:** `PAI\AI_Generator`

**كيف يعمل:**
1. يأخذ بيانات المنتج (اسم، وصف، مميزات، قسم)
2. يبني 5 prompts مختلفة لكل منتج (5 أنماط تصوير)
3. يرسل كل prompt لـ OpenAI DALL-E API
4. يرجّع روابط الصور المولّدة

**أنماط الصور الخمسة:**

| # | النمط | الوصف |
|---|---|---|
| 1 | Professional Product Photo | خلفية بيضاء، إضاءة استوديو، تصوير احترافي |
| 2 | Lifestyle Photo | صورة في بيئة استخدام طبيعية |
| 3 | Close-up / Macro | صورة مقرّبة تبيّن التفاصيل مع بوكيه |
| 4 | Creative Angled Shot | زاوية 45 درجة، إضاءة دراماتيكية |
| 5 | Premium Showcase | خلفية داكنة أنيقة، إضاءة مميزة، مظهر فاخر |

**الميثودز:**

```php
AI_Generator::generate_images(array $product_data, int $count = 5): array
// يولّد الصور ويرجّع مصفوفة URLs
// يستخدم الموديل والحجم المحفوظين في الإعدادات
// timeout كل صورة: 120 ثانية

AI_Generator::test_api_key(string $api_key): bool
// يختبر صلاحية مفتاح API
// يتصل بـ https://api.openai.com/v1/models
// يرجّع true لو HTTP 200
```

**تفاصيل الاتصال بـ API:**
- **Endpoint:** `https://api.openai.com/v1/images/generations`
- **Authentication:** Bearer Token في header
- **الموديل:** حسب إعدادات الإضافة (dall-e-3 افتراضي)
- **حجم الصورة:** حسب الإعدادات (1024×1024 افتراضي)
- **Timeout:** 120 ثانية لكل طلب

---

### 5. `includes/class-admin.php` — لوحة التحكم

**الكلاس:** `PAI\Admin`

**صفحة الأدمن تحتوي على 3 تبويبات:**

#### التبويب 1: استيراد (Import)
- منطقة رفع ملفات (Dropzone) تدعم السحب والإفلات
- معاينة البيانات بعد الرفع (جدول بأول 100 صف)
- زر بدء الاستيراد
- شريط تقدم + سجل عمليات (log)

#### التبويب 2: المنتجات (Products)
- شبكة تعرض آخر 50 منتج مستورد
- لكل منتج: صورة مصغرة، العنوان، السعر، عدد الصور، حالة التوليد
- أزرار: تعديل، إعادة توليد الصور

#### التبويب 3: الإعدادات (Settings)
- حقل مفتاح OpenAI API + زر اختبار
- اختيار موديل DALL-E (2 أو 3)
- اختيار حجم الصورة (3 خيارات)
- عدد الصور لكل منتج (1-5)
- زر حفظ

**الـ AJAX Endpoints (4 نقاط نهاية):**

كل endpoint محمي بـ nonce verification + صلاحية `manage_options`.

#### `wp_ajax_pai_upload_excel`
- **المدخل:** ملف Excel (multipart upload)
- **الامتدادات المسموحة:** `.xlsx`, `.xls`, `.csv`
- **العملية:** يرفع الملف → يقرأه → يخزّن البيانات في transient (ساعة واحدة)
- **المخرج:**
```json
{
  "success": true,
  "data": {
    "headers": ["name", "price", "description"],
    "rows": [{"name": "آيفون", "price": "45000"}, ...],
    "total": 250,
    "file": "products.xlsx"
  }
}
```

#### `wp_ajax_pai_import_products`
- **المدخل:** لا شيء (يقرأ من transient)
- **العملية:** ينشئ منشور CPT لكل صف + يحفظ الميتا
- **المخرج:**
```json
{
  "success": true,
  "data": {
    "imported": 250,
    "ids": [101, 102, 103, ...]
  }
}
```

#### `wp_ajax_pai_generate_images`
- **المدخل:** `product_id` (معرّف المنتج)
- **العملية:** يولّد 5 صور بالذكاء الاصطناعي → يحمّلها → يربطها بالمنتج
- **المخرج:**
```json
{
  "success": true,
  "data": {
    "product_id": 101,
    "images": 5,
    "title": "آيفون 15"
  }
}
```

#### `wp_ajax_pai_save_settings`
- **المدخل:** `api_key`, `dalle_model`, `image_size`, `image_count`
- **التحقق:** Whitelist على كل القيم
- **المخرج:**
```json
{
  "success": true,
  "data": "تم حفظ الإعدادات"
}
```

---

### 6. `includes/class-shortcode.php` — شورت كود العرض

**الكلاس:** `PAI\Shortcode`

**الشورت كود:** `[pai_products]`

**الخصائص (Attributes):**

| الخاصية | النوع | الافتراضي | الشرح |
|---|---|---|---|
| `columns` | int | 3 | عدد الأعمدة (1-6) |
| `limit` | int | 12 | أقصى عدد منتجات |
| `category` | string | فارغ | فلترة حسب القسم |
| `orderby` | string | `date` | ترتيب حسب (date, title, rand...) |
| `order` | string | `DESC` | اتجاه الترتيب |
| `style` | string | `grid` | نمط العرض |

**أمثلة استخدام:**
```
[pai_products]
[pai_products columns="4" limit="20"]
[pai_products category="electronics" columns="2"]
[pai_products limit="10" orderby="title" order="ASC"]
```

**ماذا يعرض لكل منتج:**
- كاروسيل صور (مع أزرار prev/next ونقاط dots)
- اسم القسم كـ badge
- عنوان المنتج
- وصف مختصر (أول 20 كلمة)
- مميزات كـ tags (أول 3)
- السعر

---

### 7. `assets/js/admin.js` — جافاسكريبت لوحة التحكم

**الوظائف:**

1. **تبديل التبويبات** — التنقل بين (استيراد / المنتجات / الإعدادات)
2. **رفع الملفات (Dropzone)**
   - يدعم السحب والإفلات (drag & drop)
   - يدعم الضغط لاختيار ملف
   - شريط تقدم الرفع (progress bar مع XHR)
   - الامتدادات المقبولة: `.xlsx`, `.xls`, `.csv`
3. **معاينة البيانات** — يعرض جدول بالأعمدة والصفوف بعد رفع الملف
4. **عملية الاستيراد**
   - رسالة تأكيد قبل البدء
   - استيراد المنتجات عبر AJAX
   - توليد صور لكل منتج واحد واحد (loop)
   - سجل عمليات (log) بالنتائج والأخطاء
   - شريط تقدم (0-100%)
5. **الإعدادات**
   - حقل مفتاح API
   - اختبار المفتاح
   - حفظ الإعدادات عبر AJAX
6. **إعادة توليد الصور** — زر لكل منتج لإعادة توليد صوره

**المتغيرات العالمية الممررة من PHP:**
```javascript
PAI = {
    ajax_url: "https://products-import.test/wp-admin/admin-ajax.php",
    nonce: "abc123...",
    strings: {
        uploading: "جاري رفع الملف...",
        error: "حدث خطأ",
        // ... المزيد
    }
}
```

---

### 8. `assets/js/frontend.js` — جافاسكريبت الواجهة الأمامية

**الوظائف:**

1. **كاروسيل الصور (Image Carousel)**
   - تنقل بأزرار prev/next
   - تنقل بنقاط dots
   - دعم اللمس والسحب (touch/swipe) — حد 40px للتمرير
   - انتقال سلس 0.45 ثانية (cubic-bezier)

2. **عارض الصور (Lightbox)**
   - ضغط على الصورة يفتح عرض ملء الشاشة
   - تنقل بين الصور بأزرار أو لوحة مفاتيح (Arrow keys)
   - إغلاق بـ Escape أو زر X أو ضغط على الخلفية
   - تأثيرات حركية (scale + fade)
   - ينشئ DOM العارض ديناميكياً عند أول استخدام

---

### 9. `assets/css/admin.css` — تنسيقات لوحة التحكم

**نظام الألوان:**

| اللون | الكود | الاستخدام |
|---|---|---|
| Primary | `#4f46e5` (Indigo) | الأزرار والعناصر الرئيسية |
| Success | `#10b981` (أخضر) | حالات النجاح |
| Warning | `#f59e0b` (برتقالي) | تحذيرات |
| Danger | `#ef4444` (أحمر) | أخطاء |

**المكونات:**
- تبويبات بتصميم flat مع خط سفلي نشط
- بطاقات بيضاء بأركان مستديرة وظل
- Dropzone بحدود متقطعة وتأثير عند السحب
- شريط تقدم متدرج اللون
- جدول معاينة بصفوف ملونة متبادلة
- شبكة منتجات (grid auto-fill بحد أدنى 220px)
- شارات حالة ملونة (pending=أصفر، done=أخضر)

---

### 10. `assets/css/frontend.css` — تنسيقات الواجهة الأمامية

**نظام الألوان:**
- Primary: `#4f46e5`
- نصوص: Gray-900 / Gray-500
- أركان مستديرة: 16px (بطاقات) / 6px (tags)
- ظلال متعددة الطبقات

**نقاط التجاوب (Responsive Breakpoints):**

| الشاشة | السلوك |
|---|---|
| > 1024px (ديسكتوب) | يعرض الأعمدة كما هي (1-6) |
| ≤ 1024px (تابلت) | الأعمدة 4/5/6 تنضغط إلى 3 |
| ≤ 768px (موبايل) | الأعمدة 3/4/5/6 تنضغط إلى 2 |
| ≤ 480px (موبايل صغير) | كل شيء يبقى عمود واحد |

**مكونات الواجهة:**
- شبكة CSS Grid بمسافة 24px
- بطاقات بتأثير رفع عند التمرير (hover: translateY -6px)
- حاوية صور بنسبة 1:1
- مسار كاروسيل flexbox مع انتقال سلس
- أزرار كاروسيل دائرية مع backdrop-blur تظهر عند hover
- Lightbox بتأثير blur على الخلفية
- Tags مميزات بخلفية رمادية
- شارة القسم بشكل pill

---

## الإعدادات المحفوظة في ووردبريس (wp_options)

| المفتاح | النوع | الافتراضي | الخيارات |
|---|---|---|---|
| `pai_openai_api_key` | string | فارغ | أي مفتاح OpenAI صالح |
| `pai_dalle_model` | string | `dall-e-3` | `dall-e-2`, `dall-e-3` |
| `pai_image_size` | string | `1024x1024` | `1024x1024`, `1792x1024`, `1024x1792` |
| `pai_image_count` | int | 5 | 1 إلى 5 |

---

## سير عمل الاستيراد الكامل (خطوة بخطوة)

```
1. المستخدم يفتح صفحة "استيراد المنتجات" من لوحة التحكم
                    ↓
2. يسحب ملف Excel للمنطقة المخصصة أو يضغط لاختيار ملف
                    ↓
3. الملف يُرفع عبر AJAX مع شريط تقدم
                    ↓
4. السيرفر يتحقق من نوع الملف (xlsx/xls/csv)
                    ↓
5. PhpSpreadsheet يقرأ الملف ويستخرج البيانات
                    ↓
6. أسماء الأعمدة تُحوَّل (عربي/إنجليزي → مفاتيح داخلية)
                    ↓
7. البيانات تُخزَّن مؤقتاً في transient (صلاحية ساعة)
                    ↓
8. تظهر معاينة (أول 100 صف + العدد الإجمالي)
                    ↓
9. المستخدم يضغط "بدء الاستيراد" ← رسالة تأكيد
                    ↓
10. لكل صف في البيانات:
    - يُنشأ منشور ai_product (عنوان + وصف)
    - تُحفظ البيانات كـ post meta (سعر، كود، مميزات)
    - تُحفظ البيانات الخام كـ JSON
    - حالة الصور = pending
                    ↓
11. تُمسح البيانات المؤقتة والملف المرفوع
                    ↓
12. يبدأ توليد الصور تلقائياً:
    لكل منتج (واحد واحد):
    ├── يقرأ بيانات المنتج من _pai_raw_data
    ├── يبني 5 prompts مختلفة (5 أنماط تصوير)
    ├── يرسل كل prompt لـ DALL-E API
    ├── ينتظر الرد (حتى 120 ثانية لكل صورة)
    ├── يحمّل الصورة من URL
    ├── يربطها كـ attachment بالمنتج
    ├── الصورة الأولى = featured image
    ├── باقي الصور ←_pai_gallery
    └── يحدّث الحالة إلى "done"
                    ↓
13. سجل العمليات يعرض نتيجة كل منتج
                    ↓
14. شريط التقدم يوصل 100% ← "تم بنجاح!"
```

---

## حماية وأمان الإضافة

### التحقق من الطلبات
- **Nonce:** كل طلبات AJAX تتحقق من `pai_nonce` عبر `check_ajax_referer()`
- **الصلاحيات:** كل AJAX handler يتحقق من `current_user_can('manage_options')` — المدير فقط

### تنظيف المدخلات (Input Sanitization)
```php
sanitize_text_field()       // النصوص العادية
sanitize_textarea_field()   // النصوص الطويلة
sanitize_file_name()        // أسماء الملفات
wp_kses_post()              // محتوى HTML
absint()                    // الأرقام الصحيحة
```

### تأمين المخرجات (Output Escaping)
```php
esc_html()                  // نص عادي في HTML
esc_attr()                  // خصائص HTML
esc_url()                   // الروابط
wp_json_encode()            // JSON مع دعم يونيكود
```

### حماية رفع الملفات
- قائمة بيضاء للامتدادات: `.xlsx`, `.xls`, `.csv`
- التحقق من نوع MIME
- الملفات تُخزن في `/wp-content/uploads/pai-imports/`

---

## WordPress Hooks المستخدمة

| الهوك | النوع | المكان | الوظيفة |
|---|---|---|---|
| `init` | action | products-import-ai.php | تسجيل CPT + Admin + Shortcode |
| `admin_menu` | action | class-admin.php | إضافة قائمة الأدمن |
| `admin_enqueue_scripts` | action | products-import-ai.php | تحميل CSS/JS في لوحة التحكم |
| `wp_enqueue_scripts` | action | products-import-ai.php | تحميل CSS/JS في الواجهة |
| `wp_ajax_pai_upload_excel` | action | class-admin.php | رفع وتحليل Excel |
| `wp_ajax_pai_import_products` | action | class-admin.php | إنشاء المنتجات |
| `wp_ajax_pai_generate_images` | action | class-admin.php | توليد صور بالذكاء الاصطناعي |
| `wp_ajax_pai_save_settings` | action | class-admin.php | حفظ الإعدادات |
| `register_activation_hook` | action | products-import-ai.php | مسح rewrite rules عند التفعيل |

---

## ملاحظات مهمة للمطور القادم

### قبل ما تبدأ:
1. **لازم يكون عندك مفتاح OpenAI API** — بدونه مش هتشتغل توليد الصور
2. **Composer dependencies لازم تكون مثبّتة** — لو مجلد `vendor/` مش موجود، شغّل `composer install`
3. **PHP 8.0+ مطلوب** — الكود يستخدم features حديثة

### حاجات تاخد بالك منها:
- ملف Excel لازم **الصف الأول** يكون أسماء الأعمدة
- توليد الصور **بطيء** — كل صورة ممكن تاخد 30-60 ثانية حسب DALL-E API
- البيانات المؤقتة (transients) بتنتهي **بعد ساعة** — لو المستخدم رفع ملف وسابه ساعة بدون استيراد، لازم يرفع تاني
- حجم الـ timeout في PHP لازم يكون كافي — في `php.ini` مضبوط على `max_execution_time = 120`
- تكلفة DALL-E 3: تقريباً $0.04-0.08 لكل صورة — يعني 5 صور لكل منتج = $0.20-0.40 لكل منتج

### لو عايز تعدّل:
- **إضافة أعمدة جديدة:** عدّل `normalize_header()` في `class-excel-reader.php`
- **تغيير أنماط الصور:** عدّل `build_prompts()` في `class-ai-generator.php`
- **تغيير شكل العرض:** عدّل `class-shortcode.php` + `frontend.css`
- **إضافة إعدادات جديدة:** عدّل `ajax_save_settings()` + `render_page()` في `class-admin.php`

### ملفات الرفع:
- الملفات المرفوعة تروح: `/wp-content/uploads/pai-imports/`
- الصور المحمّلة من DALL-E تروح: `/wp-content/uploads/YYYY/MM/` (مسار ووردبريس العادي)

---

## كيف تشغّل المشروع من الصفر

```bash
# 1. تأكد من تثبيت ووردبريس وتشغيله

# 2. روح لمجلد الإضافة
cd wp-content/plugins/products-import-ai

# 3. ثبّت المكتبات
composer install

# 4. فعّل الإضافة من لوحة تحكم ووردبريس
#    أو من سطر أوامر WP-CLI:
wp plugin activate products-import-ai

# 5. روح لصفحة "استيراد المنتجات" في لوحة التحكم

# 6. من تبويب "الإعدادات": حط مفتاح OpenAI API واحفظ

# 7. من تبويب "استيراد": ارفع ملف Excel واستورد المنتجات

# 8. لعرض المنتجات في صفحة: أضف الشورت كود [pai_products]
```

---

## ملخص سريع

| السؤال | الجواب |
|---|---|
| وظيفة الإضافة؟ | رفع Excel → استيراد منتجات → توليد صور AI → عرض في الموقع |
| أين الإعدادات؟ | لوحة التحكم → استيراد المنتجات → تبويب الإعدادات |
| أين تظهر المنتجات؟ | في أي صفحة فيها شورت كود `[pai_products]` |
| ما هو الـ CPT؟ | `ai_product` وله تصنيف `product_cat` |
| كم صورة لكل منتج؟ | 5 (قابل للتعديل من 1 إلى 5) |
| ما الـ API المستخدم؟ | OpenAI DALL-E (الإصدار 2 أو 3) |
| تكلفة كل منتج؟ | ~$0.20-0.40 (DALL-E 3) |
| صيغ الملفات المدعومة؟ | `.xlsx`, `.xls`, `.csv` |
