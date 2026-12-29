package ir.signalmajazi.qabchi.ui

/** تبدیل ارقام لاتین به فارسی */
fun faDigits(s: String): String = s.map { c ->
    if (c in '0'..'9') ('۰' + (c - '0')) else c
}.joinToString("")

fun faDigits(n: Int): String = faDigits(n.toString())

private fun enDigits(s: String): String = s.map { c ->
    when (c) {
        in '۰'..'۹' -> ('0' + (c - '۰'))
        in '٠'..'٩' -> ('0' + (c - '٠'))
        else -> c
    }
}.joinToString("")

/** یکدست‌سازی شماره موبایل ایرانی به شکل 09xxxxxxxxx */
fun normalizePhone(raw: String): String {
    val digits = enDigits(raw).filter { it.isDigit() }
    return when {
        digits.startsWith("0098") -> "0" + digits.substring(4)
        digits.startsWith("98") && digits.length == 12 -> "0" + digits.substring(2)
        digits.startsWith("9") && digits.length == 10 -> "0$digits"
        else -> digits
    }
}

/** قیمت به تومان با جداکنندهٔ هزارگان فارسی */
fun tomanText(amount: Int): String {
    if (amount <= 0) return "رایگان"
    val grouped = amount.toString().reversed().chunked(3).joinToString("،").reversed()
    return faDigits(grouped) + " تومان"
}

/** حجم فایل به شکل خوانا */
fun sizeText(bytes: Long): String = when {
    bytes >= 1024L * 1024L -> faDigits(String.format(java.util.Locale.US, "%.1f", bytes / 1048576.0)) + " مگابایت"
    bytes >= 1024L -> faDigits((bytes / 1024L).toString()) + " کیلوبایت"
    else -> faDigits(bytes.toString()) + " بایت"
}

/** ثانیه به قالب mm:ss */
fun clockText(seconds: Double): String {
    val total = if (seconds.isFinite() && seconds > 0) seconds.toInt() else 0
    val m = total / 60
    val s = total % 60
    return faDigits("%02d:%02d".format(m, s))
}
