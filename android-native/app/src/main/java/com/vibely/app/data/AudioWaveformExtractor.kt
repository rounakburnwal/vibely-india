package com.vibely.app.data

import android.media.MediaCodec
import android.media.MediaExtractor
import android.media.MediaFormat
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import java.io.File
import java.nio.ByteBuffer
import java.nio.ByteOrder
import kotlin.math.roundToInt
import kotlin.math.sqrt

object AudioWaveformExtractor {
    private const val DEFAULT_SAMPLE_COUNT = 28

    suspend fun extract(file: File, sampleCount: Int = DEFAULT_SAMPLE_COUNT): List<Int> = withContext(Dispatchers.IO) {
        if (!file.exists() || file.length() <= 0L || sampleCount <= 0) {
            return@withContext List(DEFAULT_SAMPLE_COUNT) { 0 }
        }

        runCatching {
            val extractor = MediaExtractor()
            extractor.setDataSource(file.absolutePath)
            val trackIndex = (0 until extractor.trackCount).firstOrNull { index ->
                extractor.getTrackFormat(index).getString(MediaFormat.KEY_MIME)?.startsWith("audio/") == true
            } ?: return@runCatching List(sampleCount) { 0 }

            extractor.selectTrack(trackIndex)
            val inputFormat = extractor.getTrackFormat(trackIndex)
            val mimeType = inputFormat.getString(MediaFormat.KEY_MIME) ?: return@runCatching List(sampleCount) { 0 }
            val codec = MediaCodec.createDecoderByType(mimeType)
            codec.configure(inputFormat, null, null, 0)
            codec.start()

            val outputInfo = MediaCodec.BufferInfo()
            val declaredSampleRate = inputFormat.getIntegerSafely(MediaFormat.KEY_SAMPLE_RATE) ?: 16_000
            val durationUs = inputFormat.getLongSafely(MediaFormat.KEY_DURATION) ?: 0L
            val expectedSamples = if (durationUs > 0L) {
                ((durationUs / 1_000_000.0) * declaredSampleRate).roundToInt().coerceAtLeast(sampleCount)
            } else {
                declaredSampleRate * 5
            }
            val bucketSize = (expectedSamples / sampleCount).coerceAtLeast(1)
            val peaks = IntArray(sampleCount)
            var inputEnded = false
            var outputEnded = false
            var sampleCursor = 0

            while (!outputEnded) {
                if (!inputEnded) {
                    val inputBufferIndex = codec.dequeueInputBuffer(10_000)
                    if (inputBufferIndex >= 0) {
                        val inputBuffer = codec.getInputBuffer(inputBufferIndex)
                        val sampleSize = extractor.readSampleData(inputBuffer ?: ByteBuffer.allocate(0), 0)
                        if (sampleSize < 0) {
                            codec.queueInputBuffer(
                                inputBufferIndex,
                                0,
                                0,
                                0L,
                                MediaCodec.BUFFER_FLAG_END_OF_STREAM
                            )
                            inputEnded = true
                        } else {
                            codec.queueInputBuffer(
                                inputBufferIndex,
                                0,
                                sampleSize,
                                extractor.sampleTime,
                                0
                            )
                            extractor.advance()
                        }
                    }
                }

                when (val outputBufferIndex = codec.dequeueOutputBuffer(outputInfo, 10_000)) {
                    MediaCodec.INFO_OUTPUT_FORMAT_CHANGED -> {
                        // Decoder output format changed; sample parsing continues from raw PCM output buffers.
                    }
                    MediaCodec.INFO_TRY_AGAIN_LATER -> Unit
                    else -> if (outputBufferIndex >= 0) {
                        val outputBuffer = codec.getOutputBuffer(outputBufferIndex)
                        if (outputBuffer != null && outputInfo.size > 0) {
                            outputBuffer.position(outputInfo.offset)
                            outputBuffer.limit(outputInfo.offset + outputInfo.size)
                            val pcmBytes = ByteArray(outputInfo.size)
                            outputBuffer.get(pcmBytes)
                            readPcmIntoBuckets(
                                pcmBytes = pcmBytes,
                                bucketSize = bucketSize,
                                peaks = peaks,
                                startSampleIndex = sampleCursor
                            ).also { consumedSamples ->
                                sampleCursor += consumedSamples
                            }
                        }
                        if ((outputInfo.flags and MediaCodec.BUFFER_FLAG_END_OF_STREAM) != 0) {
                            outputEnded = true
                        }
                        codec.releaseOutputBuffer(outputBufferIndex, false)
                    }
                }
            }

            codec.stop()
            codec.release()
            extractor.release()

            normalize(peaks.toList())
        }.getOrElse {
            List(sampleCount) { 0 }
        }
    }

    private fun readPcmIntoBuckets(
        pcmBytes: ByteArray,
        bucketSize: Int,
        peaks: IntArray,
        startSampleIndex: Int
    ): Int {
        val shortBuffer = ByteBuffer.wrap(pcmBytes).order(ByteOrder.LITTLE_ENDIAN).asShortBuffer()
        var localSampleIndex = startSampleIndex
        repeat(shortBuffer.remaining()) {
            val raw = shortBuffer.get().toInt()
            val amplitude = kotlin.math.abs(raw).coerceAtMost(Short.MAX_VALUE.toInt())
            val bucketIndex = (localSampleIndex / bucketSize).coerceIn(0, peaks.lastIndex)
            if (amplitude > peaks[bucketIndex]) {
                peaks[bucketIndex] = amplitude
            }
            localSampleIndex++
        }
        return shortBuffer.position()
    }

    private fun normalize(peaks: List<Int>): List<Int> {
        if (peaks.isEmpty()) return emptyList()
        return peaks.map { peak ->
            if (peak <= 0) {
                0
            } else {
                (sqrt(peak / Short.MAX_VALUE.toFloat()) * 100f).roundToInt().coerceIn(2, 100)
            }
        }
    }

    private fun MediaFormat.getIntegerSafely(key: String): Int? = runCatching {
        if (containsKey(key)) getInteger(key) else null
    }.getOrNull()

    private fun MediaFormat.getLongSafely(key: String): Long? = runCatching {
        if (containsKey(key)) getLong(key) else null
    }.getOrNull()
}
