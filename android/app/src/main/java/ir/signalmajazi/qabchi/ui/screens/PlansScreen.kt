package ir.signalmajazi.qabchi.ui.screens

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
import androidx.compose.material.icons.rounded.CheckCircle
import androidx.compose.material3.Icon
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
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
import ir.signalmajazi.qabchi.ui.QGreen
import ir.signalmajazi.qabchi.ui.QMuted
import ir.signalmajazi.qabchi.ui.QText
import ir.signalmajazi.qabchi.ui.QTopBar
import ir.signalmajazi.qabchi.ui.QViolet
import ir.signalmajazi.qabchi.ui.SectionTitle
import ir.signalmajazi.qabchi.ui.faDigits
import ir.signalmajazi.qabchi.ui.tomanText

@Composable
fun PlansScreen(onBack: () -> Unit) {
    val cfg = Session.config
    val user = Session.user
    val plans = cfg?.plans ?: emptyList()

    Column(modifier = Modifier.fillMaxSize()) {
        QTopBar(title = "پلن‌ها و اشتراک", onBack = onBack, sub = "فعلاً همهٔ امکانات رایگان است")
        Column(
            modifier = Modifier
                .fillMaxSize()
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 16.dp, vertical = 6.dp)
        ) {
            if (cfg?.creditsEnabled != true) {
                NoteBox(
                    "قابچی تا زمان راه‌اندازی رسمی، همهٔ امکانات و ابزارهای هوش مصنوعی را رایگان در اختیار شما می‌گذارد. " +
                        "پس از راه‌اندازی، کردیت‌ها و اشتراک‌ها فعال می‌شوند و هزینه‌ها شفاف از قبل نمایش داده می‌شود."
                )
                Spacer(Modifier.height(12.dp))
            } else {
                NoteBox(
                    "خرید اشتراک به‌زودی از داخل اپ فعال می‌شود. برای فعال‌سازی فوری پلن، با پشتیبانی تماس بگیرید."
                )
                Spacer(Modifier.height(12.dp))
            }

            if (plans.isEmpty()) {
                EmptyBlock(
                    title = "پلنی تعریف نشده است",
                    sub = "مدیر سامانه می‌تواند پلن‌ها را از پنل مدیریت اضافه کند."
                )
            } else {
                SectionTitle("پلن‌های قابچی")
                plans.forEach { p ->
                    val current = user?.plan == p.slug
                    GlassCard(modifier = Modifier.padding(bottom = 12.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Column(modifier = Modifier.weight(1f)) {
                                Text(p.title, color = QText, fontSize = 16.sp, fontWeight = FontWeight.Bold)
                                Spacer(Modifier.height(2.dp))
                                Text(tomanText(p.priceToman), color = if (p.priceToman == 0) QGreen else QViolet, fontSize = 14.sp, fontWeight = FontWeight.Bold)
                            }
                            if (current) {
                                Pill("پلن فعلی", QGreen)
                            } else if (p.slug == "free") {
                                Pill("پیش‌فرض", QMuted)
                            }
                        }
                        Spacer(Modifier.height(10.dp))
                        Row(modifier = Modifier.fillMaxWidth()) {
                            PlanStat("مدت", if (p.days > 0) "${faDigits(p.days)} روز" else "نامحدود", Modifier.weight(1f))
                            PlanStat("کردیت", faDigits(p.credits), Modifier.weight(1f))
                            PlanStat("سقف روزانهٔ AI", if (p.dailyAiLimit > 0) faDigits(p.dailyAiLimit) else "نامحدود", Modifier.weight(1f))
                        }
                        if (p.features.isNotEmpty()) {
                            Spacer(Modifier.height(10.dp))
                            p.features.forEach { f ->
                                Row(
                                    modifier = Modifier.padding(vertical = 3.dp),
                                    verticalAlignment = Alignment.CenterVertically
                                ) {
                                    Icon(Icons.Rounded.CheckCircle, contentDescription = null, tint = QGreen, modifier = Modifier.size(16.dp))
                                    Spacer(Modifier.width(8.dp))
                                    Text(f, color = QText, fontSize = 12.5.sp)
                                }
                            }
                        }
                    }
                }
            }
            Spacer(Modifier.height(24.dp))
        }
    }
}

@Composable
private fun PlanStat(title: String, value: String, modifier: Modifier = Modifier) {
    Column(modifier = modifier) {
        Text(title, color = QMuted, fontSize = 11.sp)
        Spacer(Modifier.height(2.dp))
        Text(value, color = QText, fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
    }
}
