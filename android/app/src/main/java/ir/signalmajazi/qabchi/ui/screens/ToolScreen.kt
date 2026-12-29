package ir.signalmajazi.qabchi.ui.screens

import androidx.compose.foundation.layout.Arrangement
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
import androidx.compose.material.icons.rounded.GraphicEq
import androidx.compose.material.icons.rounded.Image
import androidx.compose.material.icons.rounded.Movie
import androidx.compose.material.icons.rounded.UploadFile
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
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import ir.signalmajazi.qabchi.data.Api
import ir.signalmajazi.qabchi.data.Session
import ir.signalmajazi.qabchi.data.faMessage
import ir.signalmajazi.qabchi.ui.ChoiceChips
import ir.signalmajazi.qabchi.ui.ErrorBanner
import ir.signalmajazi.qabchi.ui.GlassCard
import ir.signalmajazi.qabchi.ui.GradientButton
import ir.signalmajazi.qabchi.ui.NoteBox
import ir.signalmajazi.qabchi.ui.Pill
import ir.signalmajazi.qabchi.ui.QBadgeIcon
import ir.signalmajazi.qabchi.ui.QCard2
import ir.signalmajazi.qabchi.ui.QField
import ir.signalmajazi.qabchi.ui.QMuted
import ir.signalmajazi.qabchi.ui.QText
import ir.signalmajazi.qabchi.ui.QTopBar
import ir.signalmajazi.qabchi.ui.QViolet
import ir.signalmajazi.qabchi.ui.SoftButton
import ir.signalmajazi.qabchi.ui.faDigits
import ir.signalmajazi.qabchi.ui.sizeText
import ir.signalmajazi.qabchi.ui.toolIcon
import ir.signalmajazi.qabchi.ui.toolKindLabel
import ir.signalmajazi.qabchi.ui.toolTint
import kotlinx.coroutines.launch
import java.io.File

// فهرست پسوندهای مجاز هر نوع، مطابق whitelist سرور
private val IMAGE_EXT = setOf("png", "jpg", "jpeg", "webp")
private val AUDIO_EXT = setOf("mp3", "wav", "m4a", "ogg", "aac", "flac")
private val AV_EXT = AUDIO_EXT + setOf("mp4", "mov", "webm", "mkv", "3gp")

private val TRANSLATE_OPTIONS = listOf(
    "" to "فقط متن",
    "fa" to "ترجمه به فارسی",
    "en" to "ترجمه به انگلیسی"
)

private val LANG_OPTIONS = listOf(
    "" to "تشخیص خودکار",
    "fa" to "فارسی",
    "en" to "انگلیسی"
)

private val TARGET_OPTIONS = listOf(
    "fa" to "فارسی",
    "en" to "انگلیسی"
)

private val VOICE_OPTIONS = listOf(
    "alloy" to "Alloy",
    "echo" to "Echo",
    "fable" to "Fable",
    "onyx" to "Onyx",
    "nova" to "Nova",
    "shimmer" to "Shimmer"
)

private val SIZE_OPTIONS = listOf(
    "1024x1024" to "مربع",
    "1024x1536" to "عمودی",
    "1536x1024" to "افقی"
)

