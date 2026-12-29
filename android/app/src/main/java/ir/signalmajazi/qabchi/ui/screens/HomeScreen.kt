package ir.signalmajazi.qabchi.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.ui.draw.clip
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.AutoFixHigh
import androidx.compose.material.icons.rounded.GraphicEq
import androidx.compose.material.icons.rounded.Movie
import androidx.compose.material.icons.rounded.WorkspacePremium
import androidx.compose.material3.Icon
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import ir.signalmajazi.qabchi.data.Session
import ir.signalmajazi.qabchi.ui.EmptyBlock
import ir.signalmajazi.qabchi.ui.GlassCard
import ir.signalmajazi.qabchi.ui.NoteBox
import ir.signalmajazi.qabchi.ui.Pill
import ir.signalmajazi.qabchi.ui.QAmber
import ir.signalmajazi.qabchi.ui.QBadgeIcon
import ir.signalmajazi.qabchi.ui.QBlue
import ir.signalmajazi.qabchi.ui.QCard2
import ir.signalmajazi.qabchi.ui.QCyan
import ir.signalmajazi.qabchi.ui.QMuted
import ir.signalmajazi.qabchi.ui.QPink
import ir.signalmajazi.qabchi.ui.QShapeSm
import ir.signalmajazi.qabchi.ui.QText
import ir.signalmajazi.qabchi.ui.QViolet
import ir.signalmajazi.qabchi.ui.Sc
import ir.signalmajazi.qabchi.ui.SectionTitle
import ir.signalmajazi.qabchi.ui.SoftButton
import ir.signalmajazi.qabchi.ui.faDigits
import ir.signalmajazi.qabchi.ui.toolIcon
import ir.signalmajazi.qabchi.ui.toolKindLabel
import ir.signalmajazi.qabchi.ui.toolTint

