package com.vibely.app.data

import android.content.Context
import android.media.MediaDataSource
import android.net.Uri
import coil.ImageLoader
import coil.request.CachePolicy
import coil.request.ImageRequest
import com.vibely.app.BuildConfig
import kotlinx.coroutines.suspendCancellableCoroutine
import okhttp3.Call
import okhttp3.Callback
import okhttp3.HttpUrl
import okhttp3.HttpUrl.Companion.toHttpUrl
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.Response
import java.io.ByteArrayOutputStream
import java.io.File
import java.io.IOException
import java.util.concurrent.TimeUnit
import kotlin.coroutines.resume
import kotlin.coroutines.resumeWithException

internal object ChatMediaClient {
    private const val MAX_VOICE_BYTES = 10 * 1024 * 1024
    private val mediaReference = Regex("chat/[1-9][0-9]{0,9}/media/[1-9][0-9]{0,9}")
    private val http = OkHttpClient.Builder()
        .followRedirects(false)
        .followSslRedirects(false)
        .callTimeout(45, TimeUnit.SECONDS)
        .build()

    private var loader: ImageLoader? = null

    @Synchronized
    fun imageLoader(context: Context): ImageLoader =
        loader ?: ImageLoader.Builder(context.applicationContext)
            .okHttpClient { http }
            .build()
            .also { loader = it }

    // Only a relative media reference issued by our API can receive the bearer token.
    fun remoteUrl(reference: String?): HttpUrl? {
        if (reference == null || !mediaReference.matches(reference)) return null
        return BuildConfig.API_BASE_URL.toHttpUrl().resolve(reference)
    }

    fun pendingFile(context: Context, message: ChatMessagePayload, reference: String?): File? {
        if (message.id >= 0 || !message.mine || reference == null) return null
        val uri = Uri.parse(reference)
        if (uri.scheme != "file" || !uri.authority.isNullOrEmpty()) return null
        val path = uri.path ?: return null
        return runCatching {
            val file = File(path).canonicalFile
            val name = when (message.message_type) {
                "image" -> "pending-chat-media"
                "audio" -> "voice-notes"
                else -> return null
            }
            val root = File(context.cacheDir, name).canonicalFile.path + File.separator
            file.takeIf { it.isFile && file.path.startsWith(root) }
        }.getOrNull()
    }

    fun photoRequest(context: Context, message: ChatMessagePayload, token: String?): ImageRequest? {
        val builder = ImageRequest.Builder(context)
            .diskCachePolicy(CachePolicy.DISABLED)
            .memoryCachePolicy(CachePolicy.DISABLED)
        val pending = pendingFile(context, message, message.image_url)
        if (pending != null) return builder.data(pending).build()
        val url = remoteUrl(message.image_url) ?: return null
        if (token.isNullOrBlank()) return null
        return builder.data(url.toString()).addHeader("Authorization", "Bearer $token").build()
    }

    suspend fun voiceSource(context: Context, reference: String?): MediaDataSource {
        val url = remoteUrl(reference) ?: throw IOException("Voice note unavailable.")
        val token = TokenManager(context.applicationContext).token()?.takeIf { it.isNotBlank() }
            ?: throw IOException("Sign in to play voice notes.")
        val request = Request.Builder().url(url).header("Authorization", "Bearer $token").build()
        return suspendCancellableCoroutine { continuation ->
            val call = http.newCall(request)
            continuation.invokeOnCancellation { call.cancel() }
            call.enqueue(object : Callback {
                override fun onFailure(call: Call, e: IOException) {
                    if (continuation.isActive) continuation.resumeWithException(e)
                }

                override fun onResponse(call: Call, response: Response) {
                    try {
                        val audio = response.use { result ->
                            val body = result.body
                            if (result.code != 200 || body == null || body.contentType()?.toString() != "audio/mp4" ||
                                body.contentLength() > MAX_VOICE_BYTES) {
                                throw IOException("Voice note unavailable.")
                            }
                            val output = ByteArrayOutputStream()
                            val buffer = ByteArray(8192)
                            val input = body.byteStream()
                            while (true) {
                                val count = input.read(buffer)
                                if (count == -1) break
                                if (output.size() + count > MAX_VOICE_BYTES) {
                                    throw IOException("Voice note is too large.")
                                }
                                output.write(buffer, 0, count)
                            }
                            output.toByteArray().takeIf { it.isNotEmpty() }
                                ?: throw IOException("Voice note unavailable.")
                        }
                        if (continuation.isActive) continuation.resume(VoiceBytes(audio))
                    } catch (error: IOException) {
                        if (continuation.isActive) continuation.resumeWithException(error)
                    }
                }
            })
        }
    }

    private class VoiceBytes(private var audio: ByteArray) : MediaDataSource() {
        @Synchronized
        override fun getSize(): Long = audio.size.toLong()

        @Synchronized
        override fun readAt(position: Long, buffer: ByteArray, offset: Int, size: Int): Int {
            if (size == 0) return 0
            if (position < 0 || position >= audio.size) return -1
            val start = position.toInt()
            val count = minOf(size, audio.size - start)
            audio.copyInto(buffer, offset, start, start + count)
            return count
        }

        @Synchronized
        override fun close() {
            audio = ByteArray(0)
        }
    }
}
