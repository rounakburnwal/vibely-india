package com.vibely.app.data

import android.content.ContentResolver
import android.content.Context
import android.content.Intent
import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.graphics.ImageDecoder
import android.net.Uri
import android.os.Build
import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.MultipartBody
import okhttp3.RequestBody.Companion.toRequestBody
import java.io.ByteArrayOutputStream
import java.io.File
import java.io.FileInputStream
import java.io.InputStream

object ImageUploadOptimizer {
    fun cachePickedImageUri(
        context: Context,
        uri: Uri,
        readErrorMessage: String
    ): Uri {
        runCatching {
            context.contentResolver.takePersistableUriPermission(
                uri,
                Intent.FLAG_GRANT_READ_URI_PERMISSION
            )
        }

        val extension = when (context.contentResolver.getType(uri)?.lowercase()) {
            "image/png" -> "png"
            "image/webp" -> "webp"
            "image/heic", "image/heif" -> "heic"
            else -> "jpg"
        }

        val directory = File(context.cacheDir, "picked-images").apply { mkdirs() }
        val outputFile = File(
            directory,
            "picked-${System.currentTimeMillis()}-${System.nanoTime()}.$extension"
        )

        context.contentResolver.openInputStream(uri)?.use { input ->
            outputFile.outputStream().use { output -> input.copyTo(output) }
        } ?: throw IllegalStateException(readErrorMessage)

        return Uri.fromFile(outputFile)
    }

    fun compressedJpegPart(
        context: Context,
        uri: Uri,
        field: String,
        fileName: String,
        maxDimension: Int,
        maxBytes: Int,
        readErrorMessage: String,
        sizeErrorMessage: String
    ): MultipartBody.Part {
        val bytes = compressedJpegBytes(
            context = context,
            uri = uri,
            maxDimension = maxDimension,
            maxBytes = maxBytes,
            readErrorMessage = readErrorMessage,
            sizeErrorMessage = sizeErrorMessage
        )
        val body = bytes.toRequestBody("image/jpeg".toMediaTypeOrNull())
        return MultipartBody.Part.createFormData(field, fileName, body)
    }

    fun compressedJpegBytes(
        context: Context,
        uri: Uri,
        maxDimension: Int,
        maxBytes: Int,
        readErrorMessage: String,
        sizeErrorMessage: String
    ): ByteArray {
        val sampled = try {
            decodeBitmap(context, uri, maxDimension, readErrorMessage)
        } catch (error: Throwable) {
            if (error is IllegalStateException && error.message == sizeErrorMessage) {
                throw error
            }
            throw IllegalStateException(readErrorMessage)
        }
        val scaled = scaleBitmap(sampled, maxDimension)

        if (scaled !== sampled && !sampled.isRecycled) {
            sampled.recycle()
        }

        var quality = 88
        var bytes: ByteArray
        do {
            val output = ByteArrayOutputStream()
            scaled.compress(Bitmap.CompressFormat.JPEG, quality, output)
            bytes = output.toByteArray()
            quality -= 8
        } while (bytes.size > maxBytes && quality >= 56)

        if (!scaled.isRecycled) {
            scaled.recycle()
        }

        if (bytes.size > maxBytes) {
            throw IllegalStateException(sizeErrorMessage)
        }

        return bytes
    }

    fun compressedJpegFile(
        context: Context,
        uri: Uri,
        outputFile: File,
        maxDimension: Int,
        maxBytes: Int,
        readErrorMessage: String,
        sizeErrorMessage: String
    ): File {
        val bytes = compressedJpegBytes(
            context = context,
            uri = uri,
            maxDimension = maxDimension,
            maxBytes = maxBytes,
            readErrorMessage = readErrorMessage,
            sizeErrorMessage = sizeErrorMessage
        )
        outputFile.parentFile?.mkdirs()
        outputFile.writeBytes(bytes)
        return outputFile
    }

    private fun decodeBitmap(
        context: Context,
        uri: Uri,
        maxDimension: Int,
        readErrorMessage: String
    ): Bitmap {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
            decodeWithImageDecoder(context, uri, maxDimension)?.let { return it }
        }

        return decodeSampledBitmap(context.contentResolver, uri, maxDimension, readErrorMessage)
    }

    private fun decodeWithImageDecoder(
        context: Context,
        uri: Uri,
        maxDimension: Int
    ): Bitmap? {
        return runCatching {
            val source = if (uri.scheme == ContentResolver.SCHEME_FILE) {
                ImageDecoder.createSource(File(uri.path.orEmpty()))
            } else {
                ImageDecoder.createSource(context.contentResolver, uri)
            }
            ImageDecoder.decodeBitmap(source) { decoder, info, _ ->
                decoder.allocator = ImageDecoder.ALLOCATOR_SOFTWARE
                val width = info.size.width.coerceAtLeast(1)
                val height = info.size.height.coerceAtLeast(1)
                val largest = maxOf(width, height)
                if (largest > maxDimension) {
                    val scale = maxDimension.toFloat() / largest.toFloat()
                    decoder.setTargetSize(
                        (width * scale).toInt().coerceAtLeast(1),
                        (height * scale).toInt().coerceAtLeast(1)
                    )
                }
            }
        }.getOrNull()
    }

    private fun decodeSampledBitmap(
        resolver: ContentResolver,
        uri: Uri,
        maxDimension: Int,
        readErrorMessage: String
    ): Bitmap {
        val bounds = BitmapFactory.Options().apply { inJustDecodeBounds = true }
        openInputStream(resolver, uri)?.use { input ->
            BitmapFactory.decodeStream(input, null, bounds)
        } ?: throw IllegalStateException(readErrorMessage)

        if (bounds.outWidth <= 0 || bounds.outHeight <= 0) {
            throw IllegalStateException(readErrorMessage)
        }

        val sampleSize = calculateInSampleSize(bounds.outWidth, bounds.outHeight, maxDimension)
        val options = BitmapFactory.Options().apply {
            inSampleSize = sampleSize
            inPreferredConfig = Bitmap.Config.RGB_565
        }

        val bitmap = openInputStream(resolver, uri)?.use { input ->
            BitmapFactory.decodeStream(input, null, options)
        } ?: throw IllegalStateException(readErrorMessage)

        return bitmap ?: throw IllegalStateException(readErrorMessage)
    }

    private fun openInputStream(resolver: ContentResolver, uri: Uri): InputStream? {
        return if (uri.scheme == ContentResolver.SCHEME_FILE) {
            FileInputStream(File(uri.path.orEmpty()))
        } else {
            resolver.openInputStream(uri)
        }
    }

    private fun scaleBitmap(bitmap: Bitmap, maxDimension: Int): Bitmap {
        val largest = maxOf(bitmap.width, bitmap.height)
        if (largest <= maxDimension) {
            return bitmap
        }

        val scale = maxDimension.toFloat() / largest.toFloat()
        val targetWidth = (bitmap.width * scale).toInt().coerceAtLeast(1)
        val targetHeight = (bitmap.height * scale).toInt().coerceAtLeast(1)
        return Bitmap.createScaledBitmap(bitmap, targetWidth, targetHeight, true)
    }

    private fun calculateInSampleSize(width: Int, height: Int, maxDimension: Int): Int {
        var sampleSize = 1
        var largest = maxOf(width, height)
        while (largest / sampleSize > maxDimension * 2) {
            sampleSize *= 2
        }
        return sampleSize.coerceAtLeast(1)
    }
}