@Composable
fun ToolScreen(
    slug: String,
    onBack: () -> Unit,
    onOpenJob: (Int) -> Unit,
    initialFile: File? = null
) {
    val tool = Session.config?.tools?.firstOrNull { it.slug == slug }
    val kind = tool?.kind ?: toolKindOf(slug)
    val title = tool?.title ?: slug
    val desc = tool?.description ?: ""
    val tint = toolTint(slug, kind)
    val scope = rememberCoroutineScope()

    var prompt by remember { mutableStateOf("") }
    var translateTo by remember { mutableStateOf("") }
    var language by remember { mutableStateOf("") }
    var targetLang by remember { mutableStateOf("fa") }
    var size by remember { mutableStateOf(SIZE_OPTIONS.first().first) }
    var voice by remember { mutableStateOf(VOICE_OPTIONS.first().first) }
    var picked by remember { mutableStateOf<File?>(initialFile) }
    var pickError by remember { mutableStateOf<String?>(null) }
    var error by remember { mutableStateOf<String?>(null) }
    var submitting by remember { mutableStateOf(false) }

    val needImage = kind == "image_edit" || kind == "image_gen"
    val needAudio = kind == "audio_edit"
    val needAv = kind == "stt"
    val fileRequired = kind in setOf("stt", "image_edit", "audio_edit")
    val promptRequired = kind in setOf("text", "image_gen", "tts", "video_gen")
    val showPrompt = kind != "stt" && kind != "audio_edit" &&
        !(kind == "image_edit" && slug != "image_edit")

    val pickImage = rememberFilePicker("img") { f ->
        if (f == null) {
            pickError = "خواندن فایل انتخاب‌شده ممکن نشد."
        } else if (f.extension.lowercase() !in IMAGE_EXT) {
            pickError = "فقط تصویر PNG، JPG یا WebP مجاز است."
        } else {
            pickError = null
            picked = f
        }
    }
    val pickAudio = rememberFilePicker("aud") { f ->
        if (f == null) {
            pickError = "خواندن فایل انتخاب‌شده ممکن نشد."
        } else if (f.extension.lowercase() !in AUDIO_EXT) {
            pickError = "فقط فایل صوتی MP3، WAV، M4A، OGG، AAC یا FLAC مجاز است."
        } else {
            pickError = null
            picked = f
        }
    }
    val pickAv = rememberFilePicker("av") { f ->
        if (f == null) {
            pickError = "خواندن فایل انتخاب‌شده ممکن نشد."
        } else if (f.extension.lowercase() !in AV_EXT) {
            pickError = "فقط فایل صوتی یا ویدیویی مجاز است (MP3، WAV، M4A، OGG، MP4، MOV و…)."
        } else {
            pickError = null
            picked = f
        }
    }

    val ready = (!fileRequired || picked != null) &&
        (!promptRequired || prompt.trim().isNotEmpty()) &&
        !submitting

    Column(modifier = Modifier.fillMaxSize()) {
        QTopBar(title = title, onBack = onBack, sub = toolKindLabel(kind))
        Column(
            modifier = Modifier
                .fillMaxSize()
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 16.dp, vertical = 8.dp)
        ) {
            GlassCard {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    QBadgeIcon(toolIcon(slug, kind), tint)
                    Spacer(Modifier.width(12.dp))
                    Column(modifier = Modifier.weight(1f)) {
                        Text(title, color = QText, fontSize = 15.sp, fontWeight = FontWeight.Bold)
                        if (desc.isNotBlank()) {
                            Spacer(Modifier.height(2.dp))
                            Text(desc, color = QMuted, fontSize = 12.sp, lineHeight = 18.sp)
                        }
                    }
                }
                Spacer(Modifier.height(10.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                    Pill(toolKindLabel(kind), tint)
                    val cost = tool?.creditCost ?: 0
                    if (cost > 0) Pill("${faDigits(cost)} کردیت", QViolet)
                    val lim = tool?.dailyLimit ?: 0
                    if (lim > 0) Pill("سقف روزانه ${faDigits(lim)}", QMuted)
                }
            }

            Spacer(Modifier.height(12.dp))

            // انتخاب فایل ورودی
            if (fileRequired || (kind == "video_gen")) {
                SectionLabel(
                    when {
                        needAv -> "فایل صوتی یا ویدیو"
                        needImage -> "تصویر ورودی"
                        needAudio -> "فایل صوتی ورودی"
                        else -> "تصویر مرجع (اختیاری)"
                    }
                )
                val current = picked
                if (current != null) {
                    GlassCard(color = ir.signalmajazi.qabchi.ui.QCard2) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            androidx.compose.material3.Icon(
                                imageVector = when {
                                    needAudio -> Icons.Rounded.GraphicEq
                                    needAv -> Icons.Rounded.Movie
                                    else -> Icons.Rounded.Image
                                },
                                contentDescription = null,
                                tint = tint,
                                modifier = Modifier.size(24.dp)
                            )
                            Spacer(Modifier.width(10.dp))
                            Column(modifier = Modifier.weight(1f)) {
                                Text(current.name, color = QText, fontSize = 12.5.sp, maxLines = 1)
                                Text(sizeText(current.length()), color = QMuted, fontSize = 11.sp)
                            }
                            SoftButton(
                                text = "تغییر",
                                onClick = {
                                    pickError = null
                                    when {
                                        needAudio -> pickAudio("audio/*")
                                        needAv -> pickAv("video/*")
                                        else -> pickImage("image/*")
                                    }
                                }
                            )
                        }
                    }
                } else {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(8.dp)
                    ) {
                        when {
                            needAv -> {
                                SoftButton(
                                    text = "انتخاب صدا",
                                    onClick = { pickError = null; pickAv("audio/*") },
                                    icon = Icons.Rounded.GraphicEq,
                                    modifier = Modifier.weight(1f)
                                )
                                SoftButton(
                                    text = "انتخاب ویدیو",
                                    onClick = { pickError = null; pickAv("video/*") },
                                    icon = Icons.Rounded.Movie,
                                    modifier = Modifier.weight(1f)
                                )
                            }
                            needAudio -> SoftButton(
                                text = "انتخاب فایل صوتی",
                                onClick = { pickError = null; pickAudio("audio/*") },
                                icon = Icons.Rounded.UploadFile,
                                modifier = Modifier.fillMaxWidth()
                            )
                            else -> SoftButton(
                                text = "انتخاب تصویر",
                                onClick = { pickError = null; pickImage("image/*") },
                                icon = Icons.Rounded.UploadFile,
                                modifier = Modifier.fillMaxWidth()
                            )
                        }
                    }
                }
                if (pickError != null) {
                    Spacer(Modifier.height(8.dp))
                    ErrorBanner(pickError)
                }
                Spacer(Modifier.height(12.dp))
            }

            // گزینه‌های خاص هر ابزار
            when (kind) {
                "stt" -> {
                    SectionLabel("خروجی ترجمه")
                    ChoiceChips(TRANSLATE_OPTIONS, translateTo, { translateTo = it })
                    Spacer(Modifier.height(10.dp))
                    SectionLabel("زبان گفتار (اختیاری)")
                    ChoiceChips(LANG_OPTIONS, language, { language = it })
                    Spacer(Modifier.height(4.dp))
                    NoteBox("فایل صوتی یا ویدیو به متن تبدیل می‌شود و در صورت انتخاب، ترجمهٔ فارسی یا انگلیسی هم اضافه می‌شود. پردازش روی سرور قابچی انجام می‌شود.")
                    Spacer(Modifier.height(12.dp))
                }
                "text" -> if (slug == "translate") {
                    SectionLabel("زبان مقصد")
                    ChoiceChips(TARGET_OPTIONS, targetLang, { targetLang = it })
                    Spacer(Modifier.height(10.dp))
                }
                "tts" -> {
                    SectionLabel("صدای گوینده")
                    ChoiceChips(VOICE_OPTIONS, voice, { voice = it })
                    Spacer(Modifier.height(10.dp))
                }
                "image_gen" -> {
                    SectionLabel("نسبت تصویر")
                    ChoiceChips(SIZE_OPTIONS, size, { size = it })
                    Spacer(Modifier.height(10.dp))
                }
                "video_gen" -> {
                    SectionLabel("نسبت تصویر")
                    ChoiceChips(SIZE_OPTIONS, size, { size = it })
                    Spacer(Modifier.height(10.dp))
                }
            }

            // کادر متن/فرمان
            if (showPrompt) {
                SectionLabel(
                    when (kind) {
                        "text" -> if (slug == "translate") "متن برای ترجمه" else "پیام یا پرسش شما"
                        "tts" -> "متنی که باید خوانده شود"
                        "image_gen" -> "توصیف تصویری که می‌خواهی"
                        "image_edit" -> "چه تغییری روی عکس اعمال شود؟"
                        "video_gen" -> "توصیف ویدیوی مورد نظر"
                        else -> "توضیح (اختیاری)"
                    }
                )
                QField(
                    value = prompt,
                    onChange = { prompt = it.take(2000) },
                    label = when (kind) {
                        "image_gen", "video_gen" -> "مثلاً: غروب آفتاب روی ساحل، سینمایی…"
                        "tts" -> "متن را اینجا بنویس…"
                        "image_edit" -> "مثلاً: پس‌زمینه را آبی کن…"
                        else -> "متن خود را بنویس…"
                    },
                    singleLine = false,
                    minLines = if (kind == "text" || kind == "tts" || kind == "image_gen" || kind == "video_gen") 4 else 2
                )
                Spacer(Modifier.height(12.dp))
            }

            if (error != null) {
                ErrorBanner(error)
                Spacer(Modifier.height(10.dp))
            }

            GradientButton(
                text = "شروع پردازش هوش مصنوعی",
                loading = submitting,
                enabled = ready,
                onClick = {
                    if (!ready) return@GradientButton
                    submitting = true
                    error = null
                    val params = LinkedHashMap<String, String>()
                    when (kind) {
                        "stt" -> {
                            if (translateTo.isNotBlank()) params["translate_to"] = translateTo
                            if (language.isNotBlank()) params["language"] = language
                        }
                        "text" -> if (slug == "translate") params["target_lang"] = targetLang
                        "tts" -> params["voice"] = voice
                        "image_gen", "video_gen" -> params["size"] = size
                    }
                    val upload = picked
                    scope.launch {
                        try {
                            val created = Api.createJob(
                                tool = slug,
                                prompt = prompt.trim(),
                                params = params,
                                upload = upload,
                                uploadMime = null
                            )
                            submitting = false
                            onOpenJob(created.id)
                        } catch (e: Exception) {
                            error = e.faMessage()
                            submitting = false
                        }
                    }
                }
            )
            Spacer(Modifier.height(8.dp))
            Text(
                "پس از شروع، کار به سرور قابچی ارسال و نتیجه در بخش «کارها» و همین صفحه نمایش داده می‌شود. در صورت خطا، کردیت مصرف‌شده برمی‌گردد.",
                color = QMuted,
                fontSize = 11.sp,
                lineHeight = 17.sp
            )
            Spacer(Modifier.height(24.dp))
        }
    }
}

@Composable
fun SectionLabel(text: String) {
    Text(
        text = text,
        color = QText,
        fontSize = 13.sp,
        fontWeight = FontWeight.Bold,
        modifier = Modifier.padding(bottom = 6.dp)
    )
}
