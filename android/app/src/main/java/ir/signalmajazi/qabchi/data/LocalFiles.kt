package ir.signalmajazi.qabchi.data

import android.content.Context
import android.net.Uri
import android.provider.OpenableColumns
import java.io.File
import java.util.UUID

object LocalFiles {
    /** فایل انتخاب‌شده از content:// را در کش اپ کپی می‌کند و فایل امن برمی‌گرداند */
    fun copyToCache(context: Context, uri: Uri, prefix: String = "in"): File? {
        return try {
            val resolver = context.contentResolver
            var name = "file"
            resolver.query(uri, arrayOf(OpenableColumns.DISPLAY_NAME), null, null, null)?.use { c ->
                if (c.moveToFirst()) {
                    val idx = c.getColumnIndex(OpenableColumns.DISPLAY_NAME)
                    if (idx >= 0) name = c.getString(idx) ?: "file"
                }
            }
            val rawExt = name.substringAfterLast('.', "").lowercase()
            val ext = if (rawExt.matches(Regex("[a-z0-9]{2,5}"))) rawExt else "bin"
            val dir = File(context.cacheDir, "picked").apply { mkdirs() }
            val dest = File(dir, "${prefix}_${UUID.randomUUID().toString().take(8)}.$ext")
            resolver.openInputStream(uri)?.use { input ->
                dest.outputStream().use { out -> input.copyTo(out) }
            } ?: return null
            dest
        } catch (e: Exception) {
            null
        }
    }

    /** پوشهٔ خروجی پایدار اپ (بدون نیاز به مجوز) */
    fun exportsDir(context: Context): File {
        val base = context.getExternalFilesDir(null) ?: context.filesDir
        return File(base, "exports").apply { mkdirs() }
    }

    fun safeName(original: String, ext: String): String {
        val base = original.substringBeforeLast('.').ifBlank { "file" }
        val clean = base.replace(Regex("[^A-Za-z0-9._-]"), "_").take(24).ifBlank { "file" }
        return "${clean}_${System.currentTimeMillis().toString().takeLast(6)}.$ext"
    }
}
