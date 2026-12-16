# DevStudio API — توثيق الفرونت

العقد الذي يستهلكه تطبيق المدونة. كل المسارات نسبية لعنوان الأساس، والردود JSON.

## العنوان

| البيئة | الأساس |
|---|---|
| محلي | `http://127.0.0.1:8000` |
| المعاينة الحالية | `https://charity-separation-continue-voip.trycloudflare.com` |

عنوان المعاينة مؤقت ويتغيّر عند إعادة تشغيل النفق. في التطبيق اضبطه من متغير بيئة، بدون شرطة مائلة في الآخر:

```text
EXPO_PUBLIC_API_URL=https://charity-separation-continue-voip.trycloudflare.com
```

المسارات كلها تحت `/api`، ما عدا فحص الصحة `GET /`.

`GET /` و`GET /preview` ليسا جزءًا من التطبيق. الأول فحص JSON للخادم، والثاني صفحة اختبار في المتصفح.

## الترويسات

كل طلب JSON:

```http
Accept: application/json
Content-Type: application/json
```

المسارات المحمية:

```http
Authorization: Bearer <token>
```

لا كوكيز ولا CSRF. `Authorization` يُرسل فقط مع مسارات الأدمن.

جسم غير JSON صالح يرجع:

```json
{ "success": false, "message": "Invalid JSON body" }
```

الحالة `400`.

## ما يلتزم به العميل

- معرّف المنشور في الواجهة هو `_id` (نص). الحقل `id` رقم لنفس القيمة، وموجود للتوافق. في روابط الأدمن استخدم `_id`.
- المنشور الواحد يُرجَع ككائن مباشر، وليس داخل `{ "data": ... }`. `{ "data": ... }` للقوائم فقط.
- لا تحسب `publishedAt` على العميل، ولا ترسله في الإنشاء أو التعديل. الخادم يضبطه.
- لا ترتّب قائمة المدونة على العميل. الترتيب جاهز من الخادم.
- `coverImage` في الرد نص دائمًا. الغلاف الفارغ `""` وليس `null`.
- `tags` مصفوفة نصوص دائمًا. قد تكون فارغة.
- `publishedAt` إما نص تاريخ وإما `null`.
- التواريخ UTC بصيغة ISO-8601 مع أجزاء من الثانية، مثل `2026-12-14T13:25:34.000000Z`. اعرضها بتوقيت الجهاز.
- `published` منطقي JSON: `true` أو `false`. النصوص `"true"` والأرقام مرفوضة.
- عند `401` على مسار محمي: امسح التوكن وانقل المستخدم لتسجيل الدخول. لا تعد إرسال نفس التوكن.
- عند `503`: اعرض أن الخدمة غير متاحة.
- عند `409`: الخطأ على حقل الرابط `slug`.

## شكل المنشور

```json
{
  "id": 3,
  "_id": "3",
  "title": "Created first",
  "slug": "created-first",
  "excerpt": "Excerpt",
  "content": "Content",
  "coverImage": "",
  "category": "Notes",
  "author": "DevStudio",
  "tags": [],
  "published": true,
  "publishedAt": "2026-12-14T13:25:34.000000Z",
  "createdAt": "2026-12-14T13:25:20.000000Z",
  "updatedAt": "2026-12-14T13:25:34.000000Z"
}
```

| الحقل | النوع | ملاحظة |
|---|---|---|
| `id` | number | نفس `_id` كرقم |
| `_id` | string | المعرّف الذي يخزّنه التطبيق |
| `title` | string | حتى 255 |
| `slug` | string | فريد، حتى 255، يُخزَّن بحروف صغيرة بعد القص |
| `excerpt` | string | مطلوب |
| `content` | string | مطلوب (نص احتياطي/مستخرج) |
| `contentJson` | object \| null | مستند TipTap JSON للويب (`type: "doc"`). اختياري للتوافق مع الموبايل |
| `coverImage` | string | حتى 2048. فارغ يعني بلا صورة |
| `category` | string | حتى 255 |
| `author` | string | حتى 255 |
| `tags` | string[] | 10 وسوم كحد أقصى، كل وسم حتى 30 حرفًا |
| `published` | boolean | |
| `publishedAt` | string \| null | `null` ما دام المنشور مسودة |
| `createdAt` | string | |
| `updatedAt` | string | |

## القوائم

الرد الموحّد (ويب Next + توافق الموبايل):

```json
{
  "success": true,
  "data": [],
  "pagination": {
    "page": 1,
    "limit": 12,
    "totalItems": 0,
    "totalPages": 0,
    "hasNextPage": false,
    "hasPreviousPage": false
  },
  "total": 0,
  "page": 1,
  "pages": 0
}
```

