package ir.signalmajazi.qabchi.ui

import android.graphics.Bitmap
import android.graphics.BitmapFactory
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.size
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.asImageBitmap
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import java.io.File

/** خواندن تصویر از فایل با کاهش اندازه تا سقف مشخص (برای جلوگیری از مصرف زیاد حافظه) */
fun decodeSampled(file: File, maxDim: Int = 2048): Bitmap? {
    return try {
        val bounds = BitmapFactory.Options().apply { inJustDecodeBounds = true }
        BitmapFactory.decodeFile(file.absolutePath, bounds)
        val w = bounds.outWidth
        val h = bounds.outHeight
        var sample = 1
        if (w > 0 && h > 0) {
            while (w / sample > maxDim || h / sample > maxDim) sample *= 2
        }
        val opts = BitmapFactory.Options().apply { inSampleSize = sample }
        BitmapFactory.decodeFile(file.absolutePath, opts)
    } catch (e: Exception) {
        null
    } catch (e: OutOfMemoryError) {
        null
    }
}

/** نمایش تصویر از فایل محلی با بارگذاری غیرهمزمان و کاهش اندازه */
@Composable
fun FileImage(file: File, modifier: Modifier = Modifier, contentScale: ContentScale = ContentScale.Fit) {
    var bmp by remember(file.absolutePath, file.lastModified()) { mutableStateOf<Bitmap?>(null) }
    var failed by remember(file.absolutePath, file.lastModified()) { mutableStateOf(false) }
    LaunchedEffect(file.absolutePath, file.lastModified()) {
        val b = withContext(Dispatchers.IO) { decodeSampled(file) }
        bmp = b
        failed = b == null
    }
    Box(modifier = modifier.background(QCard2), contentAlignment = Alignment.Center) {
        val b = bmp
        if (b != null) {
            Image(
                bitmap = b.asImageBitmap(),
                contentDescription = null,
                modifier = Modifier.fillMaxSize(),
                contentScale = contentScale
            )
        } else if (failed) {
            Text("نمایش تصویر ممکن نشد.", color = QMuted, fontSize = 12.sp)
        } else {
            CircularProgressIndicator(
                modifier = Modifier.size(24.dp),
                color = QViolet,
                strokeWidth = 2.dp
            )
        }
    }
}
