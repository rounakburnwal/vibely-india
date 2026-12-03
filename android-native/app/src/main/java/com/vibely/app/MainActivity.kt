package com.vibely.app

import android.Manifest
import android.content.Intent
import android.content.pm.PackageManager
import android.graphics.Color
import android.os.Build
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.result.contract.ActivityResultContracts
import androidx.activity.compose.setContent
import androidx.core.content.ContextCompat
import androidx.lifecycle.viewmodel.compose.viewModel
import com.vibely.app.data.ApiClient
import com.vibely.app.data.AuthRepository
import com.vibely.app.data.DiscoverRepository
import com.vibely.app.data.PendingChatMessageStore
import com.vibely.app.data.ProfileRepository
import com.vibely.app.data.PushTokenManager
import com.vibely.app.data.SupportRepository
import com.vibely.app.data.TokenManager
import com.vibely.app.notifications.NotificationRoute
import com.vibely.app.notifications.PushNotificationHelper
import com.vibely.app.ui.AuthViewModel
import com.vibely.app.ui.AuthViewModelFactory
import com.vibely.app.ui.VibelyApp
import kotlinx.coroutines.flow.MutableStateFlow

class MainActivity : ComponentActivity() {
    private val notificationRoute = MutableStateFlow<NotificationRoute?>(null)

    private val notificationPermissionLauncher = registerForActivityResult(ActivityResultContracts.RequestPermission()) {
        // Vibely keeps working normally whether notification permission is allowed or denied.
        getSharedPreferences("vibely_push", MODE_PRIVATE).edit().putBoolean(KEY_NOTIFICATION_PERMISSION_ASKED, true).apply()
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        window.statusBarColor = Color.rgb(251, 247, 242)
        window.navigationBarColor = Color.rgb(255, 253, 249)
        PushNotificationHelper.createChannels(this)
        requestNotificationPermissionIfNeeded()
        notificationRoute.value = NotificationRoute.fromIntent(intent)

        val tokenManager = TokenManager(this)
        val pushTokenManager = PushTokenManager(this)
        val pendingChatMessageStore = PendingChatMessageStore(this)
        val authRepository = AuthRepository(ApiClient.authApi, tokenManager)
        val profileRepository = ProfileRepository(ApiClient.profileApi, tokenManager)
        val discoverRepository = DiscoverRepository(ApiClient.discoverApi, tokenManager)
        val supportRepository = SupportRepository(ApiClient.supportApi, tokenManager)

        setContent {
            val viewModel: AuthViewModel = viewModel(
                factory = AuthViewModelFactory(
                    authRepository,
                    profileRepository,
                    discoverRepository,
                    supportRepository,
                    pushTokenManager,
                    pendingChatMessageStore
                )
            )
            VibelyApp(viewModel, notificationRoute)
        }
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)
        notificationRoute.value = NotificationRoute.fromIntent(intent)
    }

    private fun requestNotificationPermissionIfNeeded() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            val granted = ContextCompat.checkSelfPermission(this, Manifest.permission.POST_NOTIFICATIONS) == PackageManager.PERMISSION_GRANTED
            val alreadyAsked = getSharedPreferences("vibely_push", MODE_PRIVATE).getBoolean(KEY_NOTIFICATION_PERMISSION_ASKED, false)
            if (!granted && !alreadyAsked) {
                notificationPermissionLauncher.launch(Manifest.permission.POST_NOTIFICATIONS)
            }
        }
    }

    companion object {
        private const val KEY_NOTIFICATION_PERMISSION_ASKED = "notification_permission_asked"
    }
}