- الحقول `total` / `page` / `pages` تبقى للتوافق مع عملاء الموبايل القديمة.
- عميل Next.js يعتمد على `pagination.*`.
- قائمة الأدمن `GET /api/posts` تضيف أيضًا: `"counts": { "total", "published", "draft" }`.
- القائمة العامة قد تضيف `"filters": { "search", "category" }` عند استخدام الفلاتر.

| الاستعلام | القاعدة |
|---|---|
| `page` | افتراضي `1`. القيمة غير الصحيحة أو الأقل من 1 ترجع إلى `1` |
| `limit` | افتراضي `12`. القيمة غير الصحيحة أو الأقل من 1 ترجع إلى `12`. الأعلى من 50 يُقص إلى `50` |
| `search` | اختياري على `/api/posts/published` فقط. يطابق العنوان والمقتطف (غير حسّاس لحالة الأحرف) |
| `category` | اختياري على `/api/posts/published` فقط. مطابقة التصنيف (مع مرادفات مثل Flutter → Flutter & Dart) |

`totalPages`/`pages` يساويان `0` عندما لا توجد عناصر. الصفحة تُثبَّت داخل النطاق عند تجاوز آخر صفحة.

فلتر «الكل / منشور / مسودة» في شاشات الموبايل يمكن أن يبقى على العميل؛ بحث وتصنيف المدونة العامة يُفضَّل عبر الاستعلام أعلاه.

## المصادقة

لا يوجد تسجيل حساب من الواجهة، ولا تجديد توكن، ولا مسار خروج.

التوكن JWT صالح **60 دقيقة** من لحظة الإصدار. عند الخروج احذف التوكن من الجهاز فقط؛ الخادم لا يبطله قبل انتهاء المدة.

التوكن يُحفظ في تخزين آمن على الجهاز. في الويب، إن لم يتوفر التخزين الآمن، الذاكرة الموقتة مقبولة لجلسة الاختبار.

### `POST /api/auth/login`

عام. لا ترسل `Authorization`.

```json
{ "email": "admin@example.com", "password": "secret" }
```

الخادم يقص البريد ويحوّله لحروف صغيرة. لا يتحقق من صيغة البريد؛ أي نص غير فارغ مقبول شكلًا.

نجاح `200`:

```json
{
  "success": true,
  "message": "Login successful",
  "token": "<jwt>",
  "admin": { "id": "1", "email": "admin@example.com" }
}
```

`admin.id` نص. ارفض الرد إن لم يكن `success === true` أو كان `token` أو `admin.id` غير نص.

بريد أو كلمة مرور خاطئة، وكلاهما نفس الرد `401`:

```json
{ "success": false, "message": "Invalid email or password" }
```

لا تفرّق في الواجهة بين بريد غير موجود وكلمة مرور خاطئة. النص العربي المناسب: «بيانات الدخول غير صحيحة».

حقل ناقص أو ليس نصًا: `400` ومصفوفة `errors`، بلا `message`.

```json
{
  "success": false,
  "errors": [{ "field": "email", "message": "email is required" }]
}
```

| الحالة | الجسم | الواجهة |
|---|---|---|
| `401` | `Invalid email or password` | بيانات الدخول غير صحيحة |
| `429` | `Too many login attempts. Please try again after 15 minutes` | حاول لاحقًا |
| `503` | `Database unavailable` | الخدمة غير متاحة حاليًا |

حد الدخول **5 طلبات لكل 15 دقيقة لكل عنوان IP**، والطلبات الناجحة تُحتسب. لا تعِد المحاولة آليًا داخل هذه النافذة.

### استخدام التوكن

مسارات الأدمن بلا ترويسة، أو بتوكن تالف، أو بعد حذف الأدمن:

```json
{ "success": false, "message": "Unauthenticated" }
```

توكن منتهٍ:

```json
{ "success": false, "message": "Token has expired" }
```

كلاهما `401`. امسح الجلسة وافتح تسجيل الدخول. طلب الدخول نفسه يستخدم `401` لبيانات خاطئة، فلا تعِد التوجيه إلى الدخول إن كان المستخدم أصلًا على شاشة الدخول.

## المنشورات العامة

بلا توكن.

### `GET /api/posts/published?page=1&limit=10`

المنشورات التي `published === true` فقط، الأحدث حسب `publishedAt` تنازليًا. هذا ليس ترتيب `createdAt`.

الرد شكل القائمة. مسودة لا تظهر هنا حتى لو عُرف رابطها.

### `GET /api/posts/slug/{slug}`

منشور منشور واحد. `slug` كما خُزّن (حروف صغيرة). غيّر ترميز الشرطة المائلة والفراغات في المسار.

نجاح `200`: كائن المنشور مباشرة.

رابط غير موجود، أو موجود لكنه مسودة:

```json
{ "success": false, "message": "Post not found" }
```

