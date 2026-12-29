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
import androidx.compose.material.icons.rounded.GraphicEq
import androidx.compose.material.icons.rounded.Movie
import androidx.compose.material.icons.rounded.Share
import androidx.compose.material.icons.rounded.Subtitles
import androidx.compose.material.icons.rounded.UploadFile
import androidx.compose.material3.Icon
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import ir.signalmajazi.qabchi.data.Session
import ir.signalmajazi.qabchi.ui.EmptyBlock
import ir.signalmajazi.qabchi.ui.ErrorBanner
import ir.signalmajazi.qabchi.ui.GlassCard
import ir.signalmajazi.qabchi.ui.LocalMedia
import ir.signalmajazi.qabchi.ui.NoteBox
import ir.signalmajazi.qabchi.ui.QCard2
import ir.signalmajazi.qabchi.ui.QCyan
import ir.signalmajazi.qabchi.ui.QMuted
import ir.signalmajazi.qabchi.ui.QPink
import ir.signalmajazi.qabchi.ui.QPlayer
import ir.signalmajazi.qabchi.ui.QText
import ir.signalmajazi.qabchi.ui.QTopBar
import ir.signalmajazi.qabchi.ui.QViolet
import ir.signalmajazi.qabchi.ui.SoftButton
import ir.signalmajazi.qabchi.ui.shareFile
import ir.signalmajazi.qabchi.ui.sizeText
import java.util.Locale

private val MEDIA_VIDEO_EXTS = setOf("mp4", "mov", "webm", "mkv", "3gp")
private val MEDIA_AUDIO_EXTS = setOf("mp3", "wav", "m4a", "ogg", "aac", "flac")

