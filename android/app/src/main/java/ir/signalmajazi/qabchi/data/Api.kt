package ir.signalmajazi.qabchi.data

import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.MultipartBody
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.RequestBody.Companion.asRequestBody
import okhttp3.RequestBody.Companion.toRequestBody
import org.json.JSONObject
import java.io.File
import java.io.IOException
import java.util.concurrent.TimeUnit

class ApiException(
    val errorCode: String,
    override val message: String,
    val httpCode: Int = 0
) : Exception(message)

fun Throwable.faMessage(): String = when (this) {
    is ApiException -> message
    else -> "خطای غیرمنتظره رخ داد. دوباره تلاش کنید."
}

data class ConfigPayload(val config: AppConfig, val raw: JSONObject)
data class AuthPayload(val token: String, val user: User, val config: AppConfig, val rawConfig: JSONObject)
data class MePayload(val user: User, val config: AppConfig, val rawConfig: JSONObject)
data class OtpPayload(val sent: Boolean, val expiresIn: Int, val length: Int, val testCode: String?)
data class JobCreated(val id: Int, val tool: String, val status: String)

object Api {
    const val BASE_URL = "https://qabchi.signalmajazi.ir/api/v1"
    private val JSON = "application/json; charset=utf-8".toMediaType()

    private val client: OkHttpClient = OkHttpClient.Builder()
        .connectTimeout(20, TimeUnit.SECONDS)
        .readTimeout(150, TimeUnit.SECONDS)
        .writeTimeout(180, TimeUnit.SECONDS)
        .build()

    private val uploadClient: OkHttpClient = OkHttpClient.Builder()
        .connectTimeout(30, TimeUnit.SECONDS)
        .readTimeout(300, TimeUnit.SECONDS)
        .writeTimeout(300, TimeUnit.SECONDS)
        .build()

    private fun url(path: String): String = BASE_URL + path

    private fun authedGet(path: String): Request.Builder {
        val b = Request.Builder().url(url(path)).header("Accept", "application/json").get()
        Session.token?.let { b.header("Authorization", "Bearer $it") }
        return b
    }

    private fun jsonPost(path: String, body: JSONObject, auth: Boolean): Request {
        val b = Request.Builder()
            .url(url(path))
            .post(body.toString().toRequestBody(JSON))
            .header("Accept", "application/json")
        if (auth) Session.token?.let { b.header("Authorization", "Bearer $it") }
        return b.build()
    }

    private fun parse(resp: okhttp3.Response): JSONObject {
        val text = resp.body?.string() ?: ""
        val json = try {
            JSONObject(text)
        } catch (e: Exception) {
            null
        }
        if (json == null) {
            throw ApiException("bad_response", "پاسخ نامعتبر از سرور دریافت شد (کد ${resp.code}).", resp.code)
        }
        if (!json.optBoolean("ok", false)) {
            val code = json.optString("error", "error")
            val msg = json.optString("message", "").ifBlank {
                if (resp.code == 401) "نشست شما منقضی شده است؛ دوباره وارد شوید."
                else "درخواست انجام نشد (کد ${resp.code})."
            }
            throw ApiException(code, msg, resp.code)
        }
        return json.optJSONObject("data") ?: JSONObject()
    }

    private suspend fun <T> ioCall(useClient: OkHttpClient = client, block: () -> T): T =
        withContext(Dispatchers.IO) {
            try {
                block()
            } catch (e: ApiException) {
                throw e
            } catch (e: IOException) {
                throw ApiException("offline", "اتصال به سرور برقرار نشد. اینترنت خود را بررسی کنید.", 0)
            }
        }

    suspend fun health(): Boolean = ioCall {
        val req = Request.Builder().url(url("/health")).get().build()
        client.newCall(req).execute().use { it.code == 200 }
    }

    suspend fun getConfig(): ConfigPayload = ioCall {
        val req = Request.Builder().url(url("/config")).get().header("Accept", "application/json").build()
        client.newCall(req).execute().use { resp ->
            val data = parse(resp)
            ConfigPayload(AppConfig.fromJson(data), data)
        }
    }

