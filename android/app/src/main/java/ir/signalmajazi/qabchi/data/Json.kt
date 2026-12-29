package ir.signalmajazi.qabchi.data

import org.json.JSONArray
import org.json.JSONObject

fun JSONObject.objOrNull(key: String): JSONObject? = if (isNull(key)) null else optJSONObject(key)

fun JSONObject.arrOrNull(key: String): JSONArray? = if (isNull(key)) null else optJSONArray(key)

fun JSONObject.strOrNull(key: String): String? {
    if (isNull(key)) return null
    val s = optString(key, "")
    return s.ifEmpty { null }
}

fun JSONArray.objects(): List<JSONObject> {
    val out = ArrayList<JSONObject>(length())
    for (i in 0 until length()) {
        val o = optJSONObject(i)
        if (o != null) out.add(o)
    }
    return out
}

fun JSONArray.strings(): List<String> {
    val out = ArrayList<String>(length())
    for (i in 0 until length()) {
        if (!isNull(i)) out.add(optString(i, ""))
    }
    return out
}

fun JSONArray.ints(): List<Int> {
    val out = ArrayList<Int>(length())
    for (i in 0 until length()) out.add(optInt(i, 0))
    return out
}
