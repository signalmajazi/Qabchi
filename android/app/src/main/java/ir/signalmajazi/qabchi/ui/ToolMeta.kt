package ir.signalmajazi.qabchi.ui

import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.AutoAwesome
import androidx.compose.material.icons.rounded.AutoFixHigh
import androidx.compose.material.icons.rounded.ChatBubbleOutline
import androidx.compose.material.icons.rounded.GraphicEq
import androidx.compose.material.icons.rounded.HighQuality
import androidx.compose.material.icons.rounded.Image
import androidx.compose.material.icons.rounded.Mic
import androidx.compose.material.icons.rounded.Movie
import androidx.compose.material.icons.rounded.RecordVoiceOver
import androidx.compose.material.icons.rounded.Subtitles
import androidx.compose.material.icons.rounded.Translate
import androidx.compose.material.icons.rounded.Videocam
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector

fun toolKindIcon(kind: String): ImageVector = when (kind) {
    "stt" -> Icons.Rounded.Subtitles
    "image_edit" -> Icons.Rounded.AutoFixHigh
    "image_gen" -> Icons.Rounded.Image
    "audio_edit" -> Icons.Rounded.GraphicEq
    "tts" -> Icons.Rounded.RecordVoiceOver
    "video_gen" -> Icons.Rounded.Videocam
    "text" -> Icons.Rounded.Translate
    else -> Icons.Rounded.AutoAwesome
}

fun toolKindTint(kind: String): Color = when (kind) {
    "stt" -> QAmber
    "image_edit" -> QPink
    "image_gen" -> QViolet
    "audio_edit" -> QCyan
    "tts" -> QGreen
    "video_gen" -> QBlue
    "text" -> QCyan
    else -> QViolet
}

fun toolKindLabel(kind: String): String = when (kind) {
    "stt" -> "گفتار به متن و ترجمه"
    "image_edit" -> "ویرایش تصویر"
    "image_gen" -> "تولید تصویر"
    "audio_edit" -> "ویرایش صدا"
    "tts" -> "متن به گفتار"
    "video_gen" -> "تولید ویدیو"
    "text" -> "متن و ترجمه"
    else -> "هوش مصنوعی"
}

fun toolIcon(slug: String, kind: String): ImageVector = when (slug) {
    "subtitle" -> Icons.Rounded.Subtitles
    "translate" -> Icons.Rounded.Translate
    "chat" -> Icons.Rounded.ChatBubbleOutline
    "background_remove" -> Icons.Rounded.AutoFixHigh
    "upscale" -> Icons.Rounded.HighQuality
    "noise_remove" -> Icons.Rounded.GraphicEq
    "vocal_split" -> Icons.Rounded.Mic
    "tts" -> Icons.Rounded.RecordVoiceOver
    "image_gen" -> Icons.Rounded.Image
    "video_gen" -> Icons.Rounded.Movie
    else -> toolKindIcon(kind)
}

fun toolTint(slug: String, kind: String): Color = when (slug) {
    "noise_remove" -> QAmber
    "vocal_split" -> QCyan
    "background_remove" -> QPink
    "upscale" -> QGreen
    else -> toolKindTint(kind)
}
