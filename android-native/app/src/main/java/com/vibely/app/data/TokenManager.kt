package com.vibely.app.data

import android.content.Context

class TokenManager(context: Context) {
    private val prefs = context.getSharedPreferences("vibely_auth", Context.MODE_PRIVATE)

    fun saveToken(token: String) {
        prefs.edit().putString(KEY_TOKEN, token).apply()
    }

    fun token(): String? = prefs.getString(KEY_TOKEN, null)

    fun clear() {
        prefs.edit().clear().apply()
    }

    companion object {
        private const val KEY_TOKEN = "api_token"
    }
}