@Composable
fun MediaScreen(kind: String, onBack: () -> Unit) {
    val context = LocalContext.current
    val isVideo = kind == "video"
    var file by remember { mutableStateOf(LocalMedia.get(kind)) }
    var pickError by remember { mutableStateOf<String?>(null) }
    var inlineTool by remember { mutableStateOf<String?>(null) }
    var inlineJob by remember { mutableStateOf<Int?>(null) }

    val exts = if (isVideo) MEDIA_VIDEO_EXTS else MEDIA_AUDIO_EXTS
    val picker = rememberFilePicker(if (isVideo) "vid" else "aud") { f ->
        if (f == null) {
            pickError = "خواندن فایل انتخاب‌شده ممکن نشد."
        } else if (f.extension.lowercase(Locale.ROOT) !in exts) {
            pickError = if (isVideo) {
                "فقط ویدیوی MP4، MOV، WEBM، MKV یا 3GP مجاز است."
            } else {
                "فقط فایل صوتی MP3، WAV، M4A، OGG، AAC یا FLAC مجاز است."
            }
        } else {
            pickError = null
            LocalMedia.set(kind, f)
            file = f
        }
    }
    val pickMime = if (isVideo) "video/*" else "audio/*"
    val canSubtitle = Session.config?.tools?.any { it.slug == "subtitle" } == true
    val canVocalSplit = !isVideo && Session.config?.tools?.any { it.slug == "vocal_split" } == true

    // میان‌بر مستقیم به ابزار هوش مصنوعی با همان فایل انتخاب‌شده
    val toolSlug = inlineTool
    if (toolSlug != null) {
        ToolScreen(
            slug = toolSlug,
            onBack = { inlineTool = null },
            onOpenJob = { id ->
                inlineJob = id
                inlineTool = null
            },
            initialFile = file
        )
        return
    }
    val jobId = inlineJob
    if (jobId != null) {
        JobScreen(jobId = jobId, onBack = { inlineJob = null })
        return
    }

    Column(modifier = Modifier.fillMaxSize()) {
        QTopBar(
            title = if (isVideo) "ویدیوی من" else "صدای من",
            onBack = onBack,
            sub = if (isVideo) "پخش، اشتراک و ابزارهای هوش مصنوعی ویدیو" else "پخش، اشتراک و ابزارهای هوش مصنوعی صدا"
        )
        Column(
            modifier = Modifier
                .fillMaxSize()
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 16.dp, vertical = 8.dp)
        ) {
            val f = file
            if (f == null || !f.exists()) {
                GlassCard {
                    EmptyBlock(
                        title = if (isVideo) "هنوز ویدیویی انتخاب نشده" else "هنوز فایلی انتخاب نشده",
                        sub = if (isVideo) "از حافظهٔ گوشی یک ویدیو انتخاب کن تا پخش شود." else "از حافظهٔ گوشی یک فایل صوتی انتخاب کن تا پخش شود."
                    )
                    Spacer(Modifier.height(10.dp))
                    SoftButton(
                        text = if (isVideo) "انتخاب ویدیو" else "انتخاب فایل صوتی",
                        onClick = { pickError = null; picker(pickMime) },
                        icon = Icons.Rounded.UploadFile,
                        modifier = Modifier.fillMaxWidth()
                    )
                }
                Spacer(Modifier.height(12.dp))
                NoteBox(
                    if (isVideo) {
                        "فرمت‌های پشتیبانی‌شده: MP4، MOV، WEBM، MKV و 3GP. برای ویرایش‌های سریع تصویری از بخش «ویرایش عکس» استفاده کن."
                    } else {
                        "فرمت‌های پشتیبانی‌شده: MP3، WAV، M4A، OGG، AAC و FLAC."
                    }
                )
            } else {
                GlassCard(color = QCard2) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Icon(
                            imageVector = if (isVideo) Icons.Rounded.Movie else Icons.Rounded.GraphicEq,
                            contentDescription = null,
                            tint = ir.signalmajazi.qabchi.ui.QViolet,
                            modifier = Modifier.width(24.dp)
                        )
                        Spacer(Modifier.width(10.dp))
                        Column(modifier = Modifier.weight(1f)) {
                            Text(f.name, color = QText, fontSize = 12.5.sp, fontWeight = FontWeight.Bold, maxLines = 1)
                            Text(sizeText(f.length()), color = QMuted, fontSize = 11.sp)
                        }
                        SoftButton(
                            text = "تغییر",
                            onClick = { pickError = null; picker(pickMime) }
                        )
                    }
                }
                if (pickError != null) {
                    Spacer(Modifier.height(8.dp))
                    ErrorBanner(pickError)
                }
                Spacer(Modifier.height(12.dp))

                QPlayer(file = f, isVideo = isVideo)
                Spacer(Modifier.height(12.dp))

                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    SoftButton(
                        text = "اشتراک‌گذاری فایل",
                        onClick = { shareFile(context, f) },
                        icon = Icons.Rounded.Share,
                        modifier = Modifier.weight(1f)
                    )
                }

                // ابزارهای هوش مصنوعی مرتبط (پردازش روی سرور قابچی)
                if (canSubtitle || canVocalSplit) {
                    Spacer(Modifier.height(16.dp))
                    Text(
                        "ابزارهای هوش مصنوعی",
                        color = QText,
                        fontSize = 13.sp,
                        fontWeight = FontWeight.Bold,
                        modifier = Modifier.padding(bottom = 6.dp)
                    )
                    if (canSubtitle) {
                        GlassCard(onClick = { inlineTool = "subtitle" }) {
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Icon(
                                    imageVector = Icons.Rounded.Subtitles,
                                    contentDescription = null,
                                    tint = ir.signalmajazi.qabchi.ui.QCyan,
                                    modifier = Modifier.width(24.dp)
                                )
                                Spacer(Modifier.width(10.dp))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text("تبدیل گفتار به متن و ترجمه", color = QText, fontSize = 13.sp, fontWeight = FontWeight.Bold)
                                    Text(
                                        "متن گفتار فارسی یا انگلیسی استخراج و در صورت نیاز ترجمه می‌شود.",
                                        color = QMuted,
                                        fontSize = 11.5.sp,
                                        lineHeight = 17.sp
                                    )
                                }
                            }
                        }
                        Spacer(Modifier.height(8.dp))
                    }
                    if (canVocalSplit) {
                        GlassCard(onClick = { inlineTool = "vocal_split" }) {
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Icon(
                                    imageVector = Icons.Rounded.GraphicEq,
                                    contentDescription = null,
                                    tint = ir.signalmajazi.qabchi.ui.QPink,
                                    modifier = Modifier.width(24.dp)
                                )
                                Spacer(Modifier.width(10.dp))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text("جداسازی آواز از موسیقی", color = QText, fontSize = 13.sp, fontWeight = FontWeight.Bold)
                                    Text(
                                        "صدای آواز و موسیقی پس‌زمینه از هم جدا می‌شوند.",
                                        color = QMuted,
                                        fontSize = 11.5.sp,
                                        lineHeight = 17.sp
                                    )
                                }
                            }
                        }
                        Spacer(Modifier.height(8.dp))
                    }
                    Spacer(Modifier.height(4.dp))
                    NoteBox("فایل انتخاب‌شده به‌طور خودکار برای ابزار هوش مصنوعی استفاده می‌شود. پردازش روی سرور قابچی انجام می‌شود و کردیت فقط در صورت تنظیم فعال می‌شود.")
                }
            }
            Spacer(Modifier.height(24.dp))
        }
    }
}
