# نقشهٔ کامل پروژهٔ قابچی (Qabchi)

> این فایل «نقشهٔ اصلی پروژه» است. برای پیدا کردن هر چیزی اول همین‌جا را ببین؛ لازم نیست کل کد را بگردی.
> **قانون:** بعد از هر بیلد/تغییر بزرگ، بخش مربوطه در همین فایل به‌روز شود (چک‌لیست انتهای فایل).

آخرین به‌روزرسانی نقشه: ۱۴۰۵/۱۰/۰۸ (۲۰۲۶-۱۲-۲۹) — بیلد ریلیز امضاشده با پکیج `ir.qabchi.editor` + بروزرسانی درون‌برنامه‌ای

---

## ۱) نگاه یک‌خطی

| بخش | محل | زبان | وضعیت |
|---|---|---|---|
| اپ اندروید (Kotlin + Jetpack Compose) | `android/` | Kotlin | اسکلت کامل ۲۸ فایل، آمادهٔ بیلد در GitHub Actions |
| سرور / API موبایل / پنل مدیریت | `server/` | PHP 8 (بدون فریم‌ورک، PDO/SQLite-یا-MySQL) | نوشته و روی سرور دیپلوی شده |
| بیلد خودکار APK | `.github/workflows/android.yml` | YAML | اضافه شد |
| مستندات اولیه | `README.md` | Markdown | نام، قیمت‌گذاری، اصول کم‌کش |

- نام اپ: **قابچی** / Qabchi — پکیج: `ir.qabchi.editor`
- امضا: کلید ثابت ریلیز `android/keystore/qabchi-release.p12` (alias `qabchi`، PKCS12) — همهٔ بیلدها با همین کلید امضا می‌شوند تا روی نسخهٔ قبلی نصب شوند
- لینک دانلود همیشگی (آخرین بیلد): `https://github.com/signalmajazi/Qabchi/releases/latest/download/qabchi-release.apk`
- دامنهٔ سرور: **qabchi.signalmajazi.ir** → IP `87.248.156.41`
- مخزن گیت‌هاب: `signalmajazi/Qabchi` (ریموت `github`، برنچ `main`)
- آدرس پایهٔ API در اپ: `https://qabchi.signalmajazi.ir/api/v1` (در `android/.../data/Api.kt` خط ۳۴)

---

## ۲) اپ اندروید — `android/`

### ۲-۱. فایل‌های ریشه
| فایل | کار |
|---|---|
| `android/settings.gradle.kts` | نام پروژه `Qabchi`، ماژول `:app`، مخازن google/mavenCentral |
| `android/build.gradle.kts` | پلاگین‌ها: AGP 8.7.3، Kotlin 2.0.21، Compose plugin 2.0.21 |
| `android/gradle.properties` | `-Xmx2048m`، UTF-8 |
| `android/app/build.gradle.kts` | `applicationId ir.qabchi.editor`، `versionCode = GITHUB_RUN_NUMBER` و `versionName = 1.0.<run>`، امضای release با `keystore/qabchi-release.p12` (`isDebuggable=false`)، compileSdk/targetSdk 35، minSdk 24، JVM 17، Compose BOM 2024.10.01، material-icons-extended، navigation-compose 2.8.3، OkHttp 4.12.0، Coil 2.7.0، media3 1.4.1 |
| `android/keystore/qabchi-release.p12` | کلید ثابت امضای ریلیز (PKCS12، RSA 2048، اعتبار ۳۰ سال) |
| `android/app/src/main/AndroidManifest.xml` | مجوزها: INTERNET، REQUEST_INSTALL_PACKAGES (نصب بروزرسانی)، ACCESS_NETWORK_STATE، WRITE_EXTERNAL_STORAGE (تا SDK 28)؛ FileProvider (`${applicationId}.files`) |

### ۲-۲. منابع (`app/src/main/res/`)
`values/{colors,strings,themes}.xml`، `xml/file_paths.xml` (مسیرهای اشتراک‌گذاری فایل)، آیکون لانچر در `mipmap/ic_launcher.xml`، `mipmap-anydpi-v26/ic_launcher.xml` و `drawable/ic_launcher_foreground.xml`.

### ۲-۳. کد Kotlin — بستهٔ `ir.qabchi.editor`

