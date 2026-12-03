package com.vibely.app.notifications

import kotlinx.coroutines.flow.MutableSharedFlow
import kotlinx.coroutines.flow.asSharedFlow

object ChatRefreshEvents {
    private val _messageMatchIds = MutableSharedFlow<Int>(extraBufferCapacity = 24)
    val messageMatchIds = _messageMatchIds.asSharedFlow()

    fun notifyMessage(matchId: Int?) {
        if (matchId != null && matchId > 0) {
            _messageMatchIds.tryEmit(matchId)
        }
    }
}
