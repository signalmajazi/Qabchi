package ir.signalmajazi.qabchi.ui.screens

import android.graphics.Bitmap
import android.graphics.Canvas
import android.graphics.ColorMatrix
import android.graphics.ColorMatrixColorFilter
import android.graphics.Matrix
import android.graphics.Paint
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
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
import androidx.compose.material.icons.rounded.Flip
import androidx.compose.material.icons.rounded.Refresh
import androidx.compose.material.icons.rounded.RotateRight
import androidx.compose.material.icons.rounded.Share
import androidx.compose.material.icons.rounded.UploadFile
import androidx.compose.material3.Icon
import androidx.compose.material3.Slider
import androidx.compose.material3.SliderDefaults
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.ColorFilter
import androidx.compose.ui.graphics.asImageBitmap
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import ir.signalmajazi.qabchi.data.LocalFiles
import ir.signalmajazi.qabchi.data.Session
import ir.signalmajazi.qabchi.ui.ChoiceChips
import ir.signalmajazi.qabchi.ui.EmptyBlock
import ir.signalmajazi.qabchi.ui.ErrorBanner
import ir.signalmajazi.qabchi.ui.GlassCard
import ir.signalmajazi.qabchi.ui.GradientButton
import ir.signalmajazi.qabchi.ui.LocalMedia
import ir.signalmajazi.qabchi.ui.NoteBox
import ir.signalmajazi.qabchi.ui.QBadgeIcon
import ir.signalmajazi.qabchi.ui.QCard2
import ir.signalmajazi.qabchi.ui.QCyan
import ir.signalmajazi.qabchi.ui.QMuted
import ir.signalmajazi.qabchi.ui.QPink
import ir.signalmajazi.qabchi.ui.QShapeSm
import ir.signalmajazi.qabchi.ui.QText
import ir.signalmajazi.qabchi.ui.QTopBar
import ir.signalmajazi.qabchi.ui.QViolet
import ir.signalmajazi.qabchi.ui.SoftButton
import ir.signalmajazi.qabchi.ui.decodeSampled
import ir.signalmajazi.qabchi.ui.shareFile
import ir.signalmajazi.qabchi.ui.sizeText
import ir.signalmajazi.qabchi.ui.toolIcon
import ir.signalmajazi.qabchi.ui.toolTint
import ir.signalmajazi.qabchi.ui.toolKindOf
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.io.File
import java.util.Locale

private val EDIT_IMAGE_EXTS = setOf("png", "jpg", "jpeg", "webp")

