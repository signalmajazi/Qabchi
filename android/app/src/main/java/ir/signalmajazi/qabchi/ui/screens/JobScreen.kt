package ir.signalmajazi.qabchi.ui.screens

import android.content.ClipData
import android.content.ClipboardManager
import android.content.Context
import android.content.Intent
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
import androidx.compose.material.icons.rounded.ContentCopy
import androidx.compose.material.icons.rounded.Refresh
import androidx.compose.material.icons.rounded.Share
import androidx.compose.material.icons.rounded.Subtitles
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
import androidx.compose.ui.draw.clip
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import ir.signalmajazi.qabchi.data.Api
import ir.signalmajazi.qabchi.data.Job
import ir.signalmajazi.qabchi.data.LocalFiles
import ir.signalmajazi.qabchi.data.Segment
import ir.signalmajazi.qabchi.data.faMessage
import ir.signalmajazi.qabchi.ui.EmptyBlock
import ir.signalmajazi.qabchi.ui.ErrorBanner
import ir.signalmajazi.qabchi.ui.FileImage
import ir.signalmajazi.qabchi.ui.GlassCard
import ir.signalmajazi.qabchi.ui.LoadingBlock
import ir.signalmajazi.qabchi.ui.NoteBox
import ir.signalmajazi.qabchi.ui.Pill
import ir.signalmajazi.qabchi.ui.QBadgeIcon
import ir.signalmajazi.qabchi.ui.QCard2
import ir.signalmajazi.qabchi.ui.QCyan
import ir.signalmajazi.qabchi.ui.QMuted
import ir.signalmajazi.qabchi.ui.QPlayer
import ir.signalmajazi.qabchi.ui.QShapeSm
import ir.signalmajazi.qabchi.ui.QText
import ir.signalmajazi.qabchi.ui.QTopBar
import ir.signalmajazi.qabchi.ui.QViolet
import ir.signalmajazi.qabchi.ui.SoftButton
import ir.signalmajazi.qabchi.ui.clockText
import ir.signalmajazi.qabchi.ui.faDigits
import ir.signalmajazi.qabchi.ui.faStatus
import ir.signalmajazi.qabchi.ui.faStatusColor
import ir.signalmajazi.qabchi.ui.prettyTime
import ir.signalmajazi.qabchi.ui.shareFile
import ir.signalmajazi.qabchi.ui.toolIcon
import ir.signalmajazi.qabchi.ui.toolTint
import kotlinx.coroutines.delay
import java.io.File
import java.util.Locale