**ریشه**
| فایل | نقش |
|---|---|
| `MainActivity.kt` | Activity اصلی، `setContent { QabchiTheme { AppRoot() } }` |
| `QabchiApp.kt` | Application؛ مقداردهی اولیهٔ Session/FileProvider |
| `data/Api.kt` | کلاینت HTTP (OkHttp) + `object Api` با همهٔ فراخوانی‌های سرور، `BASE_URL`، `ApiException`، `faMessage()` (خطاهای انگلیسی سرور → پیام فارسی) |
| `data/Models.kt` | مدل‌های داده: `AppConfig`, `User`, `Plan`, `ToolInfo` (ابزارها), `Job`, `Announcement`, … |
| `data/Session.kt` | نگه‌داری توکن/کاربر/کانفیگ در SharedPreferences، `loggedIn`، `saveConfig/saveUser/clear` |
| `data/LocalFiles.kt` | `object LocalFiles`: کپی امن `content://` به کش، پوشهٔ خروجی `exportsDir`، `safeName` |
| `data/Json.kt` | کمکی‌های `org.json`: `JSONObject.objOrNull/arrOrNull/strOrNull`، `JSONArray.objects/strings/ints` |

**لایهٔ UI (`ui/`)**
| فایل | نقش |
|---|---|
| `ui/Theme.kt` | رنگ‌های برند (`QViolet`, `QCyan`, `QCard`, `QGrad`, …) و `QabchiTheme` (دارک) |
| `ui/Components.kt` | دکمه/کارت/فیلد/دیالوگ مشترک: `GlassCard`, `QTopBar`, `QField`, `QBadgeIcon`, `LoadingBlock`, `QBgBox`, `QLogo` … |
| `ui/AppRoot.kt` | مسیریابی پشته‌ای با `sealed interface Sc`: `Main`, `ImageEditor`, `VideoPlayer`, `AudioPlayer`, `Plans`, `Tool(slug)`, `JobDetail(id)`؛ بوت (گرفتن config)، صفحهٔ تعمیرات، صفحهٔ لاگین |
| `ui/MainScreen.kt` | اسکرین اصلی با تب‌های پایین: خانه، ابزارها، حساب |
| `ui/Fa.kt` | `faDigits()` (ارقام فارسی)، کمک‌های متنی فارسی |
| `ui/ToolMeta.kt` | `toolKindIcon/toolKindTint/toolKindLabel/toolIcon/toolTint(slug,kind)` — نگاشت نوع ابزار به آیکون/رنگ |
| `ui/LocalMedia.kt` | `LocalMedia.image / lastEditedImage` — آخرین فایل انتخاب/ویرایش‌شده در حافظه |
| `ui/FileImage.kt` | نمایش تصویر از فایل با Coil/bitmap |
| `ui/Player.kt` | `QPlayer(file, isVideo, modifier)` — پخش‌کنندهٔ ExoPlayer |
| `ui/Share.kt` | `shareFile()` — اشتراک‌گذاری خروجی |

**صفحه‌ها (`ui/screens/`)**
| فایل | نقش |
|---|---|
| `Common.kt` | `rememberFilePicker(prefix, onPicked)` (انتخاب فایل از گالری/فایل‌منیجر و کپی به کش)، `toolTitleOf`, `toolKindOf` |
| `LoginScreen.kt` | ورود با شماره موبایل + کد یک‌بارمصرف (OTP) |
| `HomeScreen.kt` | خانه: میان‌برها، آخرین ابزارها، اعلان‌ها |
| `ToolsScreen.kt` | فهرست همهٔ ابزارهای سرور (از `/tools`) با جست‌وجو/دسته‌بندی |
| `ToolScreen.kt` | صفحهٔ اجرای یک ابزار AI/غیر AI بر اساس `slug` و `kind`: انتخاب فایل، پر کردن ورودی‌ها، ارسال به `/ai/jobs`، نمایش سهمیه؛ `SectionLabel(text)` |
| `JobScreen.kt` | جزئیات یک جاب: وضعیت (در صف/در حال پردازش/انجام‌شده/خطا)، نتیجه/فایل، کپی متن (مثلاً زیرنویس)، اشتراک، تلاش دوباره |
| `JobsScreen.kt` | تاریخچهٔ جاب‌های کاربر |
| `ImageEditorScreen.kt` | ویرایشگر عکس (محلی و رایگان): فیلتر/اشباع/روشنایی/کنتراست، چرخش/برش، متن، Undo/Redo، ذخیره و اشتراک |
| `MediaScreen.kt` | پخش/ویرایش ویدیو و صدا (kind=`video` یا `audio`) با `QPlayer`، برش ساده و صداگذاری محلی |
| `PlansScreen.kt` | مقایسهٔ پلن رایگان و پرو، نمایش سهمیه/کردیت |
| `ProfileScreen.kt` | حساب کاربری: نام، پلن، سهمیه، خروج، اطلاعات نسخه |

