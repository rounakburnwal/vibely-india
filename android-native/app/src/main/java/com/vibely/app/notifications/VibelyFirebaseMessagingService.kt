package com.vibely.app.notifications

import com.google.firebase.messaging.FirebaseMessagingService
import com.google.firebase.messaging.RemoteMessage
import com.vibely.app.BuildConfig
import com.vibely.app.data.ApiClient
import com.vibely.app.data.DiscoverRepository
import com.vibely.app.data.PushTokenManager
import com.vibely.app.data.TokenManager
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.launch

class VibelyFirebaseMessagingService : FirebaseMessagingService() {
    private val scope = CoroutineScope(SupervisorJob() + Dispatchers.IO)

    override fun onCreate() {
        super.onCreate()
        PushNotificationHelper.createChannels(this)
    }

    override fun onNewToken(token: String) {
        super.onNewToken(token)
        val pushTokenManager = PushTokenManager(this)
        pushTokenManager.saveFirebaseToken(token)
        val tokenManager = TokenManager(this)
        if (tokenManager.token().isNullOrBlank()) return

        val repository = DiscoverRepository(ApiClient.discoverApi, tokenManager)
        scope.launch {
            repository.registerDeviceToken(
                deviceToken = token,
                appVersion = BuildConfig.VERSION_NAME,
                deviceId = pushTokenManager.deviceId()
            )
        }
    }

    override fun onMessageReceived(message: RemoteMessage) {
        super.onMessageReceived(message)
        val title = message.notification?.title ?: message.data["title"] ?: "Vibely"
        val body = message.notification?.body ?: message.data["body"] ?: "You have a new Vibely update."
        val type = message.data["type"] ?: "activity"
        val matchId = message.data["match_id"]?.toIntOrNull()
        if (type == "message" || type == "new_message") {
            ChatRefreshEvents.notifyMessage(matchId)
            if (PushTokenManager(this).shouldSuppressMessageNotification(matchId)) {
                return
            }
        }
        PushNotificationHelper.showPlaceholderNotification(this, type, title, body, message.data)
    }
}
