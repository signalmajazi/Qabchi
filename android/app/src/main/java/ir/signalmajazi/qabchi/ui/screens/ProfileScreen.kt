package ir.signalmajazi.qabchi.ui.screens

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
import androidx.compose.material.icons.rounded.Logout
import androidx.compose.material.icons.rounded.WorkspacePremium
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import ir.signalmajazi.qabchi.BuildConfig
import ir.signalmajazi.qabchi.data.Api
import ir.signalmajazi.qabchi.data.Session
import ir.signalmajazi.qabchi.data.faMessage
import ir.signalmajazi.qabchi.ui.ErrorBanner
import ir.signalmajazi.qabchi.ui.GlassCard
import ir.signalmajazi.qabchi.ui.GradientButton
import ir.signalmajazi.qabchi.ui.NoteBox
import ir.signalmajazi.qabchi.ui.Pill
import ir.signalmajazi.qabchi.ui.QCard
import ir.signalmajazi.qabchi.ui.QField
import ir.signalmajazi.qabchi.ui.QGreen
import ir.signalmajazi.qabchi.ui.QLogo
import ir.signalmajazi.qabchi.ui.QMuted
import ir.signalmajazi.qabchi.ui.QText
import ir.signalmajazi.qabchi.ui.QViolet
import ir.signalmajazi.qabchi.ui.SectionTitle
import ir.signalmajazi.qabchi.ui.SoftButton
import ir.signalmajazi.qabchi.ui.faDigits
import ir.signalmajazi.qabchi.ui.prettyTime
import kotlinx.coroutines.launch

@Composable
fun ProfileScreen(onOpenPlans: () -> Unit, onLogout: () -> Unit) {
    val user = Session.user
    val cfg = Session.config
    val scope = rememberCoroutineScope()
    var name by remember(user?.name) { mutableStateOf(user?.name ?: "") }
    var saving by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var savedText by remember { mutableStateOf<String?>(null) }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(horizontal = 16.dp, vertical = 10.dp)
    ) {
        Text("پروفایل", color = QText, fontSize = 22.sp, fontWeight = FontWeight.Black)
        Spacer(Modifier.height(12.dp))

        GlassCard {
            Row(verticalAlignment = Alignment.CenterVertically) {
                QLogo(size = 54)
                Spacer(Modifier.width(12.dp))
                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        user?.name?.takeIf { it.isNotBlank() } ?: "کاربر قابچی",
                        color = QText,
                        fontSize = 17.sp,
                        fontWeight = FontWeight.Bold
                    )
                    Spacer(Modifier.height(2.dp))
                    Text(faDigits(user?.phone ?: ""), color = QMuted, fontSize = 12.5.sp)
                }
                Pill(user?.planTitle?.ifBlank { "رایگان" } ?: "رایگان", QViolet)
            }
            Spacer(Modifier.height(14.dp))
            Row(modifier = Modifier.fillMaxWidth()) {
                InfoCell("کردیت", faDigits(user?.credits ?: 0), Modifier.weight(1f))
                InfoCell(
                    "استفادهٔ امروز",
                    if ((user?.dailyLimit ?: 0) > 0) "${faDigits(user?.usedToday ?: 0)}/${faDigits(user?.dailyLimit ?: 0)}" else "نامحدود",
                    Modifier.weight(1f)
                )
                InfoCell(
                    "عضویت از",
                    prettyTime(user?.createdAt).ifBlank { "—" },
                    Modifier.weight(1f)
                )
            }
            if (!user?.planExpiresAt.isNullOrBlank()) {
                Spacer(Modifier.height(10.dp))
                NoteBox("اعتبار پلن فعلی تا ${prettyTime(user?.planExpiresAt)}")
            }
            Spacer(Modifier.height(12.dp))
            SoftButton(
                text = "پلن‌ها و اشتراک",
                onClick = onOpenPlans,
                icon = Icons.Rounded.WorkspacePremium,
                modifier = Modifier.fillMaxWidth()
            )
        }

        Spacer(Modifier.height(14.dp))
        SectionTitle("اطلاعات حساب")
        GlassCard {
            QField(
                value = name,
                onChange = { name = it.take(40) },
                label = "نام نمایشی",
                keyboardType = KeyboardType.Text
            )
            Spacer(Modifier.height(10.dp))
            if (savedText != null) {
                Text(savedText!!, color = ir.signalmajazi.qabchi.ui.QGreen, fontSize = 12.5.sp)
                Spacer(Modifier.height(8.dp))
            }
            GradientButton(
                text = "ذخیرهٔ نام",
                onClick = {
                    if (saving) return@GradientButton
                    saving = true
                    error = null
                    savedText = null
                    scope.launch {
                        try {
                            val u = Api.updateProfile(name.trim())
                            Session.saveUser(u)
                            savedText = "نام جدید ذخیره شد."
                        } catch (e: Exception) {
                            error = e.faMessage()
                        } finally {
                            saving = false
                        }
                    }
                },
                enabled = name.trim().isNotEmpty() && name.trim() != (user?.name ?: ""),
                loading = saving
            )
        }

        if (error != null) {
            Spacer(Modifier.height(10.dp))
            ErrorBanner(error)
        }

        Spacer(Modifier.height(14.dp))
        GlassCard(color = ir.signalmajazi.qabchi.ui.QCard) {
            Text("دربارهٔ قابچی", color = QText, fontSize = 14.sp, fontWeight = FontWeight.Bold)
            Spacer(Modifier.height(6.dp))
            Text(
                "نسخهٔ ${faDigits(BuildConfig.VERSION_NAME)} • توسعه‌دهنده: تیم قابچی",
                color = QMuted,
                fontSize = 12.5.sp
            )
            Spacer(Modifier.height(4.dp))
            Text(
                "قابچی ابزار ویرایش عکس، صدا و ویدیو و قابلیت‌های هوش مصنوعی روی گوشی است. پردازش‌های هوش مصنوعی روی سرور قابچی انجام می‌شود تا امن و قابل کنترل باشد.",
                color = QMuted,
                fontSize = 12.sp,
                lineHeight = 18.sp
            )
            val support = cfg?.supportPhone?.takeIf { it.isNotBlank() }
            if (support != null) {
                Spacer(Modifier.height(8.dp))
                Text("پشتیبانی: ${faDigits(support)}", color = QText, fontSize = 12.5.sp)
            }
        }

        Spacer(Modifier.height(14.dp))
        SoftButton(
            text = "خروج از حساب",
            onClick = onLogout,
            icon = Icons.Rounded.Logout,
            modifier = Modifier.fillMaxWidth()
        )
        Spacer(Modifier.height(24.dp))
    }
}

@Composable
private fun InfoCell(title: String, value: String, modifier: Modifier = Modifier) {
    Column(modifier = modifier) {
        Text(title, color = QMuted, fontSize = 11.sp)
        Spacer(Modifier.height(2.dp))
        Text(value, color = QText, fontSize = 13.5.sp, fontWeight = FontWeight.Bold)
    }
}