@Composable
fun JobScreen(jobId: Int, onBack: () -> Unit) {
    val context = LocalContext.current

    var job by remember { mutableStateOf<Job?>(null) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var tick by remember { mutableIntStateOf(0) }

    var output by remember { mutableStateOf<File?>(null) }
    var downloading by remember { mutableStateOf(false) }
    var fileError by remember { mutableStateOf<String?>(null) }
    var fileTick by remember { mutableIntStateOf(0) }
    var notice by remember { mutableStateOf<String?>(null) }

    // دریافت وضعیت کار و ادامهٔ بررسی تا پایان پردازش
    LaunchedEffect(jobId, tick) {
        loading = job == null
        error = null
        var fails = 0
        while (true) {
            try {
                val j = Api.job(jobId)
                job = j
                fails = 0
                if (!j.isActive) break
            } catch (e: Exception) {
                fails++
                if (job == null || fails >= 3) {
                    error = e.faMessage()
                    break
                }
            }
            delay(2500)
        }
        loading = false
    }

    // دریافت خودکار فایل خروجی پس از آماده شدن کار
    val currentJob = job
    LaunchedEffect(currentJob?.id, currentJob?.status, currentJob?.hasFile, fileTick) {
        val j = currentJob ?: return@LaunchedEffect
        if (j.isDone && j.hasFile && output == null) {
            downloading = true
            fileError = null
            try {
                val dir = LocalFiles.exportsDir(context)
                output = Api.downloadJobOutput(j.id, dir, "qabchi_${j.tool}_${j.id}")
            } catch (e: Exception) {
                fileError = e.faMessage()
            }
            downloading = false
        }
    }

    val toolSlug = job?.tool ?: ""
    val kind = toolKindOf(toolSlug)
    val title = toolTitleOf(toolSlug).let { if (it.isBlank()) "کار هوش مصنوعی" else it }

    Column(modifier = Modifier.fillMaxSize()) {
        QTopBar(title = title, onBack = onBack, sub = "کار شمارهٔ ${faDigits(jobId)}")
        Column(
            modifier = Modifier
                .fillMaxSize()
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 16.dp, vertical = 8.dp)
        ) {
            when {
                loading && job == null -> LoadingBlock("در حال دریافت وضعیت کار…")
                job == null -> {
                    ErrorBanner(error ?: "این کار پیدا نشد یا به آن دسترسی ندارید.")
                    Spacer(Modifier.height(10.dp))
                    SoftButton(
                        text = "تلاش دوباره",
                        onClick = { tick++ },
                        icon = Icons.Rounded.Refresh,
                        modifier = Modifier.fillMaxWidth()
                    )
                }
                else -> {
                    val j = job!!
                    // کارت وضعیت
                    GlassCard {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            QBadgeIcon(toolIcon(toolSlug, kind), toolTint(toolSlug, kind))
                            Spacer(Modifier.width(12.dp))
                            Column(modifier = Modifier.weight(1f)) {
                                Text(title, color = QText, fontSize = 15.sp, fontWeight = FontWeight.Bold)
                                Spacer(Modifier.height(2.dp))
                                Text(
                                    if (j.createdAt.isNotBlank()) prettyTime(j.createdAt) else "—",
                                    color = QMuted,
                                    fontSize = 11.sp
                                )
                            }
                            Pill(faStatus(j.status), faStatusColor(j.status))
                        }
                        if (j.creditsCharged > 0) {
                            Spacer(Modifier.height(10.dp))
                            Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                                Pill("${faDigits(j.creditsCharged)} کردیت مصرف‌شده", QViolet)
                            }
                        }
                    }

                    Spacer(Modifier.height(12.dp))

                    if (j.isActive) {
                        GlassCard {
                            LoadingBlock(
                                if (j.status == "queued") "کار در صف پردازش است…" else "در حال پردازش هوش مصنوعی…"
                            )
                            Spacer(Modifier.height(8.dp))
                            NoteBox(
                                "پردازش روی سرور قابچی انجام می‌شود و ممکن است چند لحظه طول بکشد. " +
                                    "نتیجه به‌طور خودکار همین‌جا نمایش داده می‌شود."
                            )
                        }
                        Spacer(Modifier.height(12.dp))
                    }

                    if (j.isFailed) {
                        ErrorBanner(j.error ?: "پردازش ناموفق بود.")
                        Spacer(Modifier.height(8.dp))
                        NoteBox(
                            "اگر برای این کار کردیتی کسر شده بود، به‌طور خودکار به حساب شما برگشت داده می‌شود.",
                            color = QCyan
                        )
                        Spacer(Modifier.height(10.dp))
                        SoftButton(
                            text = "بررسی دوبارهٔ وضعیت",
                            onClick = { tick++ },
                            icon = Icons.Rounded.Refresh,
                            modifier = Modifier.fillMaxWidth()
                        )
                        Spacer(Modifier.height(12.dp))
                    }

                    if (error != null && job != null) {
                        ErrorBanner(error)
                        Spacer(Modifier.height(10.dp))
                    }

                    if (j.isDone) {
                        val res = j.result

                        // خروجی متنی (تبدیل گفتار به متن، ترجمه، چت و…)
                        val mainText = res?.text
                        if (!mainText.isNullOrBlank()) {
                            ResultSectionTitle("متن استخراج‌شده")
                            GlassCard(color = QCard2) {
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Column(modifier = Modifier.weight(1f)) {
                                        if (!res?.language.isNullOrBlank()) {
                                            Pill(
                                                "زبان: " + when (res?.language) {
                                                    "fa" -> "فارسی"
                                                    "en" -> "انگلیسی"
                                                    else -> res?.language ?: ""
                                                },
                                                QCyan
                                            )
                                        }
                                    }
                                }
                                Spacer(Modifier.height(8.dp))
                                Text(mainText, color = QText, fontSize = 13.sp, lineHeight = 22.sp)
                                Spacer(Modifier.height(10.dp))
                                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                    SoftButton(
                                        text = "کپی",
                                        onClick = {
                                            copyText(context, mainText)
                                            notice = "متن کپی شد."
                                        },
                                        icon = Icons.Rounded.ContentCopy,
                                        modifier = Modifier.weight(1f)
                                    )
                                    SoftButton(
                                        text = "اشتراک‌گذاری",
                                        onClick = { shareText(context, mainText, title) },
                                        icon = Icons.Rounded.Share,
                                        modifier = Modifier.weight(1f)
                                    )
                                }
                            }
                            Spacer(Modifier.height(12.dp))
                        }

                        // ترجمهٔ متنی
                        val translated = res?.translated
                        if (!translated.isNullOrBlank() && translated != mainText) {
                            ResultSectionTitle("ترجمه")
                            GlassCard(color = QCard2) {
                                Text(translated, color = QText, fontSize = 13.sp, lineHeight = 22.sp)
                                Spacer(Modifier.height(10.dp))
                                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                    SoftButton(
                                        text = "کپی",
                                        onClick = {
                                            copyText(context, translated)
                                            notice = "ترجمه کپی شد."
                                        },
                                        icon = Icons.Rounded.ContentCopy,
                                        modifier = Modifier.weight(1f)
                                    )
                                    SoftButton(
                                        text = "اشتراک‌گذاری",
                                        onClick = { shareText(context, translated, "$title - ترجمه") },
                                        icon = Icons.Rounded.Share,
                                        modifier = Modifier.weight(1f)
                                    )
                                }
                            }
                            Spacer(Modifier.height(12.dp))
                        }

                        // بخش‌های زیرنویس (تبدیل گفتار به متن / ترجمه)
                        val segments = res?.segments ?: emptyList()
                        if (segments.isNotEmpty()) {
                            val hasTranslated = segments.any { !it.translated.isNullOrBlank() }
                            ResultSectionTitle(
                                if (hasTranslated) "زیرنویس‌ها (اصل و ترجمه)" else "زیرنویس‌ها"
                            )
                            GlassCard(color = QCard2) {
                                segments.forEachIndexed { idx, seg ->
                                    if (idx > 0) {
                                        Spacer(Modifier.height(10.dp))
                                    }
                                    Text(
                                        "${clockText(seg.start)} تا ${clockText(seg.end)}",
                                        color = QMuted,
                                        fontSize = 10.5.sp
                                    )
                                    Spacer(Modifier.height(2.dp))
                                    Text(seg.text, color = QText, fontSize = 13.sp, lineHeight = 21.sp)
                                    if (!seg.translated.isNullOrBlank() && seg.translated != seg.text) {
                                        Spacer(Modifier.height(2.dp))
                                        Text(
                                            seg.translated,
                                            color = QCyan,
                                            fontSize = 12.5.sp,
                                            lineHeight = 20.sp
                                        )
                                    }
                                }
                                Spacer(Modifier.height(12.dp))
                                SoftButton(
                                    text = if (hasTranslated) "ساخت فایل زیرنویس ترجمه‌شده (SRT)" else "ساخت فایل زیرنویس (SRT)",
                                    onClick = {
                                        val file = exportSrt(
                                            context,
                                            j.id,
                                            segments,
                                            preferTranslated = hasTranslated
                                        )
                                        if (file != null) {
                                            notice = "فایل زیرنویس در پوشهٔ خروجی برنامه ذخیره شد."
                                            shareFile(context, file)
                                        } else {
                                            notice = "ساخت فایل زیرنویس ممکن نشد."
                                        }
                                    },
                                    icon = Icons.Rounded.Subtitles,
                                    modifier = Modifier.fillMaxWidth()
                                )
                            }
                            Spacer(Modifier.height(12.dp))
                        }

                        // خروجی فایلی (تصویر، صدا، ویدیو، فایل فشرده)
                        if (j.hasFile) {
                            ResultSectionTitle("فایل خروجی")
                            val out = output
                            when {
                                downloading -> GlassCard {
                                    LoadingBlock("در حال دریافت فایل خروجی…")
                                }
                                fileError != null -> Column {
                                    ErrorBanner(fileError)
                                    Spacer(Modifier.height(8.dp))
                                    SoftButton(
                                        text = "تلاش دوباره برای دریافت فایل",
                                        onClick = { fileTick++ },
                                        icon = Icons.Rounded.Refresh,
                                        modifier = Modifier.fillMaxWidth()
                                    )
                                }
                                out == null -> GlassCard {
                                    LoadingBlock("در حال آماده‌سازی فایل خروجی…")
                                }
                                else -> {
                                    val ext = out.extension.lowercase(Locale.ROOT)
                                    when {
                                        ext in IMAGE_EXTS -> GlassCard(color = QCard2) {
                                            FileImage(
                                                file = out,
                                                modifier = Modifier
                                                    .fillMaxWidth()
                                                    .height(300.dp)
                                                    .clip(QShapeSm)
                                            )
                                            Spacer(Modifier.height(10.dp))
                                            FileActions(out) {
                                                shareFile(context, out)
                                                notice = "برای ذخیره در گالری یا ارسال، اپ مقصد را انتخاب کن."
                                            }
                                        }
                                        ext in VIDEO_EXTS -> GlassCard(color = QCard2) {
                                            QPlayer(file = out, isVideo = true)
                                            Spacer(Modifier.height(10.dp))
                                            FileActions(out) { shareFile(context, out) }
                                        }
                                        ext in AUDIO_EXTS -> GlassCard(color = QCard2) {
                                            QPlayer(file = out, isVideo = false)
                                            Spacer(Modifier.height(10.dp))
                                            FileActions(out) { shareFile(context, out) }
                                        }
                                        else -> GlassCard(color = QCard2) {
                                            Text(
                                                out.name,
                                                color = QText,
                                                fontSize = 13.sp,
                                                fontWeight = FontWeight.Bold
                                            )
                                            Spacer(Modifier.height(4.dp))
                                            Text(
                                                "فایل خروجی آمادهٔ ذخیره یا اشتراک‌گذاری است.",
                                                color = QMuted,
                                                fontSize = 12.sp
                                            )
                                            Spacer(Modifier.height(10.dp))
                                            FileActions(out) { shareFile(context, out) }
                                        }
                                    }
                                    Spacer(Modifier.height(8.dp))
                                    Text(
                                        "فایل در پوشهٔ اختصاصی قابچی ذخیره شد. با دکمهٔ بالا می‌توانی آن را در گالری ذخیره یا به اپ‌های دیگر بفرستی.",
                                        color = QMuted,
                                        fontSize = 11.sp,
                                        lineHeight = 17.sp
                                    )
                                }
                            }
                            Spacer(Modifier.height(12.dp))
                        } else if (mainText.isNullOrBlank() && segments.isEmpty()) {
                            EmptyBlock(
                                title = "خروجی متنی ندارد",
                                sub = "این کار خروجی نمایش‌دادنی نداشت. اگر انتظار نتیجهٔ دیگری داشتی، دوباره تلاش کن."
                            )
                            Spacer(Modifier.height(12.dp))
                        }
                    }

                    val noticeText = notice
                    if (!noticeText.isNullOrBlank()) {
                        NoteBox(noticeText)
                        Spacer(Modifier.height(10.dp))
                    }

                    SoftButton(
                        text = "بازگشت",
                        onClick = onBack,
                        modifier = Modifier.fillMaxWidth()
                    )
                    Spacer(Modifier.height(24.dp))
                }
            }
        }
    }
}

