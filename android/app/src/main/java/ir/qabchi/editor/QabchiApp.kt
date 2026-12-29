package ir.qabchi.editor

import android.app.Application
import ir.qabchi.editor.data.Session

class QabchiApp : Application() {
    override fun onCreate() {
        super.onCreate()
        Session.init(this)
    }
}
