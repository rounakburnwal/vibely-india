package com.vibely.app.data

import android.content.Context
import android.provider.Settings
import com.google.firebase.FirebaseApp
import com.google.firebase.messaging.FirebaseMessaging
import kotlinx.coroutines.suspendCancellableCoroutine
import kotlin.coroutines.resume
import kotlin.coroutines.resumeWithException

class PushTokenManager(context: Context) {
    private val appContext = context.applicationContext
    private val prefs = appContext.getSharedPreferences("vibely_push", Context.MODE_PRIVATE)

    fun appContext(): Context = appContext

    suspend fun currentToken(): String? {
        if (FirebaseApp.getApps(appContext).none { it.name == FirebaseApp.DEFAULT_APP_NAME }) return null
        return suspendCancellableCoroutine { continuation ->
            FirebaseMessaging.getInstance().token
                .addOnSuccessListener { token ->
                    saveFirebaseToken(token)
                    if (continuation.isActive) continuation.resume(token)
                }
                .addOnFailureListener { error ->
                    if (continuation.isActive) continuation.resumeWithException(error)
                }
        }
    }

    fun cachedToken(): String? = prefs.getString(KEY_TOKEN, null)?.takeIf { it.isNotBlank() }

    fun saveFirebaseToken(token: String) {
        if (token.isNotBlank()) {
            prefs.edit().putString(KEY_TOKEN, token).apply()
        }
    }

    fun setAppForeground(isForeground: Boolean) {
        prefs.edit().putBoolean(KEY_APP_FOREGROUND, isForeground).apply()
    }

    fun setActiveChatMatchId(matchId: Int?) {
        prefs.edit().apply {
            if (matchId != null && matchId > 0) {
                putInt(KEY_ACTIVE_CHAT_MATCH_ID, matchId)
            } else {
                remove(KEY_ACTIVE_CHAT_MATCH_ID)
            }
        }.apply()
    }

    fun shouldSuppressMessageNotification(matchId: Int?): Boolean {
        if (matchId == null || matchId <= 0) return false
        return prefs.getBoolean(KEY_APP_FOREGROUND, false) &&
            prefs.getInt(KEY_ACTIVE_CHAT_MATCH_ID, 0) == matchId
    }

    fun deviceId(): String {
        return Settings.Secure.getString(appContext.contentResolver, Settings.Secure.ANDROID_ID).orEmpty()
    }

    companion object {
        private const val KEY_TOKEN = "device_token"
        private const val KEY_APP_FOREGROUND = "app_foreground"
        private const val KEY_ACTIVE_CHAT_MATCH_ID = "active_chat_match_id"
    }
}
