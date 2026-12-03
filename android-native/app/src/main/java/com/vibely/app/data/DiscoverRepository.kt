package com.vibely.app.data

import android.content.Context
import android.net.Uri
import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.MultipartBody
import okhttp3.RequestBody.Companion.asRequestBody
import okhttp3.RequestBody.Companion.toRequestBody
import java.io.File
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext

class DiscoverRepository(
    private val api: DiscoverApi,
    private val tokenManager: TokenManager
) {
    suspend fun discover(
        filters: Map<String, String> = emptyMap(),
        excludeUserIds: List<Int> = emptyList()
    ): Result<DiscoverData> = callAuthed { token ->
        val query = filters
            .filterValues { it.isNotBlank() }
            .toMutableMap()
        val cleanExcludeIds = excludeUserIds
            .filter { it > 0 }
            .distinct()
        if (cleanExcludeIds.isNotEmpty()) {
            query["exclude_user_ids"] = cleanExcludeIds.joinToString(",")
        }
        api.discover(bearer(token), query).requireData()
    }

    suspend fun like(targetUserId: Int): Result<SwipeData> = callAuthed { token ->
        api.like(bearer(token), SwipeRequest(targetUserId)).requireData()
    }

    suspend fun pass(targetUserId: Int): Result<SwipeData> = callAuthed { token ->
        api.pass(bearer(token), SwipeRequest(targetUserId)).requireData()
    }

    suspend fun superLike(targetUserId: Int): Result<SwipeData> = callAuthed { token ->
        api.superLike(bearer(token), SwipeRequest(targetUserId)).requireData()
    }

    suspend fun rewind(): Result<RewindData> = callAuthed { token ->
        api.rewind(bearer(token)).requireData()
    }

    suspend fun superLikesStatus(): Result<SuperLikeStatusData> = callAuthed { token ->
        api.superLikesStatus(bearer(token)).requireData()
    }

    suspend fun likesReceived(): Result<LikesData> = callAuthed { token ->
        api.likesReceived(bearer(token)).requireData()
    }

    suspend fun matches(): Result<MatchesData> = callAuthed { token ->
        api.matches(bearer(token)).requireData()
    }

    suspend fun match(matchId: Int): Result<MatchData> = callAuthed { token ->
        api.match(bearer(token), matchId).requireData()
    }

    suspend fun chat(matchId: Int, beforeMessageId: Int? = null, limit: Int = 30): Result<ChatData> = callAuthed { token ->
        api.chat(bearer(token), matchId, beforeMessageId, limit.coerceIn(1, 30)).requireData()
    }

    suspend fun chatReceipts(matchId: Int): Result<ChatReceiptsData> = callAuthed { token ->
        api.chatReceipts(bearer(token), matchId).requireData()
    }

    suspend fun markChatSeen(matchId: Int, visibleMessageId: Int): Result<ChatSeenData> = callAuthed { token ->
        api.chatSeen(bearer(token), matchId, ChatSeenRequest(visibleMessageId)).requireData()
    }

    suspend fun reactToMessage(matchId: Int, messageId: Int, reaction: String): Result<MessageReactionData> = callAuthed { token ->
        api.reactToMessage(bearer(token), matchId, messageId, MessageReactionRequest(reaction)).requireData()
    }

    suspend fun sendMessage(matchId: Int, body: String, replyToMessageId: Int? = null, clientMessageId: String? = null): Result<ChatData> = callAuthed { token ->
        api.sendMessage(bearer(token), matchId, SendMessageRequest(body.trim(), replyToMessageId, clientMessageId)).requireData()
    }

    suspend fun sendPhotoMessage(context: Context, matchId: Int, uri: Uri, replyToMessageId: Int? = null, clientMessageId: String? = null): Result<ChatData> = callAuthed { token ->
        val photoPart = withContext(Dispatchers.IO) { chatPhotoPart(context, uri) }
        val replyPart = replyToMessageId?.toString()?.toRequestBody("text/plain".toMediaTypeOrNull())
        val clientIdPart = clientMessageId?.toRequestBody("text/plain".toMediaTypeOrNull())
        api.sendPhotoMessage(bearer(token), matchId, photoPart, replyPart, clientIdPart).requireData()
    }

    suspend fun sendAudioMessage(matchId: Int, file: File, durationSeconds: Int, waveformSamples: List<Int> = emptyList(), replyToMessageId: Int? = null, clientMessageId: String? = null): Result<ChatData> = callAuthed { token ->
        if (!file.exists() || file.length() <= 0L) {
            throw IllegalStateException("Record a voice note first.")
        }
        if (file.length() > 10L * 1024L * 1024L) {
            throw IllegalStateException("Voice note must be 10MB or smaller.")
        }
        val audioPart = MultipartBody.Part.createFormData(
            "audio",
            "voice-note.m4a",
            file.asRequestBody("audio/mp4".toMediaTypeOrNull())
        )
        val durationPart = durationSeconds.coerceIn(1, 300).toString().toRequestBody("text/plain".toMediaTypeOrNull())
        val waveformPart = waveformSamples
            .filter { it in 0..100 }
            .take(48)
            .takeIf { it.isNotEmpty() }
            ?.joinToString(prefix = "[", postfix = "]", separator = ",")
            ?.toRequestBody("text/plain".toMediaTypeOrNull())
        val replyPart = replyToMessageId?.toString()?.toRequestBody("text/plain".toMediaTypeOrNull())
        val clientIdPart = clientMessageId?.toRequestBody("text/plain".toMediaTypeOrNull())
        api.sendAudioMessage(bearer(token), matchId, audioPart, durationPart, waveformPart, replyPart, clientIdPart).requireData()
    }

    suspend fun typing(matchId: Int, isTyping: Boolean): Result<String> = callAuthed { token ->
        api.typing(bearer(token), matchId, TypingRequest(isTyping)).requireMessage()
    }

    suspend fun reportUser(userId: Int, matchId: Int?, reason: String, note: String): Result<String> = callAuthed { token ->
        api.reportUser(bearer(token), ReportUserRequest(userId, matchId, reason, note.trim().ifBlank { null })).requireMessage()
    }

    suspend fun blockUser(userId: Int, matchId: Int?): Result<String> = callAuthed { token ->
        api.blockUser(bearer(token), BlockUserRequest(userId, matchId)).requireMessage()
    }

    suspend fun blockedUsers(): Result<BlockedUsersData> = callAuthed { token ->
        api.blockedUsers(bearer(token)).requireData()
    }

    suspend fun unblockUser(userId: Int): Result<String> = callAuthed { token ->
        api.unblockUser(bearer(token), BlockUserRequest(userId)).requireMessage()
    }

    suspend fun unmatch(matchId: Int): Result<String> = callAuthed { token ->
        api.unmatchUser(bearer(token), UnmatchRequest(matchId)).requireMessage()
    }

    suspend fun plans(): Result<PlansData> = callAuthed { token ->
        api.plans(bearer(token)).requireData()
    }

    suspend fun startPayu(planSlug: String): Result<PayuStartData> = callAuthed { token ->
        api.startPayu(bearer(token), PayuStartRequest(planSlug)).requireData()
    }

    suspend fun subscriptionStatus(): Result<SubscriptionStatusData> = callAuthed { token ->
        api.subscriptionStatus(bearer(token)).requireData()
    }

    suspend fun boostStatus(): Result<BoostStatusData> = callAuthed { token ->
        api.boostStatus(bearer(token)).requireData()
    }

    suspend fun activateBoost(): Result<BoostStatusData> = callAuthed { token ->
        api.activateBoost(bearer(token)).requireData()
    }

    suspend fun boostHistory(): Result<BoostHistoryData> = callAuthed { token ->
        api.boostHistory(bearer(token)).requireData()
    }

    suspend fun referralDashboard(): Result<ReferralDashboardData> = callAuthed { token ->
        api.referralDashboard(bearer(token)).requireData()
    }

    suspend fun applyReferral(code: String): Result<ReferralDashboardData> = callAuthed { token ->
        api.applyReferral(bearer(token), ReferralApplyRequest(code.trim())).requireData()
    }

    suspend fun registerDeviceToken(deviceToken: String, appVersion: String? = null, deviceId: String? = null): Result<String> = callAuthed { token ->
        api.registerDevice(bearer(token), DeviceTokenRequest(deviceToken, app_version = appVersion, device_id = deviceId)).requireMessage()
    }

    suspend fun unregisterDeviceToken(deviceToken: String, appVersion: String? = null, deviceId: String? = null): Result<String> = callAuthed { token ->
        api.unregisterDevice(bearer(token), DeviceTokenRequest(deviceToken, app_version = appVersion, device_id = deviceId)).requireMessage()
    }

    suspend fun sendTestNotification(): Result<String> = callAuthed { token ->
        api.sendTestNotification(bearer(token)).requireMessage()
    }

    suspend fun saveDeviceToken(deviceToken: String): Result<String> = callAuthed { token ->
        api.saveDeviceToken(bearer(token), DeviceTokenRequest(deviceToken)).requireMessage()
    }

    private suspend fun <T> callAuthed(block: suspend (String) -> T): Result<T> {
        val token = tokenManager.token() ?: return Result.failure(IllegalStateException("Please sign in again."))
        return runCatching { block(token) }
            .recoverCatching { error ->
                if (isUnauthorizedError(error)) {
                    tokenManager.clear()
                    throw IllegalStateException(ADMIN_LOGOUT_MESSAGE)
                }
                throw IllegalStateException(apiErrorMessage(error))
            }
    }

    private fun <T> ApiEnvelope<T>.requireData(): T {
        if (!success || data == null) {
            throw IllegalStateException(message)
        }
        return data
    }

    private fun <T> ApiEnvelope<T>.requireMessage(): String {
        if (!success) {
            throw IllegalStateException(message)
        }
        return message
    }

    private fun bearer(token: String): String = "Bearer $token"

    private fun chatPhotoPart(context: Context, uri: Uri): MultipartBody.Part {
        return ImageUploadOptimizer.compressedJpegPart(
            context = context,
            uri = uri,
            field = "photo",
            fileName = "chat-photo.jpg",
            maxDimension = 1600,
            maxBytes = 10 * 1024 * 1024,
            readErrorMessage = "Could not read selected photo.",
            sizeErrorMessage = "Photo must be 10MB or smaller."
        )
    }
}
