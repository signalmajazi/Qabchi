package ir.qabchi.editor.ui

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.height
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import ir.qabchi.editor.BuildConfig
import ir.qabchi.editor.data.AppConfig
import ir.qabchi.editor.data.UpdateManager
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext

/**
 * اگر سرور نسخهٔ جدیدتری اعلام کند (latest_version > versionCode نصب‌شده)، پیام بروزرسانی نشان
 * داده می‌شود. دانلود و نصب روی نسخهٔ قبلی انجام می‌شود چون امضا و پکیج یکی است.
 */
@Composable
fun UpdateDialog(cfg: AppConfig, onDismiss: () -> Unit) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var busy by remember { mutableStateOf(false) }
    var progress by remember { mutableIntStateOf(0) }
    var message by remember { mutableStateOf<String?>(null) }
    val target = cfg.latestVersion

    AlertDialog(
        onDismissRequest = { if (!busy) onDismiss() },
        containerColor = QCard,
        title = {
            Text("نسخهٔ جدید قابچی", color = QText, fontWeight = FontWeight.Bold, fontSize = 17.sp)
        },
        text = {
            Column {
                Text(
                    "نسخهٔ ${faDigits(target)} آماده است. نسخهٔ فعلی شما: ${faDigits(BuildConfig.VERSION_CODE)}",
                    color = QText,
                    fontSize = 13.sp
                )
                Spacer(Modifier.height(6.dp))
                Text(
                    if (busy) "در حال دانلود… ${faDigits(progress)}٪"
                    else (message ?: "برای بروزرسانی روی «دانلود و نصب» بزنید؛ نسخهٔ جدید روی نسخهٔ قبلی نصب می‌شود."),
                    color = QMuted,
                    fontSize = 12.5.sp,
                    lineHeight = 19.sp
                )
            }
        },
        confirmButton = {
            Button(
                onClick = {
                    if (busy) return@Button
                    val url = cfg.downloadUrl.trim()
                    if (url.isEmpty()) {
                        message = "لینک دانلود در دسترس نیست؛ بعداً دوباره تلاش کنید."
                        return@Button
                    }
                    if (!UpdateManager.canInstall(context)) {
                        message = "اجازهٔ «نصب برنامه‌های ناشناس» را برای قابچی روشن کنید و برگردید."
                        UpdateManager.openInstallPermission(context)
                        return@Button
                    }
                    busy = true
                    progress = 0
                    message = null
                    scope.launch {
                        try {
                            val file = withContext(Dispatchers.IO) {
                                UpdateManager.download(context, url, target) { p ->
                                    progress = p
                                }
                            }
                            busy = false
                            UpdateManager.install(context, file)
                        } catch (e: Exception) {
                            busy = false
                            message = "دانلود نصب‌کننده ناموفق بود. از لینک مستقیم در مرورگر امتحان کنید."
                            UpdateManager.openInBrowser(context, url)
                        }
                    }
                },
                enabled = !busy,
                colors = ButtonDefaults.buttonColors(containerColor = QViolet, contentColor = QText)
            ) {
                Text(if (busy) "در حال دانلود…" else "دانلود و نصب", fontWeight = FontWeight.Bold)
            }
        },
        dismissButton = {
            TextButton(onClick = { if (!busy) onDismiss() }) {
                Text("بعداً", color = QMuted)
            }
        }
    )
}
