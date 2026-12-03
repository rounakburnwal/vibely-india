package com.vibely.app.data

import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.Header
import retrofit2.http.POST

interface SupportApi {
    @GET("support/chat")
    suspend fun getSupportChat(
        @Header("Authorization") authorization: String
    ): ApiEnvelope<SupportChatData>

    @POST("support/chat/message")
    suspend fun sendSupportMessage(
        @Header("Authorization") authorization: String,
        @Body request: SupportSendMessageRequest
    ): ApiEnvelope<SupportSendMessageData>
}
