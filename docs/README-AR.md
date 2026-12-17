# Club Iraqi — دليل التشغيل والنشر

## محتويات المستودع

| المجلد | المحتوى |
|---|---|
| `web/` | الموقع + لوحة التحكم + الـ API + صفحة التثبيت (PHP 8.1+ و MySQL، بدون Composer) |
| `app/` | تطبيق iOS و Android (Flutter) |
| `.github/workflows/build.yml` | بناء تلقائي: ملف zip للموقع، APK للأندرويد، IPA غير موقّع للآيفون |

## 1. تثبيت الموقع على الاستضافة

1. أنشئ قاعدة بيانات MySQL فارغة ومستخدماً لها من لوحة الاستضافة.
2. ارفع محتوى ملف `clubiraqi-web.zip` (أو محتوى مجلد `web/`) إلى `public_html` أو أي مجلد فرعي.
3. افتح `https://نطاقك/install` وأدخل بيانات قاعدة البيانات وحساب المدير ثم اضغط «تثبيت».
4. احذف مجلد `install` بعد التثبيت.
5. فعّل شهادة SSL (HTTPS) — ضرورية للتطبيق.

**الفيديوهات الكبيرة:** الملف `web/.user.ini` يرفع حد الرفع إلى 512MB على الاستضافات التي تدعمه. إن لم يعمل، غيّر `upload_max_filesize` و `post_max_size` من إعدادات PHP في لوحة الاستضافة.

**Nginx:** وجّه كل الطلبات غير الموجودة إلى `index.php` وامنع الوصول إلى `app/ config/ storage/`:

```nginx
location ~ ^/(app|config|storage)/ { deny all; }
location /uploads/ { location ~ \.php$ { deny all; } }
location / { try_files $uri $uri/ /index.php?$query_string; }
```

## 2. لوحة التحكم

`https://نطاقك/admin` — الأدوار: مدير (كل شيء)، محرر (المحتوى)، مشرف (التعليقات والبلاغات والمستخدمون).

- **الفيديوهات:** ارفع MP4 (H.264/AAC). المدة وصورة مصغّرة تُستخرج تلقائياً في المتصفح. أو ضع رابطاً مباشراً.
- **البرامج:** أنشئ البرنامج ثم أضف الفيديوهات كحلقات له.
- **المقالات:** تنسيق بسيط: `## عنوان`، `**عريض**`، `- قائمة`، `[نص](رابط)`.
- **البلاغات:** يجب معالجتها خلال 24 ساعة (شرط Apple). الصفحة تنبّه عند اقتراب المهلة.

## 3. ربط التطبيق بالخادم

أضف متغيراً في GitHub: **Settings → Secrets and variables → Actions → Variables → New variable**
الاسم `API_URL` والقيمة `https://نطاقك/api` ثم أعد تشغيل البناء.

## 4. متطلبات القبول في App Store و Google Play (مطبّقة في المشروع)

| المتطلب | أين |
|---|---|
| تطبيق أصلي وليس موقعاً داخل غلاف (4.2) | Flutter بواجهات أصلية |
| فلترة المحتوى المسيء قبل نشره (1.2) | الكلمات المحظورة + تطبيع النص العربي |
| الإبلاغ عن تعليق أو مستخدم أو محتوى (1.2) | زر إبلاغ في كل مكان + طابور البلاغات |
| حظر المستخدمين (1.2) | من قائمة التعليق، وإدارة المحظورين من الحساب |
| الرد على البلاغات خلال 24 ساعة | طابور البلاغات + إخفاء تلقائي بعد 3 بلاغات |
| الموافقة على الشروط (EULA) عند التسجيل | مربع موافقة إلزامي مع روابط الشروط والإرشادات |
| معلومات تواصل داخل التطبيق | حسابي ← الدعم والتواصل |
| حذف الحساب من داخل التطبيق (5.1.1(v)) | حسابي ← حذف الحساب |
| التصفح بدون تسجيل دخول | كل المحتوى متاح للزوار |
| سياسة خصوصية برابط عام | `https://نطاقك/page/privacy` |
| Target API 36 لأندرويد | يُضبط تلقائياً في `tool/patch_platforms.py` |
| البناء بـ Xcode 26 / iOS 26 SDK | GitHub Actions (macos-latest) |