### ۲-۴. جریان کار در اپ
1. باز شدن → `Api.getConfig()` → `Session.saveConfig` → اگر توکن هست `Api.me()` → `MainScreen`.
2. ابزار AI: `ToolScreen` فایل را به سرور آپلود/ارجاع می‌دهد، `POST /ai/jobs` می‌زند، `JobScreen` تا پایان poll می‌کند و خروجی را می‌گیرد.
3. ابزار محلی (فیلتر، برش، صداگذاری ساده، پخش): کاملاً روی گوشی، بدون سرور و رایگان.
4. ترجمهٔ گفتار (STT): از سمت سرور انجام می‌شود (ابزار `subtitle`، نوع `stt`، پارامتر `translate_to` = `fa` یا `en`، مدل از تنظیم `ai_stt_model`). چیزی در اپ تزریق نشده و نباید بشود (کلید API فقط سرور).

---

## ۳) سرور — `server/` (روی `87.248.156.41` در `/var/www/qabchi`)

### ۳-۱. فایل‌ها
| فایل | نقش |
|---|---|
| `server/public/index.php` | تنها entry وب: `/api/v1/*` → API موبایل، `/admin/*` → پنل مدیریت، `/` → صفحهٔ سلامت |
| `server/app/bootstrap.php` | بارگذاری config، اتصال DB (PDO)، `q_setting()`, `q_flag()`, لاگ، CSRF، ابزارهای کمکی |
| `server/app/api.php` | `q_api_dispatch()` — همهٔ مسیرهای API موبایل + صف AI + آپلود/دانلود فایل جاب |
| `server/app/admin.php` | `q_admin_dispatch()` — پنل مدیریت (setup، لاگین، داشبورد، کاربران، پلن‌ها، ابزارها، فلگ‌ها، تنظیمات، پیامک، جاب‌ها، اعلان‌ها، حساب) |
| `server/app/ai.php` | ارسال درخواست به ارائه‌دهندهٔ AI (پروکسی سرور؛ کلید فقط از تنظیمات)، پردازش جاب‌ها، بازگشت کردیت در خطا |
| `server/app/sms.php` | آداپتر آی‌پی‌پنل (`ippanel.com`) برای ارسال OTP و پیامک؛ حالت تست/واقعی |
| `server/bin/worker.php` | پردازش صف جاب‌های AI (برای cron؛ یا از دکمهٔ «پردازش صف» در پنل) |
| `server/config.example.php` | نمونهٔ `config.php` (اطلاعات DB، کلیدها از پنل) |
| `server/schema.sql` | ساخت جداول + دادهٔ اولیه (پلن‌ها، فلگ‌ها، ابزارها، تنظیمات) |

### ۳-۲. مسیرهای API موبایل (`/api/v1`)
**عمومی:** `GET /health`، `GET /config` (کانفیگ اپ: نام، تعمیرات، حداقل نسخه، اعلان‌ها، پلن‌ها)، `GET /plans`، `POST /auth/request` (ارسال OTP)، `POST /auth/verify` (بررسی کد و ساخت توکن)، `POST /events` (ثبت رویداد).
**با توکن:** `POST /auth/logout`، `GET /me`، `POST /me/profile`، `GET /tools`، `GET /ai/jobs` (لیست جاب‌ها)، `POST /ai/jobs` (ساخت جاب + کسر کردیت/سهمیه)، `POST /ai/jobs/retry`، `GET /ai/jobs/{id}` و `GET /ai/jobs/{id}/file` (خروجی).

### ۳-۳. پنل مدیریت (`/admin/`)
ورود: `?r=setup` (ساخت اولین ادمین) و `?r=login`. بخش‌ها (کوئری `?r=`): `dashboard`، `users`، `user`، `plans`، `tools`، `tool` (ویرایش پرامپت/کردیت/فعال‌بودن هر ابزار)، `flags`، `settings`، `sms` (تنظیمات آی‌پی‌پنل + ارسال آزمایشی)، `jobs` (لیست/ری‌تری/پردازش صف)، `announcements`، `account` (تغییر رمز).

