package ir.signalmajazi.qabchi.ui

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

val QBg = Color(0xFF0B0E1A)
val QBg2 = Color(0xFF10152A)
val QCard = Color(0xFF161C33)
val QCard2 = Color(0xFF1E2544)
val QStroke = Color(0x1FFFFFFF)
val QText = Color(0xFFF3F5FF)
val QMuted = Color(0xFF9AA3C0)
val QViolet = Color(0xFF7C5CFF)
val QCyan = Color(0xFF22D3EE)
val QPink = Color(0xFFFF5C8A)
val QAmber = Color(0xFFFFC857)
val QGreen = Color(0xFF34D399)
val QDanger = Color(0xFFFF6B6B)
val QBlue = Color(0xFF3B82F6)

val QGrad = listOf(QViolet, QBlue, QCyan)
val QGradWarm = listOf(QPink, Color(0xFFFF9A5C))
val QGradCool = listOf(Color(0xFF0EA5E9), QCyan, QGreen)

@Composable
fun QabchiTheme(content: @Composable () -> Unit) {
    MaterialTheme(
        colorScheme = darkColorScheme(
            primary = QViolet,
            onPrimary = Color.White,
            secondary = QCyan,
            onSecondary = Color(0xFF001018),
            background = QBg,
            onBackground = QText,
            surface = QCard,
            onSurface = QText,
            surfaceVariant = QCard2,
            onSurfaceVariant = QMuted,
            error = QDanger,
            onError = Color.White,
            outline = Color(0xFF39406A)
        ),
        content = content
    )
}
