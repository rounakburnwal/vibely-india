package com.vibely.app.notifications

import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.os.Build
import androidx.core.app.NotificationCompat
import com.vibely.app.MainActivity
import com.vibely.app.R

object PushNotificationHelper {
    const val CHANNEL_MESSAGES = "messages"
    const val CHANNEL_MATCHES = "matches"
    const val CHANNEL_LIKES = "likes"
    const val CHANNEL_PREMIUM = "premium"
    const val CHANNEL_REFERRALS = "referrals"

    fun createChannels(context: Context) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return

        val manager = context.getSystemService(NotificationManager::class.java)
        val channels = listOf(
            NotificationChannel(CHANNEL_MESSAGES, "Messages", NotificationManager.IMPORTANCE_HIGH),
            NotificationChannel(CHANNEL_MATCHES, "Matches", NotificationManager.IMPORTANCE_DEFAULT),
            NotificationChannel(CHANNEL_LIKES, "Likes", NotificationManager.IMPORTANCE_DEFAULT),
            NotificationChannel(CHANNEL_PREMIUM, "Premium", NotificationManager.IMPORTANCE_DEFAULT),
            NotificationChannel(CHANNEL_REFERRALS, "Referrals", NotificationManager.IMPORTANCE_DEFAULT)
        )
        manager.createNotificationChannels(channels)
    }

    fun showPlaceholderNotification(context: Context, type: String, title: String, body: String, data: Map<String, String> = emptyMap()) {
        val channel = when (type) {
            "match" -> CHANNEL_MATCHES
            "message" -> CHANNEL_MESSAGES
            "new_match" -> CHANNEL_MATCHES
            "new_message" -> CHANNEL_MESSAGES
            "profile_liked" -> CHANNEL_LIKES
            "premium_activated" -> CHANNEL_PREMIUM
            "referral" -> CHANNEL_REFERRALS
            else -> CHANNEL_MESSAGES
        }
        val launchIntent = Intent(context, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_SINGLE_TOP
            putExtra("type", data["type"] ?: type)
            data["match_id"]?.let { putExtra("match_id", it) }
            data["sender_id"]?.let { putExtra("sender_id", it) }
            data["user_id"]?.let { putExtra("user_id", it) }
        }
        val pendingIntentFlags = PendingIntent.FLAG_UPDATE_CURRENT or
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) PendingIntent.FLAG_IMMUTABLE else 0
        val launchPendingIntent = PendingIntent.getActivity(context, 0, launchIntent, pendingIntentFlags)

        val notification = NotificationCompat.Builder(context, channel)
            .setSmallIcon(R.mipmap.ic_launcher)
            .setContentTitle(title)
            .setContentText(body)
            .setStyle(NotificationCompat.BigTextStyle().bigText(body))
            .setContentIntent(launchPendingIntent)
            .setAutoCancel(true)
            .build()

        context.getSystemService(NotificationManager::class.java)
            .notify(type.hashCode(), notification)
    }
}