### ۳-۴. جداول دیتابیس (`schema.sql`) — دیتابیس `qabchi`
`admins`, `users`, `otp_codes`, `sessions`, `plans`, `credit_ledger`, `ai_tools`, `ai_jobs`, `rate_limits`, `usage_log`, `sms_log`, `announcements`, `feature_flags`, `settings`, `app_events`.

### ۳-۵. تنظیمات مهم (جدول `settings`، از پنل → تنظیمات)
| کلید | معنی |
|---|---|
| `app_name`, `app_min_version`, `maintenance`, `signup_enabled` | کانفیگ کلی اپ |
| `ai_enabled` | کلید اصلی همهٔ قابلیت‌های AI (پیش‌فرض ۰ تا زمان راه‌اندازی) |
| `ai_base_url` | آدرس سرویس AI (`https://api.aban.ai/v1`) |
| `ai_api_key` | کلید API — فقط سرور، وارد اپ نمی‌شود |
| `ai_chat_model`, `ai_stt_model`, `ai_image_model`, `ai_tts_model`, `ai_video_model`, `ai_translate_model` | انتخاب مدل برای هر نوع ابزار (از پنل) |
| `ai_timeout` | مهلت درخواست AI (ثانیه) |
| `credits_enabled` | فعال‌کردن کردیت (پیش‌فرض ۰) |
| `free_daily_ai_limit`, `pro_daily_ai_limit` | سهمیهٔ روزانهٔ AI رایگان/پرو (۵ و ۵۰) |
| `sms_mode` (`test`/واقعی), `sms_base_url` (`https://edge.ippanel.com/v1`), `sms_api_key`, `sms_sender`, `sms_auth_scheme`, `sms_pattern_code`, `sms_pattern_param`, `sms_otp_text`, `sms_pattern_enabled`, `sms_webservice_from` | آی‌پی‌پنل |
| `otp_ttl_seconds`, `otp_length`, `otp_test_code_visible` | تنظیمات کد ورود |
| `stt_local_binary`, `stt_local_model` | STT محلی روی سرور (اختیاری) |
| `app_download_url`, `support_phone`, `announcement_poll` | اطلاعات اپ |

### ۳-۶. فلگ‌ها (`feature_flags`) — پیش‌فرض همه ۰
`ai`، `subtitle`، `translate`، `background_remove`، `image_edit`، `upscale`، `audio_ai`، `tts`، `image_gen`، `video_gen`، `templates`، `cloud_sync`.

### ۳-۷. ابزارها (`ai_tools`) — ۱۱ ابزار seed‌شده
| slug | عنوان | kind | کردیت |
|---|---|---|---|
| `subtitle` | زیرنویس خودکار + ترجمهٔ گفتار (fa/en، پارامتر `translate_to`) | `stt` | ۲ |
| `translate` | ترجمهٔ متن | `text` | ۲۰ |
| `chat` | دستیار هوشمند | `text` | ۲۰ |
| `background_remove` | حذف پس‌زمینه | `image_edit` | ۵ |
| `image_edit` | پاک‌کن جادویی / ویرایش عکس | `image_edit` | ۵ |
| `upscale` | بزرگ‌نمایی و بهبود | `image_edit` | ۳ |
| `noise_remove` | حذف نویز صدا | `audio_edit` | ۳ |
| `vocal_split` | جداسازی آواز | `audio_edit` | ۳ |
| `tts` | تبدیل متن به گفتار | `tts` | ۵ |
| `image_gen` | تولید عکس | `image_gen` | ۳ |
| `video_gen` | تولید ویدیو | `video_gen` | ۱ |
> ابزارهای `text` (translate/chat) در اپ به‌صورت صفحهٔ متنی هستند؛ بقیه `ToolScreen`. `stt` همان صفحهٔ زیرنویس/ترجمهٔ گفتار را می‌دهد.

### ۳-۸. پلن‌ها
- **رایگان (free):** سهمیهٔ روزانه ۵، همهٔ ابزارهای محلی رایگان.
- **پرو (pro):** ۳۰ (قیمت فعلاً ۰ — تا زمان راه‌اندازی رایگان)، سهمیهٔ روزانه ۵۰، بدون واترمارک، دسترسی زودهنگام.

### ۳-۹. استقرار سرور (خلاصه)
- مسیر سایت: `/var/www/qabchi`؛ `public/` روت nginx است.
- vhost nginx برای `qabchi.signalmajazi.ir`؛ سایت‌های `ava.`، `panelava.`، `signalmajazi.ir` دست‌نخورده.
- TLS فعلاً self-signed؛ گواهی واقعی از ArvanCloud (`*.signalmajazi.ir`) پس از ثبت رکورد DNS توسط کاربر → سپس certbot.
- cron پیشنهادی برای صف: `* * * * * php /var/www/qabchi/bin/worker.php`.
- جزئیات SSH در `.noqte/context/ssh.md`.