    suspend fun requestOtp(phone: String): OtpPayload = ioCall {
        val body = JSONObject().put("phone", phone)
        client.newCall(jsonPost("/auth/request", body, auth = false)).execute().use { resp ->
            val d = parse(resp)
            OtpPayload(
                sent = d.optBoolean("sent", true),
                expiresIn = d.optInt("expires_in", 120),
                length = d.optInt("length", 5),
                testCode = d.strOrNull("test_code")
            )
        }
    }

    suspend fun verifyOtp(phone: String, code: String): AuthPayload = ioCall {
        val body = JSONObject()
            .put("phone", phone)
            .put("code", code)
            .put("device_id", Session.deviceId)
            .put("device_name", "Android")
        client.newCall(jsonPost("/auth/verify", body, auth = false)).execute().use { resp ->
            val d = parse(resp)
            val rawCfg = d.objOrNull("config") ?: JSONObject()
            AuthPayload(
                token = d.optString("token", ""),
                user = User.from(d.objOrNull("user") ?: JSONObject()),
                config = AppConfig.fromJson(rawCfg),
                rawConfig = rawCfg
            )
        }
    }

    suspend fun me(): MePayload = ioCall {
        client.newCall(authedGet("/me").build()).execute().use { resp ->
            val d = parse(resp)
            val rawCfg = d.objOrNull("config") ?: JSONObject()
            MePayload(
                user = User.from(d.objOrNull("user") ?: JSONObject()),
                config = AppConfig.fromJson(rawCfg),
                rawConfig = rawCfg
            )
        }
    }

    suspend fun updateProfile(name: String): User = ioCall {
        val body = JSONObject().put("name", name)
        client.newCall(jsonPost("/me/profile", body, auth = true)).execute().use { resp ->
            val d = parse(resp)
            User.from(d.objOrNull("user") ?: JSONObject())
        }
    }

    suspend fun logout() {
        ioCall<Unit> {
            runCatching {
                client.newCall(jsonPost("/auth/logout", JSONObject(), auth = true)).execute().use { parse(it) }
            }
            Unit
        }
    }

    suspend fun jobs(): List<Job> = ioCall {
        client.newCall(authedGet("/ai/jobs").build()).execute().use { resp ->
            val d = parse(resp)
            d.optJSONArray("jobs")?.objects()?.map { Job.from(it) } ?: emptyList()
        }
    }

    suspend fun job(id: Int): Job = ioCall {
        client.newCall(authedGet("/ai/jobs/$id").build()).execute().use { resp ->
            val d = parse(resp)
            Job.from(d.objOrNull("job") ?: JSONObject())
        }
    }

    suspend fun createJob(
        tool: String,
        prompt: String,
        params: Map<String, String> = emptyMap(),
        upload: File? = null,
        uploadMime: String? = null
    ): JobCreated = ioCall(uploadClient) {
        val b = MultipartBody.Builder().setType(MultipartBody.FORM)
        b.addFormDataPart("tool", tool)
        if (prompt.isNotBlank()) b.addFormDataPart("prompt", prompt)
        for ((k, v) in params) {
            if (v.isNotBlank()) b.addFormDataPart(k, v)
        }
        if (upload != null) {
            val mime = uploadMime ?: guessMime(upload.name)
            b.addFormDataPart("file", upload.name, upload.asRequestBody(mime.toMediaType()))
        }
        val req = authedGet("/ai/jobs").post(b.build()).build()
        uploadClient.newCall(req).execute().use { resp ->
            val d = parse(resp)
            val j = d.objOrNull("job") ?: JSONObject()
            JobCreated(j.optInt("id", 0), j.optString("tool", tool), j.optString("status", "queued"))
        }
    }

