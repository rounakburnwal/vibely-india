package com.vibely.app.data

class SupportRepository(
    private val api: SupportApi,
    private val tokenManager: TokenManager
) {
    suspend fun getSupportChat(): Result<SupportChatData> = callAuthed { token ->
        api.getSupportChat(bearer(token)).requireData()
    }

    suspend fun sendSupportMessage(body: String): Result<SupportSendMessageData> = callAuthed { token ->
        val trimmedBody = body.trim()
        if (trimmedBody.isEmpty()) {
            throw IllegalStateException("Message cannot be empty.")
        }
        api.sendSupportMessage(
            bearer(token),
            SupportSendMessageRequest(trimmedBody.take(2000))
        ).requireData()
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

    private fun bearer(token: String): String = "Bearer $token"
}
