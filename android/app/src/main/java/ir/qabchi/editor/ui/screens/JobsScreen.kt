package ir.qabchi.editor.ui.screens

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.Refresh
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import ir.qabchi.editor.data.Api
import ir.qabchi.editor.data.Job
import ir.qabchi.editor.data.faMessage
import ir.qabchi.editor.ui.EmptyBlock
import ir.qabchi.editor.ui.ErrorBanner
import ir.qabchi.editor.ui.GlassCard
import ir.qabchi.editor.ui.LoadingBlock
import ir.qabchi.editor.ui.Pill
import ir.qabchi.editor.ui.QBadgeIcon
import ir.qabchi.editor.ui.QDanger
import ir.qabchi.editor.ui.QMuted
import ir.qabchi.editor.ui.QText
import ir.qabchi.editor.ui.SoftButton
import ir.qabchi.editor.ui.faDigits
import ir.qabchi.editor.ui.faStatus
import ir.qabchi.editor.ui.faStatusColor
import ir.qabchi.editor.ui.prettyTime
import ir.qabchi.editor.ui.toolIcon
import ir.qabchi.editor.ui.toolTint
import kotlinx.coroutines.delay

@Composable
fun JobsScreen(onOpenJob: (Int) -> Unit) {
    var jobs by remember { mutableStateOf<List<Job>>(emptyList()) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var tick by remember { mutableIntStateOf(0) }

    LaunchedEffect(tick) {
        if (jobs.isEmpty()) loading = true
        try {
            jobs = Api.jobs()
            error = null
        } catch (e: Exception) {
            error = e.faMessage()
        } finally {
            loading = false
        }
    }

    val hasActive = jobs.any { it.isActive }
    LaunchedEffect(hasActive, jobs.size) {
        if (hasActive) {
            delay(2500)
            tick += 1
        }
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(horizontal = 16.dp, vertical = 10.dp)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Column(modifier = Modifier.weight(1f)) {
                Text("کارهای من", color = QText, fontSize = 22.sp, fontWeight = FontWeight.Black)
                Text("خروجی ابزارهای هوش مصنوعی", color = QMuted, fontSize = 12.5.sp)
            }
            SoftButton(
                text = "به‌روزرسانی",
                onClick = { tick += 1 },
                icon = Icons.Rounded.Refresh
            )
        }
        Spacer(Modifier.height(12.dp))

        if (error != null && jobs.isNotEmpty()) {
            ErrorBanner(error, Modifier.padding(bottom = 10.dp))
        }

        if (loading && jobs.isEmpty()) {
            LoadingBlock("در حال دریافت کارها…")
        } else if (error != null && jobs.isEmpty()) {
            ErrorBanner(error)
            Spacer(Modifier.height(10.dp))
            SoftButton(
                text = "تلاش دوباره",
                onClick = { tick += 1 },
                modifier = Modifier.fillMaxWidth()
            )
        } else if (jobs.isEmpty()) {
            EmptyBlock(
                title = "هنوز کاری انجام نداده‌ای",
                sub = "از بخش ابزارها یکی از قابلیت‌های هوش مصنوعی را انتخاب کن؛ نتیجهٔ کارها همان‌جا برای همیشه در همین لیست می‌ماند."
            )
        } else {
            jobs.forEach { j ->
                val kind = toolKindOf(j.tool)
                val tint = toolTint(j.tool, kind)
                GlassCard(
                    modifier = Modifier.padding(bottom = 10.dp),
                    onClick = { onOpenJob(j.id) }
                ) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        QBadgeIcon(toolIcon(j.tool, kind), tint)
                        Spacer(Modifier.width(12.dp))
                        Column(modifier = Modifier.weight(1f)) {
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Text(
                                    toolTitleOf(j.tool),
                                    color = QText,
                                    fontSize = 14.5.sp,
                                    fontWeight = FontWeight.Bold,
                                    modifier = Modifier.weight(1f)
                                )
                                Pill(faStatus(j.status), faStatusColor(j.status))
                            }
                            Spacer(Modifier.height(4.dp))
                            Text(
                                "شمارهٔ ${faDigits(j.id)} • ${prettyTime(j.createdAt)}",
                                color = QMuted,
                                fontSize = 11.5.sp
                            )
                            if (j.isFailed && !j.error.isNullOrBlank()) {
                                Spacer(Modifier.height(4.dp))
                                Text(j.error, color = ir.qabchi.editor.ui.QDanger, fontSize = 11.5.sp, maxLines = 2)
                            }
                        }
                    }
                }
            }
        }
        Spacer(Modifier.height(24.dp))
    }
}