@Composable
fun ImageEditorScreen(onBack: () -> Unit) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()

    var file by remember { mutableStateOf(LocalMedia.image ?: LocalMedia.lastEditedImage) }
    var pickError by remember { mutableStateOf<String?>(null) }
    var source by remember { mutableStateOf<Bitmap?>(null) }
    var loadError by remember { mutableStateOf<String?>(null) }

    // تنظیمات فیلتر روی دستگاه
    var brightness by remember { mutableStateOf(0f) }      // -100..100
    var contrast by remember { mutableStateOf(1f) }        // 0.5..2
    var saturation by remember { mutableStateOf(1f) }      // 0..2
    var preset by remember { mutableStateOf("none") }      // none | gray | sepia | invert
    var rotation by remember { mutableStateOf(0) }         // 0 | 90 | 180 | 270
    var flipH by remember { mutableStateOf(false) }

    var notice by remember { mutableStateOf<String?>(null) }
    var saving by remember { mutableStateOf(false) }
    var saved by remember { mutableStateOf<File?>(null) }

    var inlineTool by remember { mutableStateOf<String?>(null) }

    val picker = rememberFilePicker("img") { f ->
        when {
            f == null -> pickError = "خواندن فایل انتخاب‌شده ممکن نشد."
            f.extension.lowercase(Locale.ROOT) !in EDIT_IMAGE_EXTS ->
                pickError = "فقط تصویر PNG، JPG یا WebP مجاز است."
            else -> {
                pickError = null
                LocalMedia.image = f
                file = f
                notice = null
                saved = null
            }
        }
    }

    LaunchedEffect(file?.absolutePath) {
        val f = file
        source = null
        loadError = null
        if (f != null && f.exists()) {
            val b = withContext(Dispatchers.IO) { decodeSampled(f, maxDim = 1600) }
            if (b == null) loadError = "خواندن تصویر ممکن نشد. شاید فایل خراب یا با فرمت ناشناس است."
            source = b
        }
    }

    // میان‌بر ابزار هوش مصنوعی تصویر با همان عکس
    val toolSlug = inlineTool
    if (toolSlug != null) {
        ToolScreen(
            slug = toolSlug,
            onBack = { inlineTool = null },
            onOpenJob = { inlineTool = null },
            initialFile = file
        )
        return
    }

    val editTools = listOf("image_edit", "background_remove", "upscale")
        .filter { s -> Session.config?.tools?.any { it.slug == s } == true }

    Column(modifier = Modifier.fillMaxSize()) {
        QTopBar(
            title = "ویرایش عکس",
            onBack = onBack,
            sub = "فیلتر، چرخش و ابزارهای هوش مصنوعی تصویر"
        )
        Column(
            modifier = Modifier
                .fillMaxSize()
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 16.dp, vertical = 8.dp)
        ) {
            val f = file
            val src = source
            if (f == null || !f.exists()) {
                GlassCard {
                    EmptyBlock(
                        title = "هنوز عکسی انتخاب نشده",
                        sub = "از حافظهٔ گوشی یک عکس انتخاب کن تا ویرایش شود."
                    )
                    Spacer(Modifier.height(10.dp))
                    SoftButton(
                        text = "انتخاب عکس",
                        onClick = { pickError = null; picker("image/*") },
                        icon = Icons.Rounded.UploadFile,
                        modifier = Modifier.fillMaxWidth()
                    )
                }
                if (pickError != null) {
                    Spacer(Modifier.height(8.dp))
                    ErrorBanner(pickError)
                }
                Spacer(Modifier.height(12.dp))
                NoteBox("ویرایش‌های رنگ و چرخش روی خود گوشی انجام می‌شود و به اینترنت نیازی ندارد.")
            } else {
                // پیش‌نمایش زنده
                GlassCard(color = QCard2) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text(f.name, color = QText, fontSize = 12.5.sp, fontWeight = FontWeight.Bold, maxLines = 1)
                            Text(sizeText(f.length()), color = QMuted, fontSize = 11.sp)
                        }
                        SoftButton(
                            text = "تغییر عکس",
                            onClick = { pickError = null; picker("image/*") }
                        )
                    }
                    Spacer(Modifier.height(10.dp))
                    val previewBmp = if (preset == "none" && brightness == 0f && contrast == 1f && saturation == 1f) src else previewOf(src)
                    if (loadError != null) {
                        ErrorBanner(loadError)
                    } else if (previewBmp != null) {
                        val filter = if (preset == "none" && brightness == 0f && contrast == 1f && saturation == 1f) {
                            null
                        } else {
                            ColorFilter.colorMatrix(androidx.compose.ui.graphics.ColorMatrix(colorMatrixFor(preset, brightness, contrast, saturation)))
                        }
                        Image(
                            bitmap = previewBmp.asImageBitmap(),
                            contentDescription = null,
                            modifier = Modifier
                                .fillMaxWidth()
                                .height(280.dp)
                                .clip(QShapeSm)
                                .graphicsLayer(
                                    rotationZ = rotation.toFloat(),
                                    scaleX = if (flipH) -1f else 1f,
                                    scaleY = 1f
                                ),
                            contentScale = ContentScale.Fit,
                            colorFilter = filter
                        )
                    } else {
                        Text("در حال آماده‌سازی پیش‌نمایش…", color = QMuted, fontSize = 12.sp)
                    }
                }
                if (pickError != null) {
                    Spacer(Modifier.height(8.dp))
                    ErrorBanner(pickError)
                }
                Spacer(Modifier.height(12.dp))

                // فیلترهای آماده
                SectionLabel("فیلتر")
                ChoiceChips(
                    options = listOf(
                        "none" to "بدون فیلتر",
                        "gray" to "سیاه‌وسفید",
                        "sepia" to "قدیمی",
                        "invert" to "منفی"
                    ),
                    selected = preset,
                    onSelect = { preset = it }
                )
                Spacer(Modifier.height(10.dp))

                // تنظیم‌های دقیق رنگ
                GlassCard {
                    SliderRow(
                        label = "روشنایی",
                        valueText = "${brightness.toInt().let { ir.signalmajazi.qabchi.ui.faDigits(it) }}",
                        value = brightness,
                        range = -100f..100f,
                        onChange = { brightness = it }
                    )
                    SliderRow(
                        label = "کنتراست",
                        valueText = String.format(Locale.US, "%.2f", contrast),
                        value = contrast,
                        range = 0.5f..2f,
                        onChange = { contrast = it }
                    )
                    SliderRow(
                        label = "اشباع رنگ",
                        valueText = String.format(Locale.US, "%.2f", saturation),
                        value = saturation,
                        range = 0f..2f,
                        onChange = { saturation = it }
                    )
                }
                Spacer(Modifier.height(12.dp))

                // چرخش و آینه
                SectionLabel("چرخش و جهت")
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    SoftButton(
                        text = "چرخش ۹۰ درجه",
                        onClick = { rotation = (rotation + 90) % 360 },
                        icon = Icons.Rounded.RotateRight,
                        modifier = Modifier.weight(1f)
                    )
                    SoftButton(
                        text = if (flipH) "آینه‌شده" else "آینه افقی",
                        onClick = { flipH = !flipH },
                        icon = Icons.Rounded.Flip,
                        modifier = Modifier.weight(1f)
                    )
                }
                Spacer(Modifier.height(8.dp))
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    SoftButton(
                        text = "بازنشانی تنظیم‌ها",
                        onClick = {
                            brightness = 0f; contrast = 1f; saturation = 1f
                            preset = "none"; rotation = 0; flipH = false
                            notice = null; saved = null
                        },
                        icon = Icons.Rounded.Refresh,
                        modifier = Modifier.weight(1f)
                    )
                }
                Spacer(Modifier.height(12.dp))

                GradientButton(
                    text = if (saving) "در حال ذخیره…" else "ذخیرهٔ عکس ویرایش‌شده",
                    onClick = {
                        if (src == null || saving) return@GradientButton
                        saving = true
                        notice = null
                        scope.launch {
                            val out = withContext(Dispatchers.IO) {
                                applyAndSave(
                                    context = context,
                                    src = src,
                                    preset = preset,
                                    brightness = brightness,
                                    contrast = contrast,
                                    saturation = saturation,
                                    rotation = rotation,
                                    flipH = flipH
                                )
                            }
                            saving = false
                            if (out != null) {
                                saved = out
                                LocalMedia.lastEditedImage = out
                                notice = "عکس ویرایش‌شده در پوشهٔ خروجی قابچی ذخیره شد."
                            } else {
                                notice = "ذخیرهٔ عکس ممکن نشد. دوباره تلاش کن."
                            }
                        }
                    },
                    enabled = src != null && !saving,
                    loading = saving,
                    modifier = Modifier.fillMaxWidth()
                )

                val outFile = saved
                if (outFile != null && outFile.exists()) {
                    Spacer(Modifier.height(10.dp))
                    SoftButton(
                        text = "ذخیره در گالری / اشتراک‌گذاری",
                        onClick = { shareFile(context, outFile) },
                        icon = Icons.Rounded.Share,
                        modifier = Modifier.fillMaxWidth()
                    )
                }
                if (notice != null) {
                    Spacer(Modifier.height(8.dp))
                    NoteBox(notice!!)
                }

                // ابزارهای هوش مصنوعی تصویر (روی سرور قابچی)
                if (editTools.isNotEmpty()) {
                    Spacer(Modifier.height(16.dp))
                    SectionLabel("ابزارهای هوش مصنوعی تصویر")
                    editTools.forEach { s ->
                        val kind = toolKindOf(s)
                        GlassCard(
                            onClick = { inlineTool = s },
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                QBadgeIcon(toolIcon(s, kind), toolTint(s, kind))
                                Spacer(Modifier.width(12.dp))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(
                                        toolTitleOf(s),
                                        color = QText,
                                        fontSize = 13.sp,
                                        fontWeight = FontWeight.Bold
                                    )
                                    Text(
                                        when (s) {
                                            "image_edit" -> "ویرایش هوشمند عکس با دستور متنی"
                                            "background_remove" -> "حذف پس‌زمینهٔ عکس"
                                            "upscale" -> "بزرگ‌کردن و افزایش کیفیت عکس"
                                            else -> "پردازش هوش مصنوعی تصویر"
                                        },
                                        color = QMuted,
                                        fontSize = 11.5.sp,
                                        lineHeight = 17.sp
                                    )
                                }
                            }
                        }
                        Spacer(Modifier.height(8.dp))
                    }
                    NoteBox(
                        "این ابزارها روی سرور قابچی پردازش می‌شوند و کردیت فقط وقتی از پنل مدیریت فعال شود مصرف می‌شود.",
                        color = QCyan
                    )
                }
            }
            Spacer(Modifier.height(24.dp))
        }
    }
}