@Composable
fun HomeScreen(onOpen: (Sc) -> Unit, onGoTools: () -> Unit, onGoPlans: () -> Unit) {
    val cfg = Session.config
    val user = Session.user
    val name = user?.name?.takeIf { it.isNotBlank() } ?: "کاربر قابچی"
    val tools = cfg?.tools ?: emptyList()
    val announcements = cfg?.announcements ?: emptyList()

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(horizontal = 16.dp, vertical = 10.dp)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth().padding(vertical = 8.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Column(modifier = Modifier.weight(1f)) {
                Text("سلام 👋", color = QMuted, fontSize = 13.sp)
                Text(faDigits(name), color = QText, fontSize = 21.sp, fontWeight = FontWeight.Black)
            }
            Pill(
                text = user?.planTitle?.ifBlank { "رایگان" } ?: "رایگان",
                color = if (user?.plan == "free" || user == null) QMuted else QViolet
            )
        }

        Spacer(Modifier.height(6.dp))

        // کارت وضعیت امروز
        GlassCard {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Column(modifier = Modifier.weight(1f)) {
                    Text("استفادهٔ امروز از هوش مصنوعی", color = QMuted, fontSize = 12.sp)
                    Spacer(Modifier.height(4.dp))
                    val limit = user?.dailyLimit ?: 0
                    val used = user?.usedToday ?: 0
                    Text(
                        if (limit > 0) "${faDigits(used)} از ${faDigits(limit)}" else "نامحدود",
                        color = QText,
                        fontSize = 18.sp,
                        fontWeight = FontWeight.Bold
                    )
                }
                Column(horizontalAlignment = Alignment.End) {
                    Text("کردیت", color = QMuted, fontSize = 12.sp)
                    Spacer(Modifier.height(4.dp))
                    Text(faDigits(user?.credits ?: 0), color = QText, fontSize = 18.sp, fontWeight = FontWeight.Bold)
                }
            }
            if ((user?.dailyLimit ?: 0) > 0) {
                Spacer(Modifier.height(10.dp))
                val limit = user!!.dailyLimit.toFloat().coerceAtLeast(1f)
                val ratio = ((user.usedToday.toFloat() / limit).coerceIn(0f, 1f))
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(8.dp)
                        .clip(QShapeSm)
                        .background(QCard2)
                ) {
                    Box(
                        modifier = Modifier
                            .fillMaxWidth(ratio.coerceAtLeast(0.02f))
                            .height(8.dp)
                            .background(QViolet)
                    )
                }
            }
            Spacer(Modifier.height(10.dp))
            Text(
                if (cfg?.creditsEnabled == true) "برای استفادهٔ بیشتر، پلن مناسب را انتخاب کن."
                else "فعلاً همهٔ امکانات اپ رایگان است؛ کردیت‌ها بعد از راه‌اندازی رسمی فعال می‌شوند.",
                color = QMuted,
                fontSize = 11.5.sp,
                lineHeight = 18.sp
            )
            Spacer(Modifier.height(10.dp))
            SoftButton(
                text = "مشاهدهٔ پلن‌ها",
                onClick = onGoPlans,
                icon = Icons.Rounded.WorkspacePremium,
                modifier = Modifier.fillMaxWidth()
            )
        }

        Spacer(Modifier.height(14.dp))
        SectionTitle("ابزارهای سریع")
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.spacedBy(10.dp)
        ) {
            QuickCard(
                label = "ویرایش عکس",
                icon = Icons.Rounded.AutoFixHigh,
                tint = QPink,
                modifier = Modifier.weight(1f),
                onClick = { onOpen(Sc.ImageEditor) }
            )
            QuickCard(
                label = "پخش ویدیو",
                icon = Icons.Rounded.Movie,
                tint = QBlue,
                modifier = Modifier.weight(1f),
                onClick = { onOpen(Sc.VideoPlayer) }
            )
            QuickCard(
                label = "پخش صدا",
                icon = Icons.Rounded.GraphicEq,
                tint = QCyan,
                modifier = Modifier.weight(1f),
                onClick = { onOpen(Sc.AudioPlayer) }
            )
        }

        if (announcements.isNotEmpty()) {
            Spacer(Modifier.height(14.dp))
            SectionTitle("اطلاعیه‌ها")
            announcements.forEach { a ->
                GlassCard(modifier = Modifier.padding(bottom = 10.dp)) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Text(a.title, color = QText, fontSize = 14.sp, fontWeight = FontWeight.Bold, modifier = Modifier.weight(1f))
                        Pill("جدید", QAmber)
                    }
                    if (a.body.isNotBlank()) {
                        Spacer(Modifier.height(6.dp))
                        Text(a.body, color = QMuted, fontSize = 12.5.sp, lineHeight = 19.sp)
                    }
                }
            }
        }

        Spacer(Modifier.height(14.dp))
        SectionTitle("هوش مصنوعی قابچی")
        if (tools.isEmpty()) {
            EmptyBlock(
                title = "به‌زودی فعال می‌شود",
                sub = "قابلیت‌های هوش مصنوعی (ترجمهٔ گفتار، ساخت عکس و ویدیو، حذف پس‌زمینه و…) در حال آماده‌سازی است. تا آن موقع می‌توانی از ویرایشگر عکس و پخش‌کننده‌های اپ استفاده کنی."
            )
            NoteBox("ویرایشگر عکس و پخش‌کننده‌ها بدون اینترنت و رایگان کار می‌کنند.")
        } else {
            tools.take(4).forEach { t ->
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
                            Text(t.description, color = QMuted, fontSize = 11.5.sp, maxLines = 2, lineHeight = 17.sp)
                        }
                        Spacer(Modifier.width(6.dp))
                        Pill(toolKindLabel(t.kind), tint)
                    }
                }
            }
            if (tools.size > 4) {
                SoftButton(
                    text = "همهٔ ${faDigits(tools.size)} ابزار هوش مصنوعی",
                    onClick = onGoTools,
                    modifier = Modifier.fillMaxWidth()
                )
            }
        }

        Spacer(Modifier.height(24.dp))
    }
}

@Composable
private fun QuickCard(
    label: String,
    icon: androidx.compose.ui.graphics.vector.ImageVector,
    tint: androidx.compose.ui.graphics.Color,
    modifier: Modifier = Modifier,
    onClick: () -> Unit
) {
    GlassCard(modifier = modifier, onClick = onClick) {
        Column(
            modifier = Modifier.fillMaxWidth(),
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            QBadgeIcon(icon, tint)
            Spacer(Modifier.height(8.dp))
            Text(label, color = QText, fontSize = 12.sp, fontWeight = FontWeight.SemiBold, textAlign = TextAlign.Center)
        }
    }
}
