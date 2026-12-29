package ir.qabchi.editor.ui

import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.widthIn
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.runtime.snapshots.SnapshotStateList
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import ir.qabchi.editor.BuildConfig
import ir.qabchi.editor.data.Api
import ir.qabchi.editor.data.ApiException
import ir.qabchi.editor.data.Session
import ir.qabchi.editor.data.faMessage
import ir.qabchi.editor.ui.screens.ImageEditorScreen
import ir.qabchi.editor.ui.screens.JobScreen
import ir.qabchi.editor.ui.screens.LoginScreen
import ir.qabchi.editor.ui.screens.MediaScreen
import ir.qabchi.editor.ui.screens.PlansScreen
import ir.qabchi.editor.ui.screens.ToolScreen
import kotlinx.coroutines.launch

sealed interface Sc {
    data object Main : Sc
    data object ImageEditor : Sc
    data object VideoPlayer : Sc
    data object AudioPlayer : Sc
    data object Plans : Sc
    data class Tool(val slug: String) : Sc
    data class JobDetail(val id: Int) : Sc
}

@Composable
fun AppRoot() {
    var booting by remember { mutableStateOf(Session.config == null) }
    var bootError by remember { mutableStateOf<String?>(null) }
    var bootKey by remember { mutableStateOf(0) }

    LaunchedEffect(bootKey) {
        booting = true
        bootError = null
        try {
            val cfg = Api.getConfig()
            Session.saveConfig(cfg.config, cfg.raw)
            if (Session.loggedIn) {
                try {
                    val me = Api.me()
                    Session.saveUser(me.user)
                    Session.saveConfig(me.config, me.rawConfig)
                } catch (e: ApiException) {
                    if (e.httpCode == 401) Session.clear()
                } catch (e: Exception) {
                    // شبکه موقتاً قطع است؛ با دادهٔ ذخیره‌شده ادامه می‌دهیم
                }
            }
        } catch (e: Exception) {
            bootError = e.faMessage()
        }
        booting = false
    }

    var updateDismissed by remember { mutableStateOf(false) }
    val currentCfg = Session.config
    val updateTarget = currentCfg?.latestVersion ?: 0
    val showUpdate = !updateDismissed && currentCfg != null &&
        updateTarget > BuildConfig.VERSION_CODE && currentCfg.downloadUrl.isNotBlank()

    val stack = remember { mutableStateListOf<Sc>() }
    val stackPush: (Sc) -> Unit = { stack.add(it) }
    val stackPop: () -> Unit = { if (stack.isNotEmpty()) stack.removeAt(stack.lastIndex) }

    val scope = rememberCoroutineScope()

    QBgBox {
        val cfg = Session.config
        if (showUpdate && cfg != null) {
            UpdateDialog(cfg = cfg, onDismiss = { updateDismissed = true })
        }
        when {
            booting && cfg == null -> BootLoading()
            cfg == null -> BootError(bootError ?: "اتصال به سرور برقرار نشد.", onRetry = { bootKey++ })
            cfg.maintenance -> MaintenanceView()
            !Session.loggedIn -> LoginScreen()
            else -> {
                val top = stack.lastOrNull()
                when (top) {
                    null, is Sc.Main -> MainScreen(
                        onOpen = { sc ->
                            if (sc is Sc.Main) {
                                stack.clear()
                            } else {
                                stackPush(sc)
                            }
                        },
                        onLogout = {
                            scope.launch { runCatching { Api.logout() }; Session.clear() }
                        }
                    )
                    is Sc.ImageEditor -> ImageEditorScreen(onBack = stackPop)
                    is Sc.VideoPlayer -> MediaScreen(kind = "video", onBack = stackPop)
                    is Sc.AudioPlayer -> MediaScreen(kind = "audio", onBack = stackPop)
                    is Sc.Plans -> PlansScreen(onBack = stackPop)
                    is Sc.Tool -> ToolScreen(
                        slug = top.slug,
                        onBack = stackPop,
                        onOpenJob = { id -> stackPush(Sc.JobDetail(id)) }
                    )
                    is Sc.JobDetail -> JobScreen(jobId = top.id, onBack = stackPop)
                }
            }
        }
    }
}

@Composable
private fun BootLoading() {
    Column(
        modifier = Modifier.fillMaxSize().padding(24.dp),
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        Spacer(Modifier.height(120.dp))
        QLogo(size = 76)
        Spacer(Modifier.height(16.dp))
        Text("قابچی", color = QText, fontSize = 26.sp, fontWeight = FontWeight.Black)
        Spacer(Modifier.height(4.dp))
        Text("لحظه‌هات رو قاب کن", color = QMuted, fontSize = 13.sp)
        Spacer(Modifier.height(28.dp))
        LoadingBlock("در حال اتصال به سرور…")
    }
}

@Composable
private fun BootError(message: String, onRetry: () -> Unit) {
    Column(
        modifier = Modifier.fillMaxSize().padding(24.dp),
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        Spacer(Modifier.height(110.dp))
        QLogo(size = 76)
        Spacer(Modifier.height(20.dp))
        Text("اتصال برقرار نشد", color = QText, fontSize = 18.sp, fontWeight = FontWeight.Bold)
        Spacer(Modifier.height(8.dp))
        Text(message, color = QMuted, fontSize = 13.sp, textAlign = TextAlign.Center)
        Spacer(Modifier.height(20.dp))
        GradientButton(
            text = "تلاش دوباره",
            onClick = onRetry,
            modifier = Modifier.widthIn(max = 260.dp)
        )
    }
}

@Composable
private fun MaintenanceView() {
    Column(
        modifier = Modifier.fillMaxSize().padding(24.dp),
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        Spacer(Modifier.height(140.dp))
        QLogo(size = 76)
        Spacer(Modifier.height(20.dp))
        Text("در حال به‌روزرسانی", color = QText, fontSize = 19.sp, fontWeight = FontWeight.Bold)
        Spacer(Modifier.height(8.dp))
        Text(
            "قابچی موقتاً در حال به‌روزرسانی است. چند دقیقهٔ دیگر دوباره سر بزنید.",
            color = QMuted,
            fontSize = 13.sp,
            textAlign = TextAlign.Center,
            lineHeight = 20.sp
        )
    }
}
