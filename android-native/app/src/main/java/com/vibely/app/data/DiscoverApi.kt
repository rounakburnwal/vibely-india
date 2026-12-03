package com.vibely.app.data

import okhttp3.MultipartBody
import okhttp3.RequestBody
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.Header
import retrofit2.http.Multipart
import retrofit2.http.Path
import retrofit2.http.POST
import retrofit2.http.Part
import retrofit2.http.Query
import retrofit2.http.QueryMap

interface DiscoverApi {
    @GET("discover")
    suspend fun discover(
        @Header("Authorization") authorization: String,
        @QueryMap filters: Map<String, String> = emptyMap()
    ): ApiEnvelope<DiscoverData>

    @POST("swipe/like")
    suspend fun like(@Header("Authorization") authorization: String, @Body request: SwipeRequest): ApiEnvelope<SwipeData>

    @POST("swipe/pass")
    suspend fun pass(@Header("Authorization") authorization: String, @Body request: SwipeRequest): ApiEnvelope<SwipeData>

    @POST("swipe/super-like")
    suspend fun superLike(@Header("Authorization") authorization: String, @Body request: SwipeRequest): ApiEnvelope<SwipeData>

    @POST("rewind")
    suspend fun rewind(@Header("Authorization") authorization: String): ApiEnvelope<RewindData>

    @GET("super-likes/status")
    suspend fun superLikesStatus(@Header("Authorization") authorization: String): ApiEnvelope<SuperLikeStatusData>

    @GET("likes/received")
    suspend fun likesReceived(@Header("Authorization") authorization: String): ApiEnvelope<LikesData>

    @GET("matches")
    suspend fun matches(@Header("Authorization") authorization: String): ApiEnvelope<MatchesData>

    @GET("matches/{matchId}")
    suspend fun match(@Header("Authorization") authorization: String, @Path("matchId") matchId: Int): ApiEnvelope<MatchData>

    @GET("chat/{matchId}")
    suspend fun chat(
        @Header("Authorization") authorization: String,
        @Path("matchId") matchId: Int,
        @Query("before_message_id") beforeMessageId: Int? = null,
        @Query("limit") limit: Int = 30
    ): ApiEnvelope<ChatData>

    @GET("chat/{matchId}/receipts")
    suspend fun chatReceipts(@Header("Authorization") authorization: String, @Path("matchId") matchId: Int): ApiEnvelope<ChatReceiptsData>

    @POST("chat/{matchId}/seen")
    suspend fun chatSeen(
        @Header("Authorization") authorization: String,
        @Path("matchId") matchId: Int,
        @Body request: ChatSeenRequest
    ): ApiEnvelope<ChatSeenData>

    @POST("chat/{matchId}/messages/{messageId}/reaction")
    suspend fun reactToMessage(
        @Header("Authorization") authorization: String,
        @Path("matchId") matchId: Int,
        @Path("messageId") messageId: Int,
        @Body request: MessageReactionRequest
    ): ApiEnvelope<MessageReactionData>

    @POST("chat/{matchId}/send")
    suspend fun sendMessage(
        @Header("Authorization") authorization: String,
        @Path("matchId") matchId: Int,
        @Body request: SendMessageRequest
    ): ApiEnvelope<ChatData>

    @Multipart
    @POST("chat/{matchId}/photo")
    suspend fun sendPhotoMessage(
        @Header("Authorization") authorization: String,
        @Path("matchId") matchId: Int,
        @Part photo: MultipartBody.Part,
        @Part("reply_to_message_id") replyToMessageId: RequestBody? = null,
        @Part("client_message_id") clientMessageId: RequestBody? = null
    ): ApiEnvelope<ChatData>

    @Multipart
    @POST("chat/{matchId}/audio")
    suspend fun sendAudioMessage(
        @Header("Authorization") authorization: String,
        @Path("matchId") matchId: Int,
        @Part audio: MultipartBody.Part,
        @Part("duration_seconds") durationSeconds: RequestBody,
        @Part("waveform_samples") waveformSamples: RequestBody? = null,
        @Part("reply_to_message_id") replyToMessageId: RequestBody? = null,
        @Part("client_message_id") clientMessageId: RequestBody? = null
    ): ApiEnvelope<ChatData>

    @POST("chat/{matchId}/typing")
    suspend fun typing(
        @Header("Authorization") authorization: String,
        @Path("matchId") matchId: Int,
        @Body request: TypingRequest
    ): ApiEnvelope<Map<String, Any>>

    @POST("report-user")
    suspend fun reportUser(@Header("Authorization") authorization: String, @Body request: ReportUserRequest): ApiEnvelope<Map<String, Any>>

    @POST("block-user")
    suspend fun blockUser(@Header("Authorization") authorization: String, @Body request: BlockUserRequest): ApiEnvelope<Map<String, Any>>

    @GET("blocked-users")
    suspend fun blockedUsers(@Header("Authorization") authorization: String): ApiEnvelope<BlockedUsersData>

    @POST("unblock-user")
    suspend fun unblockUser(@Header("Authorization") authorization: String, @Body request: BlockUserRequest): ApiEnvelope<Map<String, Any>>

    @POST("unmatch-user")
    suspend fun unmatchUser(@Header("Authorization") authorization: String, @Body request: UnmatchRequest): ApiEnvelope<Map<String, Any>>

    @GET("plans")
    suspend fun plans(@Header("Authorization") authorization: String): ApiEnvelope<PlansData>

    @POST("payu/start")
    suspend fun startPayu(@Header("Authorization") authorization: String, @Body request: PayuStartRequest): ApiEnvelope<PayuStartData>

    @GET("subscription/status")
    suspend fun subscriptionStatus(@Header("Authorization") authorization: String): ApiEnvelope<SubscriptionStatusData>

    @GET("boost/status")
    suspend fun boostStatus(@Header("Authorization") authorization: String): ApiEnvelope<BoostStatusData>

    @POST("boost/activate")
    suspend fun activateBoost(@Header("Authorization") authorization: String): ApiEnvelope<BoostStatusData>

    @GET("boost/history")
    suspend fun boostHistory(@Header("Authorization") authorization: String): ApiEnvelope<BoostHistoryData>

    @GET("referrals/dashboard")
    suspend fun referralDashboard(@Header("Authorization") authorization: String): ApiEnvelope<ReferralDashboardData>

    @POST("referrals/apply")
    suspend fun applyReferral(@Header("Authorization") authorization: String, @Body request: ReferralApplyRequest): ApiEnvelope<ReferralDashboardData>

    @POST("device/register")
    suspend fun registerDevice(@Header("Authorization") authorization: String, @Body request: DeviceTokenRequest): ApiEnvelope<Map<String, Any>>

    @POST("device/unregister")
    suspend fun unregisterDevice(@Header("Authorization") authorization: String, @Body request: DeviceTokenRequest): ApiEnvelope<Map<String, Any>>

    @POST("notifications/test")
    suspend fun sendTestNotification(@Header("Authorization") authorization: String): ApiEnvelope<Map<String, Any>>

    @POST("device-token")
    suspend fun saveDeviceToken(@Header("Authorization") authorization: String, @Body request: DeviceTokenRequest): ApiEnvelope<Map<String, Any>>
}
