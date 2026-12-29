package ir.signalmajazi.qabchi.ui.screens

import androidx.compose.foundation.layout.Arrangement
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
import androidx.compose.material.icons.rounded.AutoFixHigh
import androidx.compose.material.icons.rounded.GraphicEq
import androidx.compose.material.icons.rounded.Movie
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import ir.signalmajazi.qabchi.data.Session
import ir.signalmajazi.qabchi.ui.EmptyBlock
import ir.signalmajazi.qabchi.ui.GlassCard
import ir.signalmajazi.qabchi.ui.NoteBox
import ir.signalmajazi.qabchi.ui.Pill
import ir.signalmajazi.qabchi.ui.QBadgeIcon
import ir.signalmajazi.qabchi.ui.QBlue
import ir.signalmajazi.qabchi.ui.QCyan
import ir.signalmajazi.qabchi.ui.QField
import ir.signalmajazi.qabchi.ui.QMuted
import ir.signalmajazi.qabchi.ui.QPink
import ir.signalmajazi.qabchi.ui.QText
import ir.signalmajazi.qabchi.ui.QViolet
import ir.signalmajazi.qabchi.ui.Sc
import ir.signalmajazi.qabchi.ui.SectionTitle
import ir.signalmajazi.qabchi.ui.faDigits
import ir.signalmajazi.qabchi.ui.toolIcon
import ir.signalmajazi.qabchi.ui.toolKindLabel
import ir.signalmajazi.qabchi.ui.toolTint

@Composable
fun ToolsScreen(onOpen: (Sc) -> Unit) {
    val cfg = Session.config
    val all = cfg?.tools ?: emptyList()
    var query by remember { mutableStateOf("") }
    val q = query.trim()
    val list = if (q.isBlank()) all else all.filter {
        it.title.contains(q, ignoreCase = true) || it.description.contains(q, ignoreCase = true) || it.slug.contains(q, ignoreCase = true)
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(horizontal = 16.dp, vertical = 10.dp)
    ) {
        Text("ابزارها", color = QText, fontSize = 22.sp, fontWeight = FontWeight.Black)
        Spacer(Modifier.height(4.dp))
        Text("همهٔ قابلیت‌های قابچی در یک‌جا", color = QMuted, fontSize = 12.5.sp)
        Spacer(Modifier.height(12.dp))

        if (all.size > 5) {
            QField(
                value = query,
                onChange = { query = it.take(60) },
                label = "جستجوی ابزار…"
            )
            Spacer(Modifier.height(12.dp))
        }

        if (all.isEmpty()) {
            EmptyBlock(
                title = "ابزار هوش مصنوعی هنوز فعال نیست",
                sub = "مدیر سامانه پس از وارد کردن کلید سرویس هوش مصنوعی، این ابزارها را فعال می‌کند. ابزارهای پایهٔ زیر همین حالا بدون اینترنت کار می‌کنند."
            )
        } else if (list.isEmpty()) {
            EmptyBlock("نتیجه‌ای پیدا نشد", "عبارت دیگری را جستجو کن.")
        } else {
            list.forEach { t ->
                val tint = toolTint(t.slug, t.kind)
                GlassCard(
                    modifier = Modifier.padding(bottom = 10.dp),
                    onClick = { onOpen(Sc.Tool(t.slug)) }
                ) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        QBadgeIcon(toolIcon(t.slug, t.kind), tint)
                        Spacer(Modifier.width(12.dp))
                        Column(modifier = Modifier.weight(1f)) {
                            Text(t.title, color = QText, fontSize = 14.5.sp, fontWeight = FontWeight.Bold)
                            Spacer(Modifier.height(2.dp))
                            Text(t.description, color = QMuted, fontSize = 11.5.sp, lineHeight = 17.sp)
                            Spacer(Modifier.height(6.dp))
                            Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                                Pill(toolKindLabel(t.kind), tint)
                                if (t.creditCost > 0) {
                                    Pill("${faDigits(t.creditCost)} کردیت", QViolet)
                                }
                                if (t.dailyLimit != null && t.dailyLimit > 0) {
                                    Pill("روزی ${faDigits(t.dailyLimit)} بار", QMuted)
                                }
                            }
                        }
                    }
                }
            }
        }

        Spacer(Modifier.height(12.dp))
        SectionTitle("بدون اینترنت و رایگان")
        OfflineTool(
            title = "ویرایشگر عکس",
            sub = "فیلتر، چرخش، آینه و ذخیرهٔ عکس",
            icon = Icons.Rounded.AutoFixHigh,
            tint = QPink,
            onClick = { onOpen(Sc.ImageEditor) }
        )
        OfflineTool(
            title = "پخش‌کنندهٔ ویدیو",
            sub = "پخش و اشتراک‌گذاری ویدیوی گوشی",
            icon = Icons.Rounded.Movie,
            tint = QBlue,
            onClick = { onOpen(Sc.VideoPlayer) }
        )
        OfflineTool(
            title = "پخش‌کنندهٔ صدا",
            sub = "پخش و اشتراک‌گذاری فایل صوتی",
            icon = Icons.Rounded.GraphicEq,
            tint = QCyan,
            onClick = { onOpen(Sc.AudioPlayer) }
        )

        if (all.isNotEmpty()) {
            Spacer(Modifier.height(8.dp))
            NoteBox("مصرف هر ابزار در سقف روزانهٔ پلن شما ثبت می‌شود تا هزینهٔ سرویس قابل کنترل بماند.")
        }
        Spacer(Modifier.height(24.dp))
    }
}

@Composable
private fun OfflineTool(
    title: String,
    sub: String,
    icon: androidx.compose.ui.graphics.vector.ImageVector,
    tint: androidx.compose.ui.graphics.Color,
    onClick: () -> Unit
) {
    GlassCard(modifier = Modifier.padding(bottom = 10.dp), onClick = onClick) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            QBadgeIcon(icon, tint)
            Spacer(Modifier.width(12.dp))
            Column(modifier = Modifier.weight(1f)) {
                Text(title, color = QText, fontSize = 14.5.sp, fontWeight = FontWeight.Bold)
                Spacer(Modifier.height(2.dp))
                Text(sub, color = QMuted, fontSize = 11.5.sp)
            }
        }
    }
}
