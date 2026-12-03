package com.vibely.app.data

import android.content.Context
import android.net.Uri
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import okhttp3.MultipartBody

class ProfileRepository(
    private val api: ProfileApi,
    private val tokenManager: TokenManager
) {
    suspend fun me(): Result<ProfileData> = callAuthed { token ->
        api.me(bearer(token)).requireData()
    }

    suspend fun updateBasic(request: ProfileUpdateRequest): Result<ProfileData> = callAuthed { token ->
        api.update(bearer(token), request).requireData()
    }

    suspend fun saveInterests(interests: List<String>): Result<ProfileData> = callAuthed { token ->
        api.interests(bearer(token), InterestsRequest(interests)).requireData()
    }

    suspend fun savePrompts(prompts: Map<String, String>): Result<ProfileData> = callAuthed { token ->
        api.prompts(bearer(token), PromptsRequest(prompts)).requireData()
    }

    suspend fun uploadPhotos(context: Context, uris: List<Uri>): Result<ProfileData> = callAuthed { token ->
        val parts = withContext(Dispatchers.IO) {
            uris.mapIndexed { index, uri ->
                ImageUploadOptimizer.compressedJpegPart(
                    context = context,
                    uri = uri,
                    field = "photos[]",
                    fileName = "profile-$index.jpg",
                    maxDimension = 1600,
                    maxBytes = 10 * 1024 * 1024,
                    readErrorMessage = "Could not read selected image.",
                    sizeErrorMessage = "Photos must be 10MB or smaller."
                )
            }
        }
        api.uploadPhotos(bearer(token), parts).requireData()
    }

    suspend fun setMainPhoto(photoId: Int): Result<ProfileData> = callAuthed { token ->
        api.setMainPhoto(bearer(token), PhotoIdRequest(photoId)).requireData()
    }

    suspend fun deletePhoto(photoId: Int): Result<ProfileData> = callAuthed { token ->
        api.deletePhoto(bearer(token), PhotoIdRequest(photoId)).requireData()
    }

    suspend fun reorderPhotos(photoIds: List<Int>): Result<ProfileData> = callAuthed { token ->
        api.reorderPhotos(bearer(token), PhotoReorderRequest(photoIds)).requireData()
    }

    suspend fun updatePrivacy(isVisible: Boolean): Result<ProfileData> = callAuthed { token ->
        api.updatePrivacy(bearer(token), PrivacyUpdateRequest(isVisible)).requireData()
    }

    suspend fun uploadSelfie(context: Context, uri: Uri): Result<Unit> = callAuthed { token ->
        val selfie = withContext(Dispatchers.IO) { selfiePart(context, uri) }
        api.uploadSelfie(bearer(token), selfie)
        Unit
    }

    suspend fun preview(): Result<ProfilePreviewData> = callAuthed { token ->
        api.preview(bearer(token)).requireData()
    }

    suspend fun accountSettings(): Result<AccountSettingsData> = callAuthed { token ->
        api.accountSettings(bearer(token)).requireData()
    }

    suspend fun updateNotifications(request: NotificationSettingsPayload): Result<AccountSettingsData> = callAuthed { token ->
        api.updateNotifications(bearer(token), request).requireData()
    }

    suspend fun deleteAccount(): Result<String> = callAuthed { token ->
        api.deleteAccount(bearer(token), DeleteAccountRequest("DELETE")).requireMessage()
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

    private fun selfiePart(context: Context, uri: Uri): MultipartBody.Part {
        return ImageUploadOptimizer.compressedJpegPart(
            context = context,
            uri = uri,
            field = "selfie",
            fileName = "selfie.jpg",
            maxDimension = 1400,
            maxBytes = 10 * 1024 * 1024,
            readErrorMessage = "Could not read your selfie. Please retake it.",
            sizeErrorMessage = "Selfie photo must be 10MB or smaller. Please retake it in normal photo mode."
        )
    }
}
