package ir.signalmajazi.qabchi.ui.screens

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import ir.signalmajazi.qabchi.data.Api
import ir.signalmajazi.qabchi.data.OtpPayload
import ir.signalmajazi.qabchi.data.Session
import ir.signalmajazi.qabchi.data.faMessage
import ir.signalmajazi.qabchi.ui.ErrorBanner
import ir.signalmajazi.qabchi.ui.GradientButton
import ir.signalmajazi.qabchi.ui.NoteBox
import ir.signalmajazi.qabchi.ui.QField
import ir.signalmajazi.qabchi.ui.QLogo
import ir.signalmajazi.qabchi.ui.QMuted
import ir.signalmajazi.qabchi.ui.QText
import ir.signalmajazi.qabchi.ui.SoftButton
import ir.signalmajazi.qabchi.ui.faDigits
import ir.signalmajazi.qabchi.ui.normalizePhone
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch

@Composable
fun LoginScreen() {
    val scope = rememberCoroutineScope()
    var phone by remember { mutableStateOf("") }
    var code by remember { mutableStateOf("") }
    var step by remember { mutableIntStateOf(1) }
    var loading by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var otp by remember { mutableStateOf<OtpPayload?>(null) }
    var cooldown by remember { mutableIntStateOf(0) }

    LaunchedEffect(cooldown) {
        if (cooldown > 0) {
            delay(1000)
            cooldown -= 1
        }
    }

    val cleanPhone = normalizePhone(phone)
    val phoneValid = cleanPhone.length == 11 && cleanPhone.startsWith("09")

    fun requestCode() {
        if (loading || cooldown > 0) return
        loading = true
        error = null
        scope.launch {
            try {
                val res = Api.requestOtp(cleanPhone)
                otp = res
                code = ""
                step = 2
                cooldown = 60
                Api.event("otp_request")
            } catch (e: Exception) {
                error = e.faMessage()
            } finally {
                loading = false
            }
        }
    }

    fun verify() {
        if (loading) return
        loading = true
        error = null
        scope.launch {
            try {
                val res = Api.verifyOtp(cleanPhone, code.trim())
                Session.saveAuth(res.token, res.user, res.config, res.rawConfig)
                Api.event("login")
            } catch (e: Exception) {
                error = e.faMessage()
            } finally {
                loading = false
            }
        }
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .statusBarsPadding()
            .padding(horizontal = 22.dp, vertical = 18.dp),
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        Spacer(Modifier.height(46.dp))
        QLogo(size = 84)
        Spacer(Modifier.height(16.dp))
        Text("قابچی", color = QText, fontSize = 30.sp, fontWeight = FontWeight.Black)
        Spacer(Modifier.height(4.dp))
        Text("لحظه‌هات رو قاب کن", color = QMuted, fontSize = 13.sp)
        Spacer(Modifier.height(36.dp))

        if (step == 1) {
            Text(
                "برای شروع، شمارهٔ موبایلت را وارد کن",
                color = QText,
                fontSize = 15.sp,
                fontWeight = FontWeight.SemiBold,
                textAlign = TextAlign.Center
            )
            Spacer(Modifier.height(14.dp))
            QField(
                value = phone,
                onChange = { phone = it.take(20) },
                label = "شمارهٔ موبایل (۰۹…)",
                keyboardType = KeyboardType.Phone,
                modifier = Modifier.widthIn(max = 440.dp)
            )
            Spacer(Modifier.height(10.dp))
            if (error != null) {
                ErrorBanner(error, Modifier.widthIn(max = 440.dp))
                Spacer(Modifier.height(10.dp))
            }
            GradientButton(
                text = "دریافت کد ورود",
                onClick = { requestCode() },
                enabled = phoneValid,
                loading = loading,
                modifier = Modifier.widthIn(max = 440.dp)
            )
            Spacer(Modifier.height(14.dp))
            Text(
                "با ورود، حساب کاربری‌ات در قابچی ساخته می‌شود و قوانین استفاده را می‌پذیری.",
                color = QMuted,
                fontSize = 11.5.sp,
                textAlign = TextAlign.Center,
                lineHeight = 18.sp,
                modifier = Modifier.widthIn(max = 380.dp)
            )
        } else {
            Text(
                "کد ورود را وارد کن",
                color = QText,
                fontSize = 15.sp,
                fontWeight = FontWeight.SemiBold
            )
            Spacer(Modifier.height(6.dp))
            Text(
                "کد ${faDigits(otp?.length ?: 5)} رقمی به شمارهٔ ${faDigits(cleanPhone)} پیامک شد.",
                color = QMuted,
                fontSize = 12.5.sp,
                textAlign = TextAlign.Center
            )
            Spacer(Modifier.height(14.dp))
            val testCode = otp?.testCode
            if (!testCode.isNullOrBlank()) {
                NoteBox(
                    "حالت آزمایشی: کد ورود شما ${faDigits(testCode)}",
                    modifier = Modifier.widthIn(max = 440.dp)
                )
                Spacer(Modifier.height(12.dp))
            }
            QField(
                value = code,
                onChange = { v -> code = v.filter { it.isDigit() || it in '۰'..'۹' }.take(8) },
                label = "کد ورود",
                keyboardType = KeyboardType.NumberPassword,
                modifier = Modifier.widthIn(max = 440.dp)
            )
            Spacer(Modifier.height(10.dp))
            if (error != null) {
                ErrorBanner(error, Modifier.widthIn(max = 440.dp))
                Spacer(Modifier.height(10.dp))
            }
            GradientButton(
                text = "ورود به قابچی",
                onClick = { verify() },
                enabled = code.isNotBlank(),
                loading = loading,
                modifier = Modifier.widthIn(max = 440.dp)
            )
            Spacer(Modifier.height(12.dp))
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = androidx.compose.foundation.layout.Arrangement.Center
            ) {
                SoftButton(
                    text = if (cooldown > 0) "ارسال دوباره (${faDigits(cooldown)})" else "ارسال دوبارهٔ کد",
                    onClick = { requestCode() },
                    enabled = cooldown == 0
                )
                Spacer(Modifier.widthIn(max = 8.dp))
                SoftButton(
                    text = "تغییر شماره",
                    onClick = {
                        step = 1
                        error = null
                        code = ""
                        otp = null
                    }
                )
            }
        }
    }
}