### قبل التقديم
- **App Store Connect:** رابط الخصوصية `/page/privacy`، رابط الدعم `/page/support`، وحساب المراجعة (يُنشأ عند التثبيت) في *App Review Information*.
- **App Privacy:** البيانات المجمّعة: الاسم، البريد، المحتوى الذي ينشئه المستخدم (التعليقات)، الصورة (اختيارية). مرتبطة بالهوية، غير مستخدمة للتتبع.
- **Google Play – Data safety:** نفس البيانات أعلاه، مع رابط حذف الحساب `/account?tab=delete`.
- **التصنيف العمري:** يحتوي محتوى ينشئه المستخدمون (تعليقات) مع إشراف.
- **الاسم:** «Club Iraqi» قريب من علامة «Clubhouse» التجارية؛ راجعه قبل التقديم.

## 5. ملف IPA
الملف الناتج من البناء التلقائي **غير موقّع**. للتثبيت على جهاز: وقّعه بحساب Apple عبر Sideloadly أو AltStore، أو افتح المشروع في Xcode واختر فريقك (Signing & Capabilities) ثم *Product → Archive* للرفع إلى App Store.

## 6. الإشعارات (Firebase Cloud Messaging)

1. أنشئ مشروعاً في [Firebase Console](https://console.firebase.google.com) وأضف تطبيقين:
   - iOS بالمعرّف `iq.clubiraqi.app`
   - Android بالمعرّف `iq.clubiraqi.app`
2. **مفتاح APNs:** من [developer.apple.com](https://developer.apple.com/account/resources/authkeys/list) ← Keys ← أنشئ مفتاحاً مع *Apple Push Notifications service*، نزّل ملف `.p8`، وارفعه في Firebase ← Project settings ← Cloud Messaging ← Apple app configuration (مع Key ID و Team ID).
3. **إعدادات التطبيق** (ليست سرّية): من Project settings ← General انسخ القيم وأضفها في GitHub ← Settings ← Secrets and variables ← Actions ← **Variables**:
   `FIREBASE_API_KEY`، `FIREBASE_PROJECT_ID`، `FIREBASE_SENDER_ID` (Project number)، `FIREBASE_IOS_APP_ID`، `FIREBASE_ANDROID_APP_ID`
4. **مفتاح الخادم** (سرّي): Project settings ← Service accounts ← *Generate new private key*، والصق محتوى JSON في لوحة التحكم ← الإعدادات ← الإشعارات. لا ترسله في أي محادثة.
5. أرسل من لوحة التحكم ← الإشعارات، أو فعّل «إرسال إشعار عند النشر» داخل نموذج الفيديو أو المقال.

التطبيق يشرح الإشعارات للمستخدم أولاً، ولا يطلب إذن النظام إلا إذا وافق، ويمكن إيقافها من «حسابي» (متوافق مع إرشادات Apple 4.5.4).

## 7. الرفع التلقائي إلى App Store Connect

1. سجّل المعرّف `iq.clubiraqi.app` في developer.apple.com ← Identifiers مع تفعيل **Push Notifications**.
2. أنشئ التطبيق في [App Store Connect](https://appstoreconnect.apple.com) ← My Apps ← + New App واختر المعرّف نفسه.
3. أنشئ مفتاح API: App Store Connect ← Users and Access ← Integrations ← App Store Connect API ← (+) بدور **Admin**، ونزّل ملف `.p8`.
4. أضف في GitHub ← Settings ← Secrets and variables ← Actions:
   - **Secrets:** `ASC_KEY_ID`، `ASC_ISSUER_ID`، `ASC_KEY_P8` (محتوى ملف p8 كاملاً)، `APPLE_TEAM_ID`
   - **Variable:** `APPSTORE_UPLOAD` = `true`
5. شغّل البناء (Actions ← Build Club Iraqi ← Run workflow). النسخة تظهر في TestFlight بعد المعالجة (10–30 دقيقة)، ثم اخترها في صفحة الإصدار وأرسلها للمراجعة.

ملاحظة: التوقيع التلقائي يحتاج جهاز iPhone واحداً على الأقل مسجّلاً في حسابك على developer.apple.com ← Devices.
