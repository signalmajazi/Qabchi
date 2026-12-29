package ir.signalmajazi.qabchi.ui

import android.content.Context
import android.content.Intent
import androidx.core.content.FileProvider
import ir.signalmajazi.qabchi.data.guessMime
import java.io.File

/** اشتراک‌گذاری فایل خروجی یا ورودی با اپ‌های دیگر روی گوشی */
fun shareFile(context: Context, file: File) {
    if (!file.exists()) return
    val uri = FileProvider.getUriForFile(context, "${context.packageName}.files", file)
    val mime = guessMime(file.name).let { if (it == "application/octet-stream") "*/*" else it }
    val intent = Intent(Intent.ACTION_SEND).apply {
        type = mime
        putExtra(Intent.EXTRA_STREAM, uri)
        addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
    }
    context.startActivity(Intent.createChooser(intent, "اشتراک‌گذاری فایل"))
}