    suspend fun downloadJobFile(jobId: Int, dest: File, kind: String = "output"): File =
        ioCall(uploadClient) {
            val req = authedGet("/ai/jobs/$jobId/file?kind=$kind").build()
            uploadClient.newCall(req).execute().use { resp ->
                if (!resp.isSuccessful) {
                    val text = resp.body?.string() ?: ""
                    val msg = try {
                        JSONObject(text).optString("message", "")
                    } catch (e: Exception) {
                        ""
                    }
                    throw ApiException(
                        "file_failed",
                        msg.ifBlank { "دریافت فایل خروجی ناموفق بود (کد ${resp.code})." },
                        resp.code
                    )
                }
                val body = resp.body ?: throw ApiException("file_failed", "فایل خروجی خالی است.", 0)
                dest.parentFile?.mkdirs()
                dest.outputStream().use { out -> body.byteStream().copyTo(out) }
                dest
            }
        }

    /** دریافت فایل خروجی با پسوند واقعی (از هدر Content-Disposition یا Content-Type) */
    suspend fun downloadJobOutput(jobId: Int, dir: File, base: String): File =
        ioCall(uploadClient) {
            val req = authedGet("/ai/jobs/$jobId/file?kind=output").build()
            uploadClient.newCall(req).execute().use { resp ->
                if (!resp.isSuccessful) {
                    val text = resp.body?.string() ?: ""
                    val msg = try {
                        JSONObject(text).optString("message", "")
                    } catch (e: Exception) {
                        ""
                    }
                    throw ApiException(
                        "file_failed",
                        msg.ifBlank { "دریافت فایل خروجی ناموفق بود (کد ${resp.code})." },
                        resp.code
                    )
                }
                val body = resp.body ?: throw ApiException("file_failed", "فایل خروجی خالی است.", 0)
                val cd = resp.header("Content-Disposition") ?: ""
                val headerName = Regex("filename=\"?([^\";]+)\"?").find(cd)?.groupValues?.getOrNull(1)?.trim() ?: ""
                var ext = headerName.substringAfterLast('.', "").lowercase()
                if (!ext.matches(Regex("[a-z0-9]{2,5}"))) {
                    ext = mimeToExt(resp.header("Content-Type") ?: "")
                }
                val dest = File(dir, "$base.$ext")
                dest.parentFile?.mkdirs()
                dest.outputStream().use { out -> body.byteStream().copyTo(out) }
                dest
            }
        }

    suspend fun event(name: String, meta: String = "") {
        ioCall<Unit> {
            runCatching {
                val body = JSONObject().put("name", name)
                if (meta.isNotBlank()) body.put("meta", meta)
                client.newCall(jsonPost("/events", body, auth = Session.loggedIn)).execute().close()
            }
            Unit
        }
    }
}

fun guessMime(name: String): String = when (name.substringAfterLast('.', "").lowercase()) {
    "jpg", "jpeg" -> "image/jpeg"
    "png" -> "image/png"
    "webp" -> "image/webp"
    "gif" -> "image/gif"
    "mp3" -> "audio/mpeg"
    "wav" -> "audio/wav"
    "m4a" -> "audio/mp4"
    "ogg" -> "audio/ogg"
    "aac" -> "audio/aac"
    "flac" -> "audio/flac"
    "mp4" -> "video/mp4"
    "mov" -> "video/quicktime"
    "webm" -> "video/webm"
    "mkv" -> "video/x-matroska"
    "3gp" -> "video/3gpp"
    else -> "application/octet-stream"
}

fun mimeToExt(mime: String): String {
    val m = mime.substringBefore(';').trim().lowercase()
    return when (m) {
        "image/png" -> "png"
        "image/jpeg", "image/jpg" -> "jpg"
        "image/webp" -> "webp"
        "audio/mpeg", "audio/mp3" -> "mp3"
        "audio/wav", "audio/x-wav", "audio/wave" -> "wav"
        "audio/mp4", "audio/x-m4a", "audio/m4a" -> "m4a"
        "audio/ogg" -> "ogg"
        "audio/aac" -> "aac"
        "audio/flac" -> "flac"
        "video/mp4" -> "mp4"
        "video/webm" -> "webm"
        "video/quicktime" -> "mov"
        "video/x-matroska" -> "mkv"
        "video/3gpp" -> "3gp"
        "application/zip" -> "zip"
        "text/plain" -> "txt"
        "application/json" -> "json"
        else -> "bin"
    }
}
