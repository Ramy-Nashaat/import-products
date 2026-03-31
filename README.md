# Products Import AI

إضافة ووردبريس لاستيراد المنتجات من ملفات Excel وتوليد صور احترافية لكل منتج تلقائياً باستخدام الذكاء الاصطناعي، مع عرض جذاب للمنتجات على الموقع.

![Version](https://img.shields.io/badge/version-1.0.4-blue)
![PHP](https://img.shields.io/badge/PHP-8.0%2B-purple)
![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-blue)

---

## المميزات

- **استيراد من Excel** — رفع ملفات `.xlsx` / `.xls` / `.csv` واستيراد البيانات بضغطة واحدة
- **قراءة أعمدة عربية وإنجليزية** — يتعرف تلقائياً على أسماء الأعمدة بالعربي أو الإنجليزي
- **توليد صور بالذكاء الاصطناعي** — يدعم Hugging Face (مجاني) و OpenAI DALL-E
- **واجهة عرض حديثة** — بحث فوري، فلترة حسب القسم والماركة، lightbox تفاصيل
- **شورت كود مرن** — يُضاف بسهولة في أي صفحة أو مقال

---

## المتطلبات

| المتطلب | الحد الأدنى |
|---|---|
| PHP | 8.0+ |
| WordPress | 6.0+ |
| Composer | مُثبَّت لتحميل المكتبات |

---

## التثبيت

```bash
# 1. انسخ الإضافة في مجلد الإضافات
cd wp-content/plugins/
git clone <repo-url> products-import-ai

# 2. ثبّت مكتبات Composer
cd products-import-ai
composer install

# 3. فعِّل الإضافة من لوحة تحكم ووردبريس
#    الإضافات → Products Import AI → تفعيل
```

---

## الإعداد

### 1. اختيار مزود الذكاء الاصطناعي

اذهب إلى **استيراد المنتجات ← الإعدادات** واختر المزود:

#### Hugging Face (مجاني — موصى به)
1. سجّل على [huggingface.co](https://huggingface.co/join)
2. اذهب إلى [Settings → Access Tokens](https://huggingface.co/settings/tokens)
3. أنشئ توكن جديد بصلاحية **Read**
4. الصق التوكن في حقل **مفتاح Hugging Face API**

#### OpenAI DALL-E (مدفوع)
1. احصل على مفتاح API من [platform.openai.com](https://platform.openai.com/api-keys)
2. الصقه في حقل **مفتاح OpenAI API**
3. اختر الموديل والحجم

---

## الاستخدام

### استيراد المنتجات

1. اذهب إلى **استيراد المنتجات ← استيراد**
2. اسحب ملف العمل أو اضغط لاختياره
3. راجع البيانات المعاينة
4. اضغط **بدء الاستيراد**

**أعمدة Excel المدعومة:**

| الأعمدة العربية المقبولة | الأعمدة الإنجليزية المقبولة | الحقل |
|---|---|---|
| اسم المنتج، المنتج، الاسم | name, product, title | اسم المنتج |
| الوصف، وصف المنتج | description, desc | الوصف |
| السعر، سعر البيع، التكلفة | price, cost | السعر |
| الكود، رقم المنتج، sku | sku, code | الكود |
| القسم، التصنيف | category, cat | التصنيف |
| الماركة، الماركه | brand | الماركة |
| المميزات، المواصفات، التفاصيل | features, details, specs | المميزات |
| ملاحظات | notes | ملاحظات |

### توليد الصور

بعد الاستيراد، اذهب إلى **المنتجات** واضغط **توليد الصور** على أي منتج.

### عرض المنتجات على الموقع

أضف الشورت كود في أي صفحة أو مقال:

```
[pai_products]
[pai_products columns="3" limit="12"]
[pai_products category="electronics" columns="2"]
[pai_products limit="10" orderby="title" order="ASC"]
```

**كل خصائص الشورت كود:**

| الخاصية | الافتراضي | الشرح |
|---|---|---|
| `columns` | `3` | عدد الأعمدة (1–6) |
| `limit` | `12` | أقصى عدد منتجات يُعرض |
| `category` | — | فلترة حسب slug التصنيف |
| `brand` | — | فلترة حسب الماركة |
| `orderby` | `date` | الترتيب: `date` \| `title` \| `rand` \| `price` |
| `order` | `DESC` | `ASC` أو `DESC` |
| `search` | `1` | إظهار شريط البحث |
| `filters` | `1` | إظهار أزرار الفلترة |

---

## هيكل الملفات

```
products-import-ai/
├── products-import-ai.php       ← نقطة الدخول الرئيسية
├── composer.json
├── README.md
│
├── includes/
│   ├── class-product-cpt.php    ← CPT: ai_product + taxonomy: product_cat
│   ├── class-excel-reader.php   ← قراءة Excel/CSV عبر PhpSpreadsheet
│   ├── class-ai-generator.php   ← توليد الصور (HF + DALL-E)
│   ├── class-admin.php          ← صفحة الأدمن + AJAX handlers
│   └── class-shortcode.php      ← شورت كود [pai_products]
│
├── assets/
│   ├── css/
│   │   ├── admin.css
│   │   └── frontend.css
│   └── js/
│       ├── admin.js
│       └── frontend.js
│
└── vendor/                      ← مكتبات Composer (لا تُعدَّل)
```

---

## الـ Post Meta

كل منتج مستورد يُحفظ كـ `ai_product` post مع الحقول التالية:

| المفتاح | الشرح |
|---|---|
| `_pai_price` | السعر |
| `_pai_sku` | الكود / SKU |
| `_pai_features` | المميزات والمواصفات |
| `_pai_brand` | الماركة |
| `_pai_notes` | ملاحظات |
| `_pai_gallery` | مصفوفة IDs صور المعرض |
| `_pai_images_status` | `pending` أو `done` |
| `_pai_raw_data` | JSON للبيانات الأصلية من Excel |

---

## AJAX Endpoints

كلها تتطلب نonce صحيح + صلاحية `manage_options`:

| الإجراء | الوصف |
|---|---|
| `pai_upload_excel` | رفع ملف Excel وإرجاع معاينة |
| `pai_import_products` | استيراد المنتجات من الملف المرفوع |
| `pai_generate_images` | توليد صور لمنتج بـ ID محدد |
| `pai_save_settings` | حفظ إعدادات الإضافة |

---

## المكتبات المستخدمة

| المكتبة | الغرض |
|---|---|
| `phpoffice/phpspreadsheet` | قراءة ملفات Excel و CSV |

---

## إصدارات التغييرات

| الإصدار | التغييرات |
|---|---|
| **1.0.4** | دعم Hugging Face API، تحديث endpoint للـ router الجديد، إصلاح رفع الملفات بالنقر |
| **1.0.3** | إعادة تصميم كاملة للواجهة، بحث فوري، فلترة بالتصنيف والماركة، lightbox |
| **1.0.2** | دعم أعمدة الماركة والملاحظات، تطبيع الألف العربية |
| **1.0.1** | توسعة قبول MIME types لملفات XLSX على Windows |
| **1.0.0** | الإصدار الأول |

---

## الترخيص

GPL v2 or later
