package ir.signalmajazi.qabchi.ui

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ColumnScope
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.rounded.ArrowBack
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp

val QShape = RoundedCornerShape(22.dp)
val QShapeSm = RoundedCornerShape(14.dp)

@Composable
fun QBgBox(modifier: Modifier = Modifier, content: @Composable () -> Unit) {
    Box(
        modifier = modifier
            .fillMaxSize()
            .background(Brush.verticalGradient(listOf(QBg, QBg2))),
        contentAlignment = Alignment.TopCenter
    ) { content() }
}

@Composable
fun GlassCard(
    modifier: Modifier = Modifier,
    onClick: (() -> Unit)? = null,
    color: Color = QCard,
    content: @Composable ColumnScope.() -> Unit
) {
    var m = modifier
        .fillMaxWidth()
        .clip(QShape)
        .background(color)
        .border(1.dp, QStroke, QShape)
    if (onClick != null) m = m.clickable { onClick() }
    Column(modifier = m.padding(16.dp), content = content)
}

@Composable
fun GradientButton(
    text: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    loading: Boolean = false,
    gradient: List<Color> = QGrad
) {
    val active = enabled && !loading
    Box(
        modifier = modifier
            .fillMaxWidth()
            .height(52.dp)
            .clip(QShapeSm)
            .background(
                Brush.horizontalGradient(
                    if (active) gradient else listOf(Color(0xFF2B3150), Color(0xFF2B3150))
                )
            )
            .clickable(enabled = active) { onClick() },
        contentAlignment = Alignment.Center
    ) {
        if (loading) {
            CircularProgressIndicator(
                modifier = Modifier.size(22.dp),
                color = Color.White,
                strokeWidth = 2.5.dp
            )
        } else {
            Text(
                text = text,
                color = if (active) Color.White else QMuted,
                fontWeight = FontWeight.Bold,
                fontSize = 15.sp
            )
        }
    }
}

@Composable
fun SoftButton(
    text: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    icon: ImageVector? = null
) {
    Row(
        modifier = modifier
            .clip(QShapeSm)
            .background(QCard2.copy(alpha = 0.5f))
            .border(1.dp, QStroke, QShapeSm)
            .clickable(enabled = enabled) { onClick() }
            .padding(horizontal = 14.dp, vertical = 10.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.Center
    ) {
        if (icon != null) {
            Icon(icon, contentDescription = null, tint = if (enabled) QText else QMuted, modifier = Modifier.size(18.dp))
            Spacer(Modifier.width(6.dp))
        }
        Text(text, color = if (enabled) QText else QMuted, fontSize = 14.sp, fontWeight = FontWeight.Medium)
    }
}

@Composable
fun QTopBar(title: String, onBack: (() -> Unit)? = null, sub: String? = null) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .padding(horizontal = 10.dp, vertical = 8.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        if (onBack != null) {
            IconButton(onClick = onBack) {
                Icon(Icons.AutoMirrored.Rounded.ArrowBack, contentDescription = "بازگشت", tint = QText)
            }
        } else {
            Spacer(Modifier.width(8.dp))
        }
        Column(modifier = Modifier.weight(1f)) {
            Text(title, color = QText, fontSize = 19.sp, fontWeight = FontWeight.Bold)
            if (!sub.isNullOrBlank()) {
                Text(sub, color = QMuted, fontSize = 12.sp)
            }
        }
    }
}

@Composable
fun Pill(text: String, color: Color = QViolet, modifier: Modifier = Modifier) {
    Box(
        modifier = modifier
            .clip(CircleShape)
            .background(color.copy(alpha = 0.18f))
            .border(1.dp, color.copy(alpha = 0.45f), CircleShape)
            .padding(horizontal = 10.dp, vertical = 4.dp)
    ) {
        Text(text, color = color, fontSize = 11.sp, fontWeight = FontWeight.SemiBold)
    }
}

@Composable
fun SectionTitle(text: String, modifier: Modifier = Modifier) {
    Text(
        text = text,
        color = QText,
        fontSize = 15.sp,
        fontWeight = FontWeight.Bold,
        modifier = modifier.padding(top = 6.dp, bottom = 8.dp)
    )
}

@Composable
fun ErrorBanner(message: String?, modifier: Modifier = Modifier) {
    if (message.isNullOrBlank()) return
    Box(
        modifier = modifier
            .fillMaxWidth()
            .clip(QShapeSm)
            .background(QDanger.copy(alpha = 0.14f))
            .border(1.dp, QDanger.copy(alpha = 0.4f), QShapeSm)
            .padding(12.dp)
    ) {
        Text(message, color = Color(0xFFFFB4B4), fontSize = 13.sp, lineHeight = 19.sp)
    }
}