الحالة `404`. في الواجهة: «غير موجود». لا تكشف أن المسودة موجودة.

## مسارات الأدمن

كلها تتطلب `Authorization: Bearer <token>`.

### `GET /api/posts?page=1&limit=10`

كل المنشورات، المسودات والمنشورة، الأحدث حسب `createdAt` تنازليًا. شكل القائمة.

### `GET /api/posts/{id}`

`id` هو `_id`: أرقام فقط، بلا أصفار في البداية، وأكبر من صفر. النمط: `^[1-9][0-9]*$`.

نجاح `200`: كائن المنشور، منشورًا كان أو مسودة.

| الحالة | الرسالة |
|---|---|
| `400` | `Invalid post ID` |
| `404` | `Post not found` |

### جسم الكتابة

الإنشاء والتعديل يستخدمان هذه الحقول. لا تضمّن `publishedAt`.

```json
{
  "title": "عنوان",
  "slug": "post-slug",
  "excerpt": "مقتطف",
  "content": "المحتوى",
  "contentJson": { "type": "doc", "content": [{ "type": "paragraph" }] },
  "coverImage": "",
  "category": "Notes",
  "author": "DevStudio",
  "tags": ["laravel"],
  "published": false
}
```

`contentJson` اختياري. إن أُرسل يجب أن يكون كائن TipTap يبدأ بـ `"type": "doc"`.

قبل الإرسال قصّ النصوص. `slug` يُحوَّل أيضًا على الخادم إلى حروف صغيرة، فيمكن إرسال `Post-Slug` ويُخزَّن `post-slug`.

`coverImage` الفارغ: احذفه أو أرسل `""` أو `null`. يُخزَّن `""`. إن أُرسل، يجب أن يكون رابط `http` أو `https`.

`tags` إن حُذف يُخزَّن `[]`.

`published` إن حُذف عند الإنشاء يبقى المنشور مسودة.

### `POST /api/posts`

ينشئ منشورًا. نجاح `201` وكائن المنشور.

الحقول المطلوبة: `title`, `slug`, `excerpt`, `content`, `category`, `author`.

### `PUT /api/posts/{id}`

استبدل `PATCH` لا يُستخدم. نجاح `200` وكائن المنشور بعد الحفظ.

الخادم يقبل تحديثًا جزئيًا: الحقل الغائب لا يتغيّر. نموذج التطبيق يرسل الكائن الكامل أعلاه في كل حفظ، وهذا هو الشكل المعتمد.

معرّف غير صالح `400`، وغير موجود `404`، بنفس رسائل `GET /api/posts/{id}`.

### `DELETE /api/posts/{id}`

نجاح `200` وكائن المنشور المحذوف (ليس جسمًا فارغًا). بعده `GET` لنفس المعرّف أو الرابط يرجع `404`.

أخطاء المعرّف مطابقة لـ `GET /api/posts/{id}`.

## `publishedAt`

الخادم يملك هذا الحقل. العميل يعرضه ولا يكتبه.

| الانتقال | النتيجة |
|---|---|
| مسودة → منشور، بلا `publishedAt` | يُضبط إلى وقت الخادم الآن |
| مسودة → منشور، مع تاريخ صالح | يُقبل هذا التاريخ في هذا الانتقال فقط |
| منشور → منشور | يبقى `publishedAt` الأصلي حتى لو أُرسل تاريخ جديد |
| أي حالة → مسودة | `publishedAt` يصبح `null` حتى لو أُرسل تاريخ |

لذلك نموذج الإنشاء والتعديل لا يرسل `publishedAt`.

## التحقق

فشل التحقق دائمًا `400`:

```json
{
  "success": false,
  "errors": [
    { "field": "title", "message": "title is required" },
    { "field": "tags.0", "message": "each tag must be a string" }
  ]
}
```

لا يوجد حقل `message` عام في هذا الرد. أظهر رسالة كل عنصر بجانب حقله. مفتاح الوسم داخل المصفوفة يكون مثل `tags.0`.

رسائل الإنشاء:

| الحقل | الرسالة |
|---|---|
| ناقص أو فارغ | `title is required` (ونفس الصيغة لـ `slug`, `excerpt`, `content`, `category`, `author`) |
| نوع غير نص | `title is required and must be a string` |
| `published` ليس boolean | `published must be a boolean` |
| `publishedAt` تاريخ غير صالح والمنشور ليس `false` | `publishedAt must be a valid date or null` |
| `coverImage` ليس رابط http/https | `coverImage must be a valid URL` |
| `tags` ليست مصفوفة أو أكثر من 10 | `tags must be an array of at most 10 items` |
| عنصر ليس نصًا | `each tag must be a string` |
| عنصر أطول من 30 | `each tag must be at most 30 characters` |

