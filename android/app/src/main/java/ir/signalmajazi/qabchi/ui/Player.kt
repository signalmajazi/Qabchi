package ir.signalmajazi.qabchi.ui

import android.net.Uri
import android.view.SurfaceView
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.Pause
import androidx.compose.material.icons.rounded.PlayArrow
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.Slider
import androidx.compose.material3.SliderDefaults
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableLongStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.media3.common.MediaItem
import androidx.media3.common.Player
import androidx.media3.exoplayer.ExoPlayer
import kotlinx.coroutines.delay
import java.io.File

/**
 * پخش‌کنندهٔ سادهٔ صدا و ویدیو از فایل محلی با کنترل‌های فارسی.
 * برای ویدیو از SurfaceView و برای کنترل‌ها از Compose استفاده می‌کنیم.
 */
@Composable
fun QPlayer(file: File, isVideo: Boolean, modifier: Modifier = Modifier) {
    val context = androidx.compose.ui.platform.LocalContext.current
    val exo = remember(file.absolutePath) {
        ExoPlayer.Builder(context).build().apply {
            setMediaItem(MediaItem.fromUri(Uri.fromFile(file)))
            prepare()
            playWhenReady = true
        }
    }
    var playing by remember(exo) { mutableStateOf(false) }
    var posMs by remember(exo) { mutableLongStateOf(0L) }
    var durMs by remember(exo) { mutableLongStateOf(0L) }

    DisposableEffect(exo) {
        val listener = object : Player.Listener {
            override fun onIsPlayingChanged(isPlaying: Boolean) {
                playing = isPlaying
            }
        }
        exo.addListener(listener)
        onDispose {
            exo.removeListener(listener)
            exo.release()
        }
    }

    LaunchedEffect(exo) {
        while (true) {
            posMs = exo.currentPosition.coerceAtLeast(0L)
            val d = exo.duration
            durMs = if (d > 0) d else 0L
            delay(400)
        }
    }

    Column(
        modifier = modifier
            .fillMaxWidth()
            .clip(QShape)
            .background(QCard)
            .border(1.dp, QStroke, QShape)
            .padding(12.dp)
    ) {
        if (isVideo) {
            AndroidView(
                modifier = Modifier
                    .fillMaxWidth()
                    .aspectRatio(16f / 9f)
                    .clip(QShapeSm)
                    .background(Color.Black),
                factory = { ctx ->
                    SurfaceView(ctx).also { sv ->
                        exo.setVideoSurfaceView(sv)
                    }
                }
            )
        }
        Row(
            modifier = Modifier.fillMaxWidth().padding(top = 6.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            IconButton(onClick = {
                when {
                    exo.playbackState == Player.STATE_ENDED -> {
                        exo.seekTo(0)
                        exo.play()
                    }
                    exo.isPlaying -> exo.pause()
                    else -> exo.play()
                }
            }) {
                Icon(
                    imageVector = if (playing) Icons.Rounded.Pause else Icons.Rounded.PlayArrow,
                    contentDescription = if (playing) "توقف" else "پخش",
                    tint = QText
                )
            }
            Slider(
                value = posMs.toFloat(),
                onValueChange = { exo.seekTo(it.toLong()) },
                valueRange = 0f..maxOf(durMs, 1L).toFloat(),
                modifier = Modifier.weight(1f),
                colors = SliderDefaults.colors(
                    thumbColor = QViolet,
                    activeTrackColor = QViolet,
                    inactiveTrackColor = QCard2
                )
            )
        }
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween
        ) {
            Text(clockText(posMs / 1000.0), color = QMuted, fontSize = 11.sp)
            Text(clockText(durMs / 1000.0), color = QMuted, fontSize = 11.sp)
        }
        if (!isVideo) {
            Box(modifier = Modifier.fillMaxWidth().padding(top = 4.dp)) {
                Text(
                    text = file.name,
                    color = QMuted,
                    fontSize = 11.sp,
                    maxLines = 1
                )
            }
        }
    }
}
