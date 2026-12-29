package ir.signalmajazi.qabchi.ui

import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import java.io.File

/**
 * نگهدارندهٔ فایل‌های انتخاب‌شدهٔ کاربر بین صفحه‌ها (عکس، ویدیو، صدا).
 * فایل‌ها در کش یا پوشهٔ خروجی خود اپ هستند و فقط تا بسته‌شدن اپ نگه داشته می‌شوند.
 */
object LocalMedia {
    var image by mutableStateOf<File?>(null)
    var video by mutableStateOf<File?>(null)
    var audio by mutableStateOf<File?>(null)
    var lastEditedImage by mutableStateOf<File?>(null)

    fun get(kind: String): File? = when (kind) {
        "image" -> image
        "video" -> video
        "audio" -> audio
        else -> null
    }

    fun set(kind: String, file: File?) {
        when (kind) {
            "image" -> image = file
            "video" -> video = file
            "audio" -> audio = file
        }
    }
}