رسائل التعديل للحقل الفارغ تختلف: `title cannot be empty`. وللنوع الخطأ: `title must be a string`. وسمات `tags` و`published` و`coverImage` نفسها.

قيود الطول 255 و2048 التي لا تظهر في الجدول ترجع رسالة Laravel الإنجليزية داخل `errors[]`، مثل أن الحقل أطول من الحد. الواجهة العربية الحالية تتحقق من المطلوب ومن طول الوسوم قبل الإرسال، وتعرض رسائلها المحلية.

تكرار `slug` ليس خطأ تحقق. هو `409`:

```json
{ "success": false, "message": "A post with this slug already exists" }
```

النص العربي: «هذا الرابط مستخدم مسبقًا»، تحت حقل الرابط. ينطبق على الإنشاء وعلى التعديل إذا أخذ المنشور رابط منشور آخر.

## كتالوج الحالة

| الحالة | أين | الجسم |
|---|---|---|
| `200` | دخول، قراءة، تعديل، حذف | حسب المسار |
| `201` | إنشاء منشور | كائن المنشور |
| `400` | تحقق، JSON تالف، معرّف غير صالح | `errors[]` أو `message` |
| `401` | دخول خاطئ أو توكن مرفوض أو منتهٍ | `message` |
| `404` | مسار غير موجود، أو منشور غير موجود، أو رابط مسودة | `Not found` أو `Post not found` |
| `405` | فعل HTTP غير مسموح | `Method not allowed` |
| `409` | رابط مكرر | `A post with this slug already exists` |
| `429` | دخول أكثر من 5 مرات خلال 15 دقيقة | `Too many login attempts. Please try again after 15 minutes` |
| `500` | خطأ غير متوقع | `Internal server error` |
| `503` | قاعدة البيانات غير متاحة | `Database unavailable` |

شكل خطأ الرسالة:

```json
{ "success": false, "message": "..." }
```

انقطاع الشبكة بلا رد HTTP ليس من هذه الحالات. الواجهة الحالية تعرض: «تعذر الاتصال بالخادم».

`404` لرابط API غير معروف رسالته `Not found`. رسالة `Post not found` خاصة بالمنشور.

## CORS

تطبيق الجوال الأصلي لا يحتاج CORS. متصفح الويب يُقبل فقط إذا كان أصله داخل `ALLOWED_ORIGINS` على الخادم. الطلبات لا تستخدم `credentials`؛ التوكن في الترويسة.

الأصول المحلية المسموحة الآن: `http://localhost:3000` و`http://localhost:5173` و`http://localhost:8081`. أصل جديد يحتاج إضافته على الخادم قبل أن ينجح المتصفح.

## حساب الاختبار

لحساب المعاينة المحلي فقط:

```text
admin@example.com
DevStudio-Admin-1
```

هذا ليس حساب إنتاج، ولا يُنشأ حساب أدمن من التطبيق.

## مكتبة الوسائط (Media) — مطلوبة لويب Next

كلها تتطلب Bearer.

| المسار | الوظيفة |
|---|---|
| `GET /api/media?page&limit&search&format&folder` | قائمة مع ترقيم `{ items, pagination, storageConfigured }` |
| `POST /api/media/upload` | رفع صورة multipart (`file` أو `image`) |
| `GET /api/media/{id}` | تفاصيل عنصر |
| `PATCH\|PUT /api/media/{id}` | تحديث metadata (`displayName`, `altText`, `caption`, `folder`) |
| `DELETE /api/media/{id}` | حذف (يرفض بـ `409` إن كانت الصورة مستخدمة في مقالات) |

يتطلب إعداد:

```text
CLOUDINARY_CLOUD_NAME=
CLOUDINARY_API_KEY=
CLOUDINARY_API_SECRET=
```

بدونها الرفع يرجع `503` مع `missingEnv`.

## خريطة شاشات التطبيق الحالي

| الشاشة | الطلب |
|---|---|
| المدونة (ويب) | `GET /api/posts/published?page&limit&search&category` بلا توكن |
| المدونة (موبايل) | `GET /api/posts/published` بلا توكن، يمكن استخدام `total/pages` |
| تفاصيل المنشور | `GET /api/posts/slug/{slug}` بلا توكن |
| الدخول | `POST /api/auth/login` |
| قائمة الأدمن | `GET /api/posts` مع التوكن (+ `counts`) |
| مكتبة الوسائط | `GET/POST/PATCH/DELETE /api/media...` |
| فتح نموذج التعديل | `GET /api/posts/{id}` |
| حفظ جديد | `POST /api/posts` (مع `contentJson` للويب) |
| حفظ تعديل | `PUT /api/posts/{id}` |
| حذف بعد التأكيد | `DELETE /api/posts/{id}` |
| خروج | حذف التوكن محليًا فقط (ويب: مسح كوكي HttpOnly عبر Next) |
