package com.vibely.app.data

import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.Header
import retrofit2.http.POST

interface AuthApi {
    @POST("auth/signup")
    suspend fun signup(@Body request: SignupRequest): ApiEnvelope<AuthData>

    @POST("auth/login")
    suspend fun login(@Body request: LoginRequest): ApiEnvelope<AuthData>

    @POST("auth/google")
    suspend fun google(@Body request: GoogleLoginRequest): ApiEnvelope<AuthData>

    @POST("auth/logout")
    suspend fun logout(@Header("Authorization") authorization: String): ApiEnvelope<Map<String, Any>>

    @GET("auth/me")
    suspend fun me(@Header("Authorization") authorization: String): ApiEnvelope<MeData>
}