@Composable
fun NoteBox(text: String, modifier: Modifier = Modifier, color: Color = QCyan) {
    Box(
        modifier = modifier
            .fillMaxWidth()
            .clip(QShapeSm)
            .background(color.copy(alpha = 0.1f))
            .border(1.dp, color.copy(alpha = 0.3f), QShapeSm)
            .padding(12.dp)
    ) {
        Text(text, color = QText.copy(alpha = 0.92f), fontSize = 12.5.sp, lineHeight = 19.sp)
    }
}

@Composable
fun QField(
    value: String,
    onChange: (String) -> Unit,
    label: String,
    modifier: Modifier = Modifier,
    keyboardType: KeyboardType = KeyboardType.Text,
    singleLine: Boolean = true,
    minLines: Int = 1,
    enabled: Boolean = true
) {
    OutlinedTextField(
        value = value,
        onValueChange = onChange,
        label = { Text(label) },
        modifier = modifier.fillMaxWidth(),
        singleLine = singleLine,
        minLines = minLines,
        enabled = enabled,
        shape = QShapeSm,
        keyboardOptions = KeyboardOptions(keyboardType = keyboardType),
        colors = OutlinedTextFieldDefaults.colors(
            focusedBorderColor = QViolet,
            unfocusedBorderColor = Color(0xFF39406A),
            focusedTextColor = QText,
            unfocusedTextColor = QText,
            cursorColor = QViolet,
            focusedLabelColor = QViolet,
            unfocusedLabelColor = QMuted,
            focusedContainerColor = QCard2.copy(alpha = 0.45f),
            unfocusedContainerColor = QCard2.copy(alpha = 0.45f),
            focusedPlaceholderColor = QMuted,
            unfocusedPlaceholderColor = QMuted
        )
    )
}

@Composable
fun ChoiceChips(
    options: List<Pair<String, String>>,
    selected: String,
    onSelect: (String) -> Unit,
    modifier: Modifier = Modifier
) {
    Row(
        modifier = modifier
            .fillMaxWidth()
            .horizontalScroll(rememberScrollState()),
        horizontalArrangement = Arrangement.spacedBy(8.dp)
    ) {
        options.forEach { (value, label) ->
            val on = value == selected
            Box(
                modifier = Modifier
                    .clip(CircleShape)
                    .background(if (on) QViolet.copy(alpha = 0.25f) else QCard2.copy(alpha = 0.6f))
                    .border(1.dp, if (on) QViolet else QStroke, CircleShape)
                    .clickable { onSelect(value) }
                    .padding(horizontal = 14.dp, vertical = 8.dp)
            ) {
                Text(label, color = if (on) QText else QMuted, fontSize = 13.sp)
            }
        }
    }
}

@Composable
fun LoadingBlock(text: String = "در حال بارگذاری…") {
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .padding(28.dp),
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        CircularProgressIndicator(color = QViolet, strokeWidth = 3.dp)
        Spacer(Modifier.height(12.dp))
        Text(text, color = QMuted, fontSize = 13.sp)
    }
}

@Composable
fun EmptyBlock(title: String, sub: String) {
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .padding(28.dp),
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        Text(title, color = QText, fontSize = 15.sp, fontWeight = FontWeight.Bold)
        Spacer(Modifier.height(6.dp))
        Text(sub, color = QMuted, fontSize = 12.5.sp, textAlign = TextAlign.Center, lineHeight = 19.sp)
    }
}

@Composable
fun QBadgeIcon(icon: ImageVector, tint: Color, modifier: Modifier = Modifier) {
    Box(
        modifier = modifier
            .size(42.dp)
            .clip(RoundedCornerShape(13.dp))
            .background(Brush.linearGradient(listOf(tint.copy(alpha = 0.28f), tint.copy(alpha = 0.08f))))
            .border(1.dp, tint.copy(alpha = 0.35f), RoundedCornerShape(13.dp)),
        contentAlignment = Alignment.Center
    ) {
        Icon(icon, contentDescription = null, tint = tint, modifier = Modifier.size(22.dp))
    }
}

@Composable
fun QLogo(size: Int = 64) {
    Box(
        modifier = Modifier
            .size(size.dp)
            .clip(RoundedCornerShape((size * 0.3f).dp))
            .background(Brush.linearGradient(listOf(QViolet, QBlue, QCyan))),
        contentAlignment = Alignment.Center
    ) {
        Text(
            text = "ق",
            color = Color.White,
            fontSize = (size * 0.5f).sp,
            fontWeight = FontWeight.Black
        )
    }
}

fun prettyTime(raw: String?): String {
    if (raw.isNullOrBlank()) return ""
    val s = raw.replace('T', ' ').replace('-', '/')
    return s.take(16)
}

fun faStatus(status: String): String = when (status) {
    "queued" -> "در صف انجام"
    "processing" -> "در حال پردازش"
    "done" -> "انجام‌شده"
    "failed" -> "ناموفق"
    "canceled" -> "لغوشده"
    else -> status
}

fun faStatusColor(status: String): Color = when (status) {
    "queued", "processing" -> QAmber
    "done" -> QGreen
    "failed" -> QDanger
    else -> QMuted
}
