package ir.signalmajazi.qabchi

import android.app.Application
import ir.signalmajazi.qabchi.data.Session

class QabchiApp : Application() {
    override fun onCreate() {
        super.onCreate()
        Session.init(this)
    }
}