@Composable
private fun SliderRow(
    label: String,
    valueText: String,
    value: Float,
    range: ClosedFloatingPointRange<Float>,
    onChange: (Float) -> Unit
) {
    Column(modifier = Modifier.fillMaxWidth()) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Text(label, color = QText, fontSize = 12.sp, fontWeight = FontWeight.Medium, modifier = Modifier.weight(1f))
            Text(valueText, color = QMuted, fontSize = 11.sp)
        }
        Slider(
            value = value,
            onValueChange = onChange,
            valueRange = range,
            colors = SliderDefaults.colors(
                thumbColor = QViolet,
                activeTrackColor = QViolet,
                inactiveTrackColor = QCard2
            )
        )
    }
}

/** ساخت ماتریس رنگ برای پیش‌نمایش زنده (نمونه‌برداری‌شده از همان فرمول ذخیره) */
private fun colorMatrixFor(preset: String, brightness: Float, contrast: Float, saturation: Float): FloatArray {
    val m = android.graphics.ColorMatrix()
    val b = brightness * 2.55f
    val c = contrast
    val t = (-0.5f * c + 0.5f) * 255f + b

    // اشباع
    val sat = ColorMatrix()
    sat.setSaturation(saturation)

    when (preset) {
        "gray" -> {
            val g = ColorMatrix(); g.setSaturation(0f); m.postConcat(g)
        }
        "sepia" -> {
            val s = ColorMatrix(
                floatArrayOf(
                    0.393f, 0.769f, 0.189f, 0f, 0f,
                    0.349f, 0.686f, 0.168f, 0f, 0f,
                    0.272f, 0.534f, 0.131f, 0f, 0f,
                    0f, 0f, 0f, 1f, 0f
                )
            )
            m.postConcat(s)
        }
        "invert" -> {
            val i = ColorMatrix(
                floatArrayOf(
                    -1f, 0f, 0f, 0f, 255f,
                    0f, -1f, 0f, 0f, 255f,
                    0f, 0f, -1f, 0f, 255f,
                    0f, 0f, 0f, 1f, 0f
                )
            )
            m.postConcat(i)
        }
    }
    m.postConcat(sat)
    val bright = ColorMatrix(
        floatArrayOf(
            c, 0f, 0f, 0f, t,
            0f, c, 0f, 0f, t,
            0f, 0f, c, 0f, t,
            0f, 0f, 0f, 1f, 0f
        )
    )
    m.postConcat(bright)
    return m.array
}

