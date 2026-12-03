package com.vibely.app.data

import org.json.JSONObject
import retrofit2.HttpException

const val ADMIN_LOGOUT_MESSAGE = "Logged out by admin. Please log in again."

fun isUnauthorizedError(error: Throwable): Boolean =
    error is HttpException && error.code() == 401

fun apiErrorMessage(error: Throwable, fallback: String = "Network error. Please retry."): String {
    if (error is HttpException) {
        val body = runCatching { error.response()?.errorBody()?.string() }.getOrNull()
        val parsed = body?.let { raw ->
            runCatching { JSONObject(raw) }.getOrNull()
        }
        val message = parsed?.optString("message")?.takeIf { it.isNotBlank() }
        val debugId = parsed
            ?.optJSONObject("errors")
            ?.optString("debug_id")
            ?.takeIf { it.isNotBlank() }
        val messageWithDebug = message?.let {
            if (debugId.isNullOrBlank()) it else "$it [ERR-$debugId]"
        }

        return messageWithDebug ?: when (error.code()) {
            400 -> "Please check the details and try again."
            401 -> "Please sign in again."
            403 -> "You do not have access to this action."
            404 -> "That item is no longer available."
            409 -> "Complete the required details first."
            else -> fallback
        }
    }

    val message = error.message ?: return fallback
    return when {
        message.contains("Unable to resolve", true) -> "You seem offline. Check your connection and retry."
        message.contains("timeout", true) -> "The server took too long. Please retry."
        message.contains("Use JsonReader.setLenient", true) -> "The server returned an invalid response. Please check the API URL and PHP version."
        message.contains("MalformedJson", true) -> "The server returned an invalid response. Please check the API URL and PHP version."
        message.contains("Expected BEGIN_OBJECT", true) -> "The server returned an invalid response. Please check the API URL and PHP version."
        message.contains("stream was reset", true) -> "Upload was interrupted. Please retake the selfie and try again."
        message.contains("unexpected end of stream", true) -> "Upload was interrupted. Please retake the selfie and try again."
        message.contains("Canceled", true) -> "Upload was interrupted. Please retry."
        message.startsWith("HTTP ", true) -> fallback
        else -> message
    }
}
