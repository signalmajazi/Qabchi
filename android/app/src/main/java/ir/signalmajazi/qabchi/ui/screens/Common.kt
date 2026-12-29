package ir.signalmajazi.qabchi.ui.screens

import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.runtime.Composable
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.ui.platform.LocalContext
import ir.signalmajazi.qabchi.data.LocalFiles
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.io.File

/**
 * انتخاب فایل از حافظهٔ گوشی و کپی آن در کش اپ.
 * خروجی: تابعی که با mime (مثل image/star) فراخوانی می‌شود و فایل انتخاب‌شده را برمی‌گرداند.
 */
@Composable
fun rememberFilePicker(prefix: String, onPicked: (File?) -> Unit): (String) -> Unit {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val launcher = rememberLauncherForActivityResult(ActivityResultContracts.GetContent()) { uri ->
        if (uri == null) return@rememberLauncherForActivityResult
        scope.launch {
            val f = withContext(Dispatchers.IO) { LocalFiles.copyToCache(context, uri, prefix) }
            onPicked(f)
        }
    }
    return { mime -> launcher.launch(mime) }
}

/** نام ابزار از اسلاگ با کمک تنظیمات سرور؛ اگر نبود خود اسلاگ */
fun toolTitleOf(slug: String): String {
    val cfg = ir.signalmajazi.qabchi.data.Session.config
    return cfg?.tools?.firstOrNull { it.slug == slug }?.title ?: slug
}

fun toolKindOf(slug: String): String {
    val cfg = ir.signalmajazi.qabchi.data.Session.config
    return cfg?.tools?.firstOrNull { it.slug == slug }?.kind ?: "text"
}