---

## ۴) بیلد و یکپارچه‌سازی
- **محدودیت محیط:** بیلد Gradle سنگین داخل کانتینر ممنوع؛ بیلد فقط در GitHub Actions یا روی سرور SSH.
- **ورک‌فلو:** `.github/workflows/android.yml` — روی push به `main` (وقتی `android/**` عوض شود) یا دستی: JDK 17، Gradle 8.9 با `gradle/actions/setup-gradle@v4`، `gradle assembleRelease` (امضاشده با کلید ثابت، غیر دیباگ)، بررسی امضا با `apksigner verify --print-certs`، آپلود آرتیفکت `Qabchi-release-apk` و انتشار GitHub Release با تگ `build-<run>` و فایل `qabchi-release.apk` (لینک در Step Summary).
- **گرفتن APK:** لینک مستقیم همیشگی: `https://github.com/signalmajazi/Qabchi/releases/latest/download/qabchi-release.apk` (یا صفحهٔ Releases ریپو / آرتیفکت `Qabchi-release-apk`).
- **آخرین وضعیت بیلد:** ✅ اجرای شمارهٔ ۷ روی کامیت `42e3210` — بیلد ریلیز امضاشده با پکیج `ir.qabchi.editor` (غیر دیباگ، versionCode 7)، Release با تگ `build-7` و فایل `qabchi-release.apk` (~۱۴٫۴ مگابایت). لینک دانلود همیشگی: `https://github.com/signalmajazi/Qabchi/releases/latest/download/qabchi-release.apk`.
- **بروزرسانی درون‌برنامه‌ای:** `data/Update.kt` (دانلود APK و نصب با FileProvider) + `ui/UpdateUi.kt` (`UpdateDialog` در `AppRoot`)؛ وقتی `latest_version` سرور (تنظیم `app_latest_version` در پنل) از `versionCode` نصب‌شده بیشتر باشد و `app_download_url` پر باشد، دیالوگ بروزرسانی نشان داده می‌شود. چون پکیج و کلید امضا ثابت است، نسخهٔ جدید روی نسخهٔ قبلی نصب می‌شود.
- **پوش به گیت‌هاب:** `git push github HEAD:main` (تغییرات فقط `android/**` یا ورک‌فلو بیلد را خودکار راه می‌اندازد؛ تغییر MAP.md بیلدی راه نمی‌اندازد).

---

## ۵) وضعیت فعلی و کارهای باقی‌مانده (کاربر)
| مورد | مسئول | وضعیت |
|---|---|---|
| ثبت رکورد DNS `qabchi.signalmajazi.ir` A → `87.248.156.41` | کاربر (پنل DNS/آروان) | ⏳ |
| گواهی TLS واقعی (ArvanCloud/certbot) | کاربر/سرور | ⏳ بعد از DNS |
| ورود کلید AI و مدل‌ها در `/admin/?r=settings` | کاربر | ⏳ |
| ورود اطلاعات آی‌پی‌پنل (`sms_api_key`, `sms_sender`, `sms_pattern_code`) | کاربر | ⏳ |
| ساخت ادمین اول در `/admin/?r=setup` | کاربر | ⏳ |
| اجرای Actions و بررسی بیلد ریلیز | خودکار | ✅ اجرای ۷ موفق — Release `build-7` |
| دریافت لینک دانلود نسخهٔ ریلیز | کاربر | ✅ لینک همیشگی Releases/latest |
| فعال‌کردن فلگ‌ها/`ai_enabled` هنگام انتشار | کاربر | ⏳ |

---

## ۶) چک‌لیست به‌روزرسانی نقشه بعد از هر بیلد
1. جابه‌جایی/افزودن فایل Kotlin → جدول‌های بخش ۲-۳ را به‌روز کن.
2. تغییر مسیر یا پارامتر API → بخش ۳-۲.
3. افزودن جدول/تنظیم/فلگ/ابزار → بخش‌های ۳-۴ تا ۳-۷.
4. تغییر ورک‌فلو یا نسخه/بامپ → بخش ۴ و تاریخ بالای فایل.
5. تغییر وضعیت کارهای بخش ۵ را علامت بزن (⏳ / ✅).
