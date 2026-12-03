package com.vibely.app.data

class AuthRepository(
    private val api: AuthApi,
    private val tokenManager: TokenManager
) {
    suspend fun signup(name: String, email: String, phone: String, password: String): Result<UserPayload> {
        return runCatching {
            val request = SignupRequest(
                name = name.trim(),
                email = email.trim(),
                phone = phone.trim(),
                password = password
            )
            val response = api.signup(request)
            if (!response.success || response.data == null) {
                throw IllegalStateException(response.message)
            }
            tokenManager.saveToken(response.data.token.token)
            response.data.user
        }.recoverCatching { error ->
            throw IllegalStateException(apiErrorMessage(error, "Could not create account."))
        }
    }

    suspend fun login(identifier: String, password: String): Result<UserPayload> {
        return runCatching {
            val response = api.login(LoginRequest(identifier.trim(), password))
            if (!response.success || response.data == null) {
                throw IllegalStateException(response.message)
            }
            tokenManager.saveToken(response.data.token.token)
            response.data.user
        }.recoverCatching { error ->
            throw IllegalStateException(apiErrorMessage(error, "Could not sign in."))
        }
    }

    suspend fun googleLogin(idToken: String): Result<UserPayload> {
        return runCatching {
            val response = api.google(GoogleLoginRequest(idToken.trim()))
            if (!response.success || response.data == null) {
                throw IllegalStateException(response.message)
            }
            tokenManager.saveToken(response.data.token.token)
            response.data.user
        }.recoverCatching { error ->
            throw IllegalStateException(apiErrorMessage(error, "Could not sign in with Google."))
        }
    }

    suspend fun me(): Result<UserPayload> {
        val token = tokenManager.token() ?: return Result.failure(IllegalStateException("No saved session."))
        return runCatching {
            val response = api.me(bearer(token))
            if (!response.success || response.data == null) {
                tokenManager.clear()
                throw IllegalStateException(response.message)
            }
            response.data.user
        }.recoverCatching { error ->
            tokenManager.clear()
            throw IllegalStateException(apiErrorMessage(error, "Session expired."))
        }
    }

    suspend fun logout() {
        val token = tokenManager.token()
        if (token != null) {
            runCatching { api.logout(bearer(token)) }
        }
        tokenManager.clear()
    }

    fun hasToken(): Boolean = tokenManager.token() != null

    private fun bearer(token: String): String = "Bearer $token"
}
