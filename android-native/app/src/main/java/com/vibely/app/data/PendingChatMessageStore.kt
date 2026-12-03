package com.vibely.app.data

import android.content.Context
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import java.io.File
import java.time.Instant
import java.time.ZoneId
import java.time.format.DateTimeFormatter
import java.util.Locale

data class PendingChatMessage(
    val local_message_id: Int,
    val client_message_id: String,
    val match_id: Int,
    val message_type: String,
    val body: String = "",
    val local_media_uri: String? = null,
    val upload_file_path: String? = null,
    val media_duration_seconds: Int? = null,
    val waveform_samples: List<Int>? = null,
    val reply_to_message_id: Int? = null,
    val reply: ReplyPreviewPayload? = null,
    val status: String = "sending",
    val auto_retry: Boolean = true,
    val retry_count: Int = 0,
    val created_at_ms: Long = System.currentTimeMillis(),
    val last_attempt_at_ms: Long? = null
)

class PendingChatMessageStore(context: Context) {
    private val prefs = context.applicationContext.getSharedPreferences("vibely_pending_chat", Context.MODE_PRIVATE)
    private val gson = Gson()

    fun forMatch(matchId: Int): List<PendingChatMessage> {
        return readAll()
            .filter { it.match_id == matchId }
            .sortedBy { it.created_at_ms }
    }

    fun pendingAutoRetry(): List<PendingChatMessage> {
        return readAll()
            .filter { it.status == "failed" && it.auto_retry }
            .sortedBy { it.created_at_ms }
    }

    fun save(message: PendingChatMessage) {
        val updated = readAll()
            .filterNot { it.client_message_id == message.client_message_id }
            .plus(message)
            .sortedBy { it.created_at_ms }
        writeAll(updated)
    }

    fun saveAll(messages: List<PendingChatMessage>) {
        writeAll(messages.sortedBy { it.created_at_ms })
    }

    fun remove(clientMessageId: String) {
        writeAll(readAll().filterNot { it.client_message_id == clientMessageId })
    }

    fun removeByClientIds(clientMessageIds: Set<String>) {
        if (clientMessageIds.isEmpty()) return
        writeAll(readAll().filterNot { it.client_message_id in clientMessageIds })
    }

    fun find(clientMessageId: String): PendingChatMessage? {
        return readAll().firstOrNull { it.client_message_id == clientMessageId }
    }

    fun toChatMessage(message: PendingChatMessage, user: UserPayload?): ChatMessagePayload {
        val time = DateTimeFormatter.ofPattern("h:mm a", Locale.ENGLISH)
            .format(Instant.ofEpochMilli(message.created_at_ms).atZone(ZoneId.systemDefault()))
        val localMediaUrl = message.local_media_uri ?: message.upload_file_path?.let { File(it).toURI().toString() }
        return ChatMessagePayload(
            id = message.local_message_id,
            sender_user_id = user?.id ?: 0,
            sender_name = user?.profile?.name,
            mine = true,
            body = message.body,
            message_type = message.message_type,
            image_url = if (message.message_type == "image") localMediaUrl else null,
            audio_url = if (message.message_type == "audio") localMediaUrl else null,
            media_duration_seconds = message.media_duration_seconds,
            waveform_samples = message.waveform_samples.orEmpty(),
            time = time,
            created_at = null,
            client_message_id = message.client_message_id,
            reply_to_message_id = message.reply_to_message_id,
            reply = message.reply,
            status = message.status,
            is_read = false,
            read_at = null,
            read_receipt_visible = true
        )
    }

    private fun readAll(): List<PendingChatMessage> {
        val raw = prefs.getString(KEY_ITEMS, null).orEmpty()
        if (raw.isBlank()) return emptyList()
        return runCatching {
            val type = object : TypeToken<List<PendingChatMessage>>() {}.type
            gson.fromJson<List<PendingChatMessage>>(raw, type) ?: emptyList()
        }.getOrDefault(emptyList())
    }

    private fun writeAll(messages: List<PendingChatMessage>) {
        prefs.edit().putString(KEY_ITEMS, gson.toJson(messages)).apply()
    }

    companion object {
        private const val KEY_ITEMS = "items"
    }
}
