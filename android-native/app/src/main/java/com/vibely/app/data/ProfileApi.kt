package com.vibely.app.data

import okhttp3.MultipartBody
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.Header
import retrofit2.http.Multipart
import retrofit2.http.POST
import retrofit2.http.Part

interface ProfileApi {
    @GET("profile/me")
    suspend fun me(@Header("Authorization") authorization: String): ApiEnvelope<ProfileData>

    @POST("profile/update")
    suspend fun update(@Header("Authorization") authorization: String, @Body request: ProfileUpdateRequest): ApiEnvelope<ProfileData>

    @POST("profile/interests")
    suspend fun interests(@Header("Authorization") authorization: String, @Body request: InterestsRequest): ApiEnvelope<ProfileData>

    @POST("profile/prompts")
    suspend fun prompts(@Header("Authorization") authorization: String, @Body request: PromptsRequest): ApiEnvelope<ProfileData>

    @Multipart
    @POST("profile/photos")
    suspend fun uploadPhotos(@Header("Authorization") authorization: String, @Part photos: List<MultipartBody.Part>): ApiEnvelope<ProfileData>

    @POST("profile/photo-primary")
    suspend fun setMainPhoto(@Header("Authorization") authorization: String, @Body request: PhotoIdRequest): ApiEnvelope<ProfileData>

    @POST("profile/photo-delete")
    suspend fun deletePhoto(@Header("Authorization") authorization: String, @Body request: PhotoIdRequest): ApiEnvelope<ProfileData>

    @POST("profile/photo-reorder")
    suspend fun reorderPhotos(@Header("Authorization") authorization: String, @Body request: PhotoReorderRequest): ApiEnvelope<ProfileData>

    @POST("profile/privacy")
    suspend fun updatePrivacy(@Header("Authorization") authorization: String, @Body request: PrivacyUpdateRequest): ApiEnvelope<ProfileData>

    @Multipart
    @POST("profile/verification-selfie")
    suspend fun uploadSelfie(@Header("Authorization") authorization: String, @Part selfie: MultipartBody.Part): ApiEnvelope<Map<String, String>>

    @GET("profile/preview")
    suspend fun preview(@Header("Authorization") authorization: String): ApiEnvelope<ProfilePreviewData>

    @GET("account/settings")
    suspend fun accountSettings(@Header("Authorization") authorization: String): ApiEnvelope<AccountSettingsData>

    @POST("account/notifications")
    suspend fun updateNotifications(@Header("Authorization") authorization: String, @Body request: NotificationSettingsPayload): ApiEnvelope<AccountSettingsData>

    @POST("account/delete")
    suspend fun deleteAccount(@Header("Authorization") authorization: String, @Body request: DeleteAccountRequest): ApiEnvelope<Map<String, Any>>
}
