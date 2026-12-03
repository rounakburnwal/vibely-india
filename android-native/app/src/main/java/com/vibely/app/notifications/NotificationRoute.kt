package com.vibely.app.notifications

import android.content.Intent

data class NotificationRoute(
    val type: String,
    val matchId: Int,
    val userId: Int? = null,
    val senderId: Int? = null,
    val clickId: Long = System.nanoTime()
) {
    companion object {
        fun fromIntent(intent: Intent?): NotificationRoute? {
            val extras = intent?.extras ?: return null
            val type = extras.getString("type").orEmpty()
            val matchId = extras.getString("match_id")?.toIntOrNull()
                ?: extras.getInt("match_id", 0).takeIf { it > 0 }
                ?: return null
            if (type != "match" && type != "message") {
                return null
            }

            return NotificationRoute(
                type = type,
                matchId = matchId,
                userId = extras.getString("user_id")?.toIntOrNull() ?: extras.getInt("user_id", 0).takeIf { it > 0 },
                senderId = extras.getString("sender_id")?.toIntOrNull() ?: extras.getInt("sender_id", 0).takeIf { it > 0 }
            )
        }
    }
}
