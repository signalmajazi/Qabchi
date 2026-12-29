package ir.qabchi.editor.data

import org.json.JSONObject

data class Announcement(val id: Int, val title: String, val body: String) {
    companion object {
        fun from(o: JSONObject) = Announcement(
            id = o.optInt("id", 0),
            title = o.optString("title", ""),
            body = o.optString("body", "")
        )
    }
}

data class AiTool(
    val slug: String,
    val title: String,
    val description: String,
    val kind: String,
    val creditCost: Int,
    val dailyLimit: Int?
) {
    companion object {
        fun from(o: JSONObject) = AiTool(
            slug = o.optString("slug", ""),
            title = o.optString("title", ""),
            description = o.optString("description", ""),
            kind = o.optString("kind", "text"),
            creditCost = o.optInt("credit_cost", 0),
            dailyLimit = if (o.isNull("daily_limit")) null else o.optInt("daily_limit")
        )
    }
}

data class Plan(
    val slug: String,
    val title: String,
    val priceToman: Int,
    val days: Int,
    val credits: Int,
    val dailyAiLimit: Int,
    val features: List<String>
) {
    companion object {
        fun from(o: JSONObject) = Plan(
            slug = o.optString("slug", ""),
            title = o.optString("title", ""),
            priceToman = o.optInt("price_toman", 0),
            days = o.optInt("days", 0),
            credits = o.optInt("credits", 0),
            dailyAiLimit = o.optInt("daily_ai_limit", 0),
            features = o.optJSONArray("features")?.strings() ?: emptyList()
        )
    }
}

data class AppConfig(
    val appName: String,
    val minVersion: Int,
    val latestVersion: Int,
    val maintenance: Boolean,
    val signupEnabled: Boolean,
    val aiEnabled: Boolean,
    val creditsEnabled: Boolean,
    val dailyAiLimitFree: Int,
    val flags: Map<String, Boolean>,
    val tools: List<AiTool>,
    val plans: List<Plan>,
    val announcements: List<Announcement>,
    val downloadUrl: String,
    val supportPhone: String,
    val testCodeVisible: Boolean
) {
    companion object {
        fun fromJson(o: JSONObject): AppConfig = from(o)

        fun from(o: JSONObject): AppConfig {
            val flags = LinkedHashMap<String, Boolean>()
            o.optJSONObject("flags")?.let { f ->
                val it = f.keys()
                while (it.hasNext()) {
                    val k = it.next()
                    flags[k] = f.optBoolean(k, false)
                }
            }
            val tools = o.optJSONArray("tools")?.objects()?.map { AiTool.from(it) } ?: emptyList()
            val plans = o.optJSONArray("plans")?.objects()?.map { Plan.from(it) } ?: emptyList()
            val announcements = o.optJSONArray("announcements")?.objects()?.map { Announcement.from(it) } ?: emptyList()
            return AppConfig(
                appName = o.optString("app_name", "قابچی").ifBlank { "قابچی" },
                minVersion = o.optInt("min_version", 1),
                latestVersion = o.optInt("latest_version", 0),
                maintenance = o.optBoolean("maintenance", false),
                signupEnabled = o.optBoolean("signup_enabled", true),
                aiEnabled = o.optBoolean("ai_enabled", false),
                creditsEnabled = o.optBoolean("credits_enabled", false),
                dailyAiLimitFree = o.optInt("daily_ai_limit_free", 5),
                flags = flags,
                tools = tools,
                plans = plans,
                announcements = announcements,
                downloadUrl = o.optString("download_url", ""),
                supportPhone = o.optString("support_phone", ""),
                testCodeVisible = o.optBoolean("test_code_visible", false)
            )
        }
    }
}

data class User(
    val id: Int,
    val phone: String,
    val name: String,
    val plan: String,
    val planTitle: String,
    val planExpiresAt: String?,
    val credits: Int,
    val dailyLimit: Int,
    val usedToday: Int,
    val createdAt: String
) {
    fun toJson(): JSONObject = JSONObject().apply {
        put("id", id)
        put("phone", phone)
        put("name", name)
        put("plan", plan)
        put("plan_title", planTitle)
        put("plan_expires_at", planExpiresAt ?: JSONObject.NULL)
        put("credits", credits)
        put("daily_limit", dailyLimit)
        put("used_today", usedToday)
        put("created_at", createdAt)
    }

    companion object {
        fun from(o: JSONObject) = User(
            id = o.optInt("id", 0),
            phone = o.optString("phone", ""),
            name = o.optString("name", ""),
            plan = o.optString("plan", "free"),
            planTitle = o.optString("plan_title", "رایگان"),
            planExpiresAt = o.strOrNull("plan_expires_at"),
            credits = o.optInt("credits", 0),
            dailyLimit = o.optInt("daily_limit", 0),
            usedToday = o.optInt("used_today", 0),
            createdAt = o.optString("created_at", "")
        )
    }
}

data class Segment(
    val start: Double,
    val end: Double,
    val text: String,
    val translated: String?
)

data class JobResult(
    val text: String?,
    val translated: String?,
    val language: String?,
    val translateTo: String?,
    val segments: List<Segment>,
    val hasFile: Boolean
) {
    companion object {
        fun from(o: JSONObject?): JobResult? {
            if (o == null) return null
            val segs = ArrayList<Segment>()
            o.optJSONArray("segments")?.objects()?.forEach { s ->
                segs.add(
                    Segment(
                        start = s.optDouble("start", 0.0),
                        end = s.optDouble("end", 0.0),
                        text = s.optString("text", ""),
                        translated = s.strOrNull("translated")
                    )
                )
            }
            return JobResult(
                text = o.strOrNull("text"),
                translated = o.strOrNull("translated"),
                language = o.strOrNull("language"),
                translateTo = o.strOrNull("translate_to"),
                segments = segs,
                hasFile = o.optBoolean("file", false) || o.optBoolean("image", false)
            )
        }
    }
}

data class Job(
    val id: Int,
    val tool: String,
    val status: String,
    val creditsCharged: Int,
    val error: String?,
    val createdAt: String,
    val finishedAt: String?,
    val result: JobResult?,
    val fileUrl: String?,
    val hasFile: Boolean
) {
    val isDone: Boolean get() = status == "done"
    val isFailed: Boolean get() = status == "failed"
    val isActive: Boolean get() = status == "queued" || status == "processing"

    companion object {
        fun from(o: JSONObject): Job {
            val result = JobResult.from(o.objOrNull("result"))
            val fileUrl = o.strOrNull("file_url")
            return Job(
                id = o.optInt("id", 0),
                tool = o.optString("tool", ""),
                status = o.optString("status", "queued"),
                creditsCharged = o.optInt("credits_charged", 0),
                error = o.strOrNull("error"),
                createdAt = o.optString("created_at", ""),
                finishedAt = o.strOrNull("finished_at"),
                result = result,
                fileUrl = fileUrl,
                hasFile = o.optBoolean("has_file", false) || fileUrl != null || (result?.hasFile == true)
            )
        }
    }
}
