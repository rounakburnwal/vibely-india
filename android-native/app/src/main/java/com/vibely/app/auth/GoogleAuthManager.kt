package com.vibely.app.auth

import android.content.Context
import android.content.Intent
import com.google.android.gms.auth.api.signin.GoogleSignIn
import com.google.android.gms.auth.api.signin.GoogleSignInOptions
import com.google.android.gms.common.api.ApiException
import com.vibely.app.BuildConfig

class GoogleAuthManager(context: Context) {
    private val appContext = context.applicationContext

    private val signInClient by lazy {
        val options = GoogleSignInOptions.Builder(GoogleSignInOptions.DEFAULT_SIGN_IN)
            .requestEmail()
            .requestProfile()
            .requestIdToken(BuildConfig.GOOGLE_WEB_CLIENT_ID)
            .build()

        GoogleSignIn.getClient(appContext, options)
    }

    fun isConfigured(): Boolean = BuildConfig.GOOGLE_WEB_CLIENT_ID.isNotBlank()

    fun signInIntent(): Intent = signInClient.signInIntent

    fun idTokenFromIntent(data: Intent?): Result<String> {
        if (!isConfigured()) {
            return Result.failure(IllegalStateException(SETUP_MESSAGE))
        }

        return runCatching {
            val account = GoogleSignIn.getSignedInAccountFromIntent(data)
                .getResult(ApiException::class.java)
            account.idToken ?: throw IllegalStateException("Google did not return an ID token.")
        }.recoverCatching { error ->
            throw IllegalStateException(friendlyError(error))
        }
    }

    private fun friendlyError(error: Throwable): String {
        val status = (error as? ApiException)?.statusCode
        return when (status) {
            12501 -> "Google sign in was cancelled."
            else -> "Could not complete Google sign in."
        }
    }

    companion object {
        const val SETUP_MESSAGE = "Google login will be available after OAuth setup."
    }
}
