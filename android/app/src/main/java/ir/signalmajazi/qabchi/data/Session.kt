package ir.signalmajazi.qabchi.data

import android.content.Context
import android.content.SharedPreferences
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import org.json.JSONObject
import java.util.UUID

/**
 * نگهدارندهٔ نشست کاربر و کش تنظیمات (SharedPreferences + state برای Compose)
 */
object Session {
    private const val PREFS = "qabchi_session"
    private var prefs: SharedPreferences? = null

    var token by mutableStateOf<String?>(null)
        private set
    var user by mutableStateOf<User?>(null)
        private set
    var config by mutableStateOf<AppConfig?>(null)
        private set
    var deviceId: String = ""
        private set

    fun init(context: Context) {
        val p = context.applicationContext.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
        prefs = p
        token = p.getString("token", null)?.takeIf { it.isNotBlank() }
        deviceId = p.getString("device_id", null) ?: UUID.randomUUID().toString().also {
            p.edit().putString("device_id", it).apply()
        }
        p.getString("user_json", null)?.let { raw ->
            runCatching { user = User.from(JSONObject(raw)) }
        }
        p.getString("config_json", null)?.let { raw ->
            runCatching { config = AppConfig.fromJson(JSONObject(raw)) }
        }
    }

    fun saveConfig(cfg: AppConfig, raw: JSONObject) {
        config = cfg
        prefs?.edit()?.putString("config_json", raw.toString())?.apply()
    }

    fun saveAuth(newToken: String, u: User, cfg: AppConfig, rawConfig: JSONObject) {
        token = newToken
        user = u
        config = cfg
        prefs?.edit()
            ?.putString("token", newToken)
            ?.putString("user_json", u.toJson().toString())
            ?.putString("config_json", rawConfig.toString())
            ?.apply()
    }

    fun saveUser(u: User) {
        user = u
        prefs?.edit()?.putString("user_json", u.toJson().toString())?.apply()
    }

    fun clear() {
        token = null
        user = null
        prefs?.edit()?.remove("token")?.remove("user_json")?.apply()
    }

    val loggedIn: Boolean get() = !token.isNullOrBlank()
}