private val IMAGE_EXTS = setOf("png", "jpg", "jpeg", "webp")
private val VIDEO_EXTS = setOf("mp4", "webm", "mov", "mkv", "3gp")
private val AUDIO_EXTS = setOf("mp3", "wav", "m4a", "ogg", "aac", "flac")

@Composable
private fun ResultSectionTitle(text: String) {
    Text(
        text = text,
        color = QText,
        fontSize = 13.sp,
        fontWeight = FontWeight.Bold,
        modifier = Modifier.padding(bottom = 6.dp)
    )
}

@Composable
private fun FileActions(file: File, onShare: () -> Unit) {
    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        Text(
            text = file.name + " • " + ir.signalmajazi.qabchi.ui.sizeText(file.length()),
            color = QMuted,
            fontSize = 11.sp,
            modifier = Modifier
                .weight(1f)
                .align(Alignment.CenterVertically)
        )
        SoftButton(
            text = "ذخیره / اشتراک",
            onClick = onShare,
            icon = Icons.Rounded.Share
        )
    }
}

private fun copyText(context: Context, text: String) {
    try {
        val cm = context.getSystemService(Context.CLIPBOARD_SERVICE) as? ClipboardManager ?: return
        cm.setPrimaryClip(ClipData.newPlainText("Qabchi", text))
    } catch (e: Exception) {
        // نادیده گرفتن خطای کلیپ‌بورد
    }
}

