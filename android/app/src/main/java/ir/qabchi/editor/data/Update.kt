package ir.qabchi.editor.data

import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.provider.Settings
import androidx.core.content.FileProvider
import ir.qabchi.editor.BuildConfig
import okhttp3.OkHttpClient
import okhttp3.Request
import java.io.File
import java.util.concurrent.TimeUnit

/**
 * بروزرسانی درون‌برنامه‌ای: فایل APK نسخهٔ جدید را دانلود می‌کند و نصب‌کنندهٔ اندروید را باز می‌کند.
 * چون همهٔ بیلدها با یک پکیج (ir.qabchi.editor) و یک کلید امضای ثابت ساخته می‌شوند، نسخهٔ جدید
 * روی نسخهٔ قبلی نصب می‌شود و اطلاعات کاربر حفظ می‌شود.
 */
object UpdateManager {
    private val client = OkHttpClient.Builder()
        .connectTimeout(20, TimeUnit.SECONDS)
        .readTimeout(180, TimeUnit.SECONDS)
        .build()

    fun updateFile(context: Context, versionCode: Int): File {
        val dir = File(context.getExternalFilesDir(null) ?: context.filesDir, "updates")
        if (!dir.exists()) dir.mkdirs()
        return File(dir, "qabchi-$versionCode.apk")
    }

    /** دانلود APK با نمایش پیشرفت (0..100) */
    fun download(context: Context, url: String, versionCode: Int, onProgress: (Int) -> Unit): File {
        val target = updateFile(context, versionCode)
        val tmp = File(target.parentFile, target.name + ".part")
        val request = Request.Builder().url(url).header("Accept", "application/vnd.android.package-archive,*/*").get().build()
        client.newCall(request).execute().use { resp ->
            if (!resp.isSuccessful) throw IllegalStateException("دانلود ناموفق بود (کد ${resp.code})")
            val body = resp.body ?: throw IllegalStateException("پاسخ خالی بود")
            val total = body.contentLength()
            var done = 0L
            tmp.outputStream().use { out ->
                body.byteStream().use { input ->
                    val buf = ByteArray(64 * 1024)
                    var lastPct = -1
                    while (true) {
                        val n = input.read(buf)
                        if (n < 0) break
                        out.write(buf, 0, n)
                        done += n
                        if (total > 0) {
                            val pct = ((done * 100) / total).toInt().coerceIn(0, 100)
                            if (pct != lastPct) {
                                lastPct = pct
                                onProgress(pct)
                            }
                        }
                    }
                }
            }
        }
        if (target.exists()) target.delete()
        if (!tmp.renameTo(target)) {
            tmp.copyTo(target, overwrite = true)
            tmp.delete()
        }
        onProgress(100)
        return target
    }

    fun canInstall(context: Context): Boolean =
        Build.VERSION.SDK_INT < Build.VERSION_CODES.O || context.packageManager.canRequestPackageInstalls()

    /** باز کردن صفحهٔ «نصب از منابع ناشناس» برای این اپ */
    fun openInstallPermission(context: Context) {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val i = Intent(Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES, Uri.parse("package:${context.packageName}"))
            i.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            context.startActivity(i)
        }
    }

    /** باز کردن نصب‌کنندهٔ اندروید روی فایل دانلودشده */
    fun install(context: Context, file: File) {
        val uri = FileProvider.getUriForFile(context, "${BuildConfig.APPLICATION_ID}.files", file)
        val i = Intent(Intent.ACTION_VIEW).apply {
            setDataAndType(uri, "application/vnd.android.package-archive")
            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION or Intent.FLAG_ACTIVITY_NEW_TASK)
        }
        context.startActivity(i)
    }

    /** باز کردن لینک دانلود در مرورگر (اگر دانلود مستقیم ممکن نبود) */
    fun openInBrowser(context: Context, url: String) {
        val i = Intent(Intent.ACTION_VIEW, Uri.parse(url)).apply { addFlags(Intent.FLAG_ACTIVITY_NEW_TASK) }
        context.startActivity(i)
    }
}