/** پیش‌نمایش کوچک‌شده بدون اعمال رنگ (رنگ با ColorFilter می‌آید) */
private fun previewOf(src: Bitmap?): Bitmap? = src

/** اعمال نهایی فیلتر و چرخش روی بیت‌مپ و ذخیرهٔ فایل */
private fun applyAndSave(
    context: android.content.Context,
    src: Bitmap,
    preset: String,
    brightness: Float,
    contrast: Float,
    saturation: Float,
    rotation: Int,
    flipH: Boolean
): File? {
    return try {
        val w = src.width
        val h = src.height
        val rotated = rotation == 90 || rotation == 270
        val outW = if (rotated) h else w
        val outH = if (rotated) w else h

        val out = Bitmap.createBitmap(outW, outH, Bitmap.Config.ARGB_8888)
        val canvas = Canvas(out)

        val mat = Matrix()
        mat.postRotate(rotation.toFloat(), w / 2f, h / 2f)
        if (flipH) mat.postScale(-1f, 1f, w / 2f, h / 2f)
        // پس از چرخش، جابه‌جایی مرکز به مرکز تصویر خروجی
        mat.postTranslate((outW - w) / 2f, (outH - h) / 2f)

        val paint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
            colorFilter = ColorMatrixColorFilter(colorMatrixFor(preset, brightness, contrast, saturation))
        }
        canvas.drawBitmap(src, mat, paint)

        val dir = LocalFiles.exportsDir(context)
        val ext = "jpg"
        val file = File(dir, LocalFiles.safeName("qabchi_edit", ext))
        file.outputStream().use { os ->
            out.compress(Bitmap.CompressFormat.JPEG, 92, os)
        }
        out.recycle()
        file
    } catch (e: Exception) {
        null
    } catch (e: OutOfMemoryError) {
        null
    }
}