private fun shareText(context: Context, text: String, title: String) {
    try {
        val intent = Intent(Intent.ACTION_SEND).apply {
            type = "text/plain"
            putExtra(Intent.EXTRA_TEXT, text)
            putExtra(Intent.EXTRA_SUBJECT, title)
        }
        context.startActivity(Intent.createChooser(intent, "اشتراک‌گذاری متن"))
    } catch (e: Exception) {
        // نادیده گرفتن
    }
}

/** ساخت فایل SRT از بخش‌های زیرنویس و ذخیره در پوشهٔ خروجی برنامه */
private fun exportSrt(
    context: Context,
    jobId: Int,
    segments: List<Segment>,
    preferTranslated: Boolean
): File? {
    return try {
        val sb = StringBuilder()
        var n = 1
        for (s in segments) {
            val line = if (preferTranslated && !s.translated.isNullOrBlank()) s.translated else s.text
            if (line.isBlank()) continue
            sb.append(n).append('\n')
            sb.append(srtTime(s.start)).append(" --> ").append(srtTime(s.end)).append('\n')
            sb.append(line.trim()).append("\n\n")
            n++
        }
        if (sb.isEmpty()) return null
        val dir = LocalFiles.exportsDir(context)
        val file = File(dir, LocalFiles.safeName("qabchi_subtitle_$jobId", "srt"))
        file.writeText(sb.toString(), Charsets.UTF_8)
        file
    } catch (e: Exception) {
        null
    }
}

private fun srtTime(seconds: Double): String {
    val totalMs = (seconds.coerceAtLeast(0.0) * 1000.0).toLong()
    val ms = totalMs % 1000
    val totalSec = totalMs / 1000
    val s = totalSec % 60
    val m = (totalSec / 60) % 60
    val h = totalSec / 3600
    return String.format(Locale.US, "%02d:%02d:%02d,%03d", h, m, s, ms)
}
