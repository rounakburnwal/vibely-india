package com.vibely.app.ui

import android.Manifest
import android.annotation.SuppressLint
import android.app.DatePickerDialog
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.media.MediaPlayer
import android.media.MediaDataSource
import android.media.MediaRecorder
import android.net.ConnectivityManager
import android.net.Network
import android.net.NetworkCapabilities
import android.net.NetworkRequest
import android.net.Uri
import android.os.Build
import android.os.Message
import android.webkit.CookieManager
import android.webkit.WebChromeClient
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.activity.compose.BackHandler
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.PickVisualMediaRequest
import androidx.activity.result.contract.ActivityResultContracts
import androidx.browser.customtabs.CustomTabsIntent
import androidx.compose.animation.AnimatedContent
import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.SizeTransform
import androidx.compose.animation.expandVertically
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.slideInHorizontally
import androidx.compose.animation.slideInVertically
import androidx.compose.animation.slideOutHorizontally
import androidx.compose.animation.slideOutVertically
import androidx.compose.animation.shrinkVertically
import androidx.compose.animation.core.Animatable
import androidx.compose.animation.core.FastOutSlowInEasing
import androidx.compose.animation.core.RepeatMode
import androidx.compose.animation.core.Spring
import androidx.compose.animation.core.animateDpAsState
import androidx.compose.animation.core.animateFloat
import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.animation.core.infiniteRepeatable
import androidx.compose.animation.core.rememberInfiniteTransition
import androidx.compose.animation.core.spring
import androidx.compose.animation.core.tween
import androidx.compose.animation.togetherWith
import androidx.compose.foundation.Image
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.clickable
import androidx.compose.foundation.gestures.awaitEachGesture
import androidx.compose.foundation.gestures.awaitFirstDown
import androidx.compose.foundation.gestures.detectTapGestures
import androidx.compose.foundation.gestures.detectHorizontalDragGestures
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.BoxScope
import androidx.compose.foundation.layout.BoxWithConstraints
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ColumnScope
import androidx.compose.foundation.ExperimentalFoundationApi
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxHeight
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.offset
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.systemBarsPadding
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.itemsIndexed
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.foundation.relocation.BringIntoViewRequester
import androidx.compose.foundation.relocation.bringIntoViewRequester
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.ArrowForward
import androidx.compose.material.icons.rounded.CardGiftcard
import androidx.compose.material.icons.rounded.ChatBubble
import androidx.compose.material.icons.rounded.Explore
import androidx.compose.material.icons.rounded.Favorite
import androidx.compose.material.icons.rounded.FavoriteBorder
import androidx.compose.material.icons.rounded.Home
import androidx.compose.material.icons.rounded.Lock
import androidx.compose.material.icons.rounded.Notifications
import androidx.compose.material.icons.rounded.Person
import androidx.compose.material.icons.rounded.PhotoCamera
import androidx.compose.material.icons.rounded.QuestionAnswer
import androidx.compose.material.icons.rounded.Security
import androidx.compose.material.icons.rounded.Verified
import androidx.compose.material.icons.rounded.Visibility
import androidx.compose.material.icons.rounded.VisibilityOff
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Switch
import androidx.compose.material3.SwitchDefaults
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.Immutable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.rememberUpdatedState
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.saveable.rememberSaveableStateHolder
import androidx.compose.runtime.setValue
import androidx.compose.runtime.snapshotFlow
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.blur
import androidx.compose.ui.draw.clip
import androidx.compose.ui.draw.shadow
import androidx.compose.ui.geometry.CornerRadius
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.graphics.drawscope.rotate
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.graphics.lerp
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.input.pointer.PointerEventPass
import androidx.compose.ui.input.pointer.pointerInput
import androidx.compose.ui.input.pointer.util.VelocityTracker
import androidx.compose.ui.input.nestedscroll.NestedScrollConnection
import androidx.compose.ui.input.nestedscroll.NestedScrollSource
import androidx.compose.ui.input.nestedscroll.nestedScroll
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.focus.FocusRequester
import androidx.compose.ui.focus.focusRequester
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalDensity
import androidx.compose.ui.platform.LocalSoftwareKeyboardController
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.semantics.contentDescription
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.text.SpanStyle
import androidx.compose.ui.text.buildAnnotatedString
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.font.FontStyle
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.text.withStyle
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.unit.Velocity
import androidx.compose.ui.viewinterop.AndroidView
import coil.compose.AsyncImage
import coil.request.ImageRequest
import com.vibely.app.BuildConfig
import com.vibely.app.R
import com.vibely.app.auth.GoogleAuthManager
import com.vibely.app.data.BlockedUserPayload
import com.vibely.app.data.BoostStatusData
import com.vibely.app.data.ChatData
import com.vibely.app.data.ChatMediaClient
import com.vibely.app.data.ChatMessagePayload
import com.vibely.app.data.ChatUserPayload
import com.vibely.app.data.CompletionPayload
import com.vibely.app.data.DiscoverProfilePayload
import com.vibely.app.data.ADMIN_LOGOUT_MESSAGE
import com.vibely.app.data.ImageUploadOptimizer
import com.vibely.app.data.LikeLimitPayload
import com.vibely.app.data.LikeReceivedPayload
import com.vibely.app.data.MatchPayload
import com.vibely.app.data.MessageReactionPayload
import com.vibely.app.data.NotificationSettingsPayload
import com.vibely.app.data.PayuStartData
import com.vibely.app.data.PhotoPayload
import com.vibely.app.data.PremiumPlanPayload
import com.vibely.app.data.ProfilePayload
import com.vibely.app.data.PromptPayload
import com.vibely.app.data.PushTokenManager
import com.vibely.app.data.TokenManager
import com.vibely.app.data.ReferralDashboardData
import com.vibely.app.data.ReplyPreviewPayload
import com.vibely.app.data.SubscriptionStatusData
import com.vibely.app.data.SupportConversationPayload
import com.vibely.app.data.SupportMessagePayload
import com.vibely.app.data.UserPayload
import com.vibely.app.notifications.ChatRefreshEvents
import com.vibely.app.notifications.NotificationRoute
import androidx.core.content.FileProvider
import androidx.core.content.ContextCompat
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.LifecycleEventObserver
import androidx.lifecycle.compose.LocalLifecycleOwner
import kotlinx.coroutines.delay
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.Job
import kotlinx.coroutines.flow.distinctUntilChanged
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch
import java.io.File
import java.net.URLEncoder
import java.time.LocalDate
import java.time.format.DateTimeFormatter
import java.util.Calendar
import java.util.TimeZone
import kotlin.math.abs
import kotlin.math.min

private val Warm = Color(0xFFFBF7F2)
private val Ink = Color(0xFF171514)
private val Muted = Color(0xFF746D66)
private val Purple = Color(0xFF6F55EF)
private val PurpleSoft = Color(0xFFEFE9FF)
private val Panel = Color(0xFFFFFDF9)
private val LavenderBorder = Color(0xFFE8DDF8)
private val Pink = Color(0xFFE85D8D)
private val PinkSoft = Color(0xFFFFEAF2)

private enum class ProfileEditSection {
    About,
    Photos,
    Interests,
    Prompts
}

@Immutable
private data class HomeShellState(
    val user: UserPayload? = null,
    val discoverProfile: DiscoverProfilePayload? = null,
    val discoverFilters: Map<String, String> = emptyMap(),
    val likeLimit: LikeLimitPayload? = null,
    val discoverLoading: Boolean = false,
    val actionLoading: Boolean = false,
    val likes: List<LikeReceivedPayload> = emptyList(),
    val likesLocked: Boolean = false,
    val likesUpgradeMessage: String? = null,
    val likesTier: String = "free",
    val likesTeaserCount: Int = 0,
    val likesVisibleCount: Int = 0,
    val canSeeFullLikes: Boolean = false,
    val matches: List<MatchPayload> = emptyList(),
    val saving: Boolean = false,
    val safetyLoading: Boolean = false,
    val blockedUsers: List<BlockedUserPayload> = emptyList(),
    val premiumLoading: Boolean = false,
    val paymentLoading: Boolean = false,
    val plans: List<PremiumPlanPayload> = emptyList(),
    val subscriptionStatus: SubscriptionStatusData? = null,
    val superLikesStatus: LikeLimitPayload? = null,
    val notificationSettings: NotificationSettingsPayload = NotificationSettingsPayload(),
    val referralDashboard: ReferralDashboardData? = null,
    val referralLoading: Boolean = false,
    val payuCheckout: PayuStartData? = null,
    val matchUser: DiscoverProfilePayload? = null,
    val matchId: Int? = null,
    val message: String? = null
)

@Immutable
private data class DiscoverTabState(
    val profile: DiscoverProfilePayload? = null,
    val filters: Map<String, String> = emptyMap(),
    val likeLimit: LikeLimitPayload? = null,
    val loading: Boolean = false,
    val actionLoading: Boolean = false,
    val message: String? = null
)

@Immutable
private data class LikesTabState(
    val likes: List<LikeReceivedPayload> = emptyList(),
    val locked: Boolean = false,
    val tier: String = "free",
    val teaserCount: Int = 0,
    val visibleCount: Int = 0,
    val canSeeFullLikes: Boolean = false,
    val subscriptionStatus: SubscriptionStatusData? = null,
    val upgradeMessage: String? = null,
    val loading: Boolean = false,
    val actionLoading: Boolean = false,
    val message: String? = null
)

@Immutable
private data class MatchesTabState(
    val matches: List<MatchPayload> = emptyList(),
    val loading: Boolean = false
)

@Immutable
private data class ChatScreenState(
    val activeChatMatchId: Int? = null,
    val chat: ChatData? = null,
    val matches: List<MatchPayload> = emptyList(),
    val chatLoading: Boolean = false,
    val chatPagingLoading: Boolean = false,
    val sendingMessage: Boolean = false,
    val safetyLoading: Boolean = false,
    val message: String? = null
)

@Immutable
private data class SupportChatScreenState(
    val open: Boolean = false,
    val conversation: SupportConversationPayload? = null,
    val messages: List<SupportMessagePayload> = emptyList(),
    val loading: Boolean = false,
    val sending: Boolean = false,
    val message: String? = null
)

@Composable
fun VibelyApp(viewModel: AuthViewModel, notificationRoutes: StateFlow<NotificationRoute?>? = null) {
    val state by viewModel.state.collectAsState()
    val notificationRoute by notificationRoutes?.collectAsState() ?: remember { mutableStateOf(null) }
    val adminLogoutMessage = remember(state.message, state.route) {
        if (state.route == AppRoute.Home && state.message == ADMIN_LOGOUT_MESSAGE) state.message else null
    }
    var showAdminLogoutDialog by rememberSaveable(adminLogoutMessage) { mutableStateOf(adminLogoutMessage != null) }
    val homeShellState = remember(
        state.user,
        state.discoverProfile,
        state.discoverFilters,
        state.likeLimit,
        state.discoverLoading,
        state.actionLoading,
        state.likes,
        state.likesLocked,
        state.likesUpgradeMessage,
        state.likesTier,
        state.likesTeaserCount,
        state.likesVisibleCount,
        state.canSeeFullLikes,
        state.matches,
        state.saving,
        state.safetyLoading,
        state.blockedUsers,
        state.premiumLoading,
        state.paymentLoading,
        state.plans,
        state.subscriptionStatus,
        state.superLikesStatus,
        state.notificationSettings,
        state.referralDashboard,
        state.referralLoading,
        state.payuCheckout,
        state.matchUser,
        state.matchId,
        state.message,
        adminLogoutMessage
    ) {
        HomeShellState(
            user = state.user,
            discoverProfile = state.discoverProfile,
            discoverFilters = state.discoverFilters,
            likeLimit = state.likeLimit,
            discoverLoading = state.discoverLoading,
            actionLoading = state.actionLoading,
            likes = state.likes,
            likesLocked = state.likesLocked,
            likesUpgradeMessage = state.likesUpgradeMessage,
            likesTier = state.likesTier,
            likesTeaserCount = state.likesTeaserCount,
            likesVisibleCount = state.likesVisibleCount,
            canSeeFullLikes = state.canSeeFullLikes,
            matches = state.matches,
            saving = state.saving,
            safetyLoading = state.safetyLoading,
            blockedUsers = state.blockedUsers,
            premiumLoading = state.premiumLoading,
            paymentLoading = state.paymentLoading,
            plans = state.plans,
            subscriptionStatus = state.subscriptionStatus,
            superLikesStatus = state.superLikesStatus,
            notificationSettings = state.notificationSettings,
            referralDashboard = state.referralDashboard,
            referralLoading = state.referralLoading,
            payuCheckout = state.payuCheckout,
            matchUser = state.matchUser,
            matchId = state.matchId,
            message = if (adminLogoutMessage != null) null else state.message
        )
    }
    val chatScreenState = remember(
        state.activeChatMatchId,
        state.chat,
        state.matches,
        state.chatLoading,
        state.chatPagingLoading,
        state.sendingMessage,
        state.safetyLoading,
        state.message,
        adminLogoutMessage
    ) {
        ChatScreenState(
            activeChatMatchId = state.activeChatMatchId,
            chat = state.chat,
            matches = state.matches,
            chatLoading = state.chatLoading,
            chatPagingLoading = state.chatPagingLoading,
            sendingMessage = state.sendingMessage,
            safetyLoading = state.safetyLoading,
            message = if (adminLogoutMessage != null) null else state.message
        )
    }
    val supportChatState = remember(
        state.supportChatOpen,
        state.supportConversation,
        state.supportMessages,
        state.supportChatLoading,
        state.supportSendingMessage,
        state.message,
        adminLogoutMessage
    ) {
        SupportChatScreenState(
            open = state.supportChatOpen,
            conversation = state.supportConversation,
            messages = state.supportMessages,
            loading = state.supportChatLoading,
            sending = state.supportSendingMessage,
            message = if (adminLogoutMessage != null) null else state.message
        )
    }
    val context = LocalContext.current
    val lifecycleOwner = LocalLifecycleOwner.current
    val pushTokenManager = remember(context) { PushTokenManager(context) }
    val googleAuthManager = remember(context) { GoogleAuthManager(context) }
    val googleLauncher = rememberLauncherForActivityResult(ActivityResultContracts.StartActivityForResult()) { result ->
        googleAuthManager.idTokenFromIntent(result.data)
            .onSuccess(viewModel::googleLogin)
            .onFailure { error -> viewModel.googleLoginFailed(error.message ?: "Could not complete Google sign in.") }
    }
    val onGoogleSignIn = {
        if (!googleAuthManager.isConfigured()) {
            viewModel.googleLoginFailed(GoogleAuthManager.SETUP_MESSAGE)
        } else {
            googleLauncher.launch(googleAuthManager.signInIntent())
        }
    }

    LaunchedEffect(Unit) {
        viewModel.bootstrap()
    }
    LaunchedEffect(notificationRoute?.clickId) {
        notificationRoute?.let(viewModel::handleNotificationRoute)
    }

    DisposableEffect(context) {
        val connectivityManager = context.getSystemService(Context.CONNECTIVITY_SERVICE) as? ConnectivityManager
        if (connectivityManager == null) {
            onDispose { }
        } else {
            val callback = object : ConnectivityManager.NetworkCallback() {
                override fun onAvailable(network: Network) {
                    viewModel.onNetworkAvailable()
                }
            }
            runCatching {
                connectivityManager.registerNetworkCallback(
                    NetworkRequest.Builder()
                        .addCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET)
                        .build(),
                    callback
                )
            }
            onDispose {
                runCatching { connectivityManager.unregisterNetworkCallback(callback) }
            }
        }
    }

    DisposableEffect(lifecycleOwner) {
        val observer = LifecycleEventObserver { _, event ->
            when (event) {
                Lifecycle.Event.ON_START -> pushTokenManager.setAppForeground(true)
                Lifecycle.Event.ON_STOP -> pushTokenManager.setAppForeground(false)
                else -> Unit
            }
        }
        lifecycleOwner.lifecycle.addObserver(observer)
        pushTokenManager.setAppForeground(lifecycleOwner.lifecycle.currentState.isAtLeast(Lifecycle.State.STARTED))
        onDispose {
            lifecycleOwner.lifecycle.removeObserver(observer)
            pushTokenManager.setAppForeground(false)
        }
    }

    MaterialTheme(
        colorScheme = MaterialTheme.colorScheme.copy(
            background = Warm,
            surface = Panel,
            primary = Purple,
            onPrimary = Color.White,
            onBackground = Ink,
            onSurface = Ink
        )
    ) {
        Surface(
            modifier = Modifier.fillMaxSize(),
            color = Warm
        ) {
            when (state.route) {
                AppRoute.Splash -> SplashScreen()
                AppRoute.Welcome -> WelcomeScreen(
                    loading = state.loading,
                    onSignup = { viewModel.go(AppRoute.Signup) },
                    onLogin = { viewModel.go(AppRoute.Login) }
                )
                AppRoute.Signup -> SignupScreen(
                    loading = state.loading,
                    message = state.message,
                    onBack = { viewModel.go(AppRoute.Welcome) },
                    onLogin = { viewModel.go(AppRoute.Login) },
                    onGoogle = onGoogleSignIn,
                    onSubmit = viewModel::signup
                )
                AppRoute.Login -> LoginScreen(
                    loading = state.loading,
                    message = state.message,
                    onBack = { viewModel.go(AppRoute.Welcome) },
                    onSignup = { viewModel.go(AppRoute.Signup) },
                    onForgotPassword = viewModel::showForgotPasswordPlaceholder,
                    onGoogle = onGoogleSignIn,
                    onSubmit = viewModel::login
                )
                AppRoute.ProfileSetup -> ProfileSetupScreen(state, viewModel)
                AppRoute.Home -> HomeShell(
                    state = homeShellState,
                    chatState = chatScreenState,
                    supportState = supportChatState,
                    onRefresh = viewModel::refreshMe,
                    onLogout = viewModel::logout,
                    onLoadDiscover = viewModel::loadDiscover,
                    onApplyDiscoverFilters = viewModel::applyDiscoverFilters,
                    onClearDiscoverFilters = viewModel::clearDiscoverFilters,
                    onLike = viewModel::likeCurrent,
                    onPass = viewModel::passCurrent,
                    onLoadLikes = viewModel::loadLikes,
                    onLikeBack = viewModel::likeFromLikes,
                    onLoadMatches = viewModel::loadMatches,
                    onOpenSupport = viewModel::openSupportChat,
                    onCloseSupport = viewModel::closeSupportChat,
                    onRefreshSupport = viewModel::refreshSupportChat,
                    onSendSupport = viewModel::sendSupportMessage,
                    onOpenChat = viewModel::openChat,
                    onCloseChat = viewModel::closeChat,
                    onRefreshChat = viewModel::refreshChat,
                    onMarkChatSeen = viewModel::markVisibleMessagesSeen,
                    onLoadOlderChat = viewModel::loadOlderMessages,
                    onSendMessage = viewModel::sendChatMessage,
                    onSendPhoto = viewModel::sendChatPhoto,
                    onSendVoice = viewModel::sendChatVoice,
                    onRetryChatMessage = viewModel::retryChatMessage,
                    onReactMessage = viewModel::reactToChatMessage,
                    onTyping = viewModel::sendTypingStatus,
                    onReportUser = viewModel::reportUser,
                    onBlockUser = viewModel::blockUser,
                    onUnmatch = viewModel::unmatchCurrent,
                    onLoadBlockedUsers = viewModel::loadBlockedUsers,
                    onUnblockUser = viewModel::unblockUser,
                    onLoadAccountSettings = viewModel::loadAccountSettings,
                    onSaveProfileEdit = viewModel::saveProfileEdit,
                    onSaveInterests = viewModel::saveInterests,
                    onSavePrompts = viewModel::savePrompts,
                    onUploadManagedPhotos = viewModel::uploadManagedPhotos,
                    onSetMainPhoto = viewModel::setMainPhoto,
                    onDeletePhoto = viewModel::deletePhoto,
                    onMovePhoto = viewModel::movePhoto,
                    onSavePrivacy = viewModel::savePrivacy,
                    onSaveNotifications = viewModel::saveNotificationSettings,
                    onDeleteAccount = viewModel::deleteAccount,
                    onLoadPremium = viewModel::loadPremium,
                    onStartPayu = viewModel::startPayu,
                    onActivateBoost = viewModel::activateBoost,
                    onLoadReferralDashboard = viewModel::loadReferralDashboard,
                    onSendTestNotification = viewModel::sendTestNotification,
                    onOpenProfileVerification = viewModel::openVerificationFromProfile,
                    onOpenSafetyVerification = viewModel::openVerificationFromSafety,
                    onDismissMessage = viewModel::clearMessage,
                    onRefreshSubscription = viewModel::refreshSubscriptionStatus,
                    onCheckoutOpened = viewModel::markPayuCheckoutOpened,
                    onCheckoutReturned = viewModel::payuCheckoutReturned,
                    onCheckoutCancelled = viewModel::payuCheckoutCancelled,
                    onCheckoutFailed = viewModel::payuCheckoutFailed,
                    onCheckoutCompleted = viewModel::payuCheckoutCompleted,
                    onDismissMatch = viewModel::dismissMatch
                )
            }

            if (showAdminLogoutDialog && adminLogoutMessage != null) {
                AdminForcedLogoutDialog(
                    onConfirm = {
                        showAdminLogoutDialog = false
                        viewModel.acknowledgeAdminLogout()
                    }
                )
            }
        }
    }
}

@Composable
private fun VibelyDialogHeader(
    title: String,
    icon: String,
    tone: Color = Purple
) {
    Row(
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        Surface(
            modifier = Modifier.size(42.dp),
            shape = CircleShape,
            color = tone.copy(alpha = 0.12f)
        ) {
            Box(contentAlignment = Alignment.Center) {
                Text(
                    text = icon,
                    color = tone,
                    fontSize = 18.sp,
                    fontWeight = FontWeight.ExtraBold
                )
            }
        }
        Text(
            text = title,
            color = Ink,
            fontSize = 20.sp,
            lineHeight = 24.sp,
            fontWeight = FontWeight.ExtraBold
        )
    }
}

@Composable
private fun VibelyDialogMessage(message: String) {
    Text(
        text = message,
        color = Muted,
        fontSize = 14.sp,
        lineHeight = 20.sp,
        fontWeight = FontWeight.Medium
    )
}

@Composable
private fun VibelyDialogPrimaryButton(
    label: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    danger: Boolean = false
) {
    Button(
        onClick = onClick,
        modifier = modifier.height(44.dp),
        shape = RoundedCornerShape(999.dp),
        contentPadding = PaddingValues(horizontal = 18.dp, vertical = 0.dp),
        colors = ButtonDefaults.buttonColors(
            containerColor = if (danger) Color(0xFFB5475C) else Purple,
            contentColor = Color.White
        )
    ) {
        Text(label, fontSize = 13.sp, fontWeight = FontWeight.ExtraBold)
    }
}

@Composable
private fun VibelyDialogSecondaryButton(
    label: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    danger: Boolean = false
) {
    OutlinedButton(
        onClick = onClick,
        modifier = modifier.height(44.dp),
        shape = RoundedCornerShape(999.dp),
        contentPadding = PaddingValues(horizontal = 16.dp, vertical = 0.dp),
        colors = ButtonDefaults.outlinedButtonColors(
            containerColor = if (danger) Color(0xFFFFF2F5) else Color.White,
            contentColor = if (danger) Color(0xFFB5475C) else Ink
        )
    ) {
        Text(label, fontSize = 13.sp, fontWeight = FontWeight.Bold)
    }
}

@Composable
private fun AdminForcedLogoutDialog(onConfirm: () -> Unit) {
    AlertDialog(
        onDismissRequest = { },
        shape = RoundedCornerShape(30.dp),
        containerColor = Panel,
        tonalElevation = 0.dp,
        title = {
            VibelyDialogHeader(
                title = "Logged out by admin",
                icon = "!",
                tone = Color(0xFFB5475C)
            )
        },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(12.dp)) {
                VibelyDialogMessage(
                    "Your session was ended from the admin panel. Please log in again to continue using Vibely India."
                )
                Surface(
                    shape = RoundedCornerShape(18.dp),
                    color = Color(0xFFFFF2F5)
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 14.dp, vertical = 12.dp),
                        horizontalArrangement = Arrangement.spacedBy(10.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Surface(
                            modifier = Modifier.size(34.dp),
                            shape = CircleShape,
                            color = Color(0xFFB5475C).copy(alpha = 0.12f)
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                Text(
                                    text = "V",
                                    color = Color(0xFFB5475C),
                                    fontWeight = FontWeight.ExtraBold
                                )
                            }
                        }
                        Text(
                            text = "For your security, this device now needs a fresh sign in.",
                            color = Ink,
                            fontSize = 13.sp,
                            lineHeight = 18.sp
                        )
                    }
                }
            }
        },
        confirmButton = {
            VibelyDialogPrimaryButton("Log in again", onConfirm)
        }
    )
}

@Composable
private fun SplashScreen() {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Warm),
        contentAlignment = Alignment.Center
    ) {
        WelcomeDecorBackground()
        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            LogoMark(size = 72)
            Spacer(Modifier.height(20.dp))
            Text("Vibely", color = Ink, fontSize = 46.sp, fontWeight = FontWeight.ExtraBold)
            Text("Find your vibe.", color = Muted, fontSize = 17.sp)
        }
    }
}

@Composable
private fun WelcomeScreen(loading: Boolean, onSignup: () -> Unit, onLogin: () -> Unit) {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Warm)
    ) {
        WelcomeDecorBackground()
        Column(
            modifier = Modifier
                .fillMaxSize()
                .systemBarsPadding()
                .navigationBarsPadding()
                .padding(horizontal = 22.dp),
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Spacer(Modifier.height(38.dp))
            LogoMark(size = 44)
            Spacer(Modifier.height(22.dp))
            Text(
                "WELCOME TO VIBELY",
                color = Purple,
                fontSize = 10.sp,
                letterSpacing = 4.sp,
                fontWeight = FontWeight.ExtraBold,
                textAlign = TextAlign.Center
            )
            Spacer(Modifier.height(8.dp))
            Text(
                "â™¥",
                color = Purple.copy(alpha = 0.78f),
                fontSize = 12.sp,
                lineHeight = 12.sp,
                textAlign = TextAlign.Center
            )
            Spacer(Modifier.height(18.dp))
            WelcomeHeadline()
            Spacer(Modifier.height(18.dp))
            Text(
                "Meet verified people nearby through\nphotos, prompts, and real interests.",
                modifier = Modifier.widthIn(max = 310.dp),
                color = Color(0xFF77717F),
                fontSize = 14.sp,
                lineHeight = 22.sp,
                fontWeight = FontWeight.Medium,
                textAlign = TextAlign.Center
            )
            Spacer(Modifier.height(34.dp))
            WelcomeActionButton(
                label = "Create account",
                primary = true,
                loading = loading,
                onClick = onSignup
            )
            Spacer(Modifier.height(12.dp))
            WelcomeActionButton(
                label = "Sign in",
                primary = false,
                loading = false,
                onClick = onLogin
            )
            Spacer(Modifier.weight(1f))
            WelcomeTrustLine()
            Spacer(Modifier.height(12.dp))
        }
    }
}

@Composable
private fun WelcomeDecorBackground() {
    Canvas(modifier = Modifier.fillMaxSize()) {
        drawRect(Warm)
        drawOval(
            brush = Brush.radialGradient(
                colors = listOf(
                    Color(0xFFE7DAFF).copy(alpha = 0.84f),
                    Color(0xFFF6DCEB).copy(alpha = 0.36f),
                    Color.Transparent
                ),
                center = Offset(size.width * 0.83f, size.height * 0.04f),
                radius = size.width * 0.55f
            ),
            topLeft = Offset(size.width * 0.58f, -size.height * 0.16f),
            size = Size(size.width * 0.66f, size.height * 0.42f)
        )
        drawOval(
            brush = Brush.radialGradient(
                colors = listOf(
                    Color(0xFFF6DCEB).copy(alpha = 0.42f),
                    Color(0xFFEDE4FF).copy(alpha = 0.34f),
                    Color.Transparent
                ),
                center = Offset(size.width * 0.0f, size.height * 0.76f),
                radius = size.width * 0.72f
            ),
            topLeft = Offset(-size.width * 0.48f, size.height * 0.56f),
            size = Size(size.width * 0.86f, size.height * 0.56f)
        )
        drawSparkle(Offset(size.width * 0.91f, size.height * 0.20f), 7f)
        drawSparkle(Offset(size.width * 0.07f, size.height * 0.58f), 6f)
    }
}

private fun androidx.compose.ui.graphics.drawscope.DrawScope.drawSparkle(center: Offset, radius: Float) {
    val color = Purple.copy(alpha = 0.22f)
    drawLine(
        color = color,
        start = Offset(center.x - radius, center.y),
        end = Offset(center.x + radius, center.y),
        strokeWidth = 1.4f,
        cap = StrokeCap.Round
    )
    drawLine(
        color = color,
        start = Offset(center.x, center.y - radius),
        end = Offset(center.x, center.y + radius),
        strokeWidth = 1.4f,
        cap = StrokeCap.Round
    )
}

@Composable
private fun WelcomeHeadline() {
    Text(
        text = buildAnnotatedString {
            withStyle(SpanStyle(color = Color(0xFF141421))) {
                append("Dating feels\nbetter when\nthe ")
            }
            withStyle(
                SpanStyle(
                    color = Purple,
                    fontStyle = FontStyle.Italic
                )
            ) {
                append("vibe is real.")
            }
        },
        modifier = Modifier.widthIn(max = 340.dp),
        fontSize = 41.sp,
        lineHeight = 45.sp,
        fontFamily = FontFamily.Serif,
        fontWeight = FontWeight.Medium,
        textAlign = TextAlign.Center
    )
}

@Composable
private fun WelcomeActionButton(
    label: String,
    primary: Boolean,
    loading: Boolean,
    onClick: () -> Unit,
    enabled: Boolean = true
) {
    val shape = RoundedCornerShape(16.dp)
    val buttonModifier = Modifier
        .fillMaxWidth()
        .height(58.dp)
        .then(
            if (primary) {
                Modifier.shadow(
                    elevation = 18.dp,
                    shape = shape,
                    ambientColor = Purple.copy(alpha = 0.26f),
                    spotColor = Purple.copy(alpha = 0.30f)
                )
            } else {
                Modifier
            }
        )
        .clip(shape)
        .then(
            if (primary) {
                Modifier.background(
                    Brush.horizontalGradient(
                        colors = if (enabled) {
                            listOf(Color(0xFF6339F5), Purple)
                        } else {
                            listOf(Color(0xFFC9BFDD), Color(0xFFB9AECF))
                        }
                    )
                )
            } else {
                Modifier
                    .background(Color.White.copy(alpha = 0.42f))
                    .border(1.dp, Color(0xFFDAD3DF), shape)
            }
        )
        .clickable(enabled = enabled && !loading, onClick = onClick)

    Box(
        modifier = buttonModifier.padding(horizontal = 16.dp),
        contentAlignment = Alignment.Center
    ) {
        if (loading) {
            CircularProgressIndicator(
                modifier = Modifier.size(20.dp),
                color = if (primary) Color.White else Purple,
                strokeWidth = 2.dp
            )
        } else {
            Text(
                label,
                color = if (primary) Color.White else if (enabled) Ink else Color(0xFF9B94A3),
                fontSize = 14.sp,
                fontWeight = FontWeight.ExtraBold,
                textAlign = TextAlign.Center
            )
        }
    }
}

@Composable
private fun WelcomeTrustLine() {
    Row(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.Center,
        verticalAlignment = Alignment.CenterVertically
    ) {
        Box(
            modifier = Modifier
                .size(13.dp)
                .background(Purple, RoundedCornerShape(4.dp)),
            contentAlignment = Alignment.Center
        ) {
            Canvas(modifier = Modifier.size(8.dp)) {
                drawLine(
                    color = Color.White,
                    start = Offset(size.width * 0.18f, size.height * 0.55f),
                    end = Offset(size.width * 0.42f, size.height * 0.78f),
                    strokeWidth = 1.6f,
                    cap = StrokeCap.Round
                )
                drawLine(
                    color = Color.White,
                    start = Offset(size.width * 0.42f, size.height * 0.78f),
                    end = Offset(size.width * 0.84f, size.height * 0.22f),
                    strokeWidth = 1.6f,
                    cap = StrokeCap.Round
                )
            }
        }
        Spacer(Modifier.width(6.dp))
        Text("18+ only", color = Color(0xFF85808C), fontSize = 10.sp, fontWeight = FontWeight.Medium)
        TrustDot()
        Text("Verified profiles", color = Color(0xFF85808C), fontSize = 10.sp, fontWeight = FontWeight.Medium)
        TrustDot()
        Text("Real connections", color = Color(0xFF85808C), fontSize = 10.sp, fontWeight = FontWeight.Medium)
    }
}

@Composable
private fun TrustDot() {
    Spacer(Modifier.width(8.dp))
    Box(
        modifier = Modifier
            .size(3.dp)
            .background(Purple, CircleShape)
    )
    Spacer(Modifier.width(8.dp))
}

@Composable
private fun SignupScreen(
    loading: Boolean,
    message: String?,
    onBack: () -> Unit,
    onLogin: () -> Unit,
    onGoogle: () -> Unit,
    onSubmit: (String, String, String, String) -> Unit
) {
    var name by rememberSaveable { mutableStateOf("") }
    var email by rememberSaveable { mutableStateOf("") }
    var phone by rememberSaveable { mutableStateOf("") }
    var password by rememberSaveable { mutableStateOf("") }

    AuthFormScaffold(
        title = "Create your Vibely account",
        subtitle = "Start with a few details. Your profile stays private until you're ready.",
        message = message,
        loading = loading,
        onBack = onBack,
        submitLabel = "Create account",
        googleLabel = "Sign up with Google",
        onGoogle = onGoogle,
        bottomPrompt = "Already have an account?",
        bottomAction = "Sign in",
        onBottomAction = onLogin,
        onSubmit = { onSubmit(name, email, phone, password) }
    ) {
        AuthTextField("Name", name, { name = autoCapitalizeNameCity(it) })
        AuthTextField("Email", email, { email = it }, KeyboardType.Email)
        AuthIndianPhoneField(phone, { phone = it })
        AuthPasswordField("Password", password, { password = it })
    }
}

@Composable
private fun LoginScreen(
    loading: Boolean,
    message: String?,
    onBack: () -> Unit,
    onSignup: () -> Unit,
    onForgotPassword: () -> Unit,
    onGoogle: () -> Unit,
    onSubmit: (String, String) -> Unit
) {
    var identifier by rememberSaveable { mutableStateOf("") }
    var password by rememberSaveable { mutableStateOf("") }

    AuthFormScaffold(
        title = "Welcome back",
        subtitle = "Sign in and continue finding your vibe.",
        message = message,
        loading = loading,
        onBack = onBack,
        submitLabel = "Sign in",
        googleLabel = "Continue with Google",
        onGoogle = onGoogle,
        bottomPrompt = "New to Vibely?",
        bottomAction = "Create account",
        onBottomAction = onSignup,
        forgotPassword = onForgotPassword,
        onSubmit = { onSubmit(identifier, password) }
    ) {
        AuthTextField("Email or Phone Number", identifier, { identifier = it }, KeyboardType.Email)
        AuthPasswordField("Password", password, { password = it })
    }
}

@Composable
private fun AuthFormScaffold(
    title: String,
    subtitle: String,
    message: String?,
    loading: Boolean,
    onBack: () -> Unit,
    submitLabel: String,
    googleLabel: String,
    onGoogle: () -> Unit,
    bottomPrompt: String,
    bottomAction: String,
    onBottomAction: () -> Unit,
    forgotPassword: (() -> Unit)? = null,
    onSubmit: () -> Unit,
    fields: @Composable ColumnScope.() -> Unit
) {
    BackHandler(onBack = onBack)
    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Warm)
    ) {
        AuthBackground()
        Column(
            modifier = Modifier
                .fillMaxSize()
                .systemBarsPadding()
                .navigationBarsPadding()
                .imePadding()
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 22.dp, vertical = 20.dp),
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(48.dp)
            ) {
                VibelyBackButton(
                    onClick = onBack,
                    modifier = Modifier.align(Alignment.CenterStart)
                )
                VibelyLogo(42, Modifier.align(Alignment.Center))
            }
            Spacer(Modifier.height(22.dp))
            AuthTitle(title)
            Spacer(Modifier.height(10.dp))
            AuthSubtitle(subtitle)
            Spacer(Modifier.height(24.dp))
            Column(
                modifier = Modifier.widthIn(max = 340.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                fields()
                if (forgotPassword != null) {
                    Text(
                        "Forgot password?",
                        modifier = Modifier
                            .align(Alignment.End)
                            .clickable(onClick = forgotPassword),
                        color = Purple,
                        fontSize = 13.sp,
                        fontWeight = FontWeight.Bold
                    )
                }
                AuthErrorMessage(message)
                PrimaryGradientButton(submitLabel, loading, onSubmit)
                AuthDivider()
                GoogleAuthButton(googleLabel, onGoogle)
                AuthBottomLink(bottomPrompt, bottomAction, onBottomAction)
            }
            Spacer(Modifier.height(30.dp))
            WelcomeTrustLine()
        }
    }
}

@Composable
private fun AuthBackground() {
    WelcomeDecorBackground()
}

@Composable
private fun VibelyLogo(size: Int, modifier: Modifier = Modifier) {
    Box(modifier = modifier) {
        LogoMark(size)
    }
}

@Composable
private fun VibelyBackButton(onClick: () -> Unit, modifier: Modifier = Modifier) {
    Box(
        modifier = modifier
            .size(44.dp)
            .shadow(
                elevation = 5.dp,
                shape = CircleShape,
                ambientColor = Ink.copy(alpha = 0.04f),
                spotColor = Purple.copy(alpha = 0.06f)
            )
            .clip(CircleShape)
            .background(Panel.copy(alpha = 0.92f))
            .border(1.dp, Purple.copy(alpha = 0.14f), CircleShape)
            .clickable(onClick = onClick),
        contentAlignment = Alignment.Center
    ) {
        Canvas(modifier = Modifier.size(19.dp)) {
            val stroke = 2.2f
            val arrowColor = Purple.copy(alpha = 0.92f)
            drawLine(
                color = arrowColor,
                start = Offset(size.width * 0.70f, size.height * 0.50f),
                end = Offset(size.width * 0.28f, size.height * 0.50f),
                strokeWidth = stroke,
                cap = StrokeCap.Round
            )
            drawLine(
                color = arrowColor,
                start = Offset(size.width * 0.44f, size.height * 0.30f),
                end = Offset(size.width * 0.25f, size.height * 0.50f),
                strokeWidth = stroke,
                cap = StrokeCap.Round
            )
            drawLine(
                color = arrowColor,
                start = Offset(size.width * 0.25f, size.height * 0.50f),
                end = Offset(size.width * 0.44f, size.height * 0.70f),
                strokeWidth = stroke,
                cap = StrokeCap.Round
            )
        }
    }
}

@Composable
private fun AuthTitle(text: String) {
    Text(
        text,
        modifier = Modifier.widthIn(max = 340.dp),
        color = Color(0xFF141421),
        fontSize = 33.sp,
        lineHeight = 38.sp,
        fontFamily = FontFamily.Serif,
        fontWeight = FontWeight.Medium,
        textAlign = TextAlign.Center
    )
}

@Composable
private fun AuthSubtitle(text: String) {
    Text(
        text,
        modifier = Modifier.widthIn(max = 318.dp),
        color = Color(0xFF77717F),
        fontSize = 14.sp,
        lineHeight = 22.sp,
        fontWeight = FontWeight.Medium,
        textAlign = TextAlign.Center
    )
}

@Composable
private fun AuthTextField(
    label: String,
    value: String,
    onChange: (String) -> Unit,
    keyboardType: KeyboardType = KeyboardType.Text
) {
    OutlinedTextField(
        modifier = Modifier.fillMaxWidth(),
        value = value,
        onValueChange = onChange,
        label = { Text(label, color = Color(0xFF81798A), fontSize = 13.sp) },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = keyboardType),
        shape = RoundedCornerShape(18.dp),
        colors = OutlinedTextFieldDefaults.colors(
            focusedBorderColor = Purple,
            unfocusedBorderColor = Color(0xFFDAD3DF),
            focusedContainerColor = Color.White.copy(alpha = 0.62f),
            unfocusedContainerColor = Color.White.copy(alpha = 0.52f),
            cursorColor = Purple,
            focusedTextColor = Ink,
            unfocusedTextColor = Ink
        )
    )
}

@Composable
private fun AuthIndianPhoneField(
    value: String,
    onChange: (String) -> Unit
) {
    OutlinedTextField(
        modifier = Modifier.fillMaxWidth(),
        value = value,
        onValueChange = { onChange(normalizeIndianMobileDigits(it)) },
        label = { Text("Phone Number", color = Color(0xFF81798A), fontSize = 13.sp) },
        placeholder = { Text("10-digit mobile number", color = Color(0xFFAAA2B1), fontSize = 14.sp) },
        leadingIcon = {
            Box(
                modifier = Modifier
                    .padding(start = 8.dp)
                    .clip(RoundedCornerShape(999.dp))
                    .background(Color(0xFFF1EAFF))
                    .border(1.dp, Color(0xFFD9CBFF), RoundedCornerShape(999.dp))
                    .padding(horizontal = 10.dp, vertical = 6.dp),
                contentAlignment = Alignment.Center
            ) {
                Text("+91", color = Purple, fontSize = 13.sp, fontWeight = FontWeight.ExtraBold)
            }
        },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
        shape = RoundedCornerShape(18.dp),
        colors = OutlinedTextFieldDefaults.colors(
            focusedBorderColor = Purple,
            unfocusedBorderColor = Color(0xFFDAD3DF),
            focusedContainerColor = Color.White.copy(alpha = 0.62f),
            unfocusedContainerColor = Color.White.copy(alpha = 0.52f),
            cursorColor = Purple,
            focusedTextColor = Ink,
            unfocusedTextColor = Ink
        )
    )
}

@Composable
private fun AuthPasswordField(
    label: String,
    value: String,
    onChange: (String) -> Unit
) {
    var passwordVisible by rememberSaveable { mutableStateOf(false) }

    OutlinedTextField(
        modifier = Modifier.fillMaxWidth(),
        value = value,
        onValueChange = onChange,
        label = { Text(label, color = Color(0xFF81798A), fontSize = 13.sp) },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
        visualTransformation = if (passwordVisible) {
            androidx.compose.ui.text.input.VisualTransformation.None
        } else {
            PasswordVisualTransformation()
        },
        trailingIcon = {
            Box(
                modifier = Modifier
                    .size(42.dp)
                    .clip(CircleShape)
                    .clickable { passwordVisible = !passwordVisible },
                contentAlignment = Alignment.Center
            ) {
                Icon(
                    imageVector = if (passwordVisible) Icons.Rounded.VisibilityOff else Icons.Rounded.Visibility,
                    contentDescription = if (passwordVisible) "Hide password" else "Show password",
                    tint = Purple.copy(alpha = 0.82f),
                    modifier = Modifier.size(20.dp)
                )
            }
        },
        shape = RoundedCornerShape(18.dp),
        colors = OutlinedTextFieldDefaults.colors(
            focusedBorderColor = Purple,
            unfocusedBorderColor = Color(0xFFDAD3DF),
            focusedContainerColor = Color.White.copy(alpha = 0.62f),
            unfocusedContainerColor = Color.White.copy(alpha = 0.52f),
            cursorColor = Purple,
            focusedTextColor = Ink,
            unfocusedTextColor = Ink
        )
    )
}

@Composable
private fun PrimaryGradientButton(
    label: String,
    loading: Boolean,
    onClick: () -> Unit,
    enabled: Boolean = true
) {
    WelcomeActionButton(label = label, primary = true, loading = loading, onClick = onClick, enabled = enabled)
}

@Composable
private fun GoogleAuthButton(label: String, onClick: () -> Unit) {
    Box(
        modifier = Modifier
            .fillMaxWidth()
            .height(56.dp)
            .clip(RoundedCornerShape(16.dp))
            .background(Color.White.copy(alpha = 0.48f))
            .border(1.dp, Color(0xFFDAD3DF), RoundedCornerShape(16.dp))
            .clickable(onClick = onClick)
            .padding(horizontal = 16.dp),
        contentAlignment = Alignment.Center
    ) {
        Box(
            modifier = Modifier
                .align(Alignment.CenterStart)
                .size(28.dp)
                .background(Color.White, CircleShape)
                .border(1.dp, Color(0xFFE2DCE8), CircleShape),
            contentAlignment = Alignment.Center
        ) {
            Text("G", color = Purple, fontSize = 15.sp, fontWeight = FontWeight.ExtraBold)
        }
        Text(
            label,
            color = Ink,
            fontSize = 14.sp,
            fontWeight = FontWeight.ExtraBold,
            textAlign = TextAlign.Center
        )
    }
}

@Composable
private fun AuthDivider() {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .padding(vertical = 2.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Box(
            modifier = Modifier
                .height(1.dp)
                .weight(1f)
                .background(Color(0xFFE2DCE8))
        )
        Text(
            "or",
            modifier = Modifier.padding(horizontal = 12.dp),
            color = Color(0xFF8B8491),
            fontSize = 12.sp,
            fontWeight = FontWeight.Medium
        )
        Box(
            modifier = Modifier
                .height(1.dp)
                .weight(1f)
                .background(Color(0xFFE2DCE8))
        )
    }
}

@Composable
private fun AuthBottomLink(prompt: String, action: String, onClick: () -> Unit) {
    Row(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.Center,
        verticalAlignment = Alignment.CenterVertically
    ) {
        Text(prompt, color = Color(0xFF85808C), fontSize = 13.sp, fontWeight = FontWeight.Medium)
        Spacer(Modifier.width(4.dp))
        Text(
            action,
            modifier = Modifier.clickable(onClick = onClick),
            color = Purple,
            fontSize = 13.sp,
            fontWeight = FontWeight.ExtraBold
        )
    }
}

@Composable
private fun AuthErrorMessage(message: String?) {
    VibelyNoticeHost(
        message = message,
        type = VibelyNoticeType.Error,
        modifier = Modifier.fillMaxWidth()
    )
}

@Composable
private fun ProfileSetupScreen(state: VibelyUiState, viewModel: AuthViewModel) {
    var showLeaveSetupDialog by rememberSaveable { mutableStateOf(false) }
    val verificationOnlyMode = state.setupEntryMode != SetupEntryMode.FullSetup
    val onSetupBack = {
        if (verificationOnlyMode) {
            viewModel.exitVerificationOnlySetup()
        } else if (state.setupStep == SetupStep.Basic) {
            showLeaveSetupDialog = true
        } else {
            viewModel.previousSetupStep()
        }
    }

    BackHandler(enabled = state.route == AppRoute.ProfileSetup) {
        onSetupBack()
    }

    if (showLeaveSetupDialog) {
        LeaveSetupDialog(
            onStay = { showLeaveSetupDialog = false },
            onLeave = {
                showLeaveSetupDialog = false
                viewModel.leaveSetup()
            }
        )
    }

    if (state.setupStep in setOf(
            SetupStep.Basic,
            SetupStep.Intention,
            SetupStep.Interests,
            SetupStep.Photos,
            SetupStep.Prompts,
            SetupStep.Verification,
            SetupStep.Preview
        )
    ) {
        ProfileSetupBackground {
            SafeScreenContainer {
                ProfileSetupHeader(
                    step = state.setupStep,
                    onBack = onSetupBack,
                    title = when (state.setupStep) {
                        SetupStep.Basic -> "Let's start with you"
                        SetupStep.Intention -> "What are you open to?"
                        SetupStep.Interests -> "Choose your interests"
                        SetupStep.Photos -> "Add your best photos"
                        SetupStep.Prompts -> "Add your signals"
                        SetupStep.Verification -> "Verify your profile"
                        SetupStep.Preview -> "Your profile is ready"
                        else -> ""
                    },
                    subtitle = when (state.setupStep) {
                        SetupStep.Basic -> "Tell us the basics so Vibely can show better matches."
                        SetupStep.Intention -> "Choose what feels right today. You can change this later."
                        SetupStep.Interests -> "Pick a few things that help people understand your vibe."
                        SetupStep.Photos -> "Clear photos help real people connect with you."
                        SetupStep.Prompts -> "Answer 3 prompts so people can feel your personality."
                        SetupStep.Verification -> "Take a quick selfie so people know you're real. This is only used for verification."
                        SetupStep.Preview -> "Here's how your vibe will appear to others."
                        else -> ""
                    }
                )
                FriendlyErrorText(state.message)
                when (state.setupStep) {
                    SetupStep.Basic -> BasicDetailsStep(state.profile, state.saving, viewModel::saveBasic)
                    SetupStep.Intention -> IntentionStep(
                        profile = state.profile,
                        saving = state.saving,
                        onSave = viewModel::saveIntention
                    )
                    SetupStep.Interests -> InterestsStep(state.profile, state.saving, viewModel::saveInterests)
                    SetupStep.Photos -> PhotosStep(
                        profile = state.profile,
                        saving = state.saving,
                        onUpload = viewModel::uploadPhotos,
                        onContinueExisting = viewModel::continueAfterExistingPhotos
                    )
                    SetupStep.Prompts -> PromptsStep(state.profile, state.saving, viewModel::savePrompts)
                    SetupStep.Verification -> VerificationStep(
                        saving = state.saving,
                        status = state.preview?.verification?.status ?: state.profile?.verification?.status ?: "Not submitted",
                        onUpload = viewModel::uploadSelfie,
                        onContinueExisting = viewModel::continueAfterExistingVerification
                    )
                    SetupStep.Preview -> PreviewStep(state.preview, state.profile, state.saving, viewModel::finishSetup) {
                        viewModel.editSetup(SetupStep.Verification)
                    }
                    else -> Unit
                }
            }
        }
        return
    }

    val title = when (state.setupStep) {
        SetupStep.Basic -> "Make it feel like you."
        SetupStep.Intention -> "What are you here for?"
        SetupStep.Interests -> "Choose your signals."
        SetupStep.Photos -> "Add your photos."
        SetupStep.Prompts -> "Answer three prompts."
        SetupStep.Verification -> "Verify your profile"
        SetupStep.Preview -> "Preview your profile."
    }

    ScreenFrame {
        Column(
            modifier = Modifier
                .fillMaxSize()
                .verticalScroll(rememberScrollState())
                .imePadding(),
            verticalArrangement = Arrangement.spacedBy(16.dp)
        ) {
            ProfileSetupTopBar(onBack = onSetupBack)
            Eyebrow("Profile setup")
            Text(title, color = Ink, fontSize = 28.sp, lineHeight = 33.sp, fontWeight = FontWeight.ExtraBold)
            StepProgress(state.setupStep)
            if (!state.message.isNullOrBlank()) {
                MessageCard(state.message)
            }
            when (state.setupStep) {
                SetupStep.Basic -> BasicDetailsStep(state.profile, state.saving, viewModel::saveBasic)
                SetupStep.Intention -> IntentionStep(state.profile, state.saving, viewModel::saveIntention)
                SetupStep.Interests -> InterestsStep(state.profile, state.saving, viewModel::saveInterests)
                SetupStep.Photos -> PhotosStep(state.profile, state.saving, viewModel::uploadPhotos, viewModel::continueAfterExistingPhotos)
                SetupStep.Prompts -> PromptsStep(state.profile, state.saving, viewModel::savePrompts)
                SetupStep.Verification -> VerificationStep(
                    state.saving,
                    state.preview?.verification?.status ?: state.profile?.verification?.status ?: "Not submitted",
                    viewModel::uploadSelfie,
                    viewModel::continueAfterExistingVerification
                )
                SetupStep.Preview -> PreviewStep(state.preview, state.profile, state.saving, viewModel::finishSetup) {
                    viewModel.editSetup(SetupStep.Verification)
                }
            }
        }
    }
}

@Composable
private fun ProfileSetupBackground(content: @Composable () -> Unit) {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Warm)
    ) {
        AuthBackground()
        content()
    }
}

@Composable
private fun SafeScreenContainer(content: @Composable ColumnScope.() -> Unit) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .systemBarsPadding()
            .navigationBarsPadding()
            .imePadding()
            .verticalScroll(rememberScrollState())
            .padding(horizontal = 22.dp, vertical = 12.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.spacedBy(12.dp),
        content = content
    )
}

@Composable
private fun ProfileSetupTopBar(onBack: () -> Unit) {
    Box(
        modifier = Modifier
            .fillMaxWidth()
            .height(42.dp)
    ) {
        VibelyBackButton(
            onClick = onBack,
            modifier = Modifier.align(Alignment.CenterStart)
        )
        VibelyLogo(42, Modifier.align(Alignment.Center))
    }
}

@Composable
private fun ProfileSetupHeader(step: SetupStep, onBack: () -> Unit, title: String, subtitle: String) {
    ProfileSetupTopBar(onBack)
    Text(
        "PROFILE SETUP",
        color = Purple,
        fontSize = 10.sp,
        letterSpacing = 3.2.sp,
        fontWeight = FontWeight.ExtraBold,
        textAlign = TextAlign.Center
    )
    StepProgressIndicator(step)
    Text(
        title,
        modifier = Modifier.widthIn(max = 340.dp),
        color = Color(0xFF141421),
        fontSize = 31.sp,
        lineHeight = 36.sp,
        fontFamily = FontFamily.Serif,
        fontWeight = FontWeight.Medium,
        textAlign = TextAlign.Center
    )
    Text(
        subtitle,
        modifier = Modifier.widthIn(max = 320.dp),
        color = Color(0xFF77717F),
        fontSize = 14.sp,
        lineHeight = 22.sp,
        fontWeight = FontWeight.Medium,
        textAlign = TextAlign.Center
    )
}

@Composable
private fun LeaveSetupDialog(onStay: () -> Unit, onLeave: () -> Unit) {
    AlertDialog(
        onDismissRequest = onStay,
        containerColor = Panel,
        shape = RoundedCornerShape(30.dp),
        tonalElevation = 0.dp,
        title = {
            VibelyDialogHeader(
                title = "Leave setup?",
                icon = "V"
            )
        },
        text = {
            VibelyDialogMessage("You can come back and finish your profile later.")
        },
        confirmButton = {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(10.dp, Alignment.End)
            ) {
                VibelyDialogSecondaryButton("Stay", onStay)
                VibelyDialogPrimaryButton("Leave", onLeave)
            }
        },
        dismissButton = {}
    )
}

@Composable
private fun StepProgressIndicator(step: SetupStep) {
    val index = SetupStep.entries.indexOf(step) + 1
    Column(
        modifier = Modifier
            .widthIn(max = 340.dp)
            .fillMaxWidth(),
        verticalArrangement = Arrangement.spacedBy(6.dp)
    ) {
        Text(
            "Step $index of ${SetupStep.entries.size}",
            modifier = Modifier.fillMaxWidth(),
            color = Color(0xFF8A8192),
            fontSize = 12.sp,
            fontWeight = FontWeight.Bold,
            textAlign = TextAlign.Center
        )
        Box(
            modifier = Modifier
                .fillMaxWidth()
                .height(6.dp)
                .clip(RoundedCornerShape(999.dp))
                .background(Color(0xFFE4DDE6))
        ) {
            Box(
                modifier = Modifier
                    .fillMaxWidth(index / SetupStep.entries.size.toFloat())
                    .height(6.dp)
                    .clip(RoundedCornerShape(999.dp))
                    .background(
                        Brush.horizontalGradient(
                            colors = listOf(Color(0xFF6339F5), Purple)
                        )
                    )
            )
        }
    }
}

@Composable
private fun ProfileSetupCard(content: @Composable ColumnScope.() -> Unit) {
    Card(
        modifier = Modifier
            .widthIn(max = 360.dp)
            .fillMaxWidth()
            .shadow(
                elevation = 18.dp,
                shape = RoundedCornerShape(26.dp),
                ambientColor = Purple.copy(alpha = 0.08f),
                spotColor = Purple.copy(alpha = 0.10f)
            ),
        colors = CardDefaults.cardColors(containerColor = Color.White.copy(alpha = 0.66f)),
        shape = RoundedCornerShape(26.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
            content = content
        )
    }
}

@Composable
private fun FriendlyErrorText(message: String?) {
    VibelyNoticeHost(
        message = message,
        modifier = Modifier
            .widthIn(max = 360.dp)
            .fillMaxWidth()
    )
}

@Composable
private fun VibelyInputField(
    label: String,
    value: String,
    onChange: (String) -> Unit,
    placeholder: String,
    keyboardType: KeyboardType = KeyboardType.Text,
    minLines: Int = 1,
    maxLength: Int = 120
) {
    OutlinedTextField(
        modifier = Modifier.fillMaxWidth(),
        value = value,
        onValueChange = { onChange(it.take(maxLength)) },
        label = { Text(label, color = Color(0xFF81798A), fontSize = 13.sp) },
        placeholder = { Text(placeholder, color = Color(0xFFAAA2B1), fontSize = 14.sp) },
        singleLine = minLines == 1,
        minLines = minLines,
        keyboardOptions = KeyboardOptions(keyboardType = keyboardType),
        shape = RoundedCornerShape(18.dp),
        colors = OutlinedTextFieldDefaults.colors(
            focusedBorderColor = Purple,
            unfocusedBorderColor = Color(0xFFDAD3DF),
            focusedContainerColor = Color.White.copy(alpha = 0.70f),
            unfocusedContainerColor = Color.White.copy(alpha = 0.54f),
            cursorColor = Purple,
            focusedTextColor = Ink,
            unfocusedTextColor = Ink
        )
    )
}

@Composable
private fun VibelyDateField(value: String, onClick: () -> Unit) {
    Box(
        modifier = Modifier
            .fillMaxWidth()
            .height(58.dp)
            .clip(RoundedCornerShape(18.dp))
            .background(Color.White.copy(alpha = 0.54f))
            .border(1.dp, Color(0xFFDAD3DF), RoundedCornerShape(18.dp))
            .clickable(onClick = onClick)
            .padding(horizontal = 16.dp),
        contentAlignment = Alignment.CenterStart
    ) {
        Column(verticalArrangement = Arrangement.spacedBy(2.dp)) {
            Text("Date of Birth", color = Color(0xFF81798A), fontSize = 11.sp, fontWeight = FontWeight.Medium)
            Text(
                if (value.isBlank()) "Date of birth" else formatDobForDisplay(value),
                color = if (value.isBlank()) Color(0xFFAAA2B1) else Ink,
                fontSize = 15.sp,
                fontWeight = FontWeight.Medium
            )
        }
        Text(
            "DD/MM/YYYY",
            modifier = Modifier.align(Alignment.CenterEnd),
            color = Color(0xFFAAA2B1),
            fontSize = 11.sp,
            fontWeight = FontWeight.Bold
        )
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun VibelySelectChip(options: List<String>, selected: String, onSelect: (String) -> Unit) {
    FlowRow(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.spacedBy(8.dp),
        verticalArrangement = Arrangement.spacedBy(8.dp)
    ) {
        options.forEach { option ->
            val active = selected == option
            Box(
                modifier = Modifier
                    .clip(RoundedCornerShape(999.dp))
                    .background(if (active) PurpleSoft else Color.White.copy(alpha = 0.52f))
                    .border(1.dp, if (active) Purple else Color(0xFFDAD3DF), RoundedCornerShape(999.dp))
                    .clickable { onSelect(option) }
                    .padding(horizontal = 15.dp, vertical = 10.dp)
            ) {
                Text(
                    option,
                    color = if (active) Purple else Ink,
                    fontSize = 14.sp,
                    fontWeight = FontWeight.ExtraBold
                )
            }
        }
    }
}

@Composable
private fun VibelyOptionCard(
    title: String,
    description: String,
    selected: Boolean,
    onClick: () -> Unit
) {
    val shape = RoundedCornerShape(22.dp)
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clip(shape)
            .background(if (selected) PurpleSoft.copy(alpha = 0.84f) else Color.White.copy(alpha = 0.54f))
            .border(1.dp, if (selected) Purple else Color(0xFFDAD3DF), shape)
            .clickable(onClick = onClick)
            .padding(15.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Text(title, color = Ink, fontSize = 16.sp, fontWeight = FontWeight.ExtraBold)
            Text(description, color = Color(0xFF77717F), fontSize = 13.sp, lineHeight = 18.sp)
        }
        Box(
            modifier = Modifier
                .size(28.dp)
                .clip(CircleShape)
                .background(if (selected) Purple else Color(0xFFF0EEED)),
            contentAlignment = Alignment.Center
        ) {
            if (selected) {
                Canvas(modifier = Modifier.size(13.dp)) {
                    drawLine(
                        color = Color.White,
                        start = Offset(size.width * 0.14f, size.height * 0.52f),
                        end = Offset(size.width * 0.40f, size.height * 0.78f),
                        strokeWidth = 2.2f,
                        cap = StrokeCap.Round
                    )
                    drawLine(
                        color = Color.White,
                        start = Offset(size.width * 0.40f, size.height * 0.78f),
                        end = Offset(size.width * 0.88f, size.height * 0.20f),
                        strokeWidth = 2.2f,
                        cap = StrokeCap.Round
                    )
                }
            }
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun PremiumInterestGrid(options: List<String>, selected: Set<String>, onChange: (Set<String>) -> Unit) {
    FlowRow(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.spacedBy(8.dp),
        verticalArrangement = Arrangement.spacedBy(9.dp)
    ) {
        options.forEach { option ->
            val active = option in selected
            Row(
                modifier = Modifier
                    .clip(RoundedCornerShape(999.dp))
                    .background(if (active) PurpleSoft.copy(alpha = 0.88f) else Color.White.copy(alpha = 0.56f))
                    .border(1.dp, if (active) Purple else Color(0xFFDAD3DF), RoundedCornerShape(999.dp))
                    .clickable { onChange(if (active) selected - option else selected + option) }
                    .padding(horizontal = 13.dp, vertical = 10.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(7.dp)
            ) {
                if (active) {
                    Box(
                        modifier = Modifier
                            .size(16.dp)
                            .clip(CircleShape)
                            .background(Purple),
                        contentAlignment = Alignment.Center
                    ) {
                        Canvas(modifier = Modifier.size(9.dp)) {
                            drawLine(
                                color = Color.White,
                                start = Offset(size.width * 0.12f, size.height * 0.52f),
                                end = Offset(size.width * 0.40f, size.height * 0.78f),
                                strokeWidth = 1.7f,
                                cap = StrokeCap.Round
                            )
                            drawLine(
                                color = Color.White,
                                start = Offset(size.width * 0.40f, size.height * 0.78f),
                                end = Offset(size.width * 0.90f, size.height * 0.18f),
                                strokeWidth = 1.7f,
                                cap = StrokeCap.Round
                            )
                        }
                    }
                }
                Text(
                    option,
                    color = if (active) Purple else Ink,
                    fontSize = 14.sp,
                    fontWeight = FontWeight.ExtraBold
                )
            }
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun PremiumPhotoGrid(
    existingPhotos: List<String>,
    selectedPhotos: List<Uri>,
    onAdd: () -> Unit,
    onRemoveSelected: (Uri) -> Unit
) {
    val remotePhotos = existingPhotos.filter { it.isNotBlank() }
    val mainRemote = remotePhotos.firstOrNull()
    val mainSelected = if (mainRemote == null) selectedPhotos.firstOrNull() else null
    val hasMain = mainRemote != null || mainSelected != null

    Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
        if (hasMain) {
            Box {
                PremiumPhotoTile(
                    model = mainRemote ?: mainSelected,
                    label = "Main photo",
                    large = true,
                    onRemove = mainSelected?.let { { onRemoveSelected(it) } }
                )
            }
        } else {
            PremiumPhotoEmptyTile(label = "Main photo", large = true, onClick = onAdd)
        }

        val remainingRemote = if (mainRemote != null) remotePhotos.drop(1) else remotePhotos
        val remainingSelected = if (mainRemote == null && mainSelected != null) selectedPhotos.drop(1) else selectedPhotos
        FlowRow(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.spacedBy(9.dp),
            verticalArrangement = Arrangement.spacedBy(9.dp)
        ) {
            remainingRemote.take(5).forEach { url ->
                PremiumPhotoTile(model = url, label = null, large = false)
            }
            remainingSelected.take(6).forEach { uri ->
                PremiumPhotoTile(model = uri, label = null, large = false, onRemove = { onRemoveSelected(uri) })
            }
            repeat((4 - remotePhotos.size - selectedPhotos.size).coerceIn(0, 4)) {
                PremiumPhotoEmptyTile(label = null, large = false, onClick = onAdd)
            }
        }
    }
}

@Composable
private fun PremiumPhotoTile(model: Any?, label: String?, large: Boolean, onRemove: (() -> Unit)? = null) {
    val shape = RoundedCornerShape(if (large) 24.dp else 18.dp)
    Box(
        modifier = Modifier
            .then(if (large) Modifier.fillMaxWidth().height(214.dp) else Modifier.size(96.dp))
            .clip(shape)
            .background(Color.White.copy(alpha = 0.56f))
            .border(1.dp, Purple.copy(alpha = 0.22f), shape)
    ) {
        AsyncImage(
            model = model,
            contentDescription = label ?: "Selected profile photo",
            modifier = Modifier.fillMaxSize(),
            contentScale = ContentScale.Crop
        )
        if (label != null) {
            Text(
                label,
                modifier = Modifier
                    .align(Alignment.BottomStart)
                    .padding(10.dp)
                    .clip(RoundedCornerShape(999.dp))
                    .background(Ink.copy(alpha = 0.74f))
                    .padding(horizontal = 10.dp, vertical = 6.dp),
                color = Color.White,
                fontSize = 12.sp,
                fontWeight = FontWeight.ExtraBold
            )
        }
        if (onRemove != null) {
            Box(
                modifier = Modifier
                    .align(Alignment.TopEnd)
                    .padding(8.dp)
                    .size(28.dp)
                    .clip(CircleShape)
                    .background(Ink.copy(alpha = 0.72f))
                    .clickable(onClick = onRemove),
                contentAlignment = Alignment.Center
            ) {
                Text("x", color = Color.White, fontSize = 13.sp, fontWeight = FontWeight.ExtraBold)
            }
        }
    }
}

@Composable
private fun PremiumPhotoEmptyTile(label: String?, large: Boolean, onClick: () -> Unit) {
    val shape = RoundedCornerShape(if (large) 24.dp else 18.dp)
    Box(
        modifier = Modifier
            .then(if (large) Modifier.fillMaxWidth().height(168.dp) else Modifier.size(96.dp))
            .clip(shape)
            .background(Color.White.copy(alpha = 0.42f))
            .border(1.dp, Purple.copy(alpha = 0.28f), shape)
            .clickable(onClick = onClick),
        contentAlignment = Alignment.Center
    ) {
        Column(horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.spacedBy(8.dp)) {
            Box(
                modifier = Modifier
                    .size(if (large) 42.dp else 34.dp)
                    .clip(CircleShape)
                    .background(PurpleSoft),
                contentAlignment = Alignment.Center
            ) {
                Canvas(modifier = Modifier.size(if (large) 18.dp else 15.dp)) {
                    drawLine(
                        color = Purple,
                        start = Offset(size.width * 0.50f, 0f),
                        end = Offset(size.width * 0.50f, size.height),
                        strokeWidth = 2.2f,
                        cap = StrokeCap.Round
                    )
                    drawLine(
                        color = Purple,
                        start = Offset(0f, size.height * 0.50f),
                        end = Offset(size.width, size.height * 0.50f),
                        strokeWidth = 2.2f,
                        cap = StrokeCap.Round
                    )
                }
            }
            if (label != null) {
                Text(label, color = Color(0xFF81798A), fontSize = 13.sp, fontWeight = FontWeight.ExtraBold)
            }
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun PremiumPromptGrid(options: List<String>, selected: Set<String>, onToggle: (String) -> Unit) {
    FlowRow(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.spacedBy(8.dp),
        verticalArrangement = Arrangement.spacedBy(9.dp)
    ) {
        options.forEach { prompt ->
            val active = prompt in selected
            Row(
                modifier = Modifier
                    .clip(RoundedCornerShape(18.dp))
                    .background(if (active) PurpleSoft.copy(alpha = 0.86f) else Color.White.copy(alpha = 0.54f))
                    .border(1.dp, if (active) Purple else Color(0xFFDAD3DF), RoundedCornerShape(18.dp))
                    .clickable { onToggle(prompt) }
                    .padding(horizontal = 12.dp, vertical = 10.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(7.dp)
            ) {
                PromptSelectionDot(active)
                Text(
                    prompt,
                    color = if (active) Purple else Ink,
                    fontSize = 13.sp,
                    fontWeight = FontWeight.ExtraBold
                )
            }
        }
    }
}

@Composable
private fun PromptSelectionDot(selected: Boolean) {
    Box(
        modifier = Modifier
            .size(16.dp)
            .clip(CircleShape)
            .background(if (selected) Purple else Color(0xFFF0EEED))
            .border(1.dp, if (selected) Purple else Color(0xFFDAD3DF), CircleShape),
        contentAlignment = Alignment.Center
    ) {
        if (selected) {
            Canvas(modifier = Modifier.size(9.dp)) {
                drawLine(
                    color = Color.White,
                    start = Offset(size.width * 0.12f, size.height * 0.52f),
                    end = Offset(size.width * 0.40f, size.height * 0.78f),
                    strokeWidth = 1.7f,
                    cap = StrokeCap.Round
                )
                drawLine(
                    color = Color.White,
                    start = Offset(size.width * 0.40f, size.height * 0.78f),
                    end = Offset(size.width * 0.90f, size.height * 0.18f),
                    strokeWidth = 1.7f,
                    cap = StrokeCap.Round
                )
            }
        }
    }
}

@Composable
private fun PremiumPromptAnswerCard(prompt: String, answer: String, onChange: (String) -> Unit) {
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(22.dp))
            .background(Color.White.copy(alpha = 0.56f))
            .border(1.dp, Purple.copy(alpha = 0.22f), RoundedCornerShape(22.dp))
            .padding(14.dp),
        verticalArrangement = Arrangement.spacedBy(9.dp)
    ) {
        Text(prompt, color = Purple, fontSize = 14.sp, fontWeight = FontWeight.ExtraBold)
        OutlinedTextField(
            modifier = Modifier.fillMaxWidth(),
            value = answer,
            onValueChange = onChange,
            placeholder = { Text("Write a real, specific answer", color = Color(0xFFAAA2B1), fontSize = 14.sp) },
            minLines = 2,
            shape = RoundedCornerShape(18.dp),
            colors = OutlinedTextFieldDefaults.colors(
                focusedBorderColor = Purple,
                unfocusedBorderColor = Color(0xFFDAD3DF),
                focusedContainerColor = Color.White.copy(alpha = 0.72f),
                unfocusedContainerColor = Color.White.copy(alpha = 0.52f),
                cursorColor = Purple,
                focusedTextColor = Ink,
                unfocusedTextColor = Ink
            )
        )
    }
}

@Composable
private fun VerificationStatusBadge(status: String) {
    val normalized = status.lowercase()
    val label = when {
        "approved" in normalized -> "Approved"
        "rejected" in normalized -> "Rejected"
        "pending" in normalized || "submitted" in normalized -> "Pending"
        else -> "Pending"
    }
    val color = when (label) {
        "Approved" -> Color(0xFF2F8F5B)
        "Rejected" -> Color(0xFF9B3646)
        else -> Purple
    }
    Text(
        label,
        color = color,
        fontSize = 13.sp,
        fontWeight = FontWeight.ExtraBold,
        modifier = Modifier
            .clip(RoundedCornerShape(999.dp))
            .background(color.copy(alpha = 0.12f))
            .border(1.dp, color.copy(alpha = 0.28f), RoundedCornerShape(999.dp))
            .padding(horizontal = 12.dp, vertical = 7.dp)
    )
}

@Composable
private fun VerificationIllustrationCard() {
    Box(
        modifier = Modifier
            .fillMaxWidth()
            .height(188.dp)
            .clip(RoundedCornerShape(26.dp))
            .background(PurpleSoft.copy(alpha = 0.54f))
            .border(1.dp, Purple.copy(alpha = 0.18f), RoundedCornerShape(26.dp)),
        contentAlignment = Alignment.Center
    ) {
        Canvas(modifier = Modifier.size(112.dp)) {
            drawCircle(color = Color.White.copy(alpha = 0.72f), radius = size.minDimension * 0.42f, center = center)
            drawCircle(color = Purple.copy(alpha = 0.14f), radius = size.minDimension * 0.28f, center = center)
            drawCircle(color = Purple, radius = size.minDimension * 0.09f, center = Offset(center.x, center.y - size.height * 0.08f))
            drawRoundRect(
                color = Purple.copy(alpha = 0.88f),
                topLeft = Offset(size.width * 0.27f, size.height * 0.54f),
                size = Size(size.width * 0.46f, size.height * 0.18f),
                cornerRadius = androidx.compose.ui.geometry.CornerRadius(18f, 18f)
            )
            drawLine(
                color = Color.White,
                start = Offset(size.width * 0.40f, size.height * 0.62f),
                end = Offset(size.width * 0.48f, size.height * 0.70f),
                strokeWidth = 3.2f,
                cap = StrokeCap.Round
            )
            drawLine(
                color = Color.White,
                start = Offset(size.width * 0.48f, size.height * 0.70f),
                end = Offset(size.width * 0.62f, size.height * 0.54f),
                strokeWidth = 3.2f,
                cap = StrokeCap.Round
            )
        }
    }
}

@Composable
private fun PremiumVerificationPreview(uri: Uri) {
    AsyncImage(
        model = uri,
        contentDescription = "Selected verification selfie",
        modifier = Modifier
            .fillMaxWidth()
            .height(220.dp)
            .clip(RoundedCornerShape(26.dp))
            .border(1.dp, Purple.copy(alpha = 0.20f), RoundedCornerShape(26.dp)),
        contentScale = ContentScale.Crop
    )
}

@Composable
private fun PremiumProfilePreviewCard(profile: ProfilePayload?, verificationStatus: String) {
    val mainPhoto = profile?.photos?.firstOrNull()
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(28.dp))
            .background(Color.White.copy(alpha = 0.56f))
            .border(1.dp, Purple.copy(alpha = 0.16f), RoundedCornerShape(28.dp)),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        if (mainPhoto != null) {
            Box {
                AsyncImage(
                    model = mediaUrl(mainPhoto.url),
                    contentDescription = "Main profile photo",
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(292.dp)
                        .clip(RoundedCornerShape(topStart = 28.dp, topEnd = 28.dp)),
                    contentScale = ContentScale.Crop
                )
                VerificationStatusBadge(
                    verificationStatus,
                    modifier = Modifier
                        .align(Alignment.TopStart)
                        .padding(12.dp)
                )
            }
        } else {
            PremiumPhotoEmptyTile(label = "Main photo", large = true, onClick = {})
        }

        Column(
            modifier = Modifier.padding(horizontal = 16.dp, vertical = 2.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Text(
                    listOfNotNull(profile?.name?.takeIf { it.isNotBlank() }, profile?.age?.takeIf { it > 0 }?.toString()).joinToString(", ")
                        .ifBlank { "Vibely member" },
                    color = Ink,
                    fontSize = 25.sp,
                    lineHeight = 30.sp,
                    fontWeight = FontWeight.ExtraBold,
                    modifier = Modifier.weight(1f)
                )
            }
            Text(
                listOfNotNull(profile?.city?.takeIf { it.isNotBlank() }, profile?.dating_intention?.takeIf { it.isNotBlank() }).joinToString(" / "),
                color = Color(0xFF77717F),
                fontSize = 14.sp,
                fontWeight = FontWeight.Medium
            )
            if (!profile?.bio.isNullOrBlank()) {
                Text(profile?.bio.orEmpty(), color = Ink, fontSize = 15.sp, lineHeight = 22.sp)
            }
            PremiumPreviewCompleteness(profile)
            InterestRow(profile?.interests ?: emptyList())
            profile?.prompts?.take(3)?.forEach { prompt ->
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clip(RoundedCornerShape(18.dp))
                        .background(PurpleSoft.copy(alpha = 0.60f))
                        .padding(14.dp),
                    verticalArrangement = Arrangement.spacedBy(5.dp)
                ) {
                    Text(prompt.prompt, color = Purple, fontSize = 13.sp, fontWeight = FontWeight.ExtraBold)
                    Text(prompt.answer, color = Ink, fontSize = 15.sp, lineHeight = 21.sp)
                }
            }
            Spacer(Modifier.height(4.dp))
        }
    }
}

@Composable
private fun VerificationStatusBadge(status: String, modifier: Modifier) {
    Box(modifier = modifier) {
        VerificationStatusBadge(status)
    }
}

@Composable
private fun PremiumPreviewCompleteness(profile: ProfilePayload?) {
    val photoCount = profile?.photos?.size ?: 0
    val promptCount = profile?.prompts?.size ?: 0
    Text(
        "$photoCount photos / ${profile?.interests?.size ?: 0} interests / $promptCount prompts",
        color = Purple,
        fontSize = 12.sp,
        fontWeight = FontWeight.ExtraBold,
        modifier = Modifier
            .clip(RoundedCornerShape(999.dp))
            .background(PurpleSoft.copy(alpha = 0.72f))
            .padding(horizontal = 12.dp, vertical = 8.dp)
    )
}

@Composable
private fun StepProgress(step: SetupStep) {
    val index = SetupStep.entries.indexOf(step)
    Row(horizontalArrangement = Arrangement.spacedBy(6.dp), modifier = Modifier.fillMaxWidth()) {
        SetupStep.entries.forEachIndexed { itemIndex, _ ->
            Box(
                modifier = Modifier
                    .weight(1f)
                    .height(6.dp)
                    .clip(RoundedCornerShape(999.dp))
                    .background(if (itemIndex <= index) Purple else Color(0xFFE7DFD6))
            )
        }
    }
}

private enum class VibelyNoticeType {
    Success,
    Error,
    Warning,
    Info,
    Premium,
    Loading
}

@Composable
private fun VibelyNoticeHost(
    message: String?,
    modifier: Modifier = Modifier,
    type: VibelyNoticeType? = null,
    actionLabel: String? = null,
    onAction: (() -> Unit)? = null,
    onDismiss: (() -> Unit)? = null
) {
    AnimatedVisibility(
        visible = !message.isNullOrBlank(),
        enter = fadeIn(tween(160)) + expandVertically(tween(160)),
        exit = fadeOut(tween(120)) + shrinkVertically(tween(120))
    ) {
        val cleanMessage = message.orEmpty()
        VibelyNoticeCard(
            message = cleanMessage,
            type = type ?: inferVibelyNoticeType(cleanMessage),
            modifier = modifier,
            actionLabel = actionLabel,
            onAction = onAction,
            onDismiss = onDismiss
        )
    }
}

@Composable
private fun VibelyNoticeCard(
    message: String,
    type: VibelyNoticeType,
    modifier: Modifier = Modifier,
    actionLabel: String? = null,
    onAction: (() -> Unit)? = null,
    onDismiss: (() -> Unit)? = null
) {
    val accent = when (type) {
        VibelyNoticeType.Success -> Color(0xFF198754)
        VibelyNoticeType.Error -> Color(0xFFB5475C)
        VibelyNoticeType.Warning -> Color(0xFF9D6A00)
        VibelyNoticeType.Info -> Purple
        VibelyNoticeType.Premium -> Color(0xFF7C3AED)
        VibelyNoticeType.Loading -> Purple
    }
    val container = when (type) {
        VibelyNoticeType.Success -> Color(0xFFEAF8F0)
        VibelyNoticeType.Error -> Color(0xFFFFF2F5)
        VibelyNoticeType.Warning -> Color(0xFFFFF7E6)
        VibelyNoticeType.Info -> Color(0xFFFAF7FF)
        VibelyNoticeType.Premium -> Color(0xFFFFF8FE)
        VibelyNoticeType.Loading -> Color(0xFFF7F2FF)
    }
    val iconText = when (type) {
        VibelyNoticeType.Success -> "OK"
        VibelyNoticeType.Error -> "!"
        VibelyNoticeType.Warning -> "!"
        VibelyNoticeType.Info -> "i"
        VibelyNoticeType.Premium -> "V"
        VibelyNoticeType.Loading -> ""
    }

    Card(
        modifier = modifier
            .fillMaxWidth()
            .shadow(
                elevation = 10.dp,
                shape = RoundedCornerShape(20.dp),
                ambientColor = accent.copy(alpha = 0.08f),
                spotColor = accent.copy(alpha = 0.10f)
            ),
        colors = CardDefaults.cardColors(containerColor = container),
        shape = RoundedCornerShape(20.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 0.dp)
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .border(1.dp, accent.copy(alpha = 0.16f), RoundedCornerShape(20.dp))
                .padding(horizontal = 12.dp, vertical = 11.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(10.dp)
        ) {
            Box(
                modifier = Modifier
                    .size(30.dp)
                    .clip(CircleShape)
                    .background(accent.copy(alpha = 0.13f)),
                contentAlignment = Alignment.Center
            ) {
                if (type == VibelyNoticeType.Loading) {
                    CircularProgressIndicator(
                        modifier = Modifier.size(15.dp),
                        color = accent,
                        strokeWidth = 2.dp
                    )
                } else {
                    Text(
                        iconText,
                        color = accent,
                        fontSize = if (iconText.length > 1) 9.sp else 13.sp,
                        fontWeight = FontWeight.ExtraBold
                    )
                }
            }
            Text(
                text = message,
                color = if (type == VibelyNoticeType.Error) Color(0xFF74313F) else Ink,
                fontSize = 13.sp,
                lineHeight = 18.sp,
                fontWeight = FontWeight.SemiBold,
                modifier = Modifier.weight(1f)
            )
            if (!actionLabel.isNullOrBlank() && onAction != null) {
                Text(
                    text = actionLabel,
                    color = accent,
                    fontSize = 12.sp,
                    fontWeight = FontWeight.ExtraBold,
                    modifier = Modifier
                        .clip(RoundedCornerShape(999.dp))
                        .background(Color.White.copy(alpha = 0.72f))
                        .clickable(onClick = onAction)
                        .padding(horizontal = 10.dp, vertical = 7.dp)
                )
            }
            if (onDismiss != null) {
                Text(
                    text = "Close",
                    color = Muted,
                    fontSize = 11.sp,
                    fontWeight = FontWeight.Bold,
                    modifier = Modifier
                        .clip(RoundedCornerShape(999.dp))
                        .clickable(onClick = onDismiss)
                        .padding(horizontal = 6.dp, vertical = 5.dp)
                )
            }
        }
    }
}

private fun inferVibelyNoticeType(message: String): VibelyNoticeType {
    val lower = message.lowercase()
    return when {
        lower.contains("out of likes") ||
            lower.contains("out of free likes") ||
            lower.contains("upgrade") ||
            lower.contains("premium") ||
            lower.contains("aura boost") -> VibelyNoticeType.Premium
        lower.contains("uploading") ||
            lower.contains("submitting") ||
            lower.contains("loading") ||
            lower.contains("opening") ||
            lower.contains("checking") ||
            lower.contains("refreshing") -> VibelyNoticeType.Loading
        lower.contains("saved") ||
            lower.contains("success") ||
            lower.contains("submitted") ||
            lower.contains("uploaded") ||
            lower.contains("updated") ||
            lower.contains("removed") ||
            lower.contains("copied") ||
            lower.contains("active") ||
            lower.contains("received") -> VibelyNoticeType.Success
        lower.contains("not completed") ||
            lower.contains("cancelled") ||
            lower.contains("unavailable") -> VibelyNoticeType.Warning
        lower.contains("failed") ||
            lower.contains("error") ||
            lower.contains("wrong") ||
            lower.contains("could not") ||
            lower.contains("cannot") ||
            lower.contains("invalid") ||
            lower.contains("retry") ||
            lower.contains("blocked") ||
            lower.contains("required") -> VibelyNoticeType.Error
        else -> VibelyNoticeType.Info
    }
}

@Composable
private fun MessageCard(message: String) {
    VibelyNoticeHost(message = message)
}

@Composable
private fun BasicDetailsStep(profile: ProfilePayload?, saving: Boolean, onSave: (String, String, String, String, String) -> Unit) {
    var name by rememberSaveable(profile?.name) { mutableStateOf(profile?.name ?: "") }
    var dob by rememberSaveable(profile?.date_of_birth) { mutableStateOf(profile?.date_of_birth ?: "") }
    var gender by rememberSaveable(profile?.gender) { mutableStateOf(profile?.gender ?: "") }
    var city by rememberSaveable(profile?.city) { mutableStateOf(profile?.city ?: "") }
    var bio by rememberSaveable(profile?.bio) { mutableStateOf(profile?.bio ?: "") }
    var attempted by rememberSaveable { mutableStateOf(false) }
    val context = LocalContext.current
    val calendar = Calendar.getInstance()
    val dateDialog = DatePickerDialog(
        context,
        { _, year, month, day ->
            dob = LocalDate.of(year, month + 1, day).format(DateTimeFormatter.ISO_LOCAL_DATE)
        },
        calendar.get(Calendar.YEAR) - 24,
        calendar.get(Calendar.MONTH),
        calendar.get(Calendar.DAY_OF_MONTH)
    )
    dateDialog.datePicker.maxDate = System.currentTimeMillis()
    val age = ageFromIsoDob(dob)
    val cityLooksValid = isValidCityInput(city)
    val localError = when {
        !attempted -> null
        name.isBlank() -> "Add your name to continue."
        dob.isBlank() -> "Choose your date of birth."
        age != null && age < 18 -> "Vibely is only available for users 18 and above."
        gender.isBlank() -> "Choose your gender."
        city.isBlank() -> "Add your city to continue."
        !cityLooksValid -> "Enter a valid city name."
        else -> null
    }
    val canContinue = name.isNotBlank() && dob.isNotBlank() && (age ?: 0) >= 18 && gender.isNotBlank() && cityLooksValid

    ProfileSetupCard {
        VibelyInputField("Name", name, { name = autoCapitalizeNameCity(it) }, "Your name")
        VibelyDateField(dob) { dateDialog.show() }
        Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
            Text("Gender", color = Ink, fontSize = 13.sp, fontWeight = FontWeight.ExtraBold)
            VibelySelectChip(listOf("Male", "Female", "Other"), gender) { gender = it }
        }
        VibelyInputField("City", city, { city = autoCapitalizeNameCity(it) }, "Where are you from?")
        VibelyInputField(
            label = "Short Bio",
            value = bio,
            onChange = { bio = it },
            placeholder = "A short line about your vibe",
            minLines = 3,
            maxLength = 500
        )
        FriendlyErrorText(localError)
        PrimaryGradientButton(
            label = "Continue",
            loading = saving,
            onClick = {
                attempted = true
                if (canContinue) {
                    onSave(name, dob, gender, city, bio)
                }
            },
            enabled = !saving
        )
    }
}

@Composable
private fun IntentionStep(profile: ProfilePayload?, saving: Boolean, onSave: (String) -> Unit) {
    var selected by rememberSaveable(profile?.dating_intention) { mutableStateOf(profile?.dating_intention ?: "") }
    var attempted by rememberSaveable { mutableStateOf(false) }
    val options = listOf(
        "Serious relationship" to "Looking for something long-term.",
        "Meaningful dating" to "Open to real conversations and connection.",
        "Friendship first" to "Start slow and see the vibe.",
        "Still figuring it out" to "Exploring what feels right."
    )
    val localError = if (attempted && selected.isBlank()) "Choose one intention to continue." else null
    ProfileSetupCard {
        options.forEach { (title, description) ->
            VibelyOptionCard(
                title = title,
                description = description,
                selected = selected == title,
                onClick = {
                    selected = title
                    attempted = false
                }
            )
        }
        FriendlyErrorText(localError)
        PrimaryGradientButton(
            label = "Continue",
            loading = saving,
            onClick = {
                attempted = true
                if (selected.isNotBlank()) {
                    onSave(selected)
                }
            },
            enabled = !saving
        )
    }
}

@Composable
private fun InterestsStep(profile: ProfilePayload?, saving: Boolean, onSave: (Set<String>) -> Unit) {
    var selected by rememberSaveable(profile?.interests?.joinToString()) {
        mutableStateOf(profile?.interests?.toSet() ?: emptySet())
    }
    var attempted by rememberSaveable { mutableStateOf(false) }
    val options = listOf("Music", "Travel", "Gym", "Food", "Movies", "Gaming", "Business", "Long drives", "Coffee", "Anime", "Photography", "Fashion", "Startups", "Books", "Night walks")
    val localError = if (attempted && selected.size < 3) "Choose at least 3 interests to continue." else null
    ProfileSetupCard {
        Text(
            "${selected.size} selected",
            color = Purple,
            fontSize = 13.sp,
            fontWeight = FontWeight.ExtraBold,
            modifier = Modifier
                .clip(RoundedCornerShape(999.dp))
                .background(PurpleSoft.copy(alpha = 0.62f))
                .padding(horizontal = 12.dp, vertical = 7.dp)
        )
        PremiumInterestGrid(
            options = options,
            selected = selected,
            onChange = {
                selected = it
                attempted = false
            }
        )
        FriendlyErrorText(localError)
        PrimaryGradientButton(
            label = "Continue",
            loading = saving,
            onClick = {
                attempted = true
                if (selected.size >= 3) {
                    onSave(selected)
                }
            },
            enabled = !saving
        )
    }
}

@Composable
private fun PhotosStep(
    profile: ProfilePayload?,
    saving: Boolean,
    onUpload: (Context, List<Uri>) -> Unit,
    onContinueExisting: () -> Unit
) {
    val context = LocalContext.current
    var selected by rememberSaveable { mutableStateOf<List<String>>(emptyList()) }
    var pickerReadError by rememberSaveable { mutableStateOf<String?>(null) }
    val selectedUris = selected.map(Uri::parse)
    val existingPhotos = profile?.photos ?: emptyList()
    val existingCount = existingPhotos.size
    val maxPhotoCount = 6
    var attempted by rememberSaveable { mutableStateOf(false) }
    val existingPhotoKey = existingPhotos.joinToString("|") { "${it.id}:${it.is_primary}" }
    LaunchedEffect(existingPhotoKey) {
        if (existingPhotos.isNotEmpty() && selected.isNotEmpty()) {
            selected = emptyList()
        }
    }
    val picker = rememberLauncherForActivityResult(ActivityResultContracts.PickMultipleVisualMedia(6)) { uris ->
        if (uris.isNotEmpty()) {
            val remainingSlots = (maxPhotoCount - existingCount).coerceAtLeast(0)
            val pickedUris = uris.take(remainingSlots)
            val cachedUris = pickedUris.mapNotNull { uri ->
                runCatching {
                    ImageUploadOptimizer.cachePickedImageUri(
                        context = context,
                        uri = uri,
                        readErrorMessage = "Could not read selected photo."
                    ).toString()
                }.getOrNull()
            }
            pickerReadError = if (cachedUris.size != pickedUris.size) {
                "Some selected photos couldn't be read. Please choose them again."
            } else {
                null
            }
            selected = (selected + cachedUris)
                .distinct()
                .take(remainingSlots)
            attempted = false
        }
    }
    val totalPreviewCount = existingCount + selectedUris.size
    val localError = pickerReadError ?: if (attempted && totalPreviewCount < 2) "Add at least 2 photos to continue." else null
    ProfileSetupCard {
        Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Text("Minimum 2 photos", color = Ink, fontSize = 15.sp, fontWeight = FontWeight.ExtraBold)
            Text("Recommended 4", color = Purple, fontSize = 13.sp, fontWeight = FontWeight.Bold)
            Text(
                "Use clear, recent photos. Avoid screenshots or blurry images.",
                color = Color(0xFF77717F),
                fontSize = 13.sp,
                lineHeight = 18.sp
            )
        }
        PremiumPhotoGrid(
            existingPhotos = existingPhotos.map { mediaUrl(it.thumbnail_url.ifBlank { it.url }) ?: mediaUrl(it.url).orEmpty() },
            selectedPhotos = selectedUris,
            onAdd = { picker.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)) },
            onRemoveSelected = { uri ->
                pickerReadError = null
                selected = selected.filterNot { it == uri.toString() }
            }
        )
        FriendlyErrorText(localError)
        WelcomeActionButton(
            if (selectedUris.isEmpty() && existingCount == 0) "Select photos" else "Add more photos",
            primary = false,
            loading = false,
            onClick = { picker.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)) }
        )
        PrimaryGradientButton(
            label = "Continue",
            loading = saving,
            onClick = {
                attempted = true
                when {
                    totalPreviewCount < 2 -> Unit
                    selectedUris.isNotEmpty() -> onUpload(context, selectedUris)
                    existingCount >= 2 -> onContinueExisting()
                }
            },
            enabled = !saving
        )
    }
}

@Composable
private fun PromptsStep(profile: ProfilePayload?, saving: Boolean, onSave: (Map<String, String>) -> Unit) {
    val options = listOf("My perfect Sunday is...", "I'll fall for you if...", "Green flag I notice first...", "Together we could...", "My vibe is...")
    var selected by rememberSaveable(profile?.prompts?.joinToString { it.prompt }) {
        mutableStateOf(profile?.prompts?.map { it.prompt }?.take(3)?.toSet() ?: options.take(3).toSet())
    }
    var answers by rememberSaveable(profile?.prompts?.joinToString { it.answer }) {
        mutableStateOf<Map<String, String>>(profile?.prompts?.associate { it.prompt to it.answer } ?: emptyMap())
    }
    var attempted by rememberSaveable { mutableStateOf(false) }
    val answered = selected.count { (answers[it] ?: "").isNotBlank() }
    val localError = if (attempted && (selected.size != 3 || answered < 3)) "Answer 3 prompts to continue." else null

    ProfileSetupCard {
        Text(
            "$answered of 3 answered",
            color = Purple,
            fontSize = 13.sp,
            fontWeight = FontWeight.ExtraBold,
            modifier = Modifier
                .clip(RoundedCornerShape(999.dp))
                .background(PurpleSoft.copy(alpha = 0.62f))
                .padding(horizontal = 12.dp, vertical = 7.dp)
        )
        PremiumPromptGrid(options = options, selected = selected) { prompt ->
            selected = if (prompt in selected) {
                selected - prompt
            } else {
                (selected + prompt).take(3).toSet()
            }
            attempted = false
        }
        selected.forEach { prompt ->
            PremiumPromptAnswerCard(
                prompt = prompt,
                answer = answers[prompt] ?: "",
                onChange = {
                    answers = answers + (prompt to it.take(240))
                    attempted = false
                }
            )
        }
        FriendlyErrorText(localError)
        PrimaryGradientButton(
            label = "Continue",
            loading = saving,
            onClick = {
                attempted = true
                if (selected.size == 3 && answered == 3) {
                    onSave(selected.associateWith { answers[it]?.trim() ?: "" })
                }
            },
            enabled = !saving
        )
    }
}

@Composable
private fun VerificationStep(
    saving: Boolean,
    status: String,
    onUpload: (Context, Uri?) -> Unit,
    onContinueExisting: () -> Unit
) {
    val context = LocalContext.current
    var selfieValue by rememberSaveable { mutableStateOf<String?>(null) }
    var pendingCameraSelfie by rememberSaveable { mutableStateOf<String?>(null) }
    val selfie = selfieValue?.let(Uri::parse)
    val hasExistingVerification = selfie == null && status.lowercase() in setOf("pending", "approved")
    var attempted by rememberSaveable { mutableStateOf(false) }
    val picker = rememberLauncherForActivityResult(ActivityResultContracts.PickVisualMedia()) { uri ->
        selfieValue = uri?.toString()
        attempted = false
    }
    val camera = rememberLauncherForActivityResult(ActivityResultContracts.TakePicture()) { captured ->
        if (captured) {
            selfieValue = pendingCameraSelfie
            attempted = false
        }
    }
    val launchSelfieCamera = {
        runCatching {
            createSelfieCaptureUri(context).also { uri ->
                pendingCameraSelfie = uri.toString()
                camera.launch(uri)
            }
        }.onFailure {
            picker.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly))
        }
        Unit
    }
    val localError = if (attempted && selfie == null && !hasExistingVerification) "Click a picture to continue." else null
    ProfileSetupCard {
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            VerificationStatusBadge(status)
            Text("Manual admin review", color = Color(0xFF77717F), fontSize = 13.sp, fontWeight = FontWeight.Bold)
        }
        if (selfie != null) {
            PremiumVerificationPreview(selfie)
        } else if (hasExistingVerification) {
            VerificationIllustrationCard()
            Text(
                if (status.equals("approved", true)) "Your profile is already verified." else "Your selfie is already submitted for review.",
                color = Ink,
                fontSize = 14.sp,
                lineHeight = 20.sp,
                fontWeight = FontWeight.Bold
            )
        } else {
            VerificationIllustrationCard()
        }
        Text(
            "Your selfie is private and only used for verification.",
            color = Color(0xFF77717F),
            fontSize = 13.sp,
            lineHeight = 19.sp
        )
        if (selfie == null) {
            CameraActionButton(
                label = "Click picture now",
                onClick = launchSelfieCamera
            )
            WelcomeActionButton(
                label = "Choose from gallery",
                primary = false,
                loading = false,
                onClick = { picker.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)) }
            )
        } else {
            CameraActionButton(
                label = "Retry",
                onClick = launchSelfieCamera
            )
            WelcomeActionButton(
                label = "Choose from gallery",
                primary = false,
                loading = false,
                onClick = { picker.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)) }
            )
        }
        FriendlyErrorText(localError)
        PrimaryGradientButton(
            label = "Continue",
            loading = saving,
            onClick = {
                attempted = true
                when {
                    selfie != null -> onUpload(context, selfie)
                    hasExistingVerification -> onContinueExisting()
                }
            },
            enabled = !saving
        )
    }
}

@Composable
private fun CameraActionButton(label: String, onClick: () -> Unit) {
    val shape = RoundedCornerShape(16.dp)
    Box(
        modifier = Modifier
            .fillMaxWidth()
            .height(58.dp)
            .shadow(
                elevation = 10.dp,
                shape = shape,
                ambientColor = Ink.copy(alpha = 0.08f),
                spotColor = Purple.copy(alpha = 0.10f)
            )
            .clip(shape)
            .background(
                Brush.horizontalGradient(
                    colors = listOf(Color(0xFF24202B), Color(0xFF3B314C))
                )
            )
            .border(1.dp, Purple.copy(alpha = 0.18f), shape)
            .clickable(onClick = onClick)
            .padding(horizontal = 16.dp),
        contentAlignment = Alignment.Center
    ) {
        Text(
            label,
            color = Color.White,
            fontSize = 14.sp,
            fontWeight = FontWeight.ExtraBold,
            textAlign = TextAlign.Center
        )
    }
}

@Composable
private fun PreviewStep(preview: com.vibely.app.data.ProfilePreviewData?, profileFallback: ProfilePayload?, saving: Boolean, onStart: () -> Unit, onEdit: () -> Unit) {
    val profile = preview?.profile ?: profileFallback
    ProfileSetupCard {
        PremiumProfilePreviewCard(profile, preview?.verification?.status ?: "pending")
        PrimaryGradientButton("Start discovering", saving, onStart)
        WelcomeActionButton(
            label = "Edit profile",
            primary = false,
            loading = false,
            onClick = onEdit
        )
    }
}

@Composable
private fun SelectableCard(title: String, selected: Boolean, body: String, onClick: () -> Unit) {
    Card(
        modifier = Modifier
            .fillMaxWidth()
            .border(1.dp, if (selected) Purple else Color(0xFFE7DFD6), RoundedCornerShape(24.dp))
            .clickable(onClick = onClick),
        colors = CardDefaults.cardColors(containerColor = if (selected) PurpleSoft else Panel),
        shape = RoundedCornerShape(24.dp)
    ) {
        Row(Modifier.padding(16.dp), verticalAlignment = Alignment.CenterVertically) {
            Column(Modifier.weight(1f)) {
                Text(title, color = Ink, fontWeight = FontWeight.ExtraBold, fontSize = 17.sp)
                Text(body, color = Muted, fontSize = 13.sp)
            }
            if (selected) Text("âœ“", color = Purple, fontWeight = FontWeight.ExtraBold, fontSize = 22.sp)
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun ChipSelector(title: String, options: List<String>, selected: Set<String>, single: Boolean = false, onChange: (Set<String>) -> Unit) {
    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
        Text(title, color = Ink, fontWeight = FontWeight.Bold)
        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            options.forEach { option ->
                val isSelected = option in selected
                Box(
                    modifier = Modifier
                        .clip(RoundedCornerShape(999.dp))
                        .background(if (isSelected) PurpleSoft else Color.White)
                        .border(1.dp, if (isSelected) Purple else Color(0xFFE7DFD6), RoundedCornerShape(999.dp))
                        .clickable {
                            onChange(if (single) setOf(option) else if (isSelected) selected - option else selected + option)
                        }
                        .padding(horizontal = 14.dp, vertical = 10.dp)
                ) {
                    Text(option, color = if (isSelected) Purple else Ink, fontWeight = FontWeight.Bold, fontSize = 14.sp)
                }
            }
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun PhotoGrid(uris: List<Uri>, onRemove: (Uri) -> Unit) {
    FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
        uris.forEach { uri ->
            Box {
                AsyncImage(
                    model = uri,
                    contentDescription = "Selected profile photo",
                    modifier = Modifier
                        .size(96.dp)
                        .clip(RoundedCornerShape(18.dp)),
                    contentScale = ContentScale.Crop
                )
                Box(
                    modifier = Modifier
                        .align(Alignment.TopEnd)
                        .clip(CircleShape)
                        .background(Ink)
                        .clickable { onRemove(uri) }
                        .padding(horizontal = 8.dp, vertical = 4.dp)
                ) {
                    Text("x", color = Color.White, fontSize = 12.sp, fontWeight = FontWeight.Bold)
                }
            }
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun InterestRow(interests: List<String>) {
    FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
        interests.forEach {
            Text(
                it,
                color = Purple,
                fontWeight = FontWeight.Bold,
                modifier = Modifier
                    .clip(RoundedCornerShape(999.dp))
                    .background(PurpleSoft)
                    .padding(horizontal = 12.dp, vertical = 8.dp)
            )
        }
    }
}

@Composable
private fun HomeShell(
    state: HomeShellState,
    chatState: ChatScreenState,
    supportState: SupportChatScreenState,
    onRefresh: () -> Unit,
    onLogout: () -> Unit,
    onLoadDiscover: () -> Unit,
    onApplyDiscoverFilters: (Map<String, String>) -> Unit,
    onClearDiscoverFilters: () -> Unit,
    onLike: () -> Unit,
    onPass: () -> Unit,
    onLoadLikes: () -> Unit,
    onLikeBack: (Int) -> Unit,
    onLoadMatches: () -> Unit,
    onOpenSupport: () -> Unit,
    onCloseSupport: () -> Unit,
    onRefreshSupport: (Boolean, Boolean) -> Unit,
    onSendSupport: (String, () -> Unit) -> Unit,
    onOpenChat: (Int) -> Unit,
    onCloseChat: () -> Unit,
    onRefreshChat: (Boolean, Boolean) -> Unit,
    onMarkChatSeen: (Int) -> Unit,
    onLoadOlderChat: () -> Unit,
    onSendMessage: (String, Int?, () -> Unit) -> Unit,
    onSendPhoto: (Context, Uri, Int?, () -> Unit) -> Unit,
    onSendVoice: (File, Int, Int?, () -> Unit) -> Unit,
    onRetryChatMessage: (ChatMessagePayload) -> Unit,
    onReactMessage: (Int, String) -> Unit,
    onTyping: (Boolean, Boolean) -> Unit,
    onReportUser: (Int, String, String, () -> Unit) -> Unit,
    onBlockUser: (Int, () -> Unit) -> Unit,
    onUnmatch: (() -> Unit) -> Unit,
    onLoadBlockedUsers: () -> Unit,
    onUnblockUser: (Int) -> Unit,
    onLoadAccountSettings: () -> Unit,
    onSaveProfileEdit: (String, Set<String>, Map<String, String>, Boolean) -> Unit,
    onSaveInterests: (Set<String>) -> Unit,
    onSavePrompts: (Map<String, String>) -> Unit,
    onUploadManagedPhotos: (Context, List<Uri>) -> Unit,
    onSetMainPhoto: (Int) -> Unit,
    onDeletePhoto: (Int) -> Unit,
    onMovePhoto: (Int, Int) -> Unit,
    onSavePrivacy: (Boolean) -> Unit,
    onSaveNotifications: (NotificationSettingsPayload) -> Unit,
    onDeleteAccount: () -> Unit,
    onLoadPremium: () -> Unit,
    onStartPayu: (String) -> Unit,
    onActivateBoost: () -> Unit,
    onLoadReferralDashboard: () -> Unit,
    onSendTestNotification: () -> Unit,
    onOpenProfileVerification: () -> Unit,
    onOpenSafetyVerification: () -> Unit,
    onDismissMessage: () -> Unit,
    onRefreshSubscription: () -> Unit,
    onCheckoutOpened: () -> Unit,
    onCheckoutReturned: () -> Unit,
    onCheckoutCancelled: () -> Unit,
    onCheckoutFailed: () -> Unit,
    onCheckoutCompleted: () -> Unit,
    onDismissMatch: () -> Unit
) {
    val currentDismissMessage by rememberUpdatedState(onDismissMessage)
    val showAlreadyVerifiedDialog = state.message == ALREADY_VERIFIED_MESSAGE
    var tab by rememberSaveable { mutableStateOf(HomeTab.Home) }
    var showPremium by rememberSaveable { mutableStateOf(false) }
    var showRefer by rememberSaveable { mutableStateOf(false) }
    var discoverDetailsProfile by remember { mutableStateOf<DiscoverProfilePayload?>(null) }
    var showDiscoverFilters by rememberSaveable { mutableStateOf(false) }
    var browserCheckoutPending by rememberSaveable { mutableStateOf(false) }
    var payuWebCheckout by remember { mutableStateOf<PayuStartData?>(null) }
    var homeLoaded by rememberSaveable { mutableStateOf(false) }
    var discoverLoaded by rememberSaveable { mutableStateOf(false) }
    var likesLoaded by rememberSaveable { mutableStateOf(false) }
    var messagesLoaded by rememberSaveable { mutableStateOf(false) }
    var profileLoaded by rememberSaveable { mutableStateOf(false) }
    var premiumLoaded by rememberSaveable { mutableStateOf(false) }
    var homePullRefreshing by remember { mutableStateOf(false) }
    var discoverPullRefreshing by remember { mutableStateOf(false) }
    var likesPullRefreshing by remember { mutableStateOf(false) }
    var matchesPullRefreshing by remember { mutableStateOf(false) }
    val saveableStateHolder = rememberSaveableStateHolder()
    val homeScrollState = rememberScrollState()
    val discoverScrollState = rememberScrollState()
    val likesScrollState = rememberScrollState()
    val matchesScrollState = rememberScrollState()
    val premiumScrollState = rememberScrollState()
    val referScrollState = rememberScrollState()
    val context = LocalContext.current
    val density = LocalDensity.current
    val lifecycleOwner = LocalLifecycleOwner.current
    val tabTransitionDurationMs = 280
    val tabSlideDistancePx = remember(density) { with(density) { 40.dp.roundToPx() } }
    val tabGestureSlopPx = remember(density) { with(density) { 18.dp.toPx() } }
    val tabFlingVelocityThresholdPx = remember(density) { with(density) { 480.dp.toPx() } }
    val horizontalIntentRatio = 1.35f
    fun selectTab(nextTab: HomeTab) {
        if (nextTab != tab) {
            tab = nextTab
        }
    }
    LaunchedEffect(tab, showPremium) {
        when {
            showPremium -> {
                if (!premiumLoaded) {
                    premiumLoaded = true
                    onLoadPremium()
                }
            }
            tab == HomeTab.Home -> {
                if (!homeLoaded) {
                    homeLoaded = true
                    onRefresh()
                    onLoadDiscover()
                    onLoadLikes()
                    onLoadMatches()
                }
            }
            tab == HomeTab.Discover -> {
                if (!discoverLoaded) {
                    discoverLoaded = true
                    onLoadDiscover()
                }
            }
            tab == HomeTab.Likes -> {
                if (!likesLoaded) {
                    likesLoaded = true
                    onLoadLikes()
                }
                if (!premiumLoaded) {
                    premiumLoaded = true
                    onLoadPremium()
                }
            }
            tab == HomeTab.Messages -> {
                if (!messagesLoaded) {
                    messagesLoaded = true
                    onLoadMatches()
                }
            }
            tab == HomeTab.Profile -> {
                if (!profileLoaded) {
                    profileLoaded = true
                    onRefresh()
                }
                if (!premiumLoaded) {
                    premiumLoaded = true
                    onLoadPremium()
                }
            }
        }
    }
    LaunchedEffect(tab) {
        if (showPremium) {
            showPremium = false
        }
    }
    val discoverState = remember(
        state.discoverProfile,
        state.discoverFilters,
        state.likeLimit,
        state.discoverLoading,
        state.actionLoading,
        state.message
    ) {
        DiscoverTabState(
            profile = state.discoverProfile,
            filters = state.discoverFilters,
            likeLimit = state.likeLimit,
            loading = state.discoverLoading,
            actionLoading = state.actionLoading,
            message = state.message
        )
    }
    val likesState = remember(
        state.likes,
        state.likesLocked,
        state.likesTier,
        state.likesTeaserCount,
        state.likesVisibleCount,
        state.canSeeFullLikes,
        state.subscriptionStatus,
        state.likesUpgradeMessage,
        state.discoverLoading,
        state.actionLoading,
        state.message
    ) {
        LikesTabState(
            likes = state.likes,
            locked = state.likesLocked,
            tier = state.likesTier,
            teaserCount = state.likesTeaserCount,
            visibleCount = state.likesVisibleCount,
            canSeeFullLikes = state.canSeeFullLikes,
            subscriptionStatus = state.subscriptionStatus,
            upgradeMessage = state.likesUpgradeMessage,
            loading = state.discoverLoading,
            actionLoading = state.actionLoading,
            message = state.message
        )
    }
    val matchesState = remember(state.matches, state.discoverLoading) {
        MatchesTabState(
            matches = state.matches,
            loading = state.discoverLoading
        )
    }
    LaunchedEffect(homePullRefreshing) {
        if (homePullRefreshing) {
            delay(850)
            homePullRefreshing = false
        }
    }
    LaunchedEffect(discoverPullRefreshing, state.discoverLoading) {
        if (discoverPullRefreshing && !state.discoverLoading) {
            delay(350)
            discoverPullRefreshing = false
        }
    }
    LaunchedEffect(likesPullRefreshing, state.discoverLoading) {
        if (likesPullRefreshing && !state.discoverLoading) {
            delay(350)
            likesPullRefreshing = false
        }
    }
    LaunchedEffect(matchesPullRefreshing, state.discoverLoading) {
        if (matchesPullRefreshing && !state.discoverLoading) {
            delay(350)
            matchesPullRefreshing = false
        }
    }
    LaunchedEffect(showAlreadyVerifiedDialog) {
        if (showAlreadyVerifiedDialog) {
            delay(3000)
            currentDismissMessage()
        }
    }
    BackHandler(enabled = showAlreadyVerifiedDialog) {
        currentDismissMessage()
    }

    LaunchedEffect(state.payuCheckout?.payment?.id) {
        val checkout = state.payuCheckout
        if (checkout != null) {
            if (!checkout.payu.checkout_page_url.isNullOrBlank() || checkout.payu.payload.isNotEmpty()) {
                payuWebCheckout = checkout
            } else {
                onCheckoutCancelled()
            }
            onCheckoutOpened()
        }
    }

    DisposableEffect(lifecycleOwner, browserCheckoutPending) {
        val observer = LifecycleEventObserver { _, event ->
            if (event == Lifecycle.Event.ON_RESUME && browserCheckoutPending) {
                browserCheckoutPending = false
                showPremium = true
                onCheckoutReturned()
            }
        }
        lifecycleOwner.lifecycle.addObserver(observer)
        onDispose { lifecycleOwner.lifecycle.removeObserver(observer) }
    }

    BackHandler(enabled = showDiscoverFilters || discoverDetailsProfile != null || state.matchUser != null || showPremium || tab != HomeTab.Home) {
        when {
            showDiscoverFilters -> showDiscoverFilters = false
            discoverDetailsProfile != null -> discoverDetailsProfile = null
            state.matchUser != null -> onDismissMatch()
            showPremium -> showPremium = false
            tab != HomeTab.Home -> selectTab(HomeTab.Home)
        }
    }
    BackHandler(enabled = showRefer) {
        showRefer = false
    }

    if (supportState.open) {
        SupportChatScreen(
            state = supportState,
            onBack = onCloseSupport,
            onRefresh = { onRefreshSupport(false, true) },
            onRetryLoad = { onRefreshSupport(true, true) },
            onSend = onSendSupport
        )
        return
    }

    payuWebCheckout?.let { checkout ->
        PayUCheckoutScreen(
            checkout = checkout,
            onClose = {
                payuWebCheckout = null
                onCheckoutCancelled()
            },
            onSuccess = {
                payuWebCheckout = null
                showPremium = true
                onCheckoutCompleted()
            },
            onFailure = {
                payuWebCheckout = null
                showPremium = true
                onCheckoutFailed()
            }
        )
        return
    }

    if (chatState.activeChatMatchId != null) {
        ChatScreen(
            state = chatState,
            onBack = onCloseChat,
            onRefresh = onRefreshChat,
            onMarkSeen = onMarkChatSeen,
            onLoadOlder = onLoadOlderChat,
            onSend = onSendMessage,
            onSendPhoto = onSendPhoto,
            onSendVoice = onSendVoice,
            onRetryMessage = onRetryChatMessage,
            onReactMessage = onReactMessage,
            onTyping = { typing -> onTyping(typing, false) },
            onReport = onReportUser,
            onBlock = onBlockUser,
            onUnmatch = onUnmatch
        )
        return
    }

    Box(Modifier.fillMaxSize()) {
        Scaffold(
            containerColor = Warm,
            bottomBar = {
                BottomTabBar(
                    selectedTab = tab,
                    onTabSelected = { selectedTab -> selectTab(selectedTab) }
                )
            }
        ) { padding ->
            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding)
                    .padding(18.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp)
            ) {
                if (!state.message.isNullOrBlank() && !showAlreadyVerifiedDialog) {
                    MessageCard(state.message)
                }
                BoxWithConstraints(
                    modifier = Modifier
                        .fillMaxWidth()
                        .weight(1f)
                ) {
                    val tabSwipeThresholdPx = remember(maxWidth, density) {
                        with(density) {
                            maxOf(maxWidth.toPx() * 0.18f, 72.dp.toPx())
                        }
                    }
                    if (showRefer) {
                        ReferEarnScreen(
                            modifier = Modifier
                                .fillMaxSize()
                                .verticalScroll(referScrollState)
                                .padding(bottom = 28.dp),
                            user = state.user,
                            dashboard = state.referralDashboard,
                            loading = state.referralLoading,
                            onBack = { showRefer = false },
                            onRefresh = onLoadReferralDashboard
                        )
                    } else if (showPremium) {
                        PremiumTab(
                            modifier = Modifier
                                .fillMaxSize()
                                .verticalScroll(premiumScrollState)
                                .padding(bottom = 18.dp),
                            plans = state.plans,
                            status = state.subscriptionStatus,
                            superLikes = state.superLikesStatus,
                            loading = state.premiumLoading,
                            paymentLoading = state.paymentLoading,
                            onRefresh = onRefreshSubscription,
                            onActivateBoost = onActivateBoost,
                            onStartPayu = onStartPayu
                        )
                    } else {
                        Box(
                            modifier = Modifier
                                .fillMaxSize()
                                .pointerInput(tab, tabSwipeThresholdPx, tabGestureSlopPx, tabFlingVelocityThresholdPx) {
                                    awaitEachGesture {
                                        val down = awaitFirstDown(
                                            requireUnconsumed = false,
                                            pass = PointerEventPass.Final
                                        )
                                        val velocityTracker = VelocityTracker()
                                        var totalDx = 0f
                                        var totalDy = 0f
                                        var childConsumed = down.isConsumed
                                        var horizontalIntent = false
                                        var gestureResolved = false

                                        velocityTracker.addPosition(down.uptimeMillis, down.position)

                                        while (true) {
                                            val event = awaitPointerEvent(pass = PointerEventPass.Final)
                                            val change = event.changes.firstOrNull { it.id == down.id }
                                                ?: event.changes.firstOrNull()
                                                ?: continue
                                            val delta = change.position - change.previousPosition

                                            totalDx += delta.x
                                            totalDy += delta.y
                                            childConsumed = childConsumed || event.changes.any { it.isConsumed }
                                            velocityTracker.addPosition(change.uptimeMillis, change.position)

                                            if (!gestureResolved) {
                                                val absDx = abs(totalDx)
                                                val absDy = abs(totalDy)
                                                if (absDx >= tabGestureSlopPx || absDy >= tabGestureSlopPx) {
                                                    horizontalIntent = absDx > absDy * horizontalIntentRatio
                                                    gestureResolved = true
                                                }
                                            }

                                            if (!change.pressed) {
                                                break
                                            }
                                        }

                                        if (childConsumed || !horizontalIntent) {
                                            return@awaitEachGesture
                                        }

                                        val velocityX = velocityTracker.calculateVelocity().x
                                        val targetTab = when {
                                            totalDx <= -tabSwipeThresholdPx || velocityX <= -tabFlingVelocityThresholdPx -> tab.next()
                                            totalDx >= tabSwipeThresholdPx || velocityX >= tabFlingVelocityThresholdPx -> tab.previous()
                                            else -> null
                                        }
                                        targetTab?.let { resolvedTab ->
                                            selectTab(resolvedTab)
                                        }
                                    }
                                }
                        ) {
                            AnimatedContent(
                                targetState = tab,
                                modifier = Modifier.fillMaxSize(),
                                transitionSpec = {
                                    val movingForward = targetState.ordinal > initialState.ordinal
                                    val enter = fadeIn(
                                        animationSpec = tween(
                                            durationMillis = tabTransitionDurationMs,
                                            easing = FastOutSlowInEasing
                                        )
                                    ) + slideInHorizontally(
                                        animationSpec = tween(
                                            durationMillis = tabTransitionDurationMs,
                                            easing = FastOutSlowInEasing
                                        )
                                    ) {
                                        if (movingForward) tabSlideDistancePx else -tabSlideDistancePx
                                    }
                                    val exit = fadeOut(
                                        animationSpec = tween(
                                            durationMillis = tabTransitionDurationMs,
                                            easing = FastOutSlowInEasing
                                        )
                                    ) + slideOutHorizontally(
                                        animationSpec = tween(
                                            durationMillis = tabTransitionDurationMs,
                                            easing = FastOutSlowInEasing
                                        )
                                    ) {
                                        if (movingForward) -tabSlideDistancePx else tabSlideDistancePx
                                    }
                                    (enter togetherWith exit).using(SizeTransform(clip = true))
                                },
                                label = "home_tab_transition"
                            ) { activeTab ->
                                saveableStateHolder.SaveableStateProvider(activeTab) {
                                    when (activeTab) {
                                        HomeTab.Home -> VibelyPullRefresh(
                                            isRefreshing = homePullRefreshing || (state.discoverLoading && state.user == null),
                                            onRefresh = {
                                                homePullRefreshing = true
                                                onRefresh()
                                                onLoadDiscover()
                                                onLoadLikes()
                                                onLoadMatches()
                                            }
                                        ) {
                                            HomeTabPanel(
                                                modifier = Modifier
                                                    .fillMaxSize()
                                                    .verticalScroll(homeScrollState)
                                                    .padding(bottom = 30.dp),
                                                user = state.user,
                                                discoverProfile = state.discoverProfile,
                                                discoverLoading = state.discoverLoading,
                                                likes = state.likes,
                                                likesLocked = state.likesLocked,
                                                canSeeFullLikes = state.canSeeFullLikes,
                                                newLikesCount = maxOf(state.likesTeaserCount, state.likesVisibleCount, state.likes.size),
                                                unreadMessagesCount = state.matches.sumOf { it.unread_count },
                                                onDiscover = { selectTab(HomeTab.Discover) },
                                                onLikes = {
                                                    selectTab(HomeTab.Likes)
                                                    onLoadLikes()
                                                },
                                                onMessages = {
                                                    selectTab(HomeTab.Messages)
                                                    onLoadMatches()
                                                },
                                                onLikeCurrent = onLike,
                                                onLikeBack = onLikeBack,
                                                onPremium = { showPremium = true },
                                                onProfile = {
                                                    selectTab(HomeTab.Profile)
                                                    onRefresh()
                                                },
                                                onSupport = onOpenSupport,
                                                onRefer = {
                                                    showRefer = true
                                                    onLoadReferralDashboard()
                                                }
                                            )
                                        }

                                        HomeTab.Discover -> VibelyPullRefresh(
                                            isRefreshing = discoverPullRefreshing || (state.discoverLoading && state.discoverProfile == null),
                                            onRefresh = {
                                                discoverPullRefreshing = true
                                                onLoadDiscover()
                                            }
                                        ) {
                                            DiscoverTab(
                                                modifier = Modifier
                                                    .fillMaxSize()
                                                    .verticalScroll(discoverScrollState)
                                                    .padding(bottom = 30.dp),
                                                state = discoverState,
                                                onRefresh = onLoadDiscover,
                                                onOpenFilters = { showDiscoverFilters = true },
                                                onClearFilters = onClearDiscoverFilters,
                                                onOpenDetails = { discoverDetailsProfile = it },
                                                onPass = onPass,
                                                onLike = onLike,
                                                onPremium = { showPremium = true }
                                            )
                                        }

                                        HomeTab.Likes -> VibelyPullRefresh(
                                            isRefreshing = likesPullRefreshing || (state.discoverLoading && state.likes.isEmpty()),
                                            onRefresh = {
                                                likesPullRefreshing = true
                                                onLoadLikes()
                                            }
                                        ) {
                                            LikesTab(
                                                modifier = Modifier
                                                    .fillMaxSize()
                                                    .padding(bottom = 18.dp),
                                                state = likesState,
                                                onRefresh = onLoadLikes,
                                                onLikeBack = onLikeBack,
                                                onDiscover = { selectTab(HomeTab.Discover) },
                                                onPremium = { showPremium = true }
                                            )
                                        }

                                        HomeTab.Messages -> VibelyPullRefresh(
                                            isRefreshing = matchesPullRefreshing,
                                            onRefresh = {
                                                matchesPullRefreshing = true
                                                onLoadMatches()
                                            }
                                        ) {
                                            MatchesTab(
                                                modifier = Modifier
                                                    .fillMaxSize()
                                                    .padding(bottom = 18.dp),
                                                state = matchesState,
                                                onRefresh = onLoadMatches,
                                                onDiscover = { selectTab(HomeTab.Discover) },
                                                onOpenChat = onOpenChat
                                            )
                                        }

                                        HomeTab.Profile -> ProfileCard(
                                            modifier = Modifier.fillMaxSize(),
                                            user = state.user,
                                            saving = state.saving,
                                            subscriptionStatus = state.subscriptionStatus,
                                            superLikes = state.superLikesStatus,
                                            notificationSettings = state.notificationSettings,
                                            referralDashboard = state.referralDashboard,
                                            referralLoading = state.referralLoading,
                                            blockedUsers = state.blockedUsers,
                                            safetyLoading = state.safetyLoading,
                                            onLoadBlockedUsers = onLoadBlockedUsers,
                                            onUnblockUser = onUnblockUser,
                                            onLoadAccountSettings = onLoadAccountSettings,
                                            onSaveProfile = onSaveProfileEdit,
                                            onSaveInterests = onSaveInterests,
                                            onSavePrompts = onSavePrompts,
                                            onUploadPhotos = onUploadManagedPhotos,
                                            onSetMainPhoto = onSetMainPhoto,
                                            onDeletePhoto = onDeletePhoto,
                                            onMovePhoto = onMovePhoto,
                                            onSavePrivacy = onSavePrivacy,
                                            onSaveNotifications = onSaveNotifications,
                                            onDeleteAccount = onDeleteAccount,
                                            onOpenPremium = { showPremium = true },
                                            onActivateBoost = onActivateBoost,
                                            onLoadReferralDashboard = onLoadReferralDashboard,
                                            onSendTestNotification = onSendTestNotification,
                                            onOpenSupport = onOpenSupport,
                                            onOpenProfileVerification = onOpenProfileVerification,
                                            onOpenSafetyVerification = onOpenSafetyVerification,
                                            onRefreshProfile = {
                                                onRefresh()
                                                onRefreshSubscription()
                                            },
                                            onLogout = onLogout
                                        )
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        state.matchUser?.let { matched ->
            MatchModal(state.user, matched, onKeepExploring = onDismissMatch) {
                onDismissMatch()
                state.matchId?.let(onOpenChat) ?: run { selectTab(HomeTab.Messages) }
            }
        }

        discoverDetailsProfile?.let { detailsProfile ->
            DiscoverProfileDetailsSheet(
                profile = detailsProfile,
                loading = state.safetyLoading,
                onDismiss = { discoverDetailsProfile = null },
                onReport = { reason, note ->
                    onReportUser(detailsProfile.user_id, reason, note) {
                        discoverDetailsProfile = null
                    }
                },
                onBlock = {
                    onBlockUser(detailsProfile.user_id) {
                        discoverDetailsProfile = null
                    }
                }
            )
        }

        if (showDiscoverFilters) {
            DiscoverFilterSheet(
                filters = state.discoverFilters,
                loading = state.discoverLoading,
                onDismiss = { showDiscoverFilters = false },
                onApply = { filters ->
                    showDiscoverFilters = false
                    onApplyDiscoverFilters(filters)
                },
                onClear = {
                    showDiscoverFilters = false
                    onClearDiscoverFilters()
                }
            )
        }

        AlreadyVerifiedToastOverlay(
            visible = showAlreadyVerifiedDialog,
            onDismiss = currentDismissMessage
        )
    }
}

@Composable
private fun AlreadyVerifiedToastOverlay(visible: Boolean, onDismiss: () -> Unit) {
    Box(
        modifier = Modifier.fillMaxSize(),
        contentAlignment = Alignment.TopCenter
    ) {
        AnimatedVisibility(
            visible = visible,
            enter = fadeIn(tween(180)) + slideInVertically(tween(220)) { -it / 2 },
            exit = fadeOut(tween(140)) + slideOutVertically(tween(180)) { -it / 3 }
        ) {
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .clickable(onClick = onDismiss),
                contentAlignment = Alignment.TopCenter
            ) {
                Surface(
                    modifier = Modifier
                        .statusBarsPadding()
                        .padding(top = 94.dp, start = 24.dp, end = 24.dp)
                        .widthIn(max = 320.dp)
                        .heightIn(min = 76.dp, max = 88.dp)
                        .clickable(onClick = onDismiss),
                    shape = RoundedCornerShape(20.dp),
                    color = Color.White,
                    border = BorderStroke(1.dp, Purple.copy(alpha = 0.12f)),
                    shadowElevation = 14.dp
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 14.dp, vertical = 14.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        Surface(
                            modifier = Modifier.size(38.dp),
                            shape = CircleShape,
                            color = Purple.copy(alpha = 0.12f)
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                Text(
                                    text = "✓",
                                    color = Purple,
                                    fontSize = 18.sp,
                                    fontWeight = FontWeight.ExtraBold
                                )
                            }
                        }
                        Column(
                            modifier = Modifier.weight(1f),
                            verticalArrangement = Arrangement.spacedBy(2.dp)
                        ) {
                            Text(
                                text = "Verification already done",
                                color = Ink,
                                fontSize = 14.sp,
                                fontWeight = FontWeight.Bold,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis
                            )
                            Text(
                                text = "Your verified badge is active.",
                                color = Muted,
                                fontSize = 12.sp,
                                lineHeight = 16.sp,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis
                            )
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun VibelyPullRefresh(
    isRefreshing: Boolean,
    onRefresh: () -> Unit,
    modifier: Modifier = Modifier,
    content: @Composable BoxScope.() -> Unit
) {
    val density = LocalDensity.current
    val refreshThresholdPx = with(density) { 82.dp.toPx() }
    val maxPullPx = refreshThresholdPx * 1.45f
    var pullDistancePx by remember { mutableStateOf(0f) }
    val latestOnRefresh by rememberUpdatedState(onRefresh)
    LaunchedEffect(isRefreshing) {
        if (!isRefreshing) {
            pullDistancePx = 0f
        }
    }
    val nestedScrollConnection = remember(isRefreshing) {
        object : NestedScrollConnection {
            override fun onPreScroll(available: Offset, source: NestedScrollSource): Offset {
                if (source != NestedScrollSource.UserInput || pullDistancePx <= 0f || available.y >= 0f) {
                    return Offset.Zero
                }
                val consumedY = available.y.coerceAtLeast(-pullDistancePx)
                pullDistancePx = (pullDistancePx + consumedY).coerceAtLeast(0f)
                return Offset(0f, consumedY)
            }

            override fun onPostScroll(consumed: Offset, available: Offset, source: NestedScrollSource): Offset {
                if (source != NestedScrollSource.UserInput || isRefreshing || available.y <= 0f) {
                    return Offset.Zero
                }
                pullDistancePx = (pullDistancePx + available.y * 0.55f).coerceIn(0f, maxPullPx)
                return Offset.Zero
            }

            override suspend fun onPostFling(consumed: Velocity, available: Velocity): Velocity {
                if (!isRefreshing && pullDistancePx >= refreshThresholdPx) {
                    latestOnRefresh()
                } else {
                    pullDistancePx = 0f
                }
                return Velocity.Zero
            }
        }
    }
    val progress = (pullDistancePx / refreshThresholdPx).coerceIn(0f, 1f)
    val contentOffset = with(density) {
        (if (isRefreshing) 42.dp.toPx() else min(pullDistancePx, refreshThresholdPx * 0.72f)).toDp()
    }
    val indicatorTopOffset = with(density) {
        (if (isRefreshing) 9.dp.toPx() else min(pullDistancePx * 0.32f, 14.dp.toPx())).toDp()
    }
    Box(
        modifier = modifier
            .fillMaxSize()
            .nestedScroll(nestedScrollConnection)
    ) {
        Box(
            modifier = Modifier
                .fillMaxSize()
                .graphicsLayer { translationY = with(density) { contentOffset.toPx() } }
        ) {
            content()
        }
        AnimatedVisibility(
            visible = isRefreshing || pullDistancePx > 4f,
            modifier = Modifier
                .align(Alignment.TopCenter)
                .padding(top = indicatorTopOffset),
            enter = fadeIn(tween(120)) + expandVertically(tween(160)),
            exit = fadeOut(tween(120)) + shrinkVertically(tween(160))
        ) {
            VibelyPullRefreshIndicator(
                refreshing = isRefreshing,
                progress = progress
            )
        }
    }
}

@Composable
private fun VibelyPullRefreshIndicator(
    refreshing: Boolean,
    progress: Float
) {
    Box(
        modifier = Modifier
            .size(34.dp)
            .clip(CircleShape)
            .background(Warm),
        contentAlignment = Alignment.Center
    ) {
        CircularProgressIndicator(
            progress = { if (refreshing) 1f else progress },
            modifier = Modifier.size(22.dp),
            color = Purple,
            strokeWidth = 2.4.dp
        )
    }
}

@Composable
private fun HomeTabPanel(
    modifier: Modifier = Modifier,
    user: UserPayload?,
    discoverProfile: DiscoverProfilePayload?,
    discoverLoading: Boolean,
    likes: List<LikeReceivedPayload>,
    likesLocked: Boolean,
    canSeeFullLikes: Boolean,
    newLikesCount: Int,
    unreadMessagesCount: Int,
    onDiscover: () -> Unit,
    onLikes: () -> Unit,
    onMessages: () -> Unit,
    onLikeCurrent: () -> Unit,
    onLikeBack: (Int) -> Unit,
    onPremium: () -> Unit,
    onProfile: () -> Unit,
    onSupport: () -> Unit,
    onRefer: () -> Unit
) {
    val profile = user?.profile
    val profilePhoto = photoDisplayUrl(profile?.photos?.firstOrNull { it.is_primary } ?: profile?.photos?.firstOrNull())
    val completion = profile?.completion ?: user?.profile_completion
    val missing = completion?.missing?.toSet().orEmpty()
    fun missingContains(vararg keys: String): Boolean = keys.any { key ->
        missing.any { item -> item.equals(key, ignoreCase = true) }
    }
    val photoCount = completion?.photo_count ?: profile?.photos?.size ?: 0
    val interestCount = completion?.interest_count ?: profile?.interests?.size ?: 0
    val promptCount = completion?.prompt_count ?: profile?.prompts?.size ?: 0
    val verificationStatus = profile?.verification?.status.orEmpty()
    val strengthItems = listOf(
        HomeStrengthItem("Photos", photoCount > 0 && !missingContains("photo", "photos"), Icons.Rounded.PhotoCamera),
        HomeStrengthItem("Interests", interestCount > 0 && !missingContains("interest", "interests"), Icons.Rounded.Favorite),
        HomeStrengthItem("Prompts", promptCount > 0 && !missingContains("prompt", "prompts"), Icons.Rounded.QuestionAnswer),
        HomeStrengthItem(
            "Verification",
            user?.is_verified == true || verificationStatus.equals("approved", ignoreCase = true),
            Icons.Rounded.Verified
        )
    )
    val completionPercent = (strengthItems.count { it.ready } * 25).coerceIn(0, 100)
    val missingLabels = strengthItems.filterNot { it.ready }.map { it.label }
    val firstName = (profile?.name ?: user?.email ?: "there").trim().substringBefore(" ").ifBlank { "there" }
    val greeting = when (Calendar.getInstance().get(Calendar.HOUR_OF_DAY)) {
        in 0..4 -> "Welcome back"
        in 5..11 -> "Good morning"
        in 12..16 -> "Good afternoon"
        else -> "Good evening"
    }
    val dailyPicks = buildList {
        discoverProfile?.let { item ->
            add(
                HomeDailyPickItem(
                    userId = item.user_id,
                    name = item.name,
                    age = item.age,
                    city = item.city.ifBlank { item.location ?: "Nearby" },
                    verified = item.is_verified,
                    imageUrl = item.primary_photo_url ?: photoDisplayUrl(item.photo) ?: photoDisplayUrl(item.photos.firstOrNull()),
                    actionLabel = "Like",
                    onAction = onLikeCurrent
                )
            )
        }
        likes
            .filterNot { it.locked }
            .forEach { item ->
                if (none { existing -> existing.userId == item.user_id }) {
                    add(
                        HomeDailyPickItem(
                            userId = item.user_id,
                            name = item.name,
                            age = item.age,
                            city = item.city.ifBlank { "Nearby" },
                            verified = item.is_verified,
                            imageUrl = item.image_url,
                            actionLabel = if (item.can_like_back) "Like" else "Open",
                            onAction = { if (item.can_like_back) onLikeBack(item.user_id) else onLikes() }
                        )
                    )
                }
            }
    }.take(5)

    Column(
        modifier = modifier.fillMaxWidth(),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        HomeDashboardCard(
            cornerRadius = 30.dp,
            contentPadding = PaddingValues(0.dp)
        ) {
            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .background(
                        Brush.verticalGradient(
                            listOf(
                                Color.White,
                                Color(0xFFFFFBFD),
                                Color(0xFFFAF6FF)
                            )
                        )
                    )
                    .padding(18.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp)
            ) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    Box(
                        modifier = Modifier
                            .size(56.dp)
                            .clip(CircleShape)
                            .background(PinkSoft)
                            .border(2.dp, Color.White, CircleShape),
                        contentAlignment = Alignment.Center
                    ) {
                        ProfileAvatar(
                            imageUrl = profilePhoto,
                            name = profile?.name ?: firstName,
                            sizeDp = 50
                        )
                    }
                    Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                        Eyebrow("Today on Vibely")
                        Text(
                            "$greeting, $firstName",
                            color = Ink,
                            fontSize = 20.sp,
                            fontWeight = FontWeight.ExtraBold,
                            lineHeight = 24.sp,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis
                        )
                        Text(
                            if (unreadMessagesCount > 0) "$unreadMessagesCount unread message${if (unreadMessagesCount == 1) "" else "s"} waiting." else "Your premium dashboard is ready.",
                            color = Muted,
                            fontSize = 12.sp,
                            lineHeight = 16.sp
                        )
                    }
                    HomeHeaderIconButton(onClick = onMessages, badgeCount = unreadMessagesCount) {
                        Icon(
                            imageVector = Icons.Rounded.Notifications,
                            contentDescription = "Notifications",
                            tint = Purple,
                            modifier = Modifier.size(20.dp)
                        )
                    }
                }

                Surface(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(24.dp),
                    color = Color.White.copy(alpha = 0.92f),
                    border = BorderStroke(1.dp, LavenderBorder),
                    shadowElevation = 0.dp
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(14.dp),
                        horizontalArrangement = Arrangement.spacedBy(14.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        HomeCompletionRing(progress = completionPercent / 100f, percent = completionPercent)
                        Column(
                            modifier = Modifier.weight(1f),
                            verticalArrangement = Arrangement.spacedBy(4.dp)
                        ) {
                            Eyebrow("Profile completion")
                            Text(
                                if (completionPercent >= 100) "Your profile is ready to shine." else "Complete the essentials for better matches.",
                                color = Ink,
                                fontSize = 15.sp,
                                fontWeight = FontWeight.ExtraBold,
                                lineHeight = 20.sp
                            )
                            Text(
                                if (missingLabels.isEmpty()) "Everything important is in place." else "Missing ${missingLabels.joinToString(", ")}.",
                                color = Muted,
                                fontSize = 12.sp,
                                lineHeight = 16.sp
                            )
                        }
                        Icon(
                            imageVector = Icons.Rounded.ArrowForward,
                            contentDescription = null,
                            tint = Purple.copy(alpha = 0.72f),
                            modifier = Modifier.size(20.dp)
                        )
                    }
                }

                HomeInlinePrimaryButton(
                    label = if (completionPercent >= 100) "View Profile" else "Complete Profile",
                    onClick = onProfile
                )
            }
        }

        HomeSectionHeader(
            title = "Daily Picks",
            subtitle = "Premium profiles picked for today."
        )
        if (discoverLoading) {
            LazyRow(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                items(4) {
                    HomeDailyPickPlaceholder()
                }
            }
        } else if (dailyPicks.isEmpty()) {
            HomeHomeEmptyStateCard(
                title = "No new picks right now",
                message = "You've seen everyone available for now. Check back later.",
                cta = "Open Discover",
                onClick = onDiscover
            )
        } else {
            LazyRow(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                items(dailyPicks, key = { it.userId }) { pick ->
                    HomeDailyPickCard(item = pick)
                }
            }
        }

        HomeDashboardCard {
            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically
            ) {
                HomeSectionHeader(
                    title = "Likes You",
                    subtitle = likesCountLabel(newLikesCount),
                    modifier = Modifier.weight(1f)
                )
                HomeStatusPill(if (canSeeFullLikes) "Unlocked" else "Premium", soft = !canSeeFullLikes)
            }
            if (newLikesCount <= 0) {
                HomeHomeEmptyStateCard(
                    title = "No likes yet",
                    message = "Your likes will appear here when someone likes your profile.",
                    cta = "Discover People",
                    onClick = onDiscover,
                    compact = true
                )
            } else {
                HomeLockedLikesPreview(
                    likes = likes,
                    likesCount = newLikesCount,
                    locked = likesLocked || !canSeeFullLikes
                )
                HomeInlinePrimaryButton(
                    label = if (canSeeFullLikes) "Open Likes" else "Upgrade to unlock",
                    onClick = if (canSeeFullLikes) onLikes else onPremium
                )
            }
        }

        HomeDashboardCard {
            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                    HomeSectionHeader(
                        title = "Profile Strength",
                        subtitle = "$completionPercent% complete"
                    )
                    Text(
                        if (completionPercent >= 100) "You are showing your best profile." else "Finish the missing pieces to lift your visibility.",
                        color = Muted,
                        fontSize = 12.sp,
                        lineHeight = 17.sp
                    )
                }
                HomeCompletionRing(progress = completionPercent / 100f, percent = completionPercent, size = 58.dp, strokeWidth = 6.dp)
            }
            Column(verticalArrangement = Arrangement.spacedBy(9.dp)) {
                strengthItems.forEach { item -> HomeStrengthRow(item) }
            }
            HomeInlineSecondaryButton("Improve Profile", onProfile)
        }

        Row(
            modifier = Modifier
                .fillMaxWidth()
                .height(androidx.compose.foundation.layout.IntrinsicSize.Min),
            horizontalArrangement = Arrangement.spacedBy(10.dp)
        ) {
            HomeCompactInfoCard(
                modifier = Modifier
                    .weight(1f)
                    .fillMaxHeight(),
                icon = Icons.Rounded.Security,
                title = "Safety Center",
                body = "Report, block, or reach Vibely Support quickly.",
                action = "Get Help",
                accent = Purple,
                soft = PurpleSoft,
                onAction = onSupport
            )
            HomeCompactInfoCard(
                modifier = Modifier
                    .weight(1f)
                    .fillMaxHeight(),
                icon = Icons.Rounded.CardGiftcard,
                title = "Refer & Earn",
                body = "Invite friends and earn Vibely Credits.",
                action = "Invite",
                accent = Pink,
                soft = PinkSoft,
                onAction = onRefer
            )
        }
    }
}

@Composable
private fun HomeHomeEmptyStateCard(
    title: String,
    message: String,
    cta: String,
    onClick: () -> Unit,
    compact: Boolean = false
) {
    Card(
        colors = CardDefaults.cardColors(containerColor = Panel),
        shape = RoundedCornerShape(24.dp),
        border = BorderStroke(1.dp, LavenderBorder),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp, vertical = if (compact) 16.dp else 18.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(10.dp)
        ) {
            Box(
                modifier = Modifier
                    .size(if (compact) 44.dp else 50.dp)
                    .clip(CircleShape)
                    .background(PurpleSoft.copy(alpha = 0.72f)),
                contentAlignment = Alignment.Center
            ) {
                Box(
                    modifier = Modifier
                        .size(if (compact) 14.dp else 16.dp)
                        .clip(CircleShape)
                        .background(Purple.copy(alpha = 0.9f))
                )
            }
            Text(
                text = title,
                color = Ink,
                fontSize = if (compact) 15.sp else 16.sp,
                fontWeight = FontWeight.ExtraBold,
                textAlign = TextAlign.Center
            )
            Text(
                text = message,
                color = Muted,
                fontSize = 12.sp,
                lineHeight = 17.sp,
                textAlign = TextAlign.Center
            )
            HomeInlinePrimaryButton(
                label = cta,
                compact = compact,
                onClick = onClick
            )
        }
    }
}

private data class HomeDailyPickItem(
    val userId: Int,
    val name: String,
    val age: Int,
    val city: String,
    val verified: Boolean,
    val imageUrl: String?,
    val actionLabel: String,
    val onAction: () -> Unit
)

private data class HomeStrengthItem(
    val label: String,
    val ready: Boolean,
    val icon: ImageVector
)

@Composable
private fun HomeDashboardCard(
    modifier: Modifier = Modifier,
    cornerRadius: Dp = 26.dp,
    contentPadding: PaddingValues = PaddingValues(16.dp),
    content: @Composable ColumnScope.() -> Unit
) {
    Card(
        modifier = modifier.fillMaxWidth(),
        colors = CardDefaults.cardColors(containerColor = Panel),
        shape = RoundedCornerShape(cornerRadius),
        border = BorderStroke(1.dp, LavenderBorder),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(contentPadding),
            verticalArrangement = Arrangement.spacedBy(12.dp),
            content = content
        )
    }
}

@Composable
private fun HomeSectionHeader(title: String, subtitle: String, modifier: Modifier = Modifier) {
    VibelySectionHeader(title = title, subtitle = subtitle, modifier = modifier)
}

@Composable
private fun HomeStatusPill(label: String, soft: Boolean) {
    Text(
        label,
        color = if (soft) Purple else Color(0xFF2C9D70),
        fontSize = 11.sp,
        fontWeight = FontWeight.ExtraBold,
        modifier = Modifier
            .clip(RoundedCornerShape(999.dp))
            .background(if (soft) PurpleSoft else Color(0xFFE7F7EF))
            .border(1.dp, if (soft) LavenderBorder else Color(0xFFC6EBD9), RoundedCornerShape(999.dp))
            .padding(horizontal = 10.dp, vertical = 6.dp)
    )
}

@Composable
private fun HomeCompletionRing(
    progress: Float,
    percent: Int,
    size: Dp = 68.dp,
    strokeWidth: Dp = 7.dp
) {
    Box(contentAlignment = Alignment.Center) {
        Canvas(modifier = Modifier.size(size)) {
            val resolvedStroke = strokeWidth.toPx()
            drawCircle(
                color = Color(0xFFE9E0F5),
                radius = this.size.minDimension / 2 - resolvedStroke / 2,
                style = Stroke(width = resolvedStroke)
            )
            drawArc(
                color = Purple,
                startAngle = -90f,
                sweepAngle = 360f * progress.coerceIn(0f, 1f),
                useCenter = false,
                style = Stroke(width = resolvedStroke, cap = StrokeCap.Round)
            )
        }
        Text(
            "$percent%",
            color = Ink,
            fontSize = if (size < 64.dp) 13.sp else 15.sp,
            fontWeight = FontWeight.ExtraBold
        )
    }
}

@Composable
private fun HomeHeaderIconButton(
    onClick: () -> Unit,
    badgeCount: Int = 0,
    content: @Composable BoxScope.() -> Unit
) {
    Box(
        modifier = Modifier
            .size(42.dp)
            .clip(CircleShape)
            .background(Color.White)
            .border(1.dp, LavenderBorder, CircleShape)
            .clickable(onClick = onClick),
        contentAlignment = Alignment.Center,
    ) {
        content()
        if (badgeCount > 0) {
            Box(
                modifier = Modifier
                    .align(Alignment.TopEnd)
                    .size(10.dp)
                    .clip(CircleShape)
                    .background(Pink)
                    .border(1.dp, Color.White, CircleShape)
            )
        }
    }
}

@Composable
private fun HomeDailyPickCard(item: HomeDailyPickItem) {
    Card(
        modifier = Modifier.width(176.dp),
        colors = CardDefaults.cardColors(containerColor = Panel),
        shape = RoundedCornerShape(24.dp),
        border = BorderStroke(1.dp, LavenderBorder),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Column(verticalArrangement = Arrangement.spacedBy(9.dp)) {
            Box {
                HomeDailyPickPhoto(item.imageUrl, item.name)
                HomeCircleIconAction(
                    modifier = Modifier
                        .align(Alignment.TopEnd)
                        .padding(10.dp),
                    icon = Icons.Rounded.FavoriteBorder,
                    contentDescription = item.actionLabel,
                    onClick = item.onAction
                )
                if (item.verified) {
                    HomeVerifiedBadge(
                        modifier = Modifier
                            .align(Alignment.BottomStart)
                            .padding(10.dp)
                    )
                }
            }
            Column(
                modifier = Modifier.padding(horizontal = 13.dp),
                verticalArrangement = Arrangement.spacedBy(5.dp)
            ) {
                Text(
                    "${item.name}${if (item.age > 0) ", ${item.age}" else ""}",
                    color = Ink,
                    fontSize = 15.sp,
                    fontWeight = FontWeight.ExtraBold,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )
                Text(
                    item.city,
                    color = Muted,
                    fontSize = 12.sp,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )
            }
            Spacer(Modifier.height(7.dp))
        }
    }
}

@Composable
private fun HomeDailyPickPhoto(imageUrl: String?, name: String) {
    var imageFailed by remember(imageUrl) { mutableStateOf(false) }
    val resolvedUrl = mediaUrl(imageUrl)
    if (!resolvedUrl.isNullOrBlank() && !imageFailed) {
        AsyncImage(
            model = resolvedUrl,
            contentDescription = "$name profile photo",
            modifier = Modifier
                .fillMaxWidth()
                .height(180.dp)
                .clip(RoundedCornerShape(topStart = 24.dp, topEnd = 24.dp)),
            contentScale = ContentScale.Crop,
            onError = { imageFailed = true }
        )
    } else {
        Box(
            modifier = Modifier
                .fillMaxWidth()
                .height(180.dp)
                .clip(RoundedCornerShape(topStart = 24.dp, topEnd = 24.dp))
                .background(Brush.verticalGradient(listOf(PurpleSoft, PinkSoft))),
            contentAlignment = Alignment.Center
        ) {
            Text(name.take(1).uppercase(), color = Purple, fontSize = 42.sp, fontWeight = FontWeight.ExtraBold)
        }
    }
}

@Composable
private fun HomeDailyPickPlaceholder() {
    Card(
        modifier = Modifier.width(176.dp),
        colors = CardDefaults.cardColors(containerColor = Panel),
        shape = RoundedCornerShape(24.dp),
        border = BorderStroke(1.dp, LavenderBorder),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(180.dp)
                    .clip(RoundedCornerShape(topStart = 24.dp, topEnd = 24.dp))
                    .background(Brush.verticalGradient(listOf(PurpleSoft.copy(alpha = 0.75f), PinkSoft)))
            )
            Box(
                modifier = Modifier
                    .padding(horizontal = 12.dp)
                    .width(84.dp)
                    .height(12.dp)
                    .clip(RoundedCornerShape(999.dp))
                    .background(PurpleSoft.copy(alpha = 0.7f))
            )
            Box(
                modifier = Modifier
                    .padding(horizontal = 12.dp)
                    .width(58.dp)
                    .height(10.dp)
                    .clip(RoundedCornerShape(999.dp))
                    .background(Color(0xFFEAE2F6))
            )
            Spacer(Modifier.height(12.dp))
        }
    }
}

@Composable
private fun HomeCircleIconAction(
    modifier: Modifier = Modifier,
    icon: ImageVector,
    contentDescription: String,
    onClick: () -> Unit
) {
    Box(
        modifier = modifier
            .size(38.dp)
            .clip(CircleShape)
            .background(Color.White.copy(alpha = 0.94f))
            .border(1.dp, Color.White.copy(alpha = 0.9f), CircleShape)
            .clickable(onClick = onClick),
        contentAlignment = Alignment.Center
    ) {
        Icon(icon, contentDescription = contentDescription, tint = Pink, modifier = Modifier.size(19.dp))
    }
}

@Composable
private fun HomeVerifiedBadge(modifier: Modifier = Modifier) {
    Row(
        modifier = modifier
            .clip(RoundedCornerShape(999.dp))
            .background(Color.White.copy(alpha = 0.94f))
            .border(1.dp, Color.White.copy(alpha = 0.9f), RoundedCornerShape(999.dp))
            .padding(horizontal = 8.dp, vertical = 5.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(4.dp)
    ) {
        Icon(Icons.Rounded.Verified, contentDescription = null, tint = Purple, modifier = Modifier.size(13.dp))
        Text("Verified", color = Purple, fontSize = 10.sp, fontWeight = FontWeight.ExtraBold)
    }
}

@Composable
private fun HomeLockedLikesPreview(
    likes: List<LikeReceivedPayload>,
    likesCount: Int,
    locked: Boolean
) {
    Box(modifier = Modifier.fillMaxWidth()) {
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
            repeat(3) { index ->
                val like = likes.getOrNull(index)
                HomeLikePreviewTile(
                    modifier = Modifier.weight(1f),
                    like = like,
                    locked = locked,
                    index = index
                )
            }
        }
        if (locked) {
            Surface(
                modifier = Modifier
                    .align(Alignment.Center)
                    .padding(horizontal = 18.dp),
                shape = RoundedCornerShape(999.dp),
                color = Color.White.copy(alpha = 0.96f),
                border = BorderStroke(1.dp, LavenderBorder),
                shadowElevation = 1.dp
            ) {
                Row(
                    modifier = Modifier
                        .padding(horizontal = 12.dp, vertical = 8.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(7.dp)
                ) {
                    Icon(Icons.Rounded.Lock, contentDescription = null, tint = Purple, modifier = Modifier.size(16.dp))
                    Text("${likesCount.coerceAtLeast(1)} likes waiting", color = Ink, fontSize = 12.sp, fontWeight = FontWeight.ExtraBold)
                }
            }
        }
    }
}

@Composable
private fun HomeLikePreviewTile(
    modifier: Modifier = Modifier,
    like: LikeReceivedPayload?,
    locked: Boolean,
    index: Int
) {
    val imageUrl = like?.image_url
    var imageFailed by remember(imageUrl) { mutableStateOf(false) }
    Box(
        modifier = modifier
            .height(112.dp)
            .clip(RoundedCornerShape(20.dp))
            .background(Brush.verticalGradient(listOf(PurpleSoft, PinkSoft)))
    ) {
        if (!imageUrl.isNullOrBlank() && !imageFailed) {
            AsyncImage(
                model = mediaUrl(imageUrl),
                contentDescription = "${like?.name ?: "Like"} profile preview",
                modifier = Modifier
                    .fillMaxSize()
                    .then(if (locked) Modifier.blur(6.dp) else Modifier)
                    .graphicsLayer(alpha = if (locked) 0.72f else 1f),
                contentScale = ContentScale.Crop,
                onError = { imageFailed = true }
            )
        } else {
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .then(if (locked) Modifier.blur(5.dp) else Modifier)
                    .graphicsLayer(alpha = if (locked) 0.78f else 1f)
                    .background(
                        Brush.verticalGradient(
                            listOf(
                                if (index % 2 == 0) PurpleSoft else PinkSoft,
                                if (index % 2 == 0) PinkSoft else PurpleSoft
                            )
                        )
                    ),
                contentAlignment = Alignment.Center
            ) {
                Text(
                    like?.name?.take(1)?.uppercase() ?: "?",
                    color = Purple,
                    fontSize = 28.sp,
                    fontWeight = FontWeight.ExtraBold
                )
            }
        }
        Box(
            modifier = Modifier
                .fillMaxSize()
                .background(
                    Brush.verticalGradient(
                        listOf(Color.Transparent, Color.Black.copy(alpha = if (locked) 0.16f else 0.26f))
                    )
                )
        )
    }
}

@Composable
private fun HomeStrengthRow(item: HomeStrengthItem) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(18.dp))
            .background(Color(0xFFFCF8FF))
            .border(1.dp, Color(0xFFF0E8FA), RoundedCornerShape(18.dp))
            .padding(horizontal = 11.dp, vertical = 10.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(10.dp)
    ) {
        Box(
            modifier = Modifier
                .size(28.dp)
                .clip(CircleShape)
                .background(if (item.ready) Color(0xFFE7F7EF) else PinkSoft),
            contentAlignment = Alignment.Center
        ) {
            Icon(
                item.icon,
                contentDescription = null,
                tint = if (item.ready) Color(0xFF2C9D70) else Pink,
                modifier = Modifier.size(15.dp)
            )
        }
        Text(item.label, color = Ink, fontSize = 13.sp, fontWeight = FontWeight.Bold, modifier = Modifier.weight(1f))
        Text(
            if (item.ready) "Done" else "Missing",
            color = if (item.ready) Color(0xFF2C9D70) else Pink,
            fontSize = 11.sp,
            fontWeight = FontWeight.ExtraBold
        )
    }
}

@Composable
private fun HomeCompactInfoCard(
    modifier: Modifier = Modifier,
    icon: ImageVector,
    title: String,
    body: String,
    action: String,
    accent: Color,
    soft: Color,
    onAction: () -> Unit
) {
    HomeDashboardCard(modifier = modifier, cornerRadius = 24.dp, contentPadding = PaddingValues(14.dp)) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .fillMaxHeight()
                .heightIn(min = 142.dp),
            verticalArrangement = Arrangement.spacedBy(9.dp)
        ) {
            Box(
                modifier = Modifier
                    .size(34.dp)
                    .clip(CircleShape)
                    .background(soft),
                contentAlignment = Alignment.Center
            ) {
                Icon(icon, contentDescription = null, tint = accent, modifier = Modifier.size(18.dp))
            }
            Text(title, color = Ink, fontSize = 14.sp, fontWeight = FontWeight.ExtraBold, lineHeight = 18.sp)
            Text(body, color = Muted, fontSize = 11.sp, lineHeight = 15.sp)
            Spacer(Modifier.weight(1f))
            HomeInlineSecondaryButton(action, onAction, modifier = Modifier.fillMaxWidth())
        }
    }
}

@Composable
private fun HomeInlinePrimaryButton(
    label: String,
    modifier: Modifier = Modifier,
    compact: Boolean = false,
    onClick: () -> Unit
) {
    VibelyPrimaryButton(
        label = label,
        modifier = modifier.fillMaxWidth(),
        compact = compact,
        onClick = onClick
    )
}

@Composable
private fun HomeInlineSecondaryButton(label: String, onClick: () -> Unit, modifier: Modifier = Modifier) {
    VibelySecondaryButton(
        label = label,
        modifier = modifier
            .fillMaxWidth()
            .height(40.dp),
        compact = true,
        onClick = onClick
    )
}

@Composable
private fun BottomTabBar(
    selectedTab: HomeTab,
    onTabSelected: (HomeTab) -> Unit
) {
    Surface(
        modifier = Modifier
            .fillMaxWidth()
            .navigationBarsPadding()
            .padding(horizontal = 16.dp, vertical = 10.dp),
        shape = RoundedCornerShape(28.dp),
        color = Color(0xFFFFFEFC),
        shadowElevation = 7.dp,
        border = BorderStroke(1.dp, Color(0xFFF2EDF8))
    ) {
        BoxWithConstraints(
            modifier = Modifier
                .fillMaxWidth()
                .height(56.dp)
                .padding(horizontal = 8.dp, vertical = 6.dp)
        ) {
            val tabCount = HomeTab.entries.size
            val slotWidth = maxWidth / tabCount
            val indicatorSize = 38.dp
            val selectedIndex = HomeTab.entries.indexOf(selectedTab).coerceAtLeast(0)
            val indicatorOffset by animateDpAsState(
                targetValue = slotWidth * selectedIndex + (slotWidth - indicatorSize) / 2,
                animationSpec = tween(durationMillis = 320, easing = FastOutSlowInEasing),
                label = "bottom_nav_indicator_offset"
            )

            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .background(
                        brush = Brush.verticalGradient(
                            colors = listOf(Color.White.copy(alpha = 0.58f), Color.Transparent)
                        ),
                        shape = RoundedCornerShape(22.dp)
                    )
            )

            Box(
                modifier = Modifier
                    .align(Alignment.CenterStart)
                    .offset(x = indicatorOffset)
                    .size(indicatorSize)
                    .clip(RoundedCornerShape(13.dp))
                    .background(Color(0xFFF0EAFF))
                    .shadow(
                        elevation = 3.dp,
                        shape = RoundedCornerShape(13.dp),
                        ambientColor = Purple.copy(alpha = 0.035f),
                        spotColor = Purple.copy(alpha = 0.035f)
                    )
                    .border(1.dp, Color(0xFFE4DBF7), RoundedCornerShape(13.dp))
            )

            Row(
                modifier = Modifier.fillMaxSize(),
                horizontalArrangement = Arrangement.SpaceEvenly,
                verticalAlignment = Alignment.CenterVertically
            ) {
                HomeTab.entries.forEach { item ->
                    val selected = selectedTab == item
                    val iconTintProgress by animateFloatAsState(
                        targetValue = if (selected) 1f else 0f,
                        animationSpec = tween(durationMillis = 300, easing = FastOutSlowInEasing),
                        label = "bottom_nav_icon_tint_progress_${item.name}"
                    )
                    val iconTint = lerp(Color(0xFF59545D).copy(alpha = 0.72f), Purple, iconTintProgress)
                    val iconScale by animateFloatAsState(
                        targetValue = if (selected) 1.07f else 1f,
                        animationSpec = tween(durationMillis = 300, easing = FastOutSlowInEasing),
                        label = "bottom_nav_icon_scale_${item.name}"
                    )
                    Box(
                        modifier = Modifier
                            .weight(1f)
                            .fillMaxHeight()
                            .clip(RoundedCornerShape(20.dp))
                            .clickable { onTabSelected(item) }
                            .semantics { contentDescription = item.label },
                        contentAlignment = Alignment.Center
                    ) {
                        BottomNavIcon(
                            item = item,
                            tint = iconTint,
                            modifier = Modifier
                                .size(21.dp)
                                .graphicsLayer {
                                    scaleX = iconScale
                                    scaleY = iconScale
                                }
                        )
                    }
                }
            }
        }
    }
}

@Composable
private fun BottomNavIcon(
    item: HomeTab,
    tint: Color,
    modifier: Modifier = Modifier
) {
    val imageVector = when (item) {
        HomeTab.Home -> Icons.Rounded.Home
        HomeTab.Discover -> Icons.Rounded.Explore
        HomeTab.Likes -> Icons.Rounded.Favorite
        HomeTab.Messages -> Icons.Rounded.ChatBubble
        HomeTab.Profile -> Icons.Rounded.Person
    }
    Icon(
        imageVector = imageVector,
        contentDescription = null,
        tint = tint,
        modifier = modifier
    )
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun DiscoverTab(
    modifier: Modifier = Modifier,
    state: DiscoverTabState,
    onRefresh: () -> Unit,
    onOpenFilters: () -> Unit,
    onClearFilters: () -> Unit,
    onOpenDetails: (DiscoverProfilePayload) -> Unit,
    onPass: () -> Unit,
    onLike: () -> Unit,
    onPremium: () -> Unit
) {
    val profile = state.profile
    val filters = state.filters
    val activeFilterLabels = remember(filters) { discoverFilterLabels(filters) }
    val likeLimit = state.likeLimit
    val likesLocked = likeLimit?.allowed == false
    val likeLimitMessage = remember(likeLimit) { discoverLikeLimitMessage(likeLimit) }
    val loading = state.loading
    val actionLoading = state.actionLoading
    val errorMessage = state.message
    var cardAnimating by remember(profile?.user_id) { mutableStateOf(false) }
    var requestedSwipe by remember(profile?.user_id) { mutableStateOf<DiscoverSwipeDirection?>(null) }
    val canPass = profile != null && !actionLoading && !loading
    val canLike = canPass && (likeLimit?.allowed != false)
    val buttonCanPass = canPass && !cardAnimating
    val buttonCanLike = canLike && !cardAnimating
    val requestSwipe: (DiscoverSwipeDirection) -> Unit = { direction ->
        if ((direction == DiscoverSwipeDirection.Pass && buttonCanPass) || (direction == DiscoverSwipeDirection.Like && buttonCanLike)) {
            requestedSwipe = direction
        }
    }

    Column(
        modifier = modifier,
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        DiscoverTopBar(onFilterClick = onOpenFilters, onBoostClick = onPremium)

        if (activeFilterLabels.isNotEmpty()) {
            FlowRow(
                horizontalArrangement = Arrangement.spacedBy(8.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                activeFilterLabels.forEach { CompactChip(it) }
            }
        }

        when {
            loading && profile == null -> DiscoverSkeletonCard()
            !errorMessage.isNullOrBlank() && profile == null -> EmptyStateCard(
                title = "Something went wrong",
                body = "We couldn't load new profiles right now. Please try again.",
                action = "Retry",
                onAction = onRefresh
            )
            profile == null -> EmptyStateCard(
                title = "No new people right now",
                body = "You've seen everyone available for now. Check back later.",
                action = "Refresh",
                onAction = onRefresh
            )
            else -> DiscoverProfileCard(
                profile = profile,
                actionEnabled = canPass,
                likeEnabled = canLike,
                likeLocked = likesLocked,
                lockedMessage = likeLimitMessage,
                requestedSwipe = requestedSwipe,
                onSwipeRequestConsumed = { requestedSwipe = null },
                onCardAnimating = { cardAnimating = it },
                onInfo = { onOpenDetails(profile) },
                onPass = onPass,
                onLike = onLike,
                onPremium = onPremium
            )
        }

        if (profile == null && filters.isNotEmpty()) {
            SecondaryButton("Clear Filters", onClearFilters)
        }

        DiscoverActions(
            enabled = buttonCanPass,
            likeEnabled = buttonCanLike,
            loading = actionLoading || cardAnimating,
            onPass = { requestSwipe(DiscoverSwipeDirection.Pass) },
            onLike = { requestSwipe(DiscoverSwipeDirection.Like) }
        )
    }
}

private enum class DiscoverSwipeDirection(val sign: Float) {
    Pass(-1f),
    Like(1f)
}

@Composable
private fun DiscoverTopBar(onFilterClick: () -> Unit, onBoostClick: () -> Unit) {
    Row(
        modifier = Modifier.fillMaxWidth(),
        verticalAlignment = Alignment.CenterVertically
    ) {
        DiscoverHeaderCircleButton(kind = DiscoverHeaderAction.Filter, contentDescription = "Filters", onClick = onFilterClick)
        Column(
            modifier = Modifier
                .weight(1f)
                .padding(horizontal = 10.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(3.dp)
        ) {
            Text(
                "Discover",
                color = Ink,
                fontSize = 27.sp,
                lineHeight = 30.sp,
                fontWeight = FontWeight.ExtraBold,
                maxLines = 1
            )
            Text(
                "Swipe right to like \u2022 left to pass",
                color = Muted,
                fontSize = 12.sp,
                lineHeight = 15.sp,
                fontWeight = FontWeight.Medium,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis
            )
        }
        DiscoverHeaderCircleButton(kind = DiscoverHeaderAction.Boost, contentDescription = "Premium Boost", accent = true, onClick = onBoostClick)
    }
}

private enum class DiscoverHeaderAction { Filter, Boost }

@Composable
private fun DiscoverHeaderCircleButton(
    kind: DiscoverHeaderAction,
    contentDescription: String,
    accent: Boolean = false,
    onClick: (() -> Unit)? = null
) {
    val iconColor = if (accent) Purple else Ink
    Box(
        modifier = Modifier
            .size(44.dp)
            .shadow(6.dp, CircleShape, clip = false)
            .clip(CircleShape)
            .background(if (accent) PurpleSoft else Panel)
            .border(1.dp, if (accent) Color(0xFFDCCEFF) else Color(0xFFE8E0D8), CircleShape)
            .clickable(enabled = onClick != null) { onClick?.invoke() },
        contentAlignment = Alignment.Center
    ) {
        Canvas(modifier = Modifier.size(21.dp)) {
            val strokeWidth = 2.dp.toPx()
            when (kind) {
                DiscoverHeaderAction.Filter -> {
                    val y1 = size.height * 0.28f
                    val y2 = size.height * 0.50f
                    val y3 = size.height * 0.72f
                    drawLine(iconColor, Offset(size.width * 0.18f, y1), Offset(size.width * 0.82f, y1), strokeWidth, cap = StrokeCap.Round)
                    drawLine(iconColor, Offset(size.width * 0.18f, y2), Offset(size.width * 0.82f, y2), strokeWidth, cap = StrokeCap.Round)
                    drawLine(iconColor, Offset(size.width * 0.18f, y3), Offset(size.width * 0.82f, y3), strokeWidth, cap = StrokeCap.Round)
                    drawCircle(iconColor, radius = 2.8.dp.toPx(), center = Offset(size.width * 0.36f, y1))
                    drawCircle(iconColor, radius = 2.8.dp.toPx(), center = Offset(size.width * 0.64f, y2))
                    drawCircle(iconColor, radius = 2.8.dp.toPx(), center = Offset(size.width * 0.46f, y3))
                }
                DiscoverHeaderAction.Boost -> {
                    val bolt = Path().apply {
                        moveTo(size.width * 0.58f, size.height * 0.08f)
                        lineTo(size.width * 0.28f, size.height * 0.52f)
                        lineTo(size.width * 0.50f, size.height * 0.52f)
                        lineTo(size.width * 0.42f, size.height * 0.92f)
                        lineTo(size.width * 0.74f, size.height * 0.42f)
                        lineTo(size.width * 0.52f, size.height * 0.42f)
                        close()
                    }
                    drawPath(bolt, iconColor)
                }
            }
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun DiscoverProfileCard(
    profile: DiscoverProfilePayload,
    actionEnabled: Boolean,
    likeEnabled: Boolean,
    likeLocked: Boolean,
    lockedMessage: String,
    requestedSwipe: DiscoverSwipeDirection?,
    onSwipeRequestConsumed: () -> Unit,
    onCardAnimating: (Boolean) -> Unit,
    onInfo: () -> Unit,
    onPass: () -> Unit,
    onLike: () -> Unit,
    onPremium: () -> Unit
) {
    val photos = profile.photos.ifEmpty { profile.photo?.let { listOf(it) } ?: emptyList() }
        .distinctBy { "${it.id}:${it.url}" }
    val initialPhotoIndex = photos.indexOfFirst { photo ->
        photo.is_primary || (!profile.primary_photo_url.isNullOrBlank() && photo.url == profile.primary_photo_url)
    }.takeIf { it >= 0 } ?: 0
    var selectedPhotoIndex by remember(profile.user_id) { mutableStateOf(initialPhotoIndex) }
    val safeSelectedPhotoIndex = selectedPhotoIndex.coerceIn(0, (photos.size - 1).coerceAtLeast(0))
    val selectedPhoto = photos.getOrNull(safeSelectedPhotoIndex)
    val prompt = profile.prompts.firstOrNull { it.answer.isNotBlank() }
    val visibleInterests = profile.interests.take(4)
    val extraInterests = (profile.interests.size - visibleInterests.size).coerceAtLeast(0)
    val imageUrl = selectedPhoto?.url ?: profile.primary_photo_url ?: profile.photo?.url
    val hasPremiumBadge = !profile.premium_badge.isNullOrBlank() && profile.premium_plan.lowercase() != "free"
    val summaryLine = when {
        !prompt?.answer.isNullOrBlank() -> prompt?.answer.orEmpty()
        !profile.bio.isNullOrBlank() -> profile.bio.orEmpty()
        else -> ""
    }.trim()
    val locationText = profile.distance_text
        ?: listOf(profile.location ?: profile.city, profile.distance_km.takeIf { it > 0 }?.let { "$it km away" })
            .filterNot { it.isNullOrBlank() }
            .joinToString(" \u2022 ")
    val density = LocalDensity.current
    val scope = rememberCoroutineScope()
    val offsetX = remember(profile.user_id) { Animatable(0f) }
    val currentActionEnabled by rememberUpdatedState(actionEnabled)
    val currentLikeEnabled by rememberUpdatedState(likeEnabled)
    var awaitingApiResult by remember(profile.user_id) { mutableStateOf(false) }
    var internalAnimating by remember(profile.user_id) { mutableStateOf(false) }

    BoxWithConstraints(modifier = Modifier.fillMaxWidth()) {
        val compactDiscoverLayout = maxWidth < 376.dp
        val photoAreaHeight = if (compactDiscoverLayout) 332.dp else 386.dp
        val maxInterestChips = if (compactDiscoverLayout) 3 else 4
        val cardVisibleInterests = profile.interests.take(maxInterestChips)
        val cardExtraInterests = (profile.interests.size - cardVisibleInterests.size).coerceAtLeast(0)
        val widthPx = with(density) { maxWidth.toPx() }
        val swipeThreshold = widthPx * 0.28f
        val exitDistance = widthPx * 1.35f
        val dragProgress = min(abs(offsetX.value) / swipeThreshold, 1f)
        val currentDirection = when {
            offsetX.value > 8f -> DiscoverSwipeDirection.Like
            offsetX.value < -8f -> DiscoverSwipeDirection.Pass
            else -> null
        }

        fun setAnimating(value: Boolean) {
            internalAnimating = value
            onCardAnimating(value)
        }

        fun completeSwipe(direction: DiscoverSwipeDirection) {
            if (awaitingApiResult) return
            if (direction == DiscoverSwipeDirection.Like && !currentLikeEnabled) return
            if (direction == DiscoverSwipeDirection.Pass && !currentActionEnabled) return

            scope.launch {
                setAnimating(true)
                awaitingApiResult = true
                if (direction == DiscoverSwipeDirection.Like) {
                    onLike()
                } else {
                    onPass()
                }
                offsetX.animateTo(
                    targetValue = direction.sign * exitDistance,
                    animationSpec = tween(durationMillis = 185)
                )
            }
        }

        fun restoreCard() {
            scope.launch {
                offsetX.animateTo(
                    targetValue = 0f,
                    animationSpec = spring(
                        dampingRatio = Spring.DampingRatioMediumBouncy,
                        stiffness = Spring.StiffnessMedium
                    )
                )
                awaitingApiResult = false
                setAnimating(false)
            }
        }

        LaunchedEffect(requestedSwipe, profile.user_id) {
            requestedSwipe?.let { direction ->
                completeSwipe(direction)
                onSwipeRequestConsumed()
            }
        }

        LaunchedEffect(actionEnabled, likeEnabled) {
            if (awaitingApiResult && !actionEnabled && !likeEnabled) {
                return@LaunchedEffect
            }
            if (awaitingApiResult && actionEnabled && offsetX.value != 0f) {
                restoreCard()
            }
        }

        Box(
            modifier = Modifier
                .fillMaxWidth()
                .pointerInput(profile.user_id) {
                    detectHorizontalDragGestures(
                        onDragStart = {
                            if (!internalAnimating && !awaitingApiResult) {
                                setAnimating(true)
                            }
                        },
                        onHorizontalDrag = { change, dragAmount ->
                            if (awaitingApiResult || (!currentActionEnabled && !currentLikeEnabled)) return@detectHorizontalDragGestures
                            if (!internalAnimating) {
                                setAnimating(true)
                            }
                            change.consume()
                            scope.launch {
                                offsetX.snapTo(offsetX.value + dragAmount)
                            }
                        },
                        onDragCancel = {
                            if (internalAnimating && !awaitingApiResult) restoreCard()
                        },
                        onDragEnd = {
                            val direction = when {
                                offsetX.value > swipeThreshold && currentLikeEnabled -> DiscoverSwipeDirection.Like
                                offsetX.value < -swipeThreshold && currentActionEnabled -> DiscoverSwipeDirection.Pass
                                else -> null
                            }
                            if (direction != null) {
                                completeSwipe(direction)
                            } else {
                                restoreCard()
                            }
                        }
                    )
                }
        ) {
            Card(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(548.dp)
                    .padding(top = 12.dp, start = 16.dp, end = 16.dp),
                colors = CardDefaults.cardColors(containerColor = Color(0xFFF4ECFD)),
                shape = RoundedCornerShape(34.dp),
                elevation = CardDefaults.cardElevation(defaultElevation = 0.dp)
            ) {}

            Card(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(570.dp)
                    .graphicsLayer {
                        translationX = offsetX.value
                        rotationZ = (offsetX.value / widthPx) * 11f
                        val lift = min(abs(offsetX.value) / widthPx, 0.04f)
                        scaleX = 1f - lift
                        scaleY = 1f - lift
                        alpha = 1f - min(abs(offsetX.value) / widthPx, 0.12f)
                    },
                colors = CardDefaults.cardColors(containerColor = Panel),
                shape = RoundedCornerShape(34.dp),
                elevation = CardDefaults.cardElevation(defaultElevation = 14.dp)
            ) {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(570.dp)
                ) {
                    Box(
                        modifier = Modifier
                            .fillMaxWidth()
                            .height(photoAreaHeight)
                    ) {
                        if (!imageUrl.isNullOrBlank()) {
                            AsyncImage(
                                model = mediaUrl(imageUrl),
                                contentDescription = "${profile.name} profile photo",
                                modifier = Modifier
                                    .fillMaxSize()
                                    .blur(if (likeLocked) 10.dp else 0.dp),
                                contentScale = ContentScale.Crop
                            )
                        } else {
                            Box(
                                modifier = Modifier
                                    .matchParentSize()
                                    .blur(if (likeLocked) 8.dp else 0.dp)
                                    .background(
                                        Brush.verticalGradient(
                                            listOf(
                                                Color(0xFFFFFCF7),
                                                Color(0xFFF6F0FF),
                                                Color(0xFFEDE3FF)
                                            )
                                        )
                                    ),
                                contentAlignment = Alignment.Center
                            ) {
                                Column(
                                    horizontalAlignment = Alignment.CenterHorizontally,
                                    verticalArrangement = Arrangement.spacedBy(14.dp)
                                ) {
                                    Box(
                                        modifier = Modifier
                                            .size(124.dp)
                                            .clip(CircleShape)
                                            .background(Color.White.copy(alpha = 0.68f))
                                            .border(1.dp, Color(0xFFDCCEFF), CircleShape),
                                        contentAlignment = Alignment.Center
                                    ) {
                                        Text(
                                            profile.name.take(1).uppercase(),
                                            color = Purple,
                                            fontSize = 54.sp,
                                            fontWeight = FontWeight.ExtraBold
                                        )
                                    }
                                    Text(
                                        "Photos coming soon",
                                        color = Ink.copy(alpha = 0.72f),
                                        fontSize = 13.sp,
                                        fontWeight = FontWeight.SemiBold
                                    )
                                }
                            }
                        }

                        Box(
                            modifier = Modifier
                                .matchParentSize()
                                .background(
                                    Brush.verticalGradient(
                                        listOf(Color.Transparent, Color.Transparent, Color(0x15000000), Color(0x68000000))
                                    )
                                )
                        )

                        if (likeLocked) {
                            Box(
                                modifier = Modifier
                                    .matchParentSize()
                                    .background(
                                        Brush.verticalGradient(
                                            listOf(
                                                Color(0x70FFFAFF),
                                                Color(0x8AF4ECFF),
                                                Color(0xA8F1E8FF)
                                            )
                                        )
                                    )
                            )
                        }

                        if (currentDirection != null && dragProgress > 0.05f) {
                            SwipeIntentLabel(
                                label = if (currentDirection == DiscoverSwipeDirection.Like) "LIKE" else "PASS",
                                direction = currentDirection,
                                progress = dragProgress,
                                modifier = Modifier
                                    .align(if (currentDirection == DiscoverSwipeDirection.Like) Alignment.TopStart else Alignment.TopEnd)
                                    .padding(top = 84.dp, start = 22.dp, end = 22.dp)
                            )
                        }

                        if (profile.is_verified) {
                            GlassBadge("Verified", modifier = Modifier.align(Alignment.TopStart).padding(18.dp))
                        }
                        if (hasPremiumBadge) {
                            GlassBadge(
                                profile.premium_badge.orEmpty(),
                                modifier = Modifier.align(Alignment.TopEnd).padding(18.dp)
                            )
                        }
                        if (photos.size > 1) {
                            Row(
                                modifier = Modifier
                                    .align(Alignment.BottomStart)
                                    .padding(start = 16.dp, end = 16.dp, bottom = 16.dp)
                                    .clip(RoundedCornerShape(18.dp))
                                    .background(Color(0x9C130E1D))
                                    .border(1.dp, Color.White.copy(alpha = 0.14f), RoundedCornerShape(18.dp))
                                    .padding(horizontal = 10.dp, vertical = 10.dp),
                                horizontalArrangement = Arrangement.spacedBy(8.dp)
                            ) {
                                photos.take(4).forEachIndexed { index, photo ->
                                    val selected = index == safeSelectedPhotoIndex
                                    Box(
                                        modifier = Modifier
                                            .size(width = 48.dp, height = 58.dp)
                                            .clip(RoundedCornerShape(14.dp))
                                            .background(Color(0xFFF6F0FF))
                                            .border(
                                                width = if (selected) 2.dp else 1.dp,
                                                color = if (selected) Purple else Color.White.copy(alpha = 0.26f),
                                                shape = RoundedCornerShape(14.dp)
                                            )
                                            .clickable { selectedPhotoIndex = index }
                                    ) {
                                        AsyncImage(
                                            model = mediaUrl(photo.thumbnail_url.ifBlank { photo.url }),
                                            contentDescription = "${profile.name} photo ${index + 1}",
                                            modifier = Modifier.fillMaxSize(),
                                            contentScale = ContentScale.Crop
                                        )
                                    }
                                }
                            }
                        }
                    }

                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .weight(1f)
                            .padding(horizontal = 12.dp, vertical = 10.dp)
                            .clip(RoundedCornerShape(28.dp))
                            .background(Color(0xF9FFFCFB))
                            .border(
                                1.dp,
                                Color(0xEAE8DEF6),
                                RoundedCornerShape(28.dp)
                            )
                            .graphicsLayer(alpha = if (likeLocked) 0.94f else 1f)
                            .padding(horizontal = 16.dp, vertical = 14.dp),
                        verticalArrangement = Arrangement.spacedBy(if (compactDiscoverLayout) 8.dp else 10.dp)
                    ) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(10.dp)
                        ) {
                            Column(
                                modifier = Modifier.weight(1f),
                                verticalArrangement = Arrangement.spacedBy(4.dp)
                            ) {
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    verticalAlignment = Alignment.CenterVertically,
                                    horizontalArrangement = Arrangement.spacedBy(6.dp)
                                ) {
                                    Text(
                                        "${profile.name.ifBlank { "Vibely member" }}, ${profile.age}",
                                        color = Ink,
                                        fontSize = 22.sp,
                                        fontWeight = FontWeight.ExtraBold,
                                        lineHeight = 25.sp,
                                        maxLines = 1,
                                        overflow = TextOverflow.Ellipsis,
                                        modifier = Modifier.weight(1f)
                                    )
                                    if (profile.is_verified) {
                                        MiniBadge("Verified")
                                    }
                                }
                                Text(
                                    locationText.ifBlank { "Nearby" },
                                    color = Muted,
                                    fontSize = 12.sp,
                                    lineHeight = 17.sp,
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis
                                )
                            }
                            CompactInfoButton(
                                onClick = onInfo,
                                modifier = Modifier.padding(top = 2.dp)
                            )
                        }

                        FlowRow(horizontalArrangement = Arrangement.spacedBy(6.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                            cardVisibleInterests.forEach { CompactChip(it) }
                            if (cardExtraInterests > 0) CompactChip("+$cardExtraInterests")
                        }

                        if (summaryLine.isNotBlank()) {
                            Column(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .heightIn(min = 68.dp)
                                    .clip(RoundedCornerShape(18.dp))
                                    .background(Color(0xFFF6F1FF))
                                    .border(1.dp, Color(0xFFE6DBF6), RoundedCornerShape(18.dp))
                                    .graphicsLayer(alpha = if (likeLocked) 0.76f else 1f)
                                    .padding(horizontal = 12.dp, vertical = 10.dp),
                                verticalArrangement = Arrangement.spacedBy(4.dp)
                            ) {
                                if (!prompt?.prompt.isNullOrBlank() && !prompt?.answer.isNullOrBlank()) {
                                    Text(
                                        prompt?.prompt.orEmpty(),
                                        color = Purple,
                                        fontSize = 10.sp,
                                        fontWeight = FontWeight.ExtraBold,
                                        maxLines = 1,
                                        overflow = TextOverflow.Ellipsis
                                    )
                                } else {
                                    Text("About", color = Purple, fontSize = 10.sp, fontWeight = FontWeight.ExtraBold, maxLines = 1)
                                }
                                Text(
                                    summaryLine,
                                    color = Ink,
                                    fontSize = 12.sp,
                                    lineHeight = 17.sp,
                                    maxLines = 2,
                                    overflow = TextOverflow.Ellipsis
                                )
                            }
                        }
                    }
                }
            }

            if (likeLocked) {
                DiscoverLikeLimitOverlay(
                    message = lockedMessage,
                    onPremium = onPremium,
                    modifier = Modifier
                        .align(Alignment.Center)
                        .padding(horizontal = 28.dp)
                )
            }
        }
    }
}

@Composable
private fun SwipeIntentLabel(
    label: String,
    direction: DiscoverSwipeDirection,
    progress: Float,
    modifier: Modifier = Modifier
) {
    val color = if (direction == DiscoverSwipeDirection.Like) Color(0xFFFF5F9F) else Color(0xFF88818F)
    Box(
        modifier = modifier
            .graphicsLayer {
                alpha = progress
                rotationZ = if (direction == DiscoverSwipeDirection.Like) -8f else 8f
            }
            .clip(RoundedCornerShape(18.dp))
            .background(if (direction == DiscoverSwipeDirection.Like) Color(0x66FFF2F8) else Color(0xCCFFFFFF))
            .border(2.dp, color, RoundedCornerShape(18.dp))
            .padding(horizontal = 18.dp, vertical = 10.dp),
        contentAlignment = Alignment.Center
    ) {
        Text(
            label,
            color = color,
            fontSize = 18.sp,
            fontWeight = FontWeight.ExtraBold
        )
    }
}

@Composable
private fun DiscoverStatusPill(likeLimit: LikeLimitPayload?) {
    val label = likeLimit?.remaining?.let { "$it likes left" }
        ?: (likeLimit?.tier ?: "free").replaceFirstChar { it.uppercase() }
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(22.dp))
            .background(Color(0xFFF5EFFD))
            .border(1.dp, Color(0xFFE4D8F7), RoundedCornerShape(22.dp))
            .padding(horizontal = 14.dp, vertical = 12.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Text("Local discovery", color = Ink, fontWeight = FontWeight.ExtraBold, modifier = Modifier.weight(1f))
        Text(label, color = Purple, fontWeight = FontWeight.ExtraBold, fontSize = 13.sp)
    }
}

@Composable
private fun SoftChip(label: String) {
    VibelyPillChip(label = label)
}

@Composable
private fun CompactChip(label: String) {
    VibelyPillChip(label = label, compact = true)
}

@Composable
private fun SoftPhotoChip(label: String) {
    Text(
        label,
        color = Color.White,
        fontSize = 12.sp,
        fontWeight = FontWeight.ExtraBold,
        modifier = Modifier
            .clip(RoundedCornerShape(999.dp))
            .background(Color(0x44332A42))
            .border(1.dp, Color(0x55FFFFFF), RoundedCornerShape(999.dp))
            .padding(horizontal = 11.dp, vertical = 7.dp)
    )
}

@Composable
private fun GlassBadge(label: String, modifier: Modifier = Modifier) {
    Text(
        label,
        color = Color.White,
        fontSize = 11.sp,
        fontWeight = FontWeight.ExtraBold,
        modifier = modifier
            .clip(RoundedCornerShape(999.dp))
            .background(Color(0x66332A42))
            .border(1.dp, Color(0x55FFFFFF), RoundedCornerShape(999.dp))
            .padding(horizontal = 11.dp, vertical = 7.dp)
    )
}

@Composable
private fun SoftInfoButton(onClick: () -> Unit, modifier: Modifier = Modifier) {
    Box(
        modifier = modifier
            .size(36.dp)
            .clip(CircleShape)
            .background(PurpleSoft)
            .border(1.dp, Color(0xFFDCCEFF), CircleShape)
            .clickable(onClick = onClick),
        contentAlignment = Alignment.Center
    ) {
        Text("i", color = Purple, fontSize = 15.sp, fontWeight = FontWeight.ExtraBold)
    }
}

@Composable
private fun CompactInfoButton(onClick: () -> Unit, modifier: Modifier = Modifier) {
    Box(
        modifier = modifier
            .size(34.dp)
            .clip(CircleShape)
            .background(Color(0xFFF2ECFF))
            .border(1.dp, Color(0xFFDCCEFF), CircleShape)
            .clickable(onClick = onClick),
        contentAlignment = Alignment.Center
    ) {
        Text("i", color = Purple, fontSize = 13.sp, fontWeight = FontWeight.ExtraBold)
    }
}

@Composable
private fun DiscoverActions(
    enabled: Boolean,
    likeEnabled: Boolean,
    loading: Boolean,
    onPass: () -> Unit,
    onLike: () -> Unit
) {
    Row(
        horizontalArrangement = Arrangement.spacedBy(20.dp, Alignment.CenterHorizontally),
        verticalAlignment = Alignment.CenterVertically,
        modifier = Modifier.fillMaxWidth(),
    ) {
        DiscoverActionButton(
            label = "\u2715",
            enabled = enabled,
            loading = false,
            style = DiscoverActionStyle.Pass,
            onClick = onPass
        )
        DiscoverCenterAction()
        DiscoverActionButton(
            label = if (likeEnabled) "\u2665" else "\uD83D\uDD12",
            enabled = likeEnabled,
            loading = loading,
            style = DiscoverActionStyle.Like,
            onClick = onLike
        )
    }
}

private enum class DiscoverActionStyle { Pass, Like }

@Composable
private fun DiscoverActionButton(
    label: String,
    enabled: Boolean,
    loading: Boolean,
    style: DiscoverActionStyle,
    modifier: Modifier = Modifier,
    onClick: () -> Unit
) {
    val shape = CircleShape
    val isLike = style == DiscoverActionStyle.Like
    Box(
        modifier = modifier
            .size(70.dp)
            .shadow(if (isLike) 18.dp else 9.dp, shape, clip = false)
            .clip(shape)
            .background(
                if (isLike) {
                    if (enabled) {
                        Brush.linearGradient(listOf(Color(0xFFFF6AA2), Purple))
                    } else {
                        Brush.linearGradient(listOf(Color(0xFFE9DFF8), Color(0xFFD8CCEC)))
                    }
                } else {
                    Brush.linearGradient(listOf(Color(0xFFFFFFFF), Color(0xFFF6F2FB)))
                }
            )
            .border(1.dp, if (isLike) Color(0x33FFFFFF) else Color(0xFFE3DBEC), shape)
            .clickable(enabled = enabled, onClick = onClick),
        contentAlignment = Alignment.Center
    ) {
        if (loading) {
            CircularProgressIndicator(modifier = Modifier.size(18.dp), color = if (isLike) Color.White else Purple, strokeWidth = 2.dp)
        } else {
            Text(
                label,
                color = if (isLike) {
                    if (enabled) Color.White else Purple.copy(alpha = 0.82f)
                } else {
                    Color(0xFF6E6677)
                },
                fontWeight = FontWeight.ExtraBold,
                fontSize = if (isLike) 24.sp else 22.sp
            )
        }
    }
}

@Composable
private fun DiscoverCenterAction() {
    Box(
        modifier = Modifier
            .size(58.dp)
            .shadow(10.dp, CircleShape, clip = false)
            .clip(CircleShape)
            .background(Panel)
            .border(1.dp, Color(0xFFE9DFFF), CircleShape),
        contentAlignment = Alignment.Center
    ) {
        Image(
            painter = painterResource(id = R.drawable.vibely_brand_logo),
            contentDescription = "Vibely boost",
            modifier = Modifier.size(30.dp),
            contentScale = ContentScale.Fit
        )
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun DiscoverProfileDetailsSheet(
    profile: DiscoverProfilePayload,
    loading: Boolean,
    onDismiss: () -> Unit,
    onReport: (String, String) -> Unit,
    onBlock: () -> Unit
) {
    var showReport by rememberSaveable(profile.user_id) { mutableStateOf(false) }
    var showBlock by rememberSaveable(profile.user_id) { mutableStateOf(false) }
    val photoUrl = profile.primary_photo_url
        ?: profile.photos.firstOrNull()?.url
        ?: profile.photo?.url
    val location = listOf(profile.location ?: profile.city, profile.distance_text)
        .filterNot { it.isNullOrBlank() }
        .joinToString(" \u2022 ")
        .ifBlank { "Nearby" }
    val prompt = profile.prompts.firstOrNull { it.answer.isNotBlank() }

    BottomSheetSurface(onDismiss) {
        Box(Modifier.fillMaxWidth().height(180.dp).clip(RoundedCornerShape(26.dp)).background(PurpleSoft)) {
            if (!photoUrl.isNullOrBlank()) {
                AsyncImage(
                    model = mediaUrl(photoUrl),
                    contentDescription = "${profile.name} profile photo",
                    modifier = Modifier.fillMaxSize(),
                    contentScale = ContentScale.Crop
                )
            } else {
                Text(
                    profile.name.take(1).uppercase(),
                    color = Purple,
                    fontSize = 52.sp,
                    fontWeight = FontWeight.ExtraBold,
                    modifier = Modifier.align(Alignment.Center)
                )
            }
        }
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            Text("${profile.name.ifBlank { "Vibely member" }}, ${profile.age}", color = Ink, fontSize = 24.sp, fontWeight = FontWeight.ExtraBold)
            if (profile.is_verified) Badge("Verified")
            if (!profile.premium_badge.isNullOrBlank()) Badge(profile.premium_badge)
        }
        Text(location, color = Muted, fontSize = 14.sp)
        if (profile.dating_intention.isNotBlank()) {
            Badge(profile.dating_intention)
        }
        if (profile.interests.isNotEmpty()) {
            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                profile.interests.take(8).forEach { SoftChip(it) }
            }
        }
        when {
            prompt != null -> PremiumPromptCard(prompt.prompt, prompt.answer)
            !profile.bio.isNullOrBlank() -> Text(profile.bio, color = Ink, fontSize = 15.sp, lineHeight = 22.sp)
        }
        Row(horizontalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.fillMaxWidth()) {
            OutlinedButton(
                modifier = Modifier.weight(1f).height(52.dp),
                onClick = { showReport = true },
                enabled = !loading,
                shape = RoundedCornerShape(18.dp),
                colors = ButtonDefaults.outlinedButtonColors(contentColor = Ink)
            ) {
                Text("Report", fontWeight = FontWeight.Bold)
            }
            Button(
                modifier = Modifier.weight(1f).height(52.dp),
                onClick = { showBlock = true },
                enabled = !loading,
                shape = RoundedCornerShape(18.dp),
                colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF2A202C), contentColor = Color.White)
            ) {
                Text("Block", fontWeight = FontWeight.Bold)
            }
        }
        SecondaryButton("Close", onDismiss)
    }

    if (showReport) {
        DiscoverReportSheet(
            profile = profile,
            loading = loading,
            onDismiss = { showReport = false },
            onSubmit = { reason, note -> onReport(reason, note) }
        )
    }
    if (showBlock) {
        DiscoverBlockSheet(
            profile = profile,
            loading = loading,
            onDismiss = { showBlock = false },
            onBlock = onBlock
        )
    }
}

@Composable
private fun DiscoverReportSheet(
    profile: DiscoverProfilePayload,
    loading: Boolean,
    onDismiss: () -> Unit,
    onSubmit: (String, String) -> Unit
) {
    val reasons = listOf("Fake profile", "Inappropriate content", "Harassment", "Spam", "Other")
    var selected by rememberSaveable(profile.user_id) { mutableStateOf("") }
    var note by rememberSaveable(profile.user_id) { mutableStateOf("") }

    BottomSheetSurface(onDismiss) {
        Eyebrow("Report")
        Text("Help keep Vibely safe.", color = Ink, fontSize = 22.sp, fontWeight = FontWeight.ExtraBold)
        Text("Choose what best describes the issue with ${profile.name.ifBlank { "this profile" }}.", color = Muted, fontSize = 14.sp)
        reasons.forEach { reason ->
            SelectableCard(reason, selected == reason, "Send this reason to moderation.") {
                selected = reason
            }
        }
        OutlinedTextField(
            modifier = Modifier.fillMaxWidth(),
            value = note,
            onValueChange = { note = it.take(1000) },
            label = { Text("Optional note") },
            minLines = 2,
            shape = RoundedCornerShape(18.dp)
        )
        PrimaryButton("Submit report", loading) {
            onSubmit(selected.ifBlank { "Other" }, note)
        }
        SecondaryButton("Cancel", onDismiss)
    }
}

@Composable
private fun DiscoverBlockSheet(
    profile: DiscoverProfilePayload,
    loading: Boolean,
    onDismiss: () -> Unit,
    onBlock: () -> Unit
) {
    BottomSheetSurface(onDismiss) {
        Eyebrow("Block")
        Text("Block ${profile.name.ifBlank { "this user" }}?", color = Ink, fontSize = 22.sp, fontWeight = FontWeight.ExtraBold)
        Text("You won't see this profile again or receive messages from this person.", color = Muted, fontSize = 15.sp, lineHeight = 21.sp)
        PrimaryButton("Block user", loading, onBlock)
        SecondaryButton("Cancel", onDismiss)
    }
}

@Composable
private fun DiscoverFilterSheet(
    filters: Map<String, String>,
    loading: Boolean,
    onDismiss: () -> Unit,
    onApply: (Map<String, String>) -> Unit,
    onClear: () -> Unit
) {
    var ageMin by rememberSaveable(filters) { mutableStateOf(filters["age_min"].orEmpty()) }
    var ageMax by rememberSaveable(filters) { mutableStateOf(filters["age_max"].orEmpty()) }
    var verifiedOnly by rememberSaveable(filters) { mutableStateOf(filters["verified_only"] == "1") }
    var interest by rememberSaveable(filters) { mutableStateOf(filters["interest"].orEmpty()) }
    val activeFilterCount = remember(ageMin, ageMax, verifiedOnly, interest) {
        listOf(
            ageMin.isNotBlank(),
            ageMax.isNotBlank(),
            verifiedOnly,
            interest.isNotBlank()
        ).count { it }
    }

    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Color(0x88000000))
            .clickable(onClick = onDismiss),
        contentAlignment = Alignment.BottomCenter
    ) {
        Card(
            modifier = Modifier
                .fillMaxWidth()
                .padding(14.dp)
                .clickable(enabled = false) {},
            colors = CardDefaults.cardColors(containerColor = Panel),
            shape = RoundedCornerShape(topStart = 34.dp, topEnd = 34.dp, bottomStart = 28.dp, bottomEnd = 28.dp),
            elevation = CardDefaults.cardElevation(defaultElevation = 10.dp)
        ) {
            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .verticalScroll(rememberScrollState())
                    .padding(horizontal = 18.dp, vertical = 20.dp),
                verticalArrangement = Arrangement.spacedBy(16.dp)
            ) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                        Text("Filters", color = Ink, fontSize = 20.sp, fontWeight = FontWeight.ExtraBold)
                        Text(
                            if (activeFilterCount > 0) "$activeFilterCount active" else "Refine who you discover",
                            color = Muted,
                            fontSize = 13.sp
                        )
                    }
                    OutlinedButton(
                        onClick = onDismiss,
                        shape = RoundedCornerShape(999.dp),
                        colors = ButtonDefaults.outlinedButtonColors(contentColor = Ink)
                    ) {
                        Text("Close", fontWeight = FontWeight.Bold, fontSize = 12.sp)
                    }
                }

                Text("Advanced filters require Vibely Premium. Distance filtering is coming soon.", color = Muted, fontSize = 12.sp, lineHeight = 18.sp)

                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    OutlinedTextField(
                        modifier = Modifier.weight(1f),
                        value = ageMin,
                        onValueChange = { ageMin = it.filter(Char::isDigit).take(2) },
                        label = { Text("Min age") },
                        singleLine = true,
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        shape = RoundedCornerShape(18.dp)
                    )
                    OutlinedTextField(
                        modifier = Modifier.weight(1f),
                        value = ageMax,
                        onValueChange = { ageMax = it.filter(Char::isDigit).take(2) },
                        label = { Text("Max age") },
                        singleLine = true,
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        shape = RoundedCornerShape(18.dp)
                    )
                }

                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clip(RoundedCornerShape(20.dp))
                        .background(Color.White.copy(alpha = .72f))
                        .border(1.dp, Color(0xFFE8DDF7), RoundedCornerShape(20.dp))
                        .clickable { verifiedOnly = !verifiedOnly }
                        .padding(horizontal = 14.dp, vertical = 12.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                        Text("Verified only", color = Ink, fontSize = 15.sp, fontWeight = FontWeight.SemiBold)
                        Text("Show profiles that completed Vibely verification.", color = Muted, fontSize = 12.sp, lineHeight = 17.sp)
                    }
                    Switch(checked = verifiedOnly, onCheckedChange = { verifiedOnly = it })
                }

                OutlinedTextField(
                    modifier = Modifier.fillMaxWidth(),
                    value = interest,
                    onValueChange = { interest = it.take(40) },
                    label = { Text("Interest") },
                    supportingText = { Text("Music and music work the same.", color = Muted) },
                    singleLine = true,
                    shape = RoundedCornerShape(18.dp)
                )

                Card(
                    colors = CardDefaults.cardColors(containerColor = Color(0xFFFAF6FF)),
                    shape = RoundedCornerShape(20.dp),
                    border = androidx.compose.foundation.BorderStroke(1.dp, Color(0xFFE8DDF7))
                ) {
                    Column(Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                        Text("Distance filter coming soon", color = Ink, fontWeight = FontWeight.ExtraBold)
                        Text("This filter is not active yet.", color = Muted, fontSize = 13.sp)
                    }
                }

                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(top = 2.dp),
                    horizontalArrangement = Arrangement.spacedBy(10.dp)
                ) {
                    Box(Modifier.weight(1f)) {
                        SecondaryButton("Reset", onClear)
                    }
                    Box(Modifier.weight(1f)) {
                        PrimaryButton("Apply Filters", loading) {
                            onApply(
                                mapOf(
                                    "age_min" to ageMin,
                                    "age_max" to ageMax,
                                    "verified_only" to if (verifiedOnly) "1" else "",
                                    "interest" to interest.trim()
                                ).filterValues { it.isNotBlank() }
                            )
                        }
                    }
                }
            }

        }
    }
}

private fun discoverFilterLabels(filters: Map<String, String>): List<String> {
    val ageMin = filters["age_min"].orEmpty()
    val ageMax = filters["age_max"].orEmpty()
    val labels = mutableListOf<String>()
    if (ageMin.isNotBlank() || ageMax.isNotBlank()) {
        labels += when {
            ageMin.isNotBlank() && ageMax.isNotBlank() -> "Age $ageMin-$ageMax"
            ageMin.isNotBlank() -> "Age ${ageMin}+"
            else -> "Up to $ageMax"
        }
    }
    if (filters["verified_only"] == "1") {
        labels += "Verified only"
    }
    val interest = filters["interest"].orEmpty().trim()
    if (interest.isNotBlank()) {
        labels += interest
    }
    return labels
}

private fun discoverLikeLimitMessage(likeLimit: LikeLimitPayload?): String {
    if (likeLimit?.allowed == false) {
        return "You're out of free likes for today. Upgrade to keep liking profiles."
    }
    return likeLimit?.message
        ?.replace("Vibely Plus", "Vibely Premium")
        ?.replace("Vibely Elite", "Vibely Premium")
        ?.replace("Plus likes", "Premium likes")
        ?: "Upgrade to Vibely Premium to keep liking profiles."
}

@Composable
private fun BottomSheetSurface(onDismiss: () -> Unit, content: @Composable ColumnScope.() -> Unit) {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Color(0x88000000))
            .clickable(onClick = onDismiss),
        contentAlignment = Alignment.BottomCenter
    ) {
        Card(
            modifier = Modifier
                .fillMaxWidth()
                .padding(14.dp)
                .clickable(enabled = false) {},
            colors = CardDefaults.cardColors(containerColor = Panel),
            shape = RoundedCornerShape(topStart = 34.dp, topEnd = 34.dp, bottomStart = 28.dp, bottomEnd = 28.dp),
            elevation = CardDefaults.cardElevation(defaultElevation = 10.dp)
        ) {
            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(18.dp)
                    .verticalScroll(rememberScrollState()),
                verticalArrangement = Arrangement.spacedBy(12.dp),
                content = content
            )
        }
    }
}

@Composable
private fun PremiumPromptCard(prompt: String, answer: String) {
    Card(
        colors = CardDefaults.cardColors(containerColor = Color(0xFFFAF6FF)),
        shape = RoundedCornerShape(24.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 0.dp)
    ) {
        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(7.dp)) {
            Text(prompt, color = Purple, fontWeight = FontWeight.ExtraBold, fontSize = 13.sp)
            Text("\"$answer\"", color = Ink, fontSize = 17.sp, lineHeight = 24.sp, fontWeight = FontWeight.SemiBold)
        }
    }
}

@Composable
private fun LikeLimitCard(message: String, onPremium: () -> Unit) {
    PremiumLockedPrompt("Unlimited Likes", message.ifBlank { "Upgrade to keep connecting without daily like limits." }, onPremium)
}

@Composable
private fun DiscoverLikeLimitOverlay(
    message: String,
    onPremium: () -> Unit,
    modifier: Modifier = Modifier
) {
    Card(
        modifier = modifier,
        colors = CardDefaults.cardColors(containerColor = Color.White.copy(alpha = 0.96f)),
        shape = RoundedCornerShape(26.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 18.dp)
    ) {
        Column(
            modifier = Modifier.padding(horizontal = 18.dp, vertical = 16.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            Box(
                modifier = Modifier
                    .size(42.dp)
                    .clip(CircleShape)
                    .background(PurpleSoft),
                contentAlignment = Alignment.Center
            ) {
                PremiumLockIcon()
            }
            Text("Unlimited Likes", color = Ink, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
            Text(
                message,
                color = Muted,
                fontSize = 13.sp,
                lineHeight = 19.sp,
                textAlign = TextAlign.Center
            )
            Button(
                onClick = onPremium,
                shape = RoundedCornerShape(999.dp),
                colors = ButtonDefaults.buttonColors(containerColor = Purple, contentColor = Color.White)
            ) {
                Text("Upgrade", fontWeight = FontWeight.Bold)
            }
        }
    }
}

@Composable
private fun DiscoverSkeletonCard() {
    Card(
        modifier = Modifier.fillMaxWidth(),
        colors = CardDefaults.cardColors(containerColor = Panel),
        shape = RoundedCornerShape(34.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Column(Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(14.dp)) {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(430.dp)
                    .clip(RoundedCornerShape(28.dp))
                    .background(Brush.verticalGradient(listOf(Color(0xFFEFE9FF), Color(0xFFFFEAF4))))
            )
            LoadingCard("Loading people nearby...")
        }
    }
}

@Composable
private fun LikesTab(
    modifier: Modifier = Modifier,
    state: LikesTabState,
    onRefresh: () -> Unit,
    onLikeBack: (Int) -> Unit,
    onDiscover: () -> Unit,
    onPremium: () -> Unit
) {
    val likes = state.likes
    val locked = state.locked
    val tier = state.tier
    val teaserCount = state.teaserCount
    val visibleCount = state.visibleCount
    val canSeeFullLikes = state.canSeeFullLikes
    val subscriptionStatus = state.subscriptionStatus
    val upgradeMessage = state.upgradeMessage
    val loading = state.loading
    val actionLoading = state.actionLoading
    val message = state.message
    val displayTier = subscriptionStatus?.display_name ?: tier.replaceFirstChar { it.uppercase() }
    var selectedLike by remember { mutableStateOf<LikeReceivedPayload?>(null) }
    var pendingLikeUserId by remember { mutableStateOf<Int?>(null) }

    LaunchedEffect(actionLoading) {
        if (!actionLoading) {
            pendingLikeUserId = null
        }
    }

    LaunchedEffect(likes, selectedLike?.user_id) {
        val selectedUserId = selectedLike?.user_id ?: return@LaunchedEffect
        if (likes.none { it.user_id == selectedUserId }) {
            selectedLike = null
        }
    }

    LazyColumn(
        modifier = modifier,
        verticalArrangement = Arrangement.spacedBy(16.dp),
        contentPadding = androidx.compose.foundation.layout.PaddingValues(bottom = 6.dp)
    ) {
        item {
            Row(
                verticalAlignment = Alignment.Top,
                modifier = Modifier.fillMaxWidth()
            ) {
                Column(Modifier.weight(1f)) {
                    Text("Likes", color = Ink, fontSize = 28.sp, fontWeight = FontWeight.ExtraBold)
                    Text("People who noticed your vibe", color = Muted, fontSize = 14.sp)
                }
                PremiumTierPill(displayTier)
            }
        }

        if (teaserCount > 0) {
            item {
                LikesSummaryCard(
                    count = teaserCount,
                    visibleCount = visibleCount,
                    locked = locked,
                    canSeeFullLikes = canSeeFullLikes,
                    onPremium = onPremium
                )
            }
        }

        when {
            loading && likes.isEmpty() -> item {
                LikesSkeletonList()
            }
            !message.isNullOrBlank() && likes.isEmpty() -> item {
                EmptyStateCard(
                    "Couldn't load likes",
                    "Check your connection and try again.",
                    "Retry",
                    onRefresh
                )
            }
            likes.isEmpty() -> item {
                EmptyStateCard(
                    "No likes yet",
                    "When someone likes your profile, they'll appear here.",
                    "Discover People",
                    onDiscover
                )
            }
            else -> items(likes, key = { it.user_id }) { like ->
                LikeRow(
                    like = like,
                    loading = pendingLikeUserId == like.user_id && actionLoading,
                    onOpen = {
                        if (like.locked) onPremium() else selectedLike = like
                    },
                    onLikeBack = {
                        pendingLikeUserId = like.user_id
                        onLikeBack(like.user_id)
                    }
                )
            }
        }

        if (locked) {
            item {
                LikesUpgradeCard(upgradeMessage ?: "Upgrade to reveal people who already noticed your vibe.", onPremium)
            }
        }
    }

    selectedLike?.let { like ->
        LikesProfileSheet(
            like = like,
            loading = pendingLikeUserId == like.user_id && actionLoading,
            onDismiss = { selectedLike = null },
            onLikeBack = {
                pendingLikeUserId = like.user_id
                onLikeBack(like.user_id)
            }
        )
    }
}

@Composable
private fun LikeRow(
    like: LikeReceivedPayload,
    loading: Boolean,
    onOpen: () -> Unit,
    onLikeBack: () -> Unit
) {
    Card(
        modifier = Modifier
            .fillMaxWidth()
            .clickable { onOpen() },
        colors = CardDefaults.cardColors(containerColor = Panel),
        shape = RoundedCornerShape(22.dp),
        border = BorderStroke(1.dp, if (like.locked) Color(0xFFE7DCF9) else Color(0xFFEDE4F7)),
        elevation = CardDefaults.cardElevation(defaultElevation = if (like.locked) 0.dp else 2.dp)
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 12.dp, vertical = 10.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Box(contentAlignment = Alignment.Center) {
                ProfileAvatar(
                    imageUrl = like.image_url,
                    name = like.name,
                    locked = like.locked,
                    sizeDp = 64
                )
                if (like.locked) {
                    Box(
                        modifier = Modifier
                            .matchParentSize()
                            .clip(CircleShape)
                            .background(Color.White.copy(alpha = 0.42f))
                    )
                }
            }
            Column(
                modifier = Modifier.weight(1f),
                verticalArrangement = Arrangement.spacedBy(4.dp)
            ) {
                if (like.locked) {
                    Text(
                        "See who liked you",
                        color = Ink,
                        fontWeight = FontWeight.ExtraBold,
                        fontSize = 16.sp,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )
                    Text("Upgrade to reveal this profile.", color = Muted, fontSize = 12.sp, maxLines = 1, overflow = TextOverflow.Ellipsis)
                } else {
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(6.dp)
                    ) {
                        Text(
                            "${like.name}${if (like.age > 0) ", ${like.age}" else ""}",
                            color = Ink,
                            fontWeight = FontWeight.ExtraBold,
                            fontSize = 16.sp,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                            modifier = Modifier.weight(1f, fill = false)
                        )
                        if (like.is_verified) {
                            MiniBadge("Verified")
                        }
                    }
                    Text(
                        like.city.ifBlank { "Nearby" },
                        color = Muted,
                        fontSize = 12.sp,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )
                    like.liked_at?.takeIf { it.isNotBlank() }?.let { likedAt ->
                        Text(
                            "Liked ${friendlyDate(likedAt)}",
                            color = Color(0xFF8D8497),
                            fontSize = 10.sp,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis
                        )
                    }
                }
            }
            if (!like.locked && like.can_like_back) {
                Box(
                    modifier = Modifier
                        .height(38.dp)
                        .widthIn(min = 92.dp)
                        .clip(RoundedCornerShape(999.dp))
                        .background(
                            if (loading) {
                                Brush.horizontalGradient(listOf(Color(0xFFD8D0E4), Color(0xFFD8D0E4)))
                            } else {
                                Brush.horizontalGradient(listOf(Purple, Color(0xFFEF4DA1)))
                            }
                        )
                        .clickable(enabled = !loading) { onLikeBack() }
                        .padding(horizontal = 14.dp),
                    contentAlignment = Alignment.Center
                ) {
                    if (loading) {
                        CircularProgressIndicator(modifier = Modifier.size(18.dp), color = Color.White, strokeWidth = 2.dp)
                    } else {
                        Text("Like back", color = Color.White, fontWeight = FontWeight.ExtraBold, fontSize = 12.sp, maxLines = 1)
                    }
                }
            }
        }
    }
}

@Composable
private fun LikesSummaryCard(
    count: Int,
    visibleCount: Int,
    locked: Boolean,
    canSeeFullLikes: Boolean,
    onPremium: () -> Unit
) {
    Card(
        colors = CardDefaults.cardColors(containerColor = Color(0xFFFAF6FF)),
        shape = RoundedCornerShape(24.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Column(Modifier.padding(18.dp), verticalArrangement = Arrangement.spacedBy(9.dp)) {
            Text(likesCountLabel(count), color = Ink, fontSize = 22.sp, fontWeight = FontWeight.ExtraBold)
            Text(
                if (canSeeFullLikes) {
                    "You can see your likes and match back when the feeling is mutual."
                } else {
                    "$visibleCount visible now. Upgrade to reveal everyone."
                },
                color = Muted,
                fontSize = 14.sp,
                lineHeight = 20.sp
            )
            if (locked) {
                PrimaryButton("Upgrade", false, onPremium)
            }
        }
    }
}

@Composable
private fun LikesUpgradeCard(message: String, onPremium: () -> Unit) {
    PremiumLockedPrompt("See who liked you", message, onPremium)
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun LikesProfileSheet(
    like: LikeReceivedPayload,
    loading: Boolean,
    onDismiss: () -> Unit,
    onLikeBack: () -> Unit
) {
    BottomSheetSurface(onDismiss) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.Center
        ) {
            ProfileAvatar(like.image_url, like.name, sizeDp = 96)
        }
        Column(
            modifier = Modifier.fillMaxWidth(),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(6.dp)
        ) {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(6.dp)
            ) {
                Text(
                    "${like.name}${if (like.age > 0) ", ${like.age}" else ""}",
                    color = Ink,
                    fontSize = 24.sp,
                    fontWeight = FontWeight.ExtraBold,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )
                if (like.is_verified) {
                    MiniBadge("Verified")
                }
            }
            Text(like.city.ifBlank { "Nearby" }, color = Muted, fontSize = 14.sp)
            like.liked_at?.takeIf { it.isNotBlank() }?.let { likedAt ->
                Text("Liked ${friendlyDate(likedAt)}", color = Color(0xFF8D8497), fontSize = 12.sp)
            }
        }
        if (!like.bio.isNullOrBlank()) {
            Card(colors = CardDefaults.cardColors(containerColor = Color(0xFFFAF6FF)), shape = RoundedCornerShape(20.dp)) {
                Text(
                    like.bio,
                    modifier = Modifier.padding(14.dp),
                    color = Ink,
                    fontSize = 14.sp,
                    lineHeight = 20.sp
                )
            }
        }
        if (like.interests.isNotEmpty()) {
            FlowRow(
                horizontalArrangement = Arrangement.spacedBy(8.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                like.interests.take(6).forEach { interest ->
                    Badge(interest)
                }
            }
        }
        PrimaryButton("Like Back", loading, onLikeBack)
        SecondaryButton("Close", onDismiss)
    }
}

@Composable
private fun LikesSkeletonList() {
    Column(verticalArrangement = Arrangement.spacedBy(12.dp)) {
        repeat(3) {
            Card(colors = CardDefaults.cardColors(containerColor = Panel), shape = RoundedCornerShape(24.dp), elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 14.dp, vertical = 12.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    Box(Modifier.size(68.dp).clip(CircleShape).background(PurpleSoft))
                    Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Box(Modifier.fillMaxWidth(.58f).height(14.dp).clip(RoundedCornerShape(999.dp)).background(Color(0xFFE9E0F6)))
                        Box(Modifier.fillMaxWidth(.28f).height(12.dp).clip(RoundedCornerShape(999.dp)).background(Color(0xFFF1EAF8)))
                        Box(Modifier.fillMaxWidth(.42f).height(10.dp).clip(RoundedCornerShape(999.dp)).background(Color(0xFFF3EEF8)))
                    }
                    Box(Modifier.width(88.dp).height(38.dp).clip(RoundedCornerShape(999.dp)).background(Color(0xFFE9E0F6)))
                }
            }
        }
    }
}

private enum class ChatListFilter { All, Matches, Unread }

@Composable
private fun MatchesTab(
    modifier: Modifier = Modifier,
    state: MatchesTabState,
    onRefresh: () -> Unit,
    onDiscover: () -> Unit,
    onOpenChat: (Int) -> Unit
) {
    val matches = state.matches
    val loading = state.loading
    var selectedFilter by rememberSaveable { mutableStateOf(ChatListFilter.All) }
    var searchOpen by rememberSaveable { mutableStateOf(false) }
    var searchText by rememberSaveable { mutableStateOf("") }
    var debouncedSearch by rememberSaveable { mutableStateOf("") }
    val focusRequester = remember { FocusRequester() }
    val keyboardController = LocalSoftwareKeyboardController.current
    val unreadCount = matches.sumOf { it.unread_count.coerceAtLeast(0) }
    LaunchedEffect(searchText) {
        delay(280)
        debouncedSearch = searchText.trim()
    }
    LaunchedEffect(searchOpen) {
        if (searchOpen) {
            delay(90)
            focusRequester.requestFocus()
            keyboardController?.show()
        }
    }
    val visibleMatches = remember(matches, selectedFilter, debouncedSearch) {
        val filtered = when (selectedFilter) {
            ChatListFilter.All,
            ChatListFilter.Matches -> matches
            ChatListFilter.Unread -> matches.filter { it.unread_count > 0 }
        }
        val query = debouncedSearch.lowercase()
        if (query.isBlank()) {
            filtered
        } else {
            filtered.filter { match ->
                chatFirstName(match.name).lowercase().contains(query) ||
                    match.name.lowercase().contains(query) ||
                    match.last_message.orEmpty().lowercase().contains(query)
            }
        }
    }
    LazyColumn(
        modifier = modifier,
        verticalArrangement = Arrangement.spacedBy(0.dp),
        contentPadding = androidx.compose.foundation.layout.PaddingValues(bottom = 26.dp)
    ) {
        item {
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(top = 4.dp, bottom = 12.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                if (searchOpen) {
                    OutlinedTextField(
                        value = searchText,
                        onValueChange = { searchText = it },
                        modifier = Modifier
                            .weight(1f)
                            .focusRequester(focusRequester),
                        singleLine = true,
                        textStyle = MaterialTheme.typography.bodyMedium.copy(
                            color = Ink,
                            fontWeight = FontWeight.SemiBold
                        ),
                        leadingIcon = { ChatSearchIcon(color = Muted) },
                        trailingIcon = {
                            Box(
                                modifier = Modifier
                                    .size(30.dp)
                                    .clip(CircleShape)
                                    .clickable {
                                        if (searchText.isNotBlank()) {
                                            searchText = ""
                                            debouncedSearch = ""
                                        } else {
                                            searchOpen = false
                                            keyboardController?.hide()
                                        }
                                    },
                                contentAlignment = Alignment.Center
                            ) {
                                Text(
                                    "\u00d7",
                                    color = Muted,
                                    fontSize = 20.sp,
                                    lineHeight = 20.sp,
                                    fontWeight = FontWeight.Bold
                                )
                            }
                        },
                        placeholder = {
                            Text("Search chats", color = Muted, fontSize = 14.sp)
                        },
                        shape = RoundedCornerShape(22.dp),
                        colors = OutlinedTextFieldDefaults.colors(
                            focusedTextColor = Ink,
                            unfocusedTextColor = Ink,
                            focusedContainerColor = Color.White,
                            unfocusedContainerColor = Color.White,
                            cursorColor = Purple,
                            focusedBorderColor = Color(0xFFE5D7F8),
                            unfocusedBorderColor = Color(0xFFE5D7F8)
                        )
                    )
                } else {
                    Text(
                        "Chat",
                        color = Ink,
                        fontSize = 26.sp,
                        lineHeight = 30.sp,
                        fontWeight = FontWeight.ExtraBold,
                        modifier = Modifier.weight(1f)
                    )
                    Box(
                        modifier = Modifier
                            .size(38.dp)
                            .clip(CircleShape)
                            .background(Color.White)
                            .clickable { searchOpen = true },
                        contentAlignment = Alignment.Center
                    ) {
                        ChatSearchIcon(color = Ink.copy(alpha = 0.72f))
                    }
                }
            }
        }

        item {
            LazyRow(
                horizontalArrangement = Arrangement.spacedBy(8.dp),
                modifier = Modifier.padding(bottom = 10.dp)
            ) {
                item {
                    ChatFilterChip(
                        label = "All",
                        selected = selectedFilter == ChatListFilter.All,
                        onClick = { selectedFilter = ChatListFilter.All }
                    )
                }
                item {
                    ChatFilterChip(
                        label = "Matches",
                        selected = selectedFilter == ChatListFilter.Matches,
                        onClick = { selectedFilter = ChatListFilter.Matches }
                    )
                }
                item {
                    ChatFilterChip(
                        label = "Unread",
                        count = unreadCount.takeIf { it > 0 },
                        selected = selectedFilter == ChatListFilter.Unread,
                        onClick = { selectedFilter = ChatListFilter.Unread }
                    )
                }
            }
        }

        when {
            loading && matches.isEmpty() -> item {
                MatchesSkeleton()
            }
            matches.isEmpty() -> item {
                EmptyStateCard(
                    "No chats yet",
                    "Start discovering people and your matches will appear here.",
                    "Discover People",
                    onDiscover
                )
            }
            visibleMatches.isEmpty() && debouncedSearch.isNotBlank() -> item {
                VibelyEmptyState(
                    title = "No chats found",
                    message = "Try searching another name or message.",
                    actionLabel = "Clear search",
                    onAction = {
                        searchText = ""
                        debouncedSearch = ""
                        searchOpen = false
                        keyboardController?.hide()
                    }
                )
            }
            visibleMatches.isEmpty() -> item {
                VibelyEmptyState(
                    title = "No unread chats",
                    message = "New messages will appear here when someone replies.",
                    actionLabel = "Show all",
                    onAction = { selectedFilter = ChatListFilter.All }
                )
            }
            else -> {
                items(visibleMatches, key = { it.id }) { match ->
                    ChatListRow(match = match, onOpenChat = onOpenChat)
                }
            }
        }
    }
}

@Composable
private fun ChatFilterChip(
    label: String,
    selected: Boolean,
    onClick: () -> Unit,
    count: Int? = null
) {
    Row(
        modifier = Modifier
            .heightIn(min = 32.dp)
            .clip(RoundedCornerShape(999.dp))
            .background(
                if (selected) Purple
                else Color(0xFFFBF7FF)
            )
            .border(1.dp, if (selected) Purple else Color(0xFFE9DFF4), RoundedCornerShape(999.dp))
            .clickable(onClick = onClick)
            .padding(horizontal = 13.dp, vertical = 6.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(6.dp)
    ) {
        Text(
            label,
            color = if (selected) Color.White else Ink,
            fontSize = 12.sp,
            lineHeight = 14.sp,
            fontWeight = FontWeight.Bold
        )
        if (count != null) {
            Box(
                modifier = Modifier
                    .size(16.dp)
                    .clip(CircleShape)
                    .background(if (selected) Color.White.copy(alpha = 0.24f) else Color(0xFFFFE5F2)),
                contentAlignment = Alignment.Center
            ) {
                Text(
                    count.coerceAtMost(99).toString(),
                    color = if (selected) Color.White else Color(0xFFE044A3),
                    fontSize = 9.sp,
                    lineHeight = 10.sp,
                    fontWeight = FontWeight.ExtraBold
                )
            }
        }
    }
}

@Composable
private fun ChatSearchIcon(color: Color = Purple) {
    Canvas(modifier = Modifier.size(20.dp)) {
        val strokeWidth = 2.dp.toPx()
        drawCircle(
            color = color,
            radius = size.width * 0.29f,
            center = Offset(size.width * 0.43f, size.height * 0.42f),
            style = Stroke(width = strokeWidth, cap = StrokeCap.Round)
        )
        drawLine(
            color = color,
            start = Offset(size.width * 0.64f, size.height * 0.64f),
            end = Offset(size.width * 0.84f, size.height * 0.84f),
            strokeWidth = strokeWidth,
            cap = StrokeCap.Round
        )
    }
}

@Composable
private fun ChatVerifiedTick() {
    Box(
        modifier = Modifier
            .size(16.dp)
            .clip(CircleShape)
            .background(Color(0xFFEDE8FF)),
        contentAlignment = Alignment.Center
    ) {
        Canvas(modifier = Modifier.size(10.dp)) {
            val strokeWidth = 1.7.dp.toPx()
            drawCircle(
                color = Purple,
                radius = size.minDimension * 0.48f,
                center = Offset(size.width / 2f, size.height / 2f),
                style = Stroke(width = strokeWidth * 0.72f)
            )
            drawLine(
                color = Purple,
                start = Offset(size.width * 0.28f, size.height * 0.53f),
                end = Offset(size.width * 0.43f, size.height * 0.68f),
                strokeWidth = strokeWidth,
                cap = StrokeCap.Round
            )
            drawLine(
                color = Purple,
                start = Offset(size.width * 0.43f, size.height * 0.68f),
                end = Offset(size.width * 0.75f, size.height * 0.34f),
                strokeWidth = strokeWidth,
                cap = StrokeCap.Round
            )
        }
    }
}

@Composable
private fun NewMatchPill(match: MatchPayload, onOpenChat: (Int) -> Unit) {
    Column(
        modifier = Modifier
            .width(76.dp)
            .clickable { onOpenChat(match.id) },
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.spacedBy(7.dp)
    ) {
        Box(contentAlignment = Alignment.TopEnd) {
            ProfileAvatar(match.image_url, match.name, sizeDp = 52)
            if (match.unread_count > 0) {
                Box(
                    modifier = Modifier
                        .size(20.dp)
                        .background(Purple, CircleShape),
                    contentAlignment = Alignment.Center
                ) {
                    Text(match.unread_count.coerceAtMost(9).toString(), color = Color.White, fontSize = 11.sp, fontWeight = FontWeight.ExtraBold)
                }
            }
        }
        Text(match.name, color = Ink, fontSize = 12.sp, fontWeight = FontWeight.Bold, textAlign = TextAlign.Center, maxLines = 1)
    }
}

@Composable
private fun ChatListRow(match: MatchPayload, onOpenChat: (Int) -> Unit) {
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(16.dp))
            .background(Color.White)
            .clickable { onOpenChat(match.id) }
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 6.dp, vertical = 12.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            ProfileAvatar(match.image_url, match.name, sizeDp = 54)
            Column(
                Modifier.weight(1f),
                verticalArrangement = Arrangement.spacedBy(4.dp)
            ) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(5.dp)
                ) {
                    Row(
                        modifier = Modifier.weight(1f),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(5.dp)
                    ) {
                        Text(
                            chatFirstName(match.name),
                            color = Ink,
                            fontWeight = FontWeight.ExtraBold,
                            fontSize = 15.sp,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                            modifier = Modifier.weight(1f, fill = false)
                        )
                        if (match.is_verified) {
                            ChatVerifiedTick()
                        }
                    }
                }
                Text(
                    chatPreview(match),
                    color = Muted,
                    fontSize = 12.sp,
                    lineHeight = 15.sp,
                    fontWeight = FontWeight.Medium,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )
            }
            Column(
                horizontalAlignment = Alignment.End,
                verticalArrangement = Arrangement.spacedBy(7.dp)
            ) {
                Text(
                    friendlyDate(match.last_message_at ?: match.created_at),
                    color = Muted,
                    fontSize = 11.sp,
                    maxLines = 1
                )
                if (match.unread_count > 0) {
                    ChatUnreadBadge(match.unread_count)
                } else {
                    Spacer(Modifier.height(20.dp))
                }
            }
        }
        Box(
            modifier = Modifier
                .padding(start = 72.dp)
                .fillMaxWidth()
                .height(1.dp)
                .background(Color(0xFFF1EAF7))
        )
    }
}

@Composable
private fun ChatUnreadBadge(count: Int) {
    Box(
        modifier = Modifier
            .size(22.dp)
            .clip(CircleShape)
            .background(Purple),
        contentAlignment = Alignment.Center
    ) {
        Text(
            count.coerceAtMost(99).toString(),
            color = Color.White,
            fontSize = 10.sp,
            fontWeight = FontWeight.ExtraBold
        )
    }
}

private fun chatFirstName(name: String): String {
    return name.trim().substringBefore(" ").ifBlank { "Vibely" }
}

private fun chatPreview(match: MatchPayload): String {
    val preview = match.last_message?.trim().orEmpty()
    if (preview.isBlank()) {
        return "Matched ${friendlyDate(match.created_at)}"
    }
    val normalized = preview.lowercase()
    return when {
        normalized == "image" || normalized == "photo" || normalized.contains("sent a photo") -> "Photo"
        normalized == "audio" || normalized == "voice" || normalized.contains("voice note") -> "Voice note"
        else -> preview
    }
}

@Composable
private fun MatchesSkeleton() {
    Column(verticalArrangement = Arrangement.spacedBy(12.dp)) {
        repeat(4) {
            Card(colors = CardDefaults.cardColors(containerColor = Panel), shape = RoundedCornerShape(26.dp), elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)) {
                Row(Modifier.fillMaxWidth().padding(15.dp), verticalAlignment = Alignment.CenterVertically) {
                    Box(Modifier.size(58.dp).clip(CircleShape).background(Color(0xFFE9E0F6)))
                    Spacer(Modifier.width(12.dp))
                    Column(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.weight(1f)) {
                        Box(Modifier.fillMaxWidth(.52f).height(14.dp).clip(RoundedCornerShape(999.dp)).background(Color(0xFFE3D9F2)))
                        Box(Modifier.fillMaxWidth(.76f).height(11.dp).clip(RoundedCornerShape(999.dp)).background(Color(0xFFF0EAF7)))
                    }
                }
            }
        }
    }
}

@Composable
private fun MatchModal(user: UserPayload?, matched: DiscoverProfilePayload, onKeepExploring: () -> Unit, onOpenMatches: () -> Unit) {
    val myPhoto = user?.profile?.photos?.firstOrNull()?.thumbnail_url ?: user?.profile?.photos?.firstOrNull()?.url
    val matchedPhoto = matched.photos.firstOrNull()?.thumbnail_url
        ?: matched.photos.firstOrNull()?.url
        ?: matched.photo?.thumbnail_url
        ?: matched.photo?.url
    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Color(0xAA09070D))
            .padding(24.dp),
        contentAlignment = Alignment.Center
    ) {
        Card(
            colors = CardDefaults.cardColors(containerColor = Panel),
            shape = RoundedCornerShape(34.dp),
            elevation = CardDefaults.cardElevation(defaultElevation = 12.dp)
        ) {
            Column(
                modifier = Modifier.padding(22.dp),
                horizontalAlignment = Alignment.CenterHorizontally,
                verticalArrangement = Arrangement.spacedBy(15.dp)
            ) {
                Box(contentAlignment = Alignment.Center) {
                    Box(
                        modifier = Modifier
                            .size(124.dp)
                            .clip(CircleShape)
                            .background(Brush.radialGradient(listOf(Color(0x668B5CF6), Color.Transparent)))
                    )
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalAlignment = Alignment.CenterVertically) {
                        ProfileAvatar(myPhoto, user?.profile?.name ?: "You")
                        ProfileAvatar(matchedPhoto, matched.name)
                    }
                }
                Eyebrow("New match")
                Text("It's a vibe \uD83D\uDC9C", color = Ink, fontSize = 28.sp, fontWeight = FontWeight.ExtraBold)
                Text(
                    "You and ${matched.name.ifBlank { "your match" }} matched.",
                    color = Muted,
                    fontSize = 15.sp,
                    textAlign = TextAlign.Center,
                    lineHeight = 22.sp
                )
                PrimaryButton("Send message", false, onOpenMatches)
                SecondaryButton("Keep exploring", onKeepExploring)
            }
        }
    }
}

@Composable
private fun PremiumTab(
    modifier: Modifier = Modifier,
    plans: List<PremiumPlanPayload>,
    status: SubscriptionStatusData?,
    superLikes: LikeLimitPayload?,
    loading: Boolean,
    paymentLoading: Boolean,
    onRefresh: () -> Unit,
    onActivateBoost: () -> Unit,
    onStartPayu: (String) -> Unit
) {
    var selectedSlug by rememberSaveable(plans.size) { mutableStateOf("") }
    val premiumPlans = remember(plans) {
        val backendPlans = plans.associateBy { it.slug }
        premiumPlanSpecs().map { spec ->
            backendPlans[spec.slug] ?: PremiumPlanPayload(
                id = 0,
                slug = spec.slug,
                name = spec.title,
                price_inr = spec.price,
                duration_days = spec.durationDays,
                features = spec.features,
                badge = spec.badge
            )
        }
    }
    LaunchedEffect(premiumPlans) {
        if (selectedSlug.isBlank() || premiumPlans.none { it.slug == selectedSlug }) {
            selectedSlug = status?.active_plan_key?.takeIf { key -> premiumPlans.any { it.slug == key } }
                ?: premiumPlans.firstOrNull { it.slug == "prime_monthly" }?.slug
                ?: premiumPlans.firstOrNull()?.slug.orEmpty()
        }
    }
    val selectedPlan = premiumPlans.firstOrNull { it.slug == selectedSlug } ?: premiumPlans.firstOrNull()
    val selectedSpec = premiumPlanSpecs().firstOrNull { it.slug == selectedPlan?.slug }
    val activePlan = status?.active_plan_key ?: status?.subscription?.plan_slug

    Column(modifier = modifier, verticalArrangement = Arrangement.spacedBy(16.dp)) {
        PremiumHeroCard(loading = loading)
        SubscriptionStatusCard(status, superLikes, onRefresh)
        Text("Choose your plan", color = Ink, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
        premiumPlans.forEach { plan ->
            val spec = premiumPlanSpecs().first { it.slug == plan.slug }
            PremiumPlanOptionCard(
                plan = plan,
                spec = spec,
                selected = selectedSlug == plan.slug,
                active = activePlan == plan.slug,
                onSelect = { selectedSlug = plan.slug }
            )
        }
        PrimaryButton(
            label = when {
                selectedPlan == null -> "Choose a plan"
                activePlan == selectedPlan.slug -> "Current plan"
                else -> "Continue with ${selectedSpec?.title ?: selectedPlan.name}"
            },
            loading = paymentLoading,
            onClick = {
                if (selectedPlan != null && activePlan != selectedPlan.slug) {
                    onStartPayu(selectedPlan.slug)
                }
            }
        )
        selectedSpec?.let { SelectedPlanSummary(it) }
        PremiumFeatureComparison(status)
        BoostControlCard(status?.boosts, enabled = hasPremiumFeature(status, "profile_boosts"), loading = loading, onActivateBoost = onActivateBoost, onPremium = null)
        PremiumLockedPromptsSection(status)
        Text("Secure checkout. Vibely activates premium only after backend verification.", color = Muted, fontSize = 13.sp, textAlign = TextAlign.Center, modifier = Modifier.fillMaxWidth())
    }
}

@Composable
private fun SubscriptionStatusCard(status: SubscriptionStatusData?, superLikes: LikeLimitPayload?, onRefresh: () -> Unit) {
    Card(colors = CardDefaults.cardColors(containerColor = Panel), shape = RoundedCornerShape(26.dp), elevation = CardDefaults.cardElevation(defaultElevation = 3.dp)) {
        Column(Modifier.padding(17.dp), verticalArrangement = Arrangement.spacedBy(9.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Column(Modifier.weight(1f)) {
                    Text("Current plan", color = Muted, fontSize = 13.sp)
                    Text(status?.display_name ?: "Free", color = Ink, fontSize = 21.sp, fontWeight = FontWeight.ExtraBold)
                }
                Badge(status?.premium_badge ?: if (status?.subscription != null) "Active" else "Free")
            }
            status?.subscription?.let {
                Text("Active until ${it.end_date}", color = Muted, fontSize = 13.sp)
                Text("Auto-renew: off for MVP", color = Muted, fontSize = 13.sp)
            }
            if (superLikes != null && hasPremiumFeature(status, "super_likes")) {
                Text("${superLikes.remaining ?: 0} Super Likes left this week", color = Purple, fontSize = 13.sp, fontWeight = FontWeight.Bold)
            }
            status?.boosts?.let { boosts ->
                if (hasPremiumFeature(status, "profile_boosts")) {
                    Text("${boosts.boosts_available} boosts available${boosts.boost_expires_at?.let { active -> " / active until $active" } ?: ""}", color = Purple, fontSize = 13.sp, fontWeight = FontWeight.Bold)
                }
            }
            status?.pending_payment?.let {
                Text("Pending payment verification: ${it.plan_name} / ${money(it.amount)}", color = Purple, fontSize = 13.sp, fontWeight = FontWeight.Bold)
            }
            SecondaryButton("Restore status", onRefresh)
        }
    }
}

@Composable
private fun PremiumHeroCard(loading: Boolean) {
    Card(
        colors = CardDefaults.cardColors(containerColor = PurpleSoft),
        shape = RoundedCornerShape(30.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 4.dp)
    ) {
        Box(
            modifier = Modifier
                .fillMaxWidth()
                .background(
                    Brush.linearGradient(
                        listOf(Color(0xFFF5EFFF), Color(0xFFFFF7FB), Color(0xFFFBF7F2))
                    )
                )
                .padding(20.dp)
        ) {
            Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Eyebrow("Premium")
                    Spacer(Modifier.weight(1f))
                    if (loading) CircularProgressIndicator(modifier = Modifier.size(18.dp), color = Purple, strokeWidth = 2.dp)
                }
                Text("Upgrade your vibe", color = Ink, fontSize = 28.sp, fontWeight = FontWeight.ExtraBold)
                Text("Unlock more connections and premium features.", color = Muted, fontSize = 15.sp, lineHeight = 22.sp)
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    Badge("Secure")
                    Badge("Spark")
                    Badge("Prime")
                    Badge("Aura")
                }
            }
        }
    }
}

@Composable
private fun PremiumPlanOptionCard(
    plan: PremiumPlanPayload,
    spec: PremiumPlanSpec,
    selected: Boolean,
    active: Boolean,
    onSelect: () -> Unit
) {
    Card(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onSelect),
        colors = CardDefaults.cardColors(containerColor = if (selected) PurpleSoft else Panel),
        shape = RoundedCornerShape(26.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = if (selected) 4.dp else 2.dp)
    ) {
        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Column(Modifier.weight(1f)) {
                    Text(spec.title, color = Ink, fontSize = 20.sp, fontWeight = FontWeight.ExtraBold)
                    Text("${money(plan.price_inr)} / ${spec.period}", color = Purple, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
                }
                when {
                    active -> Badge("Active")
                    spec.badge.isNotBlank() -> Badge(spec.badge)
                    plan.badge.isNotBlank() -> Badge(plan.badge)
                }
            }
            Text(spec.subtitle, color = Muted, fontSize = 13.sp)
            spec.features.forEach { FeatureBullet(it, active = active || selected) }
        }
    }
}

@Composable
private fun PremiumFeatureComparison(status: SubscriptionStatusData?) {
    Card(colors = CardDefaults.cardColors(containerColor = Panel), shape = RoundedCornerShape(26.dp), elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)) {
        Column(Modifier.padding(17.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            Text("What unlocks", color = Ink, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
            PremiumFeatureRow("Spark", "See Who Liked You / Unlimited Likes / Advanced Filters / Rewind", active = status?.active_plan_key == "spark_weekly")
            PremiumFeatureRow("Prime", "Everything in Spark / Unlimited Chat / Read Receipts / 5 Super Likes weekly", active = status?.active_plan_key == "prime_monthly")
            PremiumFeatureRow("Aura", "Everything in Prime / Weekly Profile Boost / Aura Badge / Highest Visibility", active = status?.active_plan_key == "aura_3months")
        }
    }
}

@Composable
private fun PremiumFeatureRow(title: String, body: String, active: Boolean) {
    Row(verticalAlignment = Alignment.Top, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
        Box(
            modifier = Modifier
                .size(20.dp)
                .clip(CircleShape)
                .background(if (active) Purple else Color(0xFFE8DFD5)),
            contentAlignment = Alignment.Center
        ) {
            Text(if (active) "âœ“" else "", color = Color.White, fontSize = 12.sp, fontWeight = FontWeight.ExtraBold)
        }
        Column(Modifier.weight(1f)) {
            Text(title, color = Ink, fontWeight = FontWeight.ExtraBold, fontSize = 14.sp)
            Text(body, color = Muted, fontSize = 13.sp, lineHeight = 19.sp)
        }
    }
}

@Composable
private fun BoostControlCard(boosts: BoostStatusData?, enabled: Boolean, loading: Boolean, onActivateBoost: () -> Unit, onPremium: (() -> Unit)?) {
    Card(colors = CardDefaults.cardColors(containerColor = if (enabled) PurpleSoft else Panel), shape = RoundedCornerShape(26.dp), elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)) {
        Column(Modifier.padding(17.dp), verticalArrangement = Arrangement.spacedBy(9.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Text("Boost your profile", color = Ink, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold, modifier = Modifier.weight(1f))
                Badge(if (enabled) "Aura" else "Locked")
            }
            Text("Get seen by more people.", color = Muted, fontSize = 14.sp)
            when {
                !enabled -> PremiumLockedPrompt("Profile Boosts", "Aura includes a weekly boost and highest visibility.", onPremium)
                boosts?.boost_active == true -> Text("Boost active until ${boosts.boost_expires_at ?: "soon"}", color = Purple, fontWeight = FontWeight.ExtraBold, fontSize = 13.sp)
                else -> {
                    Text("${boosts?.boosts_available ?: 0} boosts available", color = Muted, fontSize = 13.sp)
                    PrimaryButton("Activate boost", loading) { onActivateBoost() }
                }
            }
        }
    }
}

@Composable
private fun SelectedPlanSummary(spec: PremiumPlanSpec) {
    Card(colors = CardDefaults.cardColors(containerColor = Color(0xFFFAF6FF)), shape = RoundedCornerShape(26.dp), elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)) {
        Column(Modifier.padding(17.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            Eyebrow("Selected")
            Text(spec.title, color = Ink, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
            Text(spec.detail, color = Muted, fontSize = 13.sp, lineHeight = 19.sp)
        }
    }
}

@Composable
private fun PremiumLockedPromptsSection(status: SubscriptionStatusData?) {
    val prompts = listOf(
        Triple("See Who Liked You", "Reveal people who already noticed your vibe.", "see_who_liked_me"),
        Triple("Advanced Filters", "Tune discovery with premium filters.", "advanced_filters"),
        Triple("Rewind", "Bring back the last profile you passed.", "rewind"),
        Triple("Read Receipts", "Know when your messages were seen.", "read_receipts"),
        Triple("Super Likes", "Stand out with 5 Super Likes each week.", "super_likes"),
        Triple("Profile Boosts", "Aura boosts place you higher for 30 minutes.", "profile_boosts")
    ).filterNot { hasPremiumFeature(status, it.third) }

    if (prompts.isEmpty()) return
    Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text("Premium tools", color = Ink, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
        prompts.forEach { PremiumLockedPrompt(it.first, it.second, onPremium = null) }
    }
}

@Composable
private fun PremiumLockedPrompt(title: String, body: String, onPremium: (() -> Unit)?) {
    Card(colors = CardDefaults.cardColors(containerColor = Color(0xFFFAF2F8)), shape = RoundedCornerShape(24.dp), elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)) {
        Column(Modifier.padding(15.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Box(Modifier.size(30.dp).clip(CircleShape).background(PurpleSoft), contentAlignment = Alignment.Center) {
                    PremiumLockIcon()
                }
                Spacer(Modifier.width(10.dp))
                Text(title, color = Ink, fontSize = 16.sp, fontWeight = FontWeight.ExtraBold, modifier = Modifier.weight(1f))
                Badge("Premium")
            }
            Text(body, color = Muted, fontSize = 13.sp, lineHeight = 19.sp)
            if (onPremium != null) {
                SecondaryButton("Upgrade to Vibely Premium", onPremium)
            } else {
                Text("Upgrade to Vibely Premium", color = Purple, fontSize = 13.sp, fontWeight = FontWeight.ExtraBold)
            }
        }
    }
}

@Composable
private fun PremiumLockIcon() {
    Canvas(modifier = Modifier.size(16.dp)) {
        val strokeWidth = 1.8.dp.toPx()
        val stroke = Stroke(width = strokeWidth, cap = StrokeCap.Round)
        drawArc(
            color = Purple,
            startAngle = 205f,
            sweepAngle = 130f,
            useCenter = false,
            topLeft = Offset(size.width * 0.24f, size.height * 0.05f),
            size = Size(size.width * 0.52f, size.height * 0.58f),
            style = stroke
        )
        drawRoundRect(
            color = Purple,
            topLeft = Offset(size.width * 0.18f, size.height * 0.42f),
            size = Size(size.width * 0.64f, size.height * 0.46f),
            cornerRadius = CornerRadius(3.dp.toPx(), 3.dp.toPx()),
            style = stroke
        )
    }
}

@Composable
private fun FeatureBullet(text: String, active: Boolean = false) {
    Row(verticalAlignment = Alignment.Top, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
        Box(
            Modifier
                .padding(top = 5.dp)
                .size(8.dp)
                .clip(CircleShape)
                .background(if (active) Purple else Color(0xFFD8CDF8))
        )
        Text(text, color = Ink, fontSize = 13.sp, lineHeight = 18.sp, modifier = Modifier.weight(1f))
    }
}

private data class PremiumPlanSpec(
    val slug: String,
    val title: String,
    val price: Int,
    val period: String,
    val durationDays: Int,
    val badge: String,
    val subtitle: String,
    val detail: String,
    val features: List<String>
)

private fun premiumPlanSpecs(): List<PremiumPlanSpec> = listOf(
    PremiumPlanSpec(
        slug = "spark_weekly",
        title = "Spark",
        price = 99,
        period = "Week",
        durationDays = 7,
        badge = "",
        subtitle = "Start connecting with fewer limits.",
        detail = "Spark unlocks the core premium dating tools without changing your normal free flow.",
        features = listOf("See Who Liked You", "Unlimited Likes", "Advanced Filters", "Rewind")
    ),
    PremiumPlanSpec(
        slug = "prime_monthly",
        title = "Prime",
        price = 299,
        period = "Month",
        durationDays = 30,
        badge = "Most Popular",
        subtitle = "More signal, better conversations.",
        detail = "Prime adds ranking, unlimited chat, read receipts, and 5 Super Likes every week.",
        features = listOf("Everything in Spark", "Priority Profile Ranking", "Unlimited Chat", "Read Receipts", "5 Super Likes / Week")
    ),
    PremiumPlanSpec(
        slug = "aura_3months",
        title = "Aura",
        price = 699,
        period = "3 Months",
        durationDays = 90,
        badge = "Best Value",
        subtitle = "Highest visibility for serious dating.",
        detail = "Aura is Vibely's flagship tier with weekly boosts, Aura badge, and top discover placement.",
        features = listOf("Everything in Prime", "Weekly Profile Boost", "Priority Discover Placement", "Premium Aura Badge", "Highest Visibility", "Best Value")
    )
)

private fun hasPremiumFeature(status: SubscriptionStatusData?, key: String): Boolean {
    return status?.available_features?.contains(key) == true
}

private fun money(amount: Int): String {
    return "\u20B9$amount"
}

@Composable
private fun SupportChatScreen(
    state: SupportChatScreenState,
    onBack: () -> Unit,
    onRefresh: () -> Unit,
    onRetryLoad: () -> Unit,
    onSend: (String, () -> Unit) -> Unit
) {
    val listState = rememberLazyListState()
    var message by rememberSaveable { mutableStateOf("") }

    BackHandler(onBack = onBack)

    LaunchedEffect(state.open) {
        while (state.open) {
            delay(5000)
            onRefresh()
        }
    }

    LaunchedEffect(state.messages.size) {
        if (state.messages.isNotEmpty()) {
            listState.animateScrollToItem(state.messages.lastIndex)
        }
    }

    Scaffold(
        modifier = Modifier.fillMaxSize(),
        containerColor = Warm,
        topBar = {
            SupportChatHeader(onBack = onBack)
        },
        bottomBar = {
            SupportChatComposer(
                message = message,
                sending = state.sending,
                enabled = !state.loading,
                onMessageChange = { message = it.take(2000) },
                onSend = {
                    val draft = message.trim()
                    if (draft.isBlank()) return@SupportChatComposer
                    onSend(draft) {
                        message = ""
                    }
                }
            )
        }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .padding(horizontal = 14.dp),
            verticalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            if (!state.message.isNullOrBlank()) {
                MessageCard(state.message)
            }
            when {
                state.loading && state.messages.isEmpty() -> ChatSkeletonCard()
                state.messages.isEmpty() -> EmptyStateCard(
                    title = "Start your support chat",
                    body = "Ask Vibely Support about your account, payments, or anything app-related.",
                    action = "Retry",
                    onAction = onRetryLoad
                )
            }
            LazyColumn(
                state = listState,
                modifier = Modifier
                    .fillMaxWidth()
                    .weight(1f),
                verticalArrangement = Arrangement.spacedBy(8.dp),
                contentPadding = PaddingValues(vertical = 6.dp)
            ) {
                items(state.messages, key = { it.id }) { supportMessage ->
                    SupportMessageBubble(message = supportMessage)
                }
            }
        }
    }
}

@Composable
private fun SupportChatHeader(onBack: () -> Unit) {
    Surface(
        color = Panel,
        tonalElevation = 2.dp,
        shadowElevation = 3.dp
    ) {
        Column {
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .statusBarsPadding()
                    .padding(horizontal = 14.dp, vertical = 10.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(10.dp)
            ) {
                VibelyBackButton(
                    onClick = onBack,
                    modifier = Modifier.size(38.dp)
                )
                Box(
                    modifier = Modifier
                        .size(42.dp)
                        .clip(CircleShape)
                        .background(PurpleSoft),
                    contentAlignment = Alignment.Center
                ) {
                    LogoMark(size = 24)
                }
                Column(
                    modifier = Modifier.weight(1f),
                    verticalArrangement = Arrangement.spacedBy(2.dp)
                ) {
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(6.dp)
                    ) {
                        Text("Vibely Support", color = Ink, fontSize = 18.sp, fontWeight = FontWeight.Bold)
                        VerifiedCheckBadge()
                    }
                    Text("Usually replies soon", color = Muted, fontSize = 12.sp)
                }
            }
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(1.dp)
                    .background(Color(0xFFEDE5DD))
            )
        }
    }
}

@Composable
private fun SupportChatComposer(
    message: String,
    sending: Boolean,
    enabled: Boolean,
    onMessageChange: (String) -> Unit,
    onSend: () -> Unit
) {
    Surface(color = Panel, tonalElevation = 2.dp, shadowElevation = 3.dp) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .imePadding()
                .padding(horizontal = 12.dp, vertical = 10.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            OutlinedTextField(
                modifier = Modifier
                    .weight(1f)
                    .heightIn(min = 50.dp),
                value = message,
                onValueChange = onMessageChange,
                enabled = enabled && !sending,
                placeholder = { Text("Write to Vibely Support", color = Muted, fontSize = 14.sp) },
                minLines = 1,
                maxLines = 4,
                shape = RoundedCornerShape(999.dp),
                colors = OutlinedTextFieldDefaults.colors(
                    focusedBorderColor = Color(0xFFD6C8FF),
                    unfocusedBorderColor = Color(0xFFE6DDD3),
                    focusedContainerColor = Color.White,
                    unfocusedContainerColor = Color.White,
                    disabledContainerColor = Color(0xFFF2ECE5)
                )
            )
            Button(
                modifier = Modifier.height(50.dp),
                enabled = enabled && !sending && message.isNotBlank(),
                onClick = onSend,
                shape = RoundedCornerShape(999.dp),
                colors = ButtonDefaults.buttonColors(
                    containerColor = Purple,
                    disabledContainerColor = Color(0xFFE6DDD3)
                )
            ) {
                if (sending) {
                    CircularProgressIndicator(
                        modifier = Modifier.size(16.dp),
                        color = Color.White,
                        strokeWidth = 2.dp
                    )
                } else {
                    Text("Send", fontWeight = FontWeight.ExtraBold, fontSize = 13.sp)
                }
            }
        }
    }
}

@Composable
private fun SupportMessageBubble(message: SupportMessagePayload) {
    val mine = message.sender_type.equals("user", ignoreCase = true)
    val bubbleShape = RoundedCornerShape(
        topStart = 20.dp,
        topEnd = 20.dp,
        bottomStart = if (mine) 20.dp else 6.dp,
        bottomEnd = if (mine) 6.dp else 20.dp
    )
    val bubbleColor = if (mine) Color(0xFFF4EEFF) else Panel
    val bubbleBorderColor = if (mine) Color(0xFFD9C8FF) else Color(0xFFEDE5DA)

    Row(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = if (mine) Arrangement.End else Arrangement.Start
    ) {
        Column(
            modifier = Modifier.widthIn(max = 292.dp),
            horizontalAlignment = if (mine) Alignment.End else Alignment.Start,
            verticalArrangement = Arrangement.spacedBy(4.dp)
        ) {
            Box(
                modifier = Modifier
                    .clip(bubbleShape)
                    .background(bubbleColor)
                    .border(1.dp, bubbleBorderColor, bubbleShape)
                    .padding(horizontal = 14.dp, vertical = 10.dp)
            ) {
                Text(
                    text = message.body,
                    color = Ink,
                    fontSize = 15.sp,
                    lineHeight = 21.sp
                )
            }
            Text(
                text = formatSupportMessageTime(message.created_at),
                color = Muted,
                fontSize = 11.sp,
                modifier = Modifier.padding(horizontal = 6.dp)
            )
        }
    }
}

private fun formatSupportMessageTime(value: String?): String {
    if (value.isNullOrBlank()) return ""
    return runCatching {
        val source = if (value.contains('T')) {
            DateTimeFormatter.ISO_DATE_TIME
        } else {
            DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss")
        }
        java.time.LocalDateTime.parse(value, source)
            .format(DateTimeFormatter.ofPattern("h:mm a", java.util.Locale.ENGLISH))
    }.getOrDefault(value)
}

@Composable
private fun ChatScreen(
    state: ChatScreenState,
    onBack: () -> Unit,
    onRefresh: (Boolean, Boolean) -> Unit,
    onMarkSeen: (Int) -> Unit,
    onLoadOlder: () -> Unit,
    onSend: (String, Int?, () -> Unit) -> Unit,
    onSendPhoto: (Context, Uri, Int?, () -> Unit) -> Unit,
    onSendVoice: (File, Int, Int?, () -> Unit) -> Unit,
    onRetryMessage: (ChatMessagePayload) -> Unit,
    onReactMessage: (Int, String) -> Unit,
    onTyping: (Boolean) -> Unit,
    onReport: (Int, String, String, () -> Unit) -> Unit,
    onBlock: (Int, () -> Unit) -> Unit,
    onUnmatch: (() -> Unit) -> Unit
) {
    val chat = state.chat
    val other = chat?.other_user
    val messageLookup = remember(chat?.messages) { chat?.messages?.associateBy { it.id }.orEmpty() }
    val matchPhotoUrl = remember(state.activeChatMatchId, state.matches) {
        state.matches.firstOrNull { it.id == state.activeChatMatchId }?.image_url
    }
    val otherPhotoUrl = other?.image_url ?: matchPhotoUrl
    var message by rememberSaveable(state.activeChatMatchId) { mutableStateOf("") }
    var replyTarget by remember(state.activeChatMatchId) { mutableStateOf<ChatMessagePayload?>(null) }
    var showProfile by rememberSaveable { mutableStateOf(false) }
    var showMenu by rememberSaveable { mutableStateOf(false) }
    var showReport by rememberSaveable { mutableStateOf(false) }
    var showBlock by rememberSaveable { mutableStateOf(false) }
    var showUnmatch by rememberSaveable { mutableStateOf(false) }
    val listState = rememberLazyListState()
    val scope = rememberCoroutineScope()
    val context = LocalContext.current
    var pendingChatPhoto by rememberSaveable(state.activeChatMatchId) { mutableStateOf<String?>(null) }
    var recorder by remember { mutableStateOf<MediaRecorder?>(null) }
    var recordingPath by rememberSaveable(state.activeChatMatchId) { mutableStateOf<String?>(null) }
    var recordingStartedAt by rememberSaveable(state.activeChatMatchId) { mutableStateOf(0L) }
    var recordingElapsedMs by rememberSaveable(state.activeChatMatchId) { mutableStateOf(0L) }
    var recordedVoicePath by rememberSaveable(state.activeChatMatchId) { mutableStateOf<String?>(null) }
    var recordedVoiceDuration by rememberSaveable(state.activeChatMatchId) { mutableStateOf(0) }
    var voiceMessage by rememberSaveable(state.activeChatMatchId) { mutableStateOf<String?>(null) }
    var pendingPrependAnchor by remember(state.activeChatMatchId) { mutableStateOf<Pair<Int, Int>?>(null) }
    var lastHandledMessageId by remember(state.activeChatMatchId) { mutableStateOf<Int?>(null) }
    var nearBottom by remember(state.activeChatMatchId) { mutableStateOf(true) }
    var showNewMessageIndicator by remember(state.activeChatMatchId) { mutableStateOf(false) }
    val latestChatState by rememberUpdatedState(chat)
    val latestPagingLoading by rememberUpdatedState(state.chatPagingLoading)
    fun finishVoiceRecording(keep: Boolean) {
        val activeRecorder = recorder ?: return
        val path = recordingPath
        val elapsed = ((System.currentTimeMillis() - recordingStartedAt) / 1000L).toInt().coerceAtLeast(1)
        runCatching { activeRecorder.stop() }
        activeRecorder.release()
        recorder = null
        recordingStartedAt = 0L
        recordingElapsedMs = 0L
        recordingPath = null
        if (keep && path != null && File(path).exists() && elapsed >= 1) {
            recordedVoicePath = path
            recordedVoiceDuration = elapsed.coerceAtMost(300)
            voiceMessage = null
        } else {
            path?.let { runCatching { File(it).delete() } }
            voiceMessage = if (keep) "Record for at least one second." else null
        }
    }
    fun sendVoiceRecordingOnRelease() {
        val activeRecorder = recorder ?: return
        val path = recordingPath
        val elapsed = ((System.currentTimeMillis() - recordingStartedAt) / 1000L).toInt().coerceAtLeast(1)
        runCatching { activeRecorder.stop() }
        activeRecorder.release()
        recorder = null
        recordingStartedAt = 0L
        recordingElapsedMs = 0L
        recordingPath = null
        if (path != null && File(path).exists() && elapsed >= 1) {
            val replyId = replyTarget?.id
            val file = File(path)
            onSendVoice(file, elapsed.coerceAtMost(300), replyId) {
                replyTarget = null
            }
            voiceMessage = null
        } else {
            path?.let { runCatching { File(it).delete() } }
            voiceMessage = "Hold a little longer to send a voice note."
        }
    }
    fun startVoiceRecording() {
        if (recorder != null || state.sendingMessage) return
        val file = createVoiceNoteFile(context)
        val nextRecorder = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) MediaRecorder(context) else MediaRecorder()
        runCatching {
            nextRecorder.setAudioSource(MediaRecorder.AudioSource.MIC)
            nextRecorder.setOutputFormat(MediaRecorder.OutputFormat.MPEG_4)
            nextRecorder.setAudioEncoder(MediaRecorder.AudioEncoder.AAC)
            nextRecorder.setAudioChannels(1)
            nextRecorder.setAudioEncodingBitRate(48_000)
            nextRecorder.setAudioSamplingRate(16_000)
            nextRecorder.setOutputFile(file.absolutePath)
            nextRecorder.prepare()
            nextRecorder.start()
            recorder = nextRecorder
            recordingPath = file.absolutePath
            recordingStartedAt = System.currentTimeMillis()
            recordedVoicePath = null
            recordedVoiceDuration = 0
            voiceMessage = null
        }.onFailure {
            nextRecorder.release()
            file.delete()
            voiceMessage = "Could not start voice recording."
        }
    }
    val audioPermissionLauncher = rememberLauncherForActivityResult(ActivityResultContracts.RequestPermission()) { granted ->
        if (granted) {
            voiceMessage = "Hold mic to record."
        } else {
            voiceMessage = "Microphone permission is needed for voice notes."
        }
    }
    fun beginVoiceHold() {
        if (recorder != null || state.sendingMessage) return
        val granted = ContextCompat.checkSelfPermission(context, Manifest.permission.RECORD_AUDIO) == PackageManager.PERMISSION_GRANTED
        if (granted) {
            startVoiceRecording()
        } else {
            audioPermissionLauncher.launch(Manifest.permission.RECORD_AUDIO)
        }
    }
    val photoPicker = rememberLauncherForActivityResult(ActivityResultContracts.PickVisualMedia()) { uri ->
        if (uri != null) {
            val replyId = replyTarget?.id
            onSendPhoto(context, uri, replyId) { replyTarget = null }
        }
    }
    val camera = rememberLauncherForActivityResult(ActivityResultContracts.TakePicture()) { captured ->
        val uri = pendingChatPhoto?.let(Uri::parse)
        if (captured && uri != null) {
            val replyId = replyTarget?.id
            onSendPhoto(context, uri, replyId) {
                replyTarget = null
                pendingChatPhoto = null
            }
        } else {
            pendingChatPhoto = null
        }
    }
    val launchChatCamera = {
        runCatching {
            createChatCaptureUri(context).also { uri ->
                pendingChatPhoto = uri.toString()
                camera.launch(uri)
            }
        }.onFailure {
            photoPicker.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly))
        }
        Unit
    }

    LaunchedEffect(recorder, recordingStartedAt) {
        while (recorder != null && recordingStartedAt > 0L) {
            recordingElapsedMs = System.currentTimeMillis() - recordingStartedAt
            delay(250)
        }
    }

    DisposableEffect(state.activeChatMatchId) {
        onDispose {
            runCatching { recorder?.stop() }
            recorder?.release()
            recorder = null
        }
    }

    BackHandler(onBack = onBack)

    LaunchedEffect(state.activeChatMatchId, chat?.can_message) {
        while (state.activeChatMatchId != null && chat?.can_message == true) {
            delay(1400)
            onRefresh(false, false)
        }
    }

    LaunchedEffect(state.activeChatMatchId) {
        val activeMatchId = state.activeChatMatchId ?: return@LaunchedEffect
        ChatRefreshEvents.messageMatchIds.collect { matchId ->
            if (matchId == activeMatchId) {
                onRefresh(true, false)
            }
        }
    }

    LaunchedEffect(state.activeChatMatchId) {
        snapshotFlow {
            val layout = listState.layoutInfo
            val totalItems = layout.totalItemsCount
            if (totalItems <= 0) {
                true
            } else {
                val lastVisibleIndex = layout.visibleItemsInfo.lastOrNull()?.index ?: 0
                lastVisibleIndex >= totalItems - 2
            }
        }
            .distinctUntilChanged()
            .collect { isNearBottom ->
                nearBottom = isNearBottom
                if (isNearBottom) {
                    showNewMessageIndicator = false
                }
            }
    }

    LaunchedEffect(state.activeChatMatchId) {
        snapshotFlow { listState.firstVisibleItemIndex == 0 && listState.firstVisibleItemScrollOffset == 0 }
            .distinctUntilChanged()
            .collect { atTop ->
                val currentChat = latestChatState
                if (atTop && currentChat != null && currentChat.has_more && !latestPagingLoading) {
                    val anchorItem = listState.layoutInfo.visibleItemsInfo.firstOrNull { info -> info.key is Int }
                    pendingPrependAnchor = if (anchorItem != null) {
                        (anchorItem.key as Int) to anchorItem.offset.coerceAtLeast(0)
                    } else {
                        null
                    }
                    onLoadOlder()
                }
            }
    }

    LaunchedEffect(state.activeChatMatchId, chat?.messages) {
        snapshotFlow {
            listState.layoutInfo.visibleItemsInfo
                .mapNotNull { info -> (info.key as? Int)?.let(messageLookup::get) }
                .filter { !it.mine }
                .maxOfOrNull { it.id }
        }
            .distinctUntilChanged()
            .collect { visibleIncomingMessageId ->
                if (visibleIncomingMessageId != null) {
                    onMarkSeen(visibleIncomingMessageId)
                }
            }
    }

    LaunchedEffect(chat?.messages?.firstOrNull()?.id, state.chatPagingLoading) {
        val anchor = pendingPrependAnchor ?: return@LaunchedEffect
        val currentChat = chat ?: return@LaunchedEffect
        if (state.chatPagingLoading) return@LaunchedEffect

        val anchorMessageIndex = currentChat.messages.indexOfFirst { it.id == anchor.first }
        if (anchorMessageIndex >= 0) {
            listState.scrollToItem(anchorMessageIndex + chatLeadingItemCount(currentChat), anchor.second)
        }
        pendingPrependAnchor = null
    }

    LaunchedEffect(chat?.messages?.lastOrNull()?.id) {
        val currentChat = chat ?: return@LaunchedEffect
        val lastMessageId = currentChat.messages.lastOrNull()?.id ?: return@LaunchedEffect
        if (lastHandledMessageId == lastMessageId) return@LaunchedEffect

        val shouldAutoScroll = lastHandledMessageId == null || nearBottom
        lastHandledMessageId = lastMessageId
        if (shouldAutoScroll) {
            listState.animateScrollToItem(currentChat.messages.lastIndex)
            showNewMessageIndicator = false
        } else {
            showNewMessageIndicator = true
        }
    }

    LaunchedEffect(chat?.typing?.is_typing, chat?.messages?.size, nearBottom) {
        val currentChat = chat ?: return@LaunchedEffect
        if (nearBottom && chat.typing?.is_typing == true) {
            listState.animateScrollToItem(currentChat.messages.size)
        }
    }

    Box(
        Modifier
            .fillMaxSize()
            .background(Brush.verticalGradient(listOf(Color(0xFFFFFCF7), Warm)))
    ) {
        Scaffold(
            modifier = Modifier.fillMaxSize(),
            containerColor = Color.Transparent,
            topBar = {
                ChatHeader(
                    other = other,
                    imageUrl = otherPhotoUrl,
                    isTyping = chat?.typing?.is_typing == true,
                    onBack = onBack,
                    onProfile = { showProfile = true },
                    onMenu = { showMenu = true }
                )
            },
            bottomBar = {
                ChatInputBar(
                    enabled = chat?.can_message == true,
                    blocked = chat?.can_message == false,
                    sending = state.sendingMessage,
                    message = message,
                    replyTarget = replyTarget,
                    onCancelReply = { replyTarget = null },
                    onPickPhoto = { photoPicker.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)) },
                    onTakePhoto = launchChatCamera,
                    recording = recorder != null,
                    recordingSeconds = (recordingElapsedMs / 1000L).toInt(),
                    voiceMessage = voiceMessage,
                    onVoicePress = { beginVoiceHold() },
                    onVoiceRelease = { sendVoiceRecordingOnRelease() },
                    onCancelVoice = {
                        if (recorder != null) {
                            finishVoiceRecording(keep = false)
                        } else {
                            recordedVoicePath?.let { runCatching { File(it).delete() } }
                            recordedVoicePath = null
                            recordedVoiceDuration = 0
                            voiceMessage = null
                        }
                    },
                    onMessageChange = {
                        val next = it.take(1000)
                        message = next
                        onTyping(next.isNotBlank())
                    },
                    onSend = {
                        val pending = message
                        val replyId = replyTarget?.id
                        onSend(pending, replyId) {
                            message = ""
                            replyTarget = null
                        }
                    }
                )
            }
        ) { padding ->
                Column(
                    modifier = Modifier
                        .fillMaxSize()
                        .padding(padding)
                        .padding(horizontal = 12.dp)
                        .padding(top = 8.dp),
                    verticalArrangement = Arrangement.spacedBy(4.dp)
                ) {
                    if (!state.message.isNullOrBlank()) {
                        MessageCard(state.message)
                    }
                    when {
                        state.chatLoading && chat == null -> ChatSkeletonCard()
                        chat == null -> EmptyStateCard("Chat not available.", "Retry if this match should still be available.", "Retry") {
                            onRefresh(true, true)
                        }
                        chat.can_message == false -> DisabledChatCard()
                        chat.messages.isEmpty() -> EmptyChatCard(other) {
                            message = "Hey, your vibe seems interesting."
                        }
                    }
                    if (chat != null && (chat.messages.isNotEmpty() || chat.typing?.is_typing == true)) {
                        LazyColumn(
                            state = listState,
                            modifier = Modifier
                                .fillMaxWidth()
                                .weight(1f)
                        ) {
                            if (state.chatPagingLoading) {
                                item(key = "older-loading") {
                                    Box(
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .padding(top = 4.dp, bottom = 2.dp),
                                        contentAlignment = Alignment.Center
                                    ) {
                                        CircularProgressIndicator(
                                            modifier = Modifier.size(20.dp),
                                            color = Purple,
                                            strokeWidth = 2.dp
                                        )
                                    }
                                }
                            } else if (!chat.has_more && chat.messages.isNotEmpty()) {
                                item(key = "older-finished") {
                                    Text(
                                        "No older messages",
                                        color = Muted,
                                        fontSize = 11.sp,
                                        textAlign = TextAlign.Center,
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .padding(top = 2.dp, bottom = 4.dp)
                                    )
                                }
                            }
                            val latestOwnMessageId = chat.messages.lastOrNull { it.mine }?.id
                            itemsIndexed(chat.messages, key = { _, item -> item.id }) { index, item ->
                                val previousMessage = chat.messages.getOrNull(index - 1)
                                val nextMessage = chat.messages.getOrNull(index + 1)
                                ChatBubble(
                                    message = item,
                                    previousFromSameSender = previousMessage?.mine == item.mine,
                                    nextFromSameSender = nextMessage?.mine == item.mine,
                                    showStatusTicks = item.mine && item.id == latestOwnMessageId,
                                    onRetry = { onRetryMessage(item) },
                                    onReply = { replyTarget = it },
                                    onReact = { reaction -> onReactMessage(item.id, reaction) }
                                )
                            }
                            if (chat.typing?.is_typing == true) {
                                item(key = "typing-${chat.typing.user_id ?: 0}") {
                                    TypingIndicator(modifier = Modifier.padding(bottom = 6.dp))
                                }
                            }
                        }
                    } else {
                        Spacer(Modifier.weight(1f))
                    }
                }
            }

        if (showNewMessageIndicator && chat != null && chat.messages.isNotEmpty()) {
            Button(
                onClick = {
                    showNewMessageIndicator = false
                    val targetIndex = if (chat.typing?.is_typing == true) chat.messages.size else chat.messages.lastIndex
                    if (targetIndex >= 0) {
                        scope.launch {
                            listState.animateScrollToItem(targetIndex)
                        }
                    }
                },
                modifier = Modifier
                    .align(Alignment.BottomCenter)
                    .imePadding()
                    .padding(bottom = 84.dp),
                shape = RoundedCornerShape(999.dp),
                colors = ButtonDefaults.buttonColors(
                    containerColor = Purple,
                    contentColor = Color.White
                ),
                elevation = ButtonDefaults.buttonElevation(defaultElevation = 3.dp)
            ) {
                Text("New message", fontSize = 12.sp, fontWeight = FontWeight.ExtraBold)
            }
        }

        if (showMenu && other != null) {
            SafetyMenuModal(
                other = other,
                onDismiss = { showMenu = false },
                onViewProfile = {
                    showMenu = false
                    showProfile = true
                },
                onReport = {
                    showMenu = false
                    showReport = true
                },
                onBlock = {
                    showMenu = false
                    showBlock = true
                },
                onUnmatch = {
                    showMenu = false
                    showUnmatch = true
                }
            )
        }
        if (showProfile && other != null) {
            ChatProfileModal(
                other = other,
                imageUrl = otherPhotoUrl,
                onDismiss = { showProfile = false }
            )
        }
        if (showReport && other != null) {
            ReportUserModal(
                other = other,
                loading = state.safetyLoading,
                onDismiss = { showReport = false },
                onSubmit = { reason, note ->
                    onReport(other.user_id, reason, note) { showReport = false }
                }
            )
        }
        if (showBlock && other != null) {
            BlockUserModal(
                other = other,
                loading = state.safetyLoading,
                onDismiss = { showBlock = false },
                onBlock = {
                    onBlock(other.user_id) { showBlock = false }
                }
            )
        }
        if (showUnmatch && other != null) {
            UnmatchUserModal(
                other = other,
                loading = state.safetyLoading,
                onDismiss = { showUnmatch = false },
                onUnmatch = {
                    onUnmatch { showUnmatch = false }
                }
            )
        }
    }
}

private fun chatLeadingItemCount(chat: ChatData): Int {
    return if (!chat.has_more && chat.messages.isNotEmpty()) 1 else 0
}

@Composable
private fun ChatHeader(
    other: ChatUserPayload?,
    imageUrl: String?,
    isTyping: Boolean,
    onBack: () -> Unit,
    onProfile: () -> Unit,
    onMenu: () -> Unit
) {
    val displayName = other?.name?.trim()?.takeIf { it.isNotBlank() } ?: "Match"
    val location = other?.city?.trim()?.takeIf { it.isNotBlank() }
    val subtitle = when {
        isTyping -> "Typing..."
        location != null -> location
        else -> "Matched on Vibely"
    }
    val subtitleColor = if (isTyping) Purple else Muted
    val headerDivider = Color(0xFFE9DFF7)

    Surface(color = Color(0xFFFFFEFC), tonalElevation = 0.dp, shadowElevation = 4.dp) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .statusBarsPadding()
        ) {
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(68.dp)
                    .padding(horizontal = 12.dp, vertical = 7.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(10.dp)
            ) {
                VibelyBackButton(
                    onClick = onBack,
                    modifier = Modifier.size(38.dp)
                )
                Row(
                    modifier = Modifier
                        .weight(1f)
                        .clip(RoundedCornerShape(18.dp))
                        .background(Color(0xFFFFFBFF))
                        .border(1.dp, Color(0xFFF0E8FA), RoundedCornerShape(18.dp))
                        .clickable(onClick = onProfile)
                        .padding(horizontal = 6.dp, vertical = 5.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(10.dp)
                ) {
                    ChatHeaderAvatar(imageUrl = imageUrl, name = displayName)
                    Column(
                        modifier = Modifier.weight(1f),
                        verticalArrangement = Arrangement.spacedBy(2.dp)
                    ) {
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(5.dp)
                        ) {
                            Text(
                                displayName,
                                color = Ink,
                                fontSize = 16.sp,
                                lineHeight = 19.sp,
                                fontWeight = FontWeight.ExtraBold,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis,
                                modifier = Modifier.weight(1f, fill = false)
                            )
                            if (other?.is_verified == true) {
                                ChatHeaderVerifiedBadge()
                            }
                        }
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            if (isTyping) {
                                Box(
                                    modifier = Modifier
                                        .size(6.dp)
                                        .clip(CircleShape)
                                        .background(Purple)
                                )
                                Spacer(Modifier.width(5.dp))
                            }
                            Text(
                                subtitle,
                                color = subtitleColor,
                                fontSize = 12.sp,
                                lineHeight = 14.sp,
                                fontWeight = FontWeight.Medium,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis
                            )
                        }
                    }
                }
                ChatHeaderMoreButton(onClick = onMenu)
            }
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(1.dp)
                    .background(headerDivider)
            )
        }
    }
}

@Composable
private fun ChatHeaderAvatar(imageUrl: String?, name: String) {
    Box(
        modifier = Modifier
            .size(48.dp)
            .shadow(
                elevation = 4.dp,
                shape = CircleShape,
                ambientColor = Purple.copy(alpha = 0.08f),
                spotColor = Purple.copy(alpha = 0.12f)
            )
            .clip(CircleShape)
            .background(Color.White)
            .border(1.dp, Color(0xFFE5D9F8), CircleShape)
            .padding(2.dp),
        contentAlignment = Alignment.Center
    ) {
        ProfileAvatar(
            imageUrl = imageUrl,
            name = name,
            sizeDp = 44
        )
    }
}

@Composable
private fun ChatHeaderVerifiedBadge() {
    Box(
        modifier = Modifier
            .size(18.dp)
            .clip(CircleShape)
            .background(Purple)
            .border(1.5.dp, Color.White, CircleShape),
        contentAlignment = Alignment.Center
    ) {
        Canvas(modifier = Modifier.size(9.dp)) {
            val checkColor = Color.White
            val stroke = 2.0f
            drawLine(
                color = checkColor,
                start = Offset(size.width * 0.12f, size.height * 0.52f),
                end = Offset(size.width * 0.38f, size.height * 0.78f),
                strokeWidth = stroke,
                cap = StrokeCap.Round
            )
            drawLine(
                color = checkColor,
                start = Offset(size.width * 0.38f, size.height * 0.78f),
                end = Offset(size.width * 0.88f, size.height * 0.20f),
                strokeWidth = stroke,
                cap = StrokeCap.Round
            )
        }
    }
}

@Composable
private fun ChatHeaderMoreButton(onClick: () -> Unit) {
    Box(
        modifier = Modifier
            .size(38.dp)
            .shadow(
                elevation = 3.dp,
                shape = CircleShape,
                ambientColor = Purple.copy(alpha = 0.05f),
                spotColor = Purple.copy(alpha = 0.10f)
            )
            .clip(CircleShape)
            .background(Color(0xFFF9F4FF))
            .border(1.dp, Color(0xFFE6DCF7), CircleShape)
            .clickable(onClick = onClick),
        contentAlignment = Alignment.Center
    ) {
        Canvas(modifier = Modifier.size(17.dp)) {
            val dotColor = Purple.copy(alpha = 0.92f)
            val radius = size.minDimension * 0.10f
            drawCircle(dotColor, radius = radius, center = Offset(size.width * 0.24f, size.height * 0.50f))
            drawCircle(dotColor, radius = radius, center = Offset(size.width * 0.50f, size.height * 0.50f))
            drawCircle(dotColor, radius = radius, center = Offset(size.width * 0.76f, size.height * 0.50f))
        }
    }
}

@Composable
private fun ChatProfileModal(
    other: ChatUserPayload,
    imageUrl: String?,
    onDismiss: () -> Unit
) {
    val displayName = other.name.trim().takeIf { it.isNotBlank() } ?: "Match"
    val metaText = listOfNotNull(
        other.age.takeIf { it > 0 }?.toString(),
        other.city.trim().takeIf { it.isNotBlank() }
    ).joinToString(" / ").ifBlank { "Vibely match" }
    val isPremium = other.premium_plan.isNotBlank() && !other.premium_plan.equals("free", ignoreCase = true)

    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Color(0x33000000))
            .clickable(onClick = onDismiss),
        contentAlignment = Alignment.BottomCenter
    ) {
        AnimatedVisibility(
            visible = true,
            enter = fadeIn(animationSpec = tween(durationMillis = 190, easing = FastOutSlowInEasing)) +
                slideInVertically(
                    initialOffsetY = { it / 3 },
                    animationSpec = tween(durationMillis = 230, easing = FastOutSlowInEasing)
                )
        ) {
            Card(
                modifier = Modifier
                    .fillMaxWidth()
                    .navigationBarsPadding()
                    .padding(horizontal = 8.dp, vertical = 8.dp)
                    .clickable(onClick = {}),
                colors = CardDefaults.cardColors(containerColor = Color(0xFFFFFEFC)),
                shape = RoundedCornerShape(topStart = 28.dp, topEnd = 28.dp, bottomStart = 22.dp, bottomEnd = 22.dp),
                border = BorderStroke(1.dp, Color(0xFFE9E0F5)),
                elevation = CardDefaults.cardElevation(defaultElevation = 5.dp)
            ) {
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(top = 8.dp)
                ) {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 18.dp)
                            .padding(bottom = 16.dp),
                        horizontalAlignment = Alignment.CenterHorizontally,
                        verticalArrangement = Arrangement.spacedBy(8.dp)
                    ) {
                        ChatSheetHandle()
                        Spacer(Modifier.height(2.dp))
                        ChatProfilePreviewAvatar(imageUrl = imageUrl, name = displayName)

                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(horizontal = 24.dp),
                            horizontalArrangement = Arrangement.Center,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Text(
                                displayName,
                                color = Ink,
                                fontSize = 20.sp,
                                lineHeight = 24.sp,
                                fontWeight = FontWeight.ExtraBold,
                                textAlign = TextAlign.Center,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis,
                                modifier = Modifier.weight(1f, fill = false)
                            )
                            if (other.is_verified) {
                                Spacer(Modifier.width(6.dp))
                                ChatHeaderVerifiedBadge()
                            }
                        }

                        Text(
                            metaText,
                            color = Muted,
                            fontSize = 12.5.sp,
                            lineHeight = 15.sp,
                            fontWeight = FontWeight.Medium,
                            textAlign = TextAlign.Center,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(horizontal = 18.dp)
                        )

                        if (other.is_verified || isPremium) {
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth(),
                                horizontalArrangement = Arrangement.Center,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                if (other.is_verified) {
                                    ChatProfilePreviewPill("Verified", checked = true)
                                }
                                if (other.is_verified && isPremium) {
                                    Spacer(Modifier.width(7.dp))
                                }
                                if (isPremium) {
                                    ChatProfilePreviewPill("Premium", checked = false)
                                }
                            }
                        }

                        ChatProfilePreviewCloseButton(onClick = onDismiss)
                    }
                    ChatProfilePreviewCloseIcon(
                        onClick = onDismiss,
                        modifier = Modifier
                            .align(Alignment.TopEnd)
                            .padding(top = 4.dp, end = 8.dp)
                    )
                }
            }
        }
    }
}

@Composable
private fun ChatSheetHandle() {
    Box(
        modifier = Modifier
            .fillMaxWidth(),
        contentAlignment = Alignment.Center
    ) {
        Box(
            modifier = Modifier
                .width(36.dp)
                .height(4.dp)
                .clip(RoundedCornerShape(999.dp))
                .background(Color(0xFFE3DCEB))
        )
    }
}

@Composable
private fun ChatSheetSeparator(modifier: Modifier = Modifier) {
    Box(
        modifier = modifier
            .fillMaxWidth()
            .height(1.dp)
            .background(Color(0xFFF1ECF6))
    )
}

@Composable
private fun ChatProfilePreviewAvatar(imageUrl: String?, name: String) {
    Box(
        modifier = Modifier
            .size(78.dp)
            .clip(CircleShape)
            .background(Color.White)
            .border(3.dp, Color.White, CircleShape)
            .padding(3.dp),
        contentAlignment = Alignment.Center
    ) {
        ProfileAvatar(imageUrl = imageUrl, name = name, sizeDp = 66)
    }
}

@Composable
private fun ChatProfilePreviewCloseIcon(onClick: () -> Unit, modifier: Modifier = Modifier) {
    Box(
        modifier = modifier
            .size(32.dp)
            .clip(CircleShape)
            .background(Color(0xFFF9F5FF))
            .clickable(onClick = onClick),
        contentAlignment = Alignment.Center
    ) {
        Canvas(modifier = Modifier.size(10.dp)) {
            val closeColor = Muted.copy(alpha = 0.84f)
            drawLine(
                color = closeColor,
                start = Offset(size.width * 0.18f, size.height * 0.18f),
                end = Offset(size.width * 0.82f, size.height * 0.82f),
                strokeWidth = 2.0f,
                cap = StrokeCap.Round
            )
            drawLine(
                color = closeColor,
                start = Offset(size.width * 0.82f, size.height * 0.18f),
                end = Offset(size.width * 0.18f, size.height * 0.82f),
                strokeWidth = 2.0f,
                cap = StrokeCap.Round
            )
        }
    }
}

@Composable
private fun ChatProfilePreviewPill(label: String, checked: Boolean) {
    Row(
        modifier = Modifier
            .height(23.dp)
            .clip(RoundedCornerShape(999.dp))
            .background(if (checked) Color(0xFFF2ECFF) else Color(0xFFFFF5E8))
            .padding(horizontal = 9.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(4.dp)
    ) {
        if (checked) {
            Canvas(modifier = Modifier.size(9.dp)) {
                drawLine(
                    color = Purple,
                    start = Offset(size.width * 0.12f, size.height * 0.52f),
                    end = Offset(size.width * 0.40f, size.height * 0.78f),
                    strokeWidth = 1.8f,
                    cap = StrokeCap.Round
                )
                drawLine(
                    color = Purple,
                    start = Offset(size.width * 0.40f, size.height * 0.78f),
                    end = Offset(size.width * 0.90f, size.height * 0.20f),
                    strokeWidth = 1.8f,
                    cap = StrokeCap.Round
                )
            }
        }
        Text(
            label,
            color = if (checked) Purple else Color(0xFF9A5B10),
            fontSize = 10.sp,
            lineHeight = 12.sp,
            fontWeight = FontWeight.ExtraBold,
            maxLines = 1
        )
    }
}

@Composable
private fun ChatProfilePreviewCloseButton(onClick: () -> Unit) {
    Box(
        modifier = Modifier
            .height(34.dp)
            .widthIn(min = 96.dp, max = 128.dp)
            .clip(RoundedCornerShape(999.dp))
            .clickable(onClick = onClick),
        contentAlignment = Alignment.Center
    ) {
        Text(
            "Close",
            color = Purple,
            fontSize = 12.5.sp,
            fontWeight = FontWeight.ExtraBold
        )
    }
}

@Composable
private fun VerifiedCheckBadge() {
    Box(
        modifier = Modifier
            .size(18.dp)
            .clip(CircleShape)
            .background(PurpleSoft)
            .border(1.dp, Color(0xFFDCCEFF), CircleShape),
        contentAlignment = Alignment.Center
    ) {
        Text("âœ“", color = Purple, fontSize = 11.sp, fontWeight = FontWeight.ExtraBold)
    }
}

@Composable
private fun ChatInputBar(
    enabled: Boolean,
    blocked: Boolean,
    sending: Boolean,
    message: String,
    replyTarget: ChatMessagePayload?,
    onCancelReply: () -> Unit,
    onPickPhoto: () -> Unit,
    onTakePhoto: () -> Unit,
    recording: Boolean,
    recordingSeconds: Int,
    voiceMessage: String?,
    onVoicePress: () -> Unit,
    onVoiceRelease: () -> Unit,
    onCancelVoice: () -> Unit,
    onMessageChange: (String) -> Unit,
    onSend: () -> Unit
) {
    Surface(color = Panel, tonalElevation = 2.dp, shadowElevation = 3.dp) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .imePadding()
                .padding(horizontal = 12.dp)
                .padding(top = 6.dp, bottom = 8.dp),
            verticalArrangement = Arrangement.spacedBy(5.dp)
        ) {
            if (blocked) {
                Text("This chat is no longer available.", color = Muted, textAlign = TextAlign.Center, modifier = Modifier.fillMaxWidth())
            }
            if (replyTarget != null && !blocked) {
                ReplyComposerPreview(replyTarget, onCancelReply)
            }
            if (!voiceMessage.isNullOrBlank()) {
                Text(voiceMessage, color = Color(0xFF9A3B4F), fontSize = 12.sp, fontWeight = FontWeight.Bold)
            }
            Box(Modifier.fillMaxWidth()) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .graphicsLayer { alpha = if (recording) 0f else 1f },
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    ChatComposerIconButton(
                        enabled = enabled && !sending,
                        onClick = onTakePhoto,
                        background = if (enabled && !sending) Purple else Color(0xFFE8E1DA)
                    ) {
                        ChatCameraGlyph(Color.White)
                    }
                    OutlinedTextField(
                        modifier = Modifier
                            .weight(1f)
                            .heightIn(min = 50.dp),
                        enabled = enabled,
                        value = message,
                        onValueChange = onMessageChange,
                        placeholder = { Text("Message...", color = Muted, fontSize = 14.sp) },
                        trailingIcon = {
                            Row(
                                horizontalArrangement = Arrangement.spacedBy(10.dp),
                                verticalAlignment = Alignment.CenterVertically,
                                modifier = Modifier.padding(end = 10.dp)
                            ) {
                                ChatComposerHoldIcon(
                                    enabled = enabled && !sending,
                                    onPress = onVoicePress,
                                    onRelease = onVoiceRelease,
                                    onCancel = onCancelVoice
                                ) {
                                    ChatMicGlyph(color = if (enabled && !sending) Ink else Muted)
                                }
                                ChatComposerPlainIcon(
                                    enabled = enabled && !sending,
                                    onClick = onPickPhoto
                                ) {
                                    ChatGalleryGlyph(color = if (enabled && !sending) Ink else Muted)
                                }
                            }
                        },
                        minLines = 1,
                        maxLines = 4,
                        shape = RoundedCornerShape(999.dp),
                        colors = OutlinedTextFieldDefaults.colors(
                            focusedBorderColor = Color(0xFFD6C8FF),
                            unfocusedBorderColor = Color(0xFFE6DDD3),
                            focusedContainerColor = Color.White,
                            unfocusedContainerColor = Color.White,
                            disabledContainerColor = Color(0xFFF2ECE5)
                        )
                    )
                    if (message.isNotBlank()) {
                        Button(
                            modifier = Modifier.height(50.dp),
                            enabled = enabled && !sending,
                            onClick = onSend,
                            colors = ButtonDefaults.buttonColors(
                                containerColor = Purple,
                                disabledContainerColor = Color(0xFFE6DDD3)
                            ),
                            shape = RoundedCornerShape(999.dp),
                            contentPadding = ButtonDefaults.ContentPadding
                        ) {
                            Text("Send", fontWeight = FontWeight.ExtraBold, fontSize = 13.sp)
                        }
                    }
                }
                if (recording) {
                    VoiceRecordingPreview(
                        seconds = recordingSeconds,
                        onCancel = onCancelVoice
                    )
                }
            }
            if (sending && message.isBlank()) {
                Text("Sending...", color = Muted, fontSize = 12.sp, fontWeight = FontWeight.Bold)
            }
        }
    }
}

@Composable
private fun VoiceRecordingPreview(seconds: Int, onCancel: () -> Unit) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(18.dp))
            .background(Color(0xFFFFF6FA))
            .border(1.dp, Color(0xFFFFD4E5), RoundedCornerShape(18.dp))
            .padding(horizontal = 12.dp, vertical = 10.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(10.dp)
    ) {
        Box(Modifier.size(9.dp).clip(CircleShape).background(Color(0xFFFF4E8D)))
        Text("Recording ${formatVoiceDuration(seconds.coerceAtLeast(1))} Â· release to send", color = Ink, fontWeight = FontWeight.ExtraBold, fontSize = 13.sp, modifier = Modifier.weight(1f))
        Text("Cancel", color = Muted, fontSize = 12.sp, fontWeight = FontWeight.Bold, modifier = Modifier.clickable(onClick = onCancel))
    }
}

@Composable
private fun VoiceReadyPreview(seconds: Int, sending: Boolean, onCancel: () -> Unit, onSend: () -> Unit) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(18.dp))
            .background(Color(0xFFF8F4FF))
            .border(1.dp, Color(0xFFE0D2FF), RoundedCornerShape(18.dp))
            .padding(horizontal = 12.dp, vertical = 10.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(10.dp)
    ) {
        ChatMicGlyph(color = Purple)
        Column(Modifier.weight(1f)) {
            Text("Voice note ready", color = Ink, fontSize = 13.sp, fontWeight = FontWeight.ExtraBold)
            Text(formatVoiceDuration(seconds.coerceAtLeast(1)), color = Muted, fontSize = 12.sp)
        }
        Text("Cancel", color = Muted, fontSize = 12.sp, fontWeight = FontWeight.Bold, modifier = Modifier.clickable(enabled = !sending, onClick = onCancel))
        Text(if (sending) "Sending" else "Send", color = Purple, fontSize = 12.sp, fontWeight = FontWeight.ExtraBold, modifier = Modifier.clickable(enabled = !sending, onClick = onSend))
    }
}

@Composable
private fun ChatComposerIconButton(
    enabled: Boolean,
    onClick: () -> Unit,
    background: Color,
    content: @Composable () -> Unit
) {
    Box(
        modifier = Modifier
            .size(34.dp)
            .clip(CircleShape)
            .background(background)
            .clickable(enabled = enabled, onClick = onClick)
            .padding(8.dp),
        contentAlignment = Alignment.Center
    ) {
        content()
    }
}

@Composable
private fun ChatComposerPlainIcon(enabled: Boolean, onClick: () -> Unit, content: @Composable () -> Unit) {
    Box(
        modifier = Modifier
            .size(27.dp)
            .clip(CircleShape)
            .clickable(enabled = enabled, onClick = onClick)
            .padding(4.dp),
        contentAlignment = Alignment.Center
    ) {
        content()
    }
}

@Composable
private fun ChatComposerHoldIcon(
    enabled: Boolean,
    onPress: () -> Unit,
    onRelease: () -> Unit,
    onCancel: () -> Unit,
    content: @Composable () -> Unit
) {
    val cancelThresholdPx = with(LocalDensity.current) { 82.dp.toPx() }
    Box(
        modifier = Modifier
            .size(27.dp)
            .clip(CircleShape)
            .pointerInput(enabled, cancelThresholdPx) {
                awaitEachGesture {
                    val down = awaitFirstDown(requireUnconsumed = false)
                    if (!enabled) {
                        return@awaitEachGesture
                    }

                    onPress()
                    var cancelled = false
                    var released = false
                    while (!released) {
                        val event = awaitPointerEvent()
                        val change = event.changes.firstOrNull { it.id == down.id } ?: event.changes.firstOrNull()
                        if (change == null) {
                            continue
                        }

                        val dragX = change.position.x - down.position.x
                        if (!cancelled && dragX <= -cancelThresholdPx) {
                            cancelled = true
                            onCancel()
                        }

                        if (!change.pressed) {
                            released = true
                            if (!cancelled) {
                                onRelease()
                            }
                        }
                    }
                }
            }
            .padding(4.dp),
        contentAlignment = Alignment.Center
    ) {
        content()
    }
}

@Composable
private fun ChatComposerHoldIcon(enabled: Boolean, onPress: () -> Unit, onRelease: () -> Unit, content: @Composable () -> Unit) {
    Box(
        modifier = Modifier
            .size(27.dp)
            .clip(CircleShape)
            .pointerInput(enabled) {
                detectTapGestures(
                    onPress = {
                        if (enabled) {
                            onPress()
                            try {
                                tryAwaitRelease()
                            } finally {
                                onRelease()
                            }
                        }
                    }
                )
            }
            .padding(4.dp),
        contentAlignment = Alignment.Center
    ) {
        content()
    }
}

@Composable
private fun ChatCameraGlyph(color: Color) {
    Canvas(modifier = Modifier.size(18.dp)) {
        val stroke = Stroke(width = 1.9.dp.toPx(), cap = StrokeCap.Round)
        drawRoundRect(
            color = color,
            topLeft = Offset(size.width * 0.12f, size.height * 0.28f),
            size = Size(size.width * 0.76f, size.height * 0.54f),
            cornerRadius = CornerRadius(4.dp.toPx(), 4.dp.toPx()),
            style = stroke
        )
        drawRoundRect(
            color = color,
            topLeft = Offset(size.width * 0.28f, size.height * 0.18f),
            size = Size(size.width * 0.24f, size.height * 0.16f),
            cornerRadius = CornerRadius(2.dp.toPx(), 2.dp.toPx()),
            style = stroke
        )
        drawCircle(color = color, radius = size.minDimension * 0.16f, center = Offset(size.width * 0.5f, size.height * 0.55f), style = stroke)
    }
}

@Composable
private fun ChatMicGlyph(color: Color) {
    Canvas(modifier = Modifier.size(18.dp)) {
        val stroke = Stroke(width = 1.9.dp.toPx(), cap = StrokeCap.Round)
        drawRoundRect(
            color = color,
            topLeft = Offset(size.width * 0.37f, size.height * 0.08f),
            size = Size(size.width * 0.26f, size.height * 0.52f),
            cornerRadius = CornerRadius(7.dp.toPx(), 7.dp.toPx()),
            style = stroke
        )
        drawLine(color, Offset(size.width * 0.24f, size.height * 0.46f), Offset(size.width * 0.24f, size.height * 0.57f), strokeWidth = stroke.width, cap = StrokeCap.Round)
        drawLine(color, Offset(size.width * 0.76f, size.height * 0.46f), Offset(size.width * 0.76f, size.height * 0.57f), strokeWidth = stroke.width, cap = StrokeCap.Round)
        drawLine(color, Offset(size.width * 0.24f, size.height * 0.57f), Offset(size.width * 0.5f, size.height * 0.75f), strokeWidth = stroke.width, cap = StrokeCap.Round)
        drawLine(color, Offset(size.width * 0.76f, size.height * 0.57f), Offset(size.width * 0.5f, size.height * 0.75f), strokeWidth = stroke.width, cap = StrokeCap.Round)
        drawLine(color, Offset(size.width * 0.5f, size.height * 0.75f), Offset(size.width * 0.5f, size.height * 0.9f), strokeWidth = stroke.width, cap = StrokeCap.Round)
        drawLine(color, Offset(size.width * 0.34f, size.height * 0.9f), Offset(size.width * 0.66f, size.height * 0.9f), strokeWidth = stroke.width, cap = StrokeCap.Round)
    }
}

@Composable
private fun ChatGalleryGlyph(color: Color) {
    Canvas(modifier = Modifier.size(18.dp)) {
        val stroke = Stroke(width = 1.9.dp.toPx(), cap = StrokeCap.Round)
        drawRoundRect(
            color = color,
            topLeft = Offset(size.width * 0.12f, size.height * 0.14f),
            size = Size(size.width * 0.76f, size.height * 0.72f),
            cornerRadius = CornerRadius(4.dp.toPx(), 4.dp.toPx()),
            style = stroke
        )
        drawCircle(color = color, radius = size.minDimension * 0.08f, center = Offset(size.width * 0.68f, size.height * 0.33f))
        val mountain = Path().apply {
            moveTo(size.width * 0.22f, size.height * 0.72f)
            lineTo(size.width * 0.42f, size.height * 0.52f)
            lineTo(size.width * 0.56f, size.height * 0.64f)
            lineTo(size.width * 0.7f, size.height * 0.48f)
            lineTo(size.width * 0.82f, size.height * 0.72f)
        }
        drawPath(mountain, color = color, style = stroke)
    }
}

@Composable
private fun ReplyComposerPreview(message: ChatMessagePayload, onCancel: () -> Unit) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(16.dp))
            .background(Color(0xFFF8F4FF))
            .border(1.dp, Color(0xFFE0D2FF), RoundedCornerShape(16.dp))
            .padding(horizontal = 12.dp, vertical = 9.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(10.dp)
    ) {
        Box(
            modifier = Modifier
                .width(3.dp)
                .height(34.dp)
                .clip(RoundedCornerShape(99.dp))
                .background(Purple)
        )
        Column(Modifier.weight(1f)) {
            Text("Replying", color = Purple, fontSize = 12.sp, fontWeight = FontWeight.ExtraBold, maxLines = 1)
            Text(message.body, color = Ink, fontSize = 13.sp, maxLines = 1, overflow = TextOverflow.Ellipsis)
        }
        Text(
            "x",
            color = Muted,
            fontSize = 16.sp,
            fontWeight = FontWeight.ExtraBold,
            modifier = Modifier
                .size(28.dp)
                .clip(CircleShape)
                .clickable(onClick = onCancel)
                .padding(top = 2.dp),
            textAlign = TextAlign.Center
        )
    }
}

@Composable
private fun QuotedMessagePreview(reply: ReplyPreviewPayload, mine: Boolean) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(12.dp))
            .background(if (mine) Color.White.copy(alpha = 0.5f) else Color(0xFFF5EEFF))
            .padding(horizontal = 9.dp, vertical = 7.dp),
        horizontalArrangement = Arrangement.spacedBy(8.dp)
    ) {
        Box(
            modifier = Modifier
                .width(3.dp)
                .height(32.dp)
                .clip(RoundedCornerShape(99.dp))
                .background(if (mine) Purple.copy(alpha = 0.55f) else Purple)
        )
        Column(Modifier.weight(1f)) {
            Text(
                if (reply.unavailable) "Original message unavailable" else reply.body,
                color = Ink,
                fontSize = 12.sp,
                maxLines = 2,
                overflow = TextOverflow.Ellipsis
            )
        }
    }
}

@Composable
private fun ChatBubble(
    message: ChatMessagePayload,
    previousFromSameSender: Boolean,
    nextFromSameSender: Boolean,
    showStatusTicks: Boolean,
    onRetry: () -> Unit,
    onReply: (ChatMessagePayload) -> Unit,
    onReact: (String) -> Unit
) {
    val scope = rememberCoroutineScope()
    val density = LocalDensity.current
    val offsetX = remember(message.id) { Animatable(0f) }
    val thresholdPx = with(density) { 58.dp.toPx() }
    val maxOffsetPx = with(density) { 84.dp.toPx() }
    val indicatorAlpha = (abs(offsetX.value) / thresholdPx).coerceIn(0f, 1f)
    var replyArmed by remember(message.id) { mutableStateOf(false) }
    var showReactions by remember(message.id) { mutableStateOf(false) }
    val isPhotoMessage = message.message_type == "image" && !message.image_url.isNullOrBlank()
    val isVoiceMessage = message.message_type == "audio" && !message.audio_url.isNullOrBlank()
    val isTextMessage = !isPhotoMessage && !isVoiceMessage
    val groupedCorner = 12.dp
    val tailCorner = 7.dp
    val openCorner = 20.dp
    val bubbleShape = if (isTextMessage) {
        RoundedCornerShape(
            topStart = if (!message.mine && previousFromSameSender) groupedCorner else openCorner,
            topEnd = if (message.mine && previousFromSameSender) groupedCorner else openCorner,
            bottomStart = if (!message.mine && nextFromSameSender) groupedCorner else if (message.mine) openCorner else tailCorner,
            bottomEnd = if (message.mine && nextFromSameSender) groupedCorner else if (message.mine) tailCorner else openCorner
        )
    } else {
        RoundedCornerShape(
            topStart = 20.dp,
            topEnd = 20.dp,
            bottomStart = if (message.mine) 20.dp else 6.dp,
            bottomEnd = if (message.mine) 6.dp else 20.dp
        )
    }
    val bubbleColor = when {
        isVoiceMessage -> Color.Transparent
        !isTextMessage && message.mine -> Color(0xFFF4EEFF).copy(alpha = 0.96f)
        !isTextMessage -> Panel
        message.mine -> Color(0xFFF1E9FF)
        else -> Color(0xFFFFFEFC)
    }
    val bubbleBorderColor = when {
        isVoiceMessage -> Color.Transparent
        !isTextMessage && message.mine -> Color(0xFFD9C8FF)
        !isTextMessage -> Color(0xFFEDE5DA)
        message.mine -> Color(0xFFD8C6FF)
        else -> Color(0xFFE7DEEF)
    }
    val bubbleTextColor = Ink
    val messageTopPadding = if (previousFromSameSender) 3.dp else 10.dp
    val timestampBottomPadding = if (nextFromSameSender) 1.dp else 7.dp
    val timestampColor = if (message.mine) Purple.copy(alpha = 0.70f) else Muted.copy(alpha = 0.88f)
    val bubbleShadowColor = if (message.mine) Purple.copy(alpha = 0.10f) else Ink.copy(alpha = 0.045f)

    BoxWithConstraints(
        modifier = Modifier
            .fillMaxWidth()
            .padding(top = messageTopPadding)
    ) {
        val maxBubbleWidth = maxWidth * 0.78f
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = if (message.mine) Arrangement.End else Arrangement.Start
        ) {
            Column(
                horizontalAlignment = if (message.mine) Alignment.End else Alignment.Start,
                modifier = Modifier.widthIn(max = maxBubbleWidth)
            ) {
            Box(
                modifier = Modifier.pointerInput(message.id) {
                    detectHorizontalDragGestures(
                        onDragStart = { replyArmed = false },
                        onHorizontalDrag = { change, dragAmount ->
                            change.consume()
                            val next = if (message.mine) {
                                (offsetX.value + dragAmount).coerceIn(-maxOffsetPx, 0f)
                            } else {
                                (offsetX.value + dragAmount).coerceIn(0f, maxOffsetPx)
                            }
                            scope.launch { offsetX.snapTo(next) }
                        },
                        onDragEnd = {
                            val shouldReply = if (message.mine) {
                                offsetX.value <= -thresholdPx && !replyArmed
                            } else {
                                offsetX.value >= thresholdPx && !replyArmed
                            }
                            if (shouldReply) {
                                replyArmed = true
                                onReply(message)
                            }
                            scope.launch {
                                offsetX.animateTo(
                                    0f,
                                    animationSpec = spring(dampingRatio = Spring.DampingRatioMediumBouncy, stiffness = Spring.StiffnessMediumLow)
                                )
                            }
                        },
                        onDragCancel = {
                            scope.launch {
                                offsetX.animateTo(0f, animationSpec = spring(dampingRatio = Spring.DampingRatioNoBouncy, stiffness = Spring.StiffnessMedium))
                            }
                        }
                    )
                },
                contentAlignment = if (message.mine) Alignment.CenterEnd else Alignment.CenterStart
            ) {
                Box(
                    modifier = Modifier
                        .padding(start = if (message.mine) 0.dp else 8.dp, end = if (message.mine) 8.dp else 0.dp)
                        .size(34.dp)
                        .graphicsLayer {
                            alpha = indicatorAlpha
                            scaleX = 0.82f + (indicatorAlpha * 0.18f)
                            scaleY = 0.82f + (indicatorAlpha * 0.18f)
                        }
                        .clip(CircleShape)
                        .background(PurpleSoft)
                        .border(1.dp, Color(0xFFE0D2FF), CircleShape),
                    contentAlignment = Alignment.Center
                ) {
                    Text(if (message.mine) "â†ª" else "â†©", color = Purple, fontSize = 16.sp, fontWeight = FontWeight.ExtraBold)
                }
                Box(
                    modifier = Modifier
                        .graphicsLayer { translationX = offsetX.value }
                ) {
                    Column(
                        horizontalAlignment = if (message.mine) Alignment.End else Alignment.Start,
                        verticalArrangement = Arrangement.spacedBy(5.dp)
                    ) {
                        if (showReactions && message.id > 0) {
                            ChatReactionPicker(
                                selectedReaction = message.my_reaction,
                                onReaction = { reaction ->
                                    showReactions = false
                                    onReact(reaction)
                                },
                                onDismiss = { showReactions = false }
                            )
                        }
                        Box(
                            modifier = Modifier
                                .shadow(
                                    elevation = if (isTextMessage) 2.dp else 0.dp,
                                    shape = bubbleShape,
                                    clip = false,
                                    ambientColor = bubbleShadowColor,
                                    spotColor = bubbleShadowColor
                                )
                                .clip(bubbleShape)
                                .background(bubbleColor)
                                .border(
                                    width = 1.dp,
                                    color = bubbleBorderColor,
                                    shape = bubbleShape
                                )
                                .pointerInput(message.id) {
                                    detectTapGestures(
                                        onLongPress = {
                                            if (message.id > 0 && !message.status.equals("sending", ignoreCase = true)) {
                                                showReactions = true
                                            }
                                        },
                                        onTap = {
                                            if (showReactions) {
                                                showReactions = false
                                            }
                                        }
                                    )
                                }
                                .padding(
                                    horizontal = when {
                                        isVoiceMessage -> 0.dp
                                        isTextMessage -> 15.dp
                                        else -> 14.dp
                                    },
                                    vertical = when {
                                        isVoiceMessage -> 0.dp
                                        isTextMessage -> 9.dp
                                        else -> 10.dp
                                    }
                                )
                        ) {
                            Column(verticalArrangement = Arrangement.spacedBy(7.dp)) {
                                message.reply?.let { reply ->
                                    QuotedMessagePreview(reply, message.mine)
                                }
                                if (isPhotoMessage) {
                                    ChatPhotoBubble(message)
                                } else if (isVoiceMessage) {
                                    ChatVoiceBubble(message)
                                } else {
                                    Text(message.body, color = bubbleTextColor, fontSize = 15.sp, lineHeight = 21.sp)
                                }
                            }
                        }
                    }
                }
            }
            if (message.reactions.isNotEmpty()) {
                ChatReactionSummary(
                    reactions = message.reactions,
                    modifier = Modifier.padding(horizontal = 8.dp, vertical = 1.dp)
                )
            }
            Row(
                modifier = Modifier
                    .padding(start = if (message.mine) 0.dp else 10.dp, end = if (message.mine) 10.dp else 0.dp)
                    .padding(top = 2.dp, bottom = timestampBottomPadding),
                horizontalArrangement = Arrangement.spacedBy(4.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text(
                    message.time,
                    color = timestampColor,
                    fontSize = 10.5.sp,
                    lineHeight = 12.sp,
                    fontWeight = FontWeight.Medium
                )
                when {
                    message.mine && message.status.equals("failed", ignoreCase = true) -> {
                        Text(
                            "\u21BB",
                            color = Color(0xFFC2465D),
                            fontSize = 12.sp,
                            fontWeight = FontWeight.ExtraBold,
                            modifier = Modifier.clickable(onClick = onRetry)
                        )
                    }
                    message.mine && message.status.equals("sending", ignoreCase = true) -> {
                        Text(
                            "\u2026",
                            color = Muted,
                            fontSize = 12.sp,
                            fontWeight = FontWeight.ExtraBold
                        )
                    }
                    showStatusTicks -> {
                        MessageStatusTicks(message)
                    }
                }
            }
        }
    }
}
}

@Composable
private fun ChatReactionPicker(
    selectedReaction: String?,
    onReaction: (String) -> Unit,
    onDismiss: () -> Unit
) {
    val choices = remember {
        listOf("\u2764\uFE0F", "\uD83D\uDE02", "\uD83D\uDE2E", "\uD83D\uDE22", "\uD83D\uDE21", "\uD83D\uDC4D")
    }
    Row(
        modifier = Modifier
            .shadow(10.dp, RoundedCornerShape(999.dp), clip = false)
            .clip(RoundedCornerShape(999.dp))
            .background(Color.White.copy(alpha = 0.97f))
            .border(1.dp, Color(0xFFE5D9FF), RoundedCornerShape(999.dp))
            .padding(horizontal = 7.dp, vertical = 6.dp),
        horizontalArrangement = Arrangement.spacedBy(3.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        choices.forEach { reaction ->
            val selected = selectedReaction == reaction
            Box(
                modifier = Modifier
                    .size(32.dp)
                    .clip(CircleShape)
                    .background(if (selected) PurpleSoft else Color.Transparent)
                    .clickable { onReaction(reaction) },
                contentAlignment = Alignment.Center
            ) {
                Text(reaction, fontSize = 18.sp)
            }
        }
    }
}

@Composable
private fun ChatReactionSummary(
    reactions: List<MessageReactionPayload>,
    modifier: Modifier = Modifier
) {
    Row(
        modifier = modifier
            .clip(RoundedCornerShape(999.dp))
            .background(Color.White.copy(alpha = 0.9f))
            .border(1.dp, Color(0xFFE8DFFF), RoundedCornerShape(999.dp))
            .padding(horizontal = 8.dp, vertical = 3.dp),
        horizontalArrangement = Arrangement.spacedBy(5.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        reactions.take(4).forEach { item ->
            val label = if (item.count > 1) "${item.reaction} ${item.count}" else item.reaction
            Text(
                label,
                color = if (item.mine) Purple else Ink,
                fontSize = 12.sp,
                fontWeight = if (item.mine) FontWeight.ExtraBold else FontWeight.Bold
            )
        }
        if (reactions.size > 4) {
            Text("+${reactions.size - 4}", color = Muted, fontSize = 11.sp, fontWeight = FontWeight.Bold)
        }
    }
}

@Composable
private fun MessageStatusTicks(message: ChatMessagePayload) {
    val seen = message.is_read || message.status.equals("seen", ignoreCase = true)
    val tickColor = if (seen) Purple else Muted
    val tickText = if (seen) "\u2713\u2713" else "\u2713"
    Text(
        tickText,
        color = tickColor,
        fontSize = 11.sp,
        fontWeight = FontWeight.ExtraBold,
        letterSpacing = 0.sp
    )
}

@Composable
private fun ChatPhotoBubble(message: ChatMessagePayload) {
    val context = LocalContext.current
    val token = TokenManager(context).token()
    val request = remember(context, message.id, message.image_url, message.mine, token) {
        ChatMediaClient.photoRequest(context, message, token)
    }
    val width = message.media_width ?: 900
    val height = message.media_height ?: 1200
    val ratio = (height.toFloat() / width.toFloat()).coerceIn(0.7f, 1.45f)
    AsyncImage(
        model = request,
        imageLoader = ChatMediaClient.imageLoader(context),
        contentDescription = "Chat photo",
        modifier = Modifier
            .width(218.dp)
            .height((218f * ratio).dp)
            .clip(RoundedCornerShape(15.dp)),
        contentScale = ContentScale.Crop
    )
}

@Composable
private fun ChatVoiceBubble(message: ChatMessagePayload) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val reference = message.audio_url
    val localFile = remember(context, message.id, reference, message.mine) {
        ChatMediaClient.pendingFile(context, message, reference)
    }
    val playable = localFile != null || ChatMediaClient.remoteUrl(reference) != null
    val waveform = remember(message.id, message.waveform_samples, message.media_duration_seconds) {
        voiceWaveformSamples(message)
    }
    val bubbleWidth = remember(message.media_duration_seconds) {
        voiceBubbleWidth(message.media_duration_seconds ?: 0)
    }
    var player by remember(message.id, reference) { mutableStateOf<MediaPlayer?>(null) }
    var source by remember(message.id, reference) { mutableStateOf<MediaDataSource?>(null) }
    var loadJob by remember(message.id, reference) { mutableStateOf<Job?>(null) }
    var playing by remember(message.id, reference) { mutableStateOf(false) }
    var preparing by remember(message.id, reference) { mutableStateOf(false) }

    fun clearPlayback() {
        player?.release()
        player = null
        source?.close()
        source = null
        playing = false
        preparing = false
    }

    DisposableEffect(message.id, reference) {
        onDispose {
            loadJob?.cancel()
            clearPlayback()
        }
    }

    fun togglePlayback() {
        if (!playable || preparing) return
        val activePlayer = player
        if (activePlayer != null) {
            if (playing) {
                activePlayer.pause()
                playing = false
            } else {
                activePlayer.start()
                playing = true
            }
            return
        }
        preparing = true
        loadJob = scope.launch {
            try {
                if (localFile == null) source = ChatMediaClient.voiceSource(context, reference)
                val nextPlayer = MediaPlayer()
                player = nextPlayer
                if (localFile != null) {
                    nextPlayer.setDataSource(localFile.absolutePath)
                } else {
                    nextPlayer.setDataSource(checkNotNull(source))
                }
                nextPlayer.setOnPreparedListener {
                    if (player === it) {
                        it.start()
                        preparing = false
                        playing = true
                    }
                }
                nextPlayer.setOnCompletionListener { if (player === it) clearPlayback() }
                nextPlayer.setOnErrorListener { failed, _, _ ->
                    if (player === failed) clearPlayback()
                    true
                }
                nextPlayer.prepareAsync()
            } catch (cancelled: CancellationException) {
                throw cancelled
            } catch (_: Exception) {
                clearPlayback()
            }
        }
    }
    val voiceShape = RoundedCornerShape(21.dp)
    val surfaceColor = if (message.mine) Color(0xFFF1E9FF) else Color(0xFFFFFEFC)
    val borderColor = if (message.mine) Color(0xFFD8C6FF) else Color(0xFFE7DEEF)
    val waveformColor = if (message.mine) {
        Purple.copy(alpha = if (playing) 0.70f else 0.50f)
    } else {
        Color(0xFF8C7BB6).copy(alpha = if (playing) 0.74f else 0.56f)
    }
    val zeroWaveformColor = if (message.mine) {
        Purple.copy(alpha = 0.28f)
    } else {
        Color(0xFFB7ABC9).copy(alpha = 0.52f)
    }
    val durationColor = if (message.mine) Purple.copy(alpha = 0.78f) else Muted.copy(alpha = 0.92f)

    Row(
        modifier = Modifier
            .width(bubbleWidth)
            .height(58.dp)
            .shadow(
                elevation = 2.dp,
                shape = voiceShape,
                clip = false,
                ambientColor = Purple.copy(alpha = 0.08f),
                spotColor = Purple.copy(alpha = 0.10f)
            )
            .clip(voiceShape)
            .background(surfaceColor)
            .border(1.dp, borderColor, voiceShape)
            .padding(horizontal = 9.dp, vertical = 8.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(9.dp)
    ) {
        Box(
            modifier = Modifier
                .size(36.dp)
                .shadow(
                    elevation = 2.dp,
                    shape = CircleShape,
                    clip = false,
                    ambientColor = Purple.copy(alpha = 0.12f),
                    spotColor = Purple.copy(alpha = 0.16f)
                )
                .clip(CircleShape)
                .background(Purple)
                .border(1.dp, Color.White.copy(alpha = 0.44f), CircleShape)
                .semantics {
                    contentDescription = when {
                        preparing -> "Loading voice note"
                        playing -> "Pause voice note"
                        else -> "Play voice note"
                    }
                }
                .clickable(enabled = playable && !preparing, onClick = { togglePlayback() }),
            contentAlignment = Alignment.Center
        ) {
            if (preparing) {
                CircularProgressIndicator(modifier = Modifier.size(14.dp), color = Color.White, strokeWidth = 1.5.dp)
            } else {
                VoicePlayPauseIcon(playing = playing, color = Color.White)
            }
        }
        Row(
            modifier = Modifier.weight(1f),
            horizontalArrangement = Arrangement.spacedBy(8.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Row(
                modifier = Modifier.weight(1f),
                horizontalArrangement = Arrangement.spacedBy(2.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                waveform.forEach { sample ->
                    val minHeight = if (sample == 0) 6 else 8
                    val extra = ((sample.coerceIn(0, 100) / 100f) * 15f).toInt()
                    val barHeight = (minHeight + extra).dp
                    Box(
                        modifier = Modifier
                            .width(3.dp)
                            .height(barHeight)
                            .clip(RoundedCornerShape(99.dp))
                            .background(if (sample == 0) zeroWaveformColor else waveformColor)
                    )
                }
            }
            Text(
                formatVoiceDuration(message.media_duration_seconds ?: 0),
                color = durationColor,
                fontSize = 11.5.sp,
                lineHeight = 13.sp,
                fontWeight = FontWeight.Bold,
                maxLines = 1
            )
        }
    }
}

@Composable
private fun VoicePlayPauseIcon(playing: Boolean, color: Color) {
    Canvas(modifier = Modifier.size(14.dp)) {
        if (playing) {
            val barWidth = size.width * 0.24f
            drawRoundRect(
                color = color,
                topLeft = Offset(size.width * 0.20f, size.height * 0.16f),
                size = Size(barWidth, size.height * 0.68f),
                cornerRadius = CornerRadius(barWidth / 2f, barWidth / 2f)
            )
            drawRoundRect(
                color = color,
                topLeft = Offset(size.width * 0.56f, size.height * 0.16f),
                size = Size(barWidth, size.height * 0.68f),
                cornerRadius = CornerRadius(barWidth / 2f, barWidth / 2f)
            )
        } else {
            val playPath = Path().apply {
                moveTo(size.width * 0.28f, size.height * 0.18f)
                lineTo(size.width * 0.28f, size.height * 0.82f)
                lineTo(size.width * 0.80f, size.height * 0.50f)
                close()
            }
            drawPath(playPath, color)
        }
    }
}

private fun voiceWaveformSamples(message: ChatMessagePayload): List<Int> {
    if (!message.waveform_samples.isNullOrEmpty()) {
        return message.waveform_samples.orEmpty().map { it.coerceIn(0, 100) }
    }

    val fallbackCount = 20
    val duration = (message.media_duration_seconds ?: 0).coerceAtLeast(1)
    return List(fallbackCount) { index ->
        val pattern = ((index * 17) + (duration * 7)) % 60
        if (index % 6 == 0) 8 else 22 + pattern
    }
}

private fun voiceBubbleWidth(durationSeconds: Int): Dp = when {
    durationSeconds >= 45 -> 248.dp
    durationSeconds >= 25 -> 238.dp
    durationSeconds >= 10 -> 228.dp
    durationSeconds >= 5 -> 218.dp
    else -> 210.dp
}

@Composable
private fun TypingIndicator(modifier: Modifier = Modifier) {
    val transition = rememberInfiniteTransition(label = "typingDots")
    val offsets = List(3) { index ->
        transition.animateFloat(
            initialValue = 0f,
            targetValue = -7f,
            animationSpec = infiniteRepeatable(
                animation = tween(durationMillis = 420, delayMillis = index * 120),
                repeatMode = RepeatMode.Reverse
            ),
            label = "typingDot$index"
        )
    }

    Row(
        modifier = modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.Start
    ) {
        Row(
            modifier = Modifier
                .clip(RoundedCornerShape(18.dp))
                .background(Panel)
                .border(1.dp, Color(0xFFEDE5DA), RoundedCornerShape(18.dp))
                .padding(horizontal = 13.dp, vertical = 10.dp),
            horizontalArrangement = Arrangement.spacedBy(5.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            offsets.forEach { offset ->
                Box(
                    modifier = Modifier
                        .graphicsLayer { translationY = offset.value }
                        .size(8.dp)
                        .clip(CircleShape)
                        .background(Ink.copy(alpha = 0.82f))
                )
            }
        }
    }
}

@Composable
private fun EmptyChatCard(other: ChatUserPayload?, onUseSuggested: () -> Unit) {
    Card(
        colors = CardDefaults.cardColors(containerColor = Panel),
        shape = RoundedCornerShape(26.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(18.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp),
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Eyebrow("Matched")
            Text("Start the conversation", color = Ink, fontSize = 22.sp, fontWeight = FontWeight.ExtraBold, textAlign = TextAlign.Center)
            Text(
                "Say something simple and real to ${other?.name ?: "your match"}.",
                color = Muted,
                fontSize = 14.sp,
                lineHeight = 20.sp,
                textAlign = TextAlign.Center
            )
            OutlinedButton(
                onClick = onUseSuggested,
                shape = RoundedCornerShape(18.dp),
                colors = ButtonDefaults.outlinedButtonColors(contentColor = Purple)
            ) {
                Text("Use suggested opener", fontWeight = FontWeight.Bold)
            }
        }
    }
}

@Composable
private fun DisabledChatCard() {
    Card(colors = CardDefaults.cardColors(containerColor = Color(0xFFFFF4F5)), shape = RoundedCornerShape(24.dp)) {
        Column(Modifier.fillMaxWidth().padding(16.dp), verticalArrangement = Arrangement.spacedBy(5.dp)) {
            Text("This chat is no longer available.", color = Color(0xFF8C3434), fontWeight = FontWeight.ExtraBold)
            Text("You will not receive new messages in this conversation.", color = Muted, fontSize = 13.sp)
        }
    }
}

@Composable
private fun SafetyMenuModal(
    other: ChatUserPayload,
    onDismiss: () -> Unit,
    onViewProfile: () -> Unit,
    onReport: () -> Unit,
    onBlock: () -> Unit,
    onUnmatch: () -> Unit
) {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Color(0x33000000))
            .clickable(onClick = onDismiss),
        contentAlignment = Alignment.BottomCenter
    ) {
        AnimatedVisibility(
            visible = true,
            enter = fadeIn(animationSpec = tween(durationMillis = 190, easing = FastOutSlowInEasing)) +
                slideInVertically(
                    initialOffsetY = { it / 3 },
                    animationSpec = tween(durationMillis = 230, easing = FastOutSlowInEasing)
                )
        ) {
            Card(
                modifier = Modifier
                    .fillMaxWidth()
                    .navigationBarsPadding()
                    .padding(horizontal = 8.dp, vertical = 8.dp)
                    .clickable(onClick = {}),
                colors = CardDefaults.cardColors(containerColor = Color(0xFFFFFEFC)),
                shape = RoundedCornerShape(topStart = 24.dp, topEnd = 24.dp, bottomStart = 20.dp, bottomEnd = 20.dp),
                border = BorderStroke(1.dp, Color(0xFFE9E0F5)),
                elevation = CardDefaults.cardElevation(defaultElevation = 4.dp)
            ) {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(top = 8.dp, bottom = 8.dp),
                    verticalArrangement = Arrangement.spacedBy(0.dp)
                ) {
                    ChatSheetHandle()

                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 18.dp)
                            .padding(top = 12.dp, bottom = 8.dp),
                        verticalArrangement = Arrangement.spacedBy(2.dp)
                    ) {
                        Text(
                            "Chat options",
                            color = Ink,
                            fontSize = 18.sp,
                            lineHeight = 22.sp,
                            fontWeight = FontWeight.ExtraBold
                        )
                        Text(
                            "Manage this conversation safely",
                            color = Muted,
                            fontSize = 12.sp,
                            lineHeight = 15.sp,
                            fontWeight = FontWeight.Medium
                        )
                    }

                    ChatOptionActionRow(
                        title = "View profile",
                        subtitle = other.name.trim().takeIf { it.isNotBlank() } ?: "Open profile preview",
                        accent = Purple,
                        iconKind = ChatOptionIconKind.Profile,
                        onClick = onViewProfile
                    )

                    ChatSheetSeparator(Modifier.padding(horizontal = 18.dp))

                    ChatOptionActionRow(
                        title = "Report user",
                        subtitle = "Tell us about suspicious or unsafe behavior",
                        accent = Color(0xFF9E6A2C),
                        iconKind = ChatOptionIconKind.Report,
                        onClick = onReport
                    )
                    ChatSheetSeparator(Modifier.padding(horizontal = 18.dp))
                    ChatOptionActionRow(
                        title = "Block user",
                        subtitle = "Stop messages from this person",
                        accent = Color(0xFFB55662),
                        iconKind = ChatOptionIconKind.Block,
                        onClick = onBlock
                    )
                    ChatSheetSeparator(Modifier.padding(horizontal = 18.dp))
                    ChatOptionActionRow(
                        title = "Unmatch",
                        subtitle = "Remove this match and conversation",
                        accent = Color(0xFFA94E6A),
                        iconKind = ChatOptionIconKind.Unmatch,
                        onClick = onUnmatch
                    )

                    ChatOptionsCancelButton(onClick = onDismiss)
                }
            }
        }
    }
}

@Composable
private fun ChatOptionActionRow(
    title: String,
    subtitle: String,
    accent: Color,
    iconKind: ChatOptionIconKind,
    onClick: () -> Unit
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .heightIn(min = 58.dp)
            .clickable(onClick = onClick)
            .padding(horizontal = 16.dp, vertical = 8.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        ChatOptionIcon(kind = iconKind, accent = accent)
        Column(
            modifier = Modifier.weight(1f),
            verticalArrangement = Arrangement.spacedBy(1.dp)
        ) {
            Text(
                title,
                color = if (iconKind.isDanger) Color(0xFF8E3F4E) else Ink,
                fontSize = 14.sp,
                lineHeight = 17.sp,
                fontWeight = FontWeight.Bold,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis
            )
            Text(
                subtitle,
                color = Muted,
                fontSize = 11.sp,
                lineHeight = 13.sp,
                fontWeight = FontWeight.Medium,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis
            )
        }
        ChatOptionChevron(color = if (iconKind.isDanger) accent.copy(alpha = 0.52f) else Muted.copy(alpha = 0.60f))
    }
}

@Composable
private fun ChatOptionIcon(kind: ChatOptionIconKind, accent: Color) {
    Box(
        modifier = Modifier
            .size(34.dp)
            .clip(CircleShape)
            .background(accent.copy(alpha = if (kind.isDanger) 0.08f else 0.10f)),
        contentAlignment = Alignment.Center
    ) {
        Canvas(modifier = Modifier.size(18.dp)) {
            val stroke = 1.85f
            when (kind) {
                ChatOptionIconKind.Profile -> {
                    drawCircle(
                        color = accent,
                        radius = size.minDimension * 0.18f,
                        center = Offset(size.width * 0.50f, size.height * 0.32f),
                        style = Stroke(width = stroke)
                    )
                    drawArc(
                        color = accent,
                        startAngle = 205f,
                        sweepAngle = 130f,
                        useCenter = false,
                        topLeft = Offset(size.width * 0.20f, size.height * 0.45f),
                        size = Size(size.width * 0.60f, size.height * 0.48f),
                        style = Stroke(width = stroke, cap = StrokeCap.Round)
                    )
                }
                ChatOptionIconKind.Report -> {
                    val path = Path().apply {
                        moveTo(size.width * 0.50f, size.height * 0.12f)
                        lineTo(size.width * 0.88f, size.height * 0.80f)
                        lineTo(size.width * 0.12f, size.height * 0.80f)
                        close()
                    }
                    drawPath(path, accent, style = Stroke(width = stroke, cap = StrokeCap.Round))
                    drawLine(
                        color = accent,
                        start = Offset(size.width * 0.50f, size.height * 0.34f),
                        end = Offset(size.width * 0.50f, size.height * 0.56f),
                        strokeWidth = stroke,
                        cap = StrokeCap.Round
                    )
                    drawCircle(accent, radius = stroke * 0.62f, center = Offset(size.width * 0.50f, size.height * 0.68f))
                }
                ChatOptionIconKind.Block -> {
                    drawCircle(
                        color = accent,
                        radius = size.minDimension * 0.38f,
                        center = Offset(size.width * 0.50f, size.height * 0.50f),
                        style = Stroke(width = stroke)
                    )
                    drawLine(
                        color = accent,
                        start = Offset(size.width * 0.28f, size.height * 0.72f),
                        end = Offset(size.width * 0.72f, size.height * 0.28f),
                        strokeWidth = stroke,
                        cap = StrokeCap.Round
                    )
                }
                ChatOptionIconKind.Unmatch -> {
                    drawLine(
                        color = accent,
                        start = Offset(size.width * 0.22f, size.height * 0.24f),
                        end = Offset(size.width * 0.78f, size.height * 0.80f),
                        strokeWidth = stroke,
                        cap = StrokeCap.Round
                    )
                    drawLine(
                        color = accent,
                        start = Offset(size.width * 0.78f, size.height * 0.24f),
                        end = Offset(size.width * 0.22f, size.height * 0.80f),
                        strokeWidth = stroke,
                        cap = StrokeCap.Round
                    )
                    drawCircle(
                        color = accent.copy(alpha = 0.70f),
                        radius = size.minDimension * 0.34f,
                        center = Offset(size.width * 0.50f, size.height * 0.52f),
                        style = Stroke(width = stroke * 0.75f)
                    )
                }
            }
        }
    }
}

@Composable
private fun ChatOptionChevron(color: Color) {
    Canvas(modifier = Modifier.size(14.dp)) {
        drawLine(
            color = color,
            start = Offset(size.width * 0.38f, size.height * 0.24f),
            end = Offset(size.width * 0.64f, size.height * 0.50f),
            strokeWidth = 2.0f,
            cap = StrokeCap.Round
        )
        drawLine(
            color = color,
            start = Offset(size.width * 0.64f, size.height * 0.50f),
            end = Offset(size.width * 0.38f, size.height * 0.76f),
            strokeWidth = 2.0f,
            cap = StrokeCap.Round
        )
    }
}

@Composable
private fun ChatOptionsCancelButton(onClick: () -> Unit) {
    Box(
        modifier = Modifier
            .fillMaxWidth()
            .height(44.dp)
            .clip(RoundedCornerShape(999.dp))
            .background(Color.Transparent)
            .clickable(onClick = onClick),
        contentAlignment = Alignment.Center
    ) {
        Text(
            "Cancel",
            color = Purple,
            fontSize = 13.sp,
            fontWeight = FontWeight.ExtraBold
        )
    }
}

private enum class ChatOptionIconKind(val isDanger: Boolean = false) {
    Profile,
    Report,
    Block(true),
    Unmatch(true)
}

@Composable
private fun ReportUserModal(
    other: ChatUserPayload,
    loading: Boolean,
    onDismiss: () -> Unit,
    onSubmit: (String, String) -> Unit
) {
    val reasons = listOf("Fake profile", "Harassment", "Inappropriate photo", "Scam/spam", "Underage user", "Other")
    var selected by rememberSaveable { mutableStateOf("") }
    var note by rememberSaveable { mutableStateOf("") }

    CenterModal(onDismiss) {
        Eyebrow("Report")
        Text("Help keep Vibely safe.", color = Ink, fontSize = 22.sp, fontWeight = FontWeight.ExtraBold)
        Text("Report ${other.name}. We review safety reports carefully.", color = Muted, fontSize = 14.sp)
        reasons.forEach { reason ->
            SelectableCard(reason, selected == reason, "Choose this reason for review.") {
                selected = reason
            }
        }
        OutlinedTextField(
            modifier = Modifier.fillMaxWidth(),
            value = note,
            onValueChange = { note = it.take(1000) },
            label = { Text("Optional note") },
            minLines = 2,
            shape = RoundedCornerShape(18.dp)
        )
        PrimaryButton("Submit report", loading, onClick = { onSubmit(selected, note) })
        SecondaryButton("Cancel", onDismiss)
    }
}

@Composable
private fun BlockUserModal(
    other: ChatUserPayload,
    loading: Boolean,
    onDismiss: () -> Unit,
    onBlock: () -> Unit
) {
    CenterModal(onDismiss) {
        Eyebrow("Block")
        Text("Block ${other.name}?", color = Ink, fontSize = 22.sp, fontWeight = FontWeight.ExtraBold)
        Text("You won't see or receive messages from this person.", color = Muted, fontSize = 15.sp, lineHeight = 21.sp)
        PrimaryButton("Block user", loading, onBlock)
        SecondaryButton("Cancel", onDismiss)
    }
}

@Composable
private fun UnmatchUserModal(
    other: ChatUserPayload,
    loading: Boolean,
    onDismiss: () -> Unit,
    onUnmatch: () -> Unit
) {
    CenterModal(onDismiss) {
        Eyebrow("Unmatch")
        Text("Remove ${other.name}?", color = Ink, fontSize = 22.sp, fontWeight = FontWeight.ExtraBold)
        Text("This removes the match and chat from your Vibely account.", color = Muted, fontSize = 15.sp, lineHeight = 21.sp)
        PrimaryButton("Unmatch", loading, onUnmatch)
        SecondaryButton("Cancel", onDismiss)
    }
}

@Composable
private fun ChatSkeletonCard() {
    Card(
        colors = CardDefaults.cardColors(containerColor = Panel),
        shape = RoundedCornerShape(24.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Column(
            modifier = Modifier.padding(14.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            repeat(5) { index ->
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = if (index % 2 == 0) Arrangement.Start else Arrangement.End
                ) {
                    Box(
                        modifier = Modifier
                            .fillMaxWidth(if (index % 2 == 0) .62f else .52f)
                            .height(42.dp)
                            .clip(RoundedCornerShape(20.dp))
                            .background(if (index % 2 == 0) Color(0xFFF8F2EC) else Color(0xFFEFE9FF))
                    )
                }
            }
        }
    }
}

@Composable
private fun CenterModal(onDismiss: () -> Unit, content: @Composable ColumnScope.() -> Unit) {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Color(0x99000000))
            .padding(22.dp)
            .clickable(onClick = onDismiss),
        contentAlignment = Alignment.Center
    ) {
        Card(
            modifier = Modifier
                .fillMaxWidth()
                .clickable(enabled = false) {},
            colors = CardDefaults.cardColors(containerColor = Panel),
            shape = RoundedCornerShape(28.dp),
            elevation = CardDefaults.cardElevation(defaultElevation = 8.dp)
        ) {
            Column(
                modifier = Modifier
                    .padding(18.dp)
                    .verticalScroll(rememberScrollState()),
                verticalArrangement = Arrangement.spacedBy(12.dp),
                content = content
            )
        }
    }
}

@Composable
private fun ProfilePhoto(imageUrl: String?, name: String, height: Int) {
    if (!imageUrl.isNullOrBlank()) {
        AsyncImage(
                model = mediaUrl(imageUrl),
            contentDescription = "$name profile photo",
            modifier = Modifier
                .fillMaxWidth()
                .height(height.dp)
                .clip(RoundedCornerShape(26.dp)),
            contentScale = ContentScale.Crop
        )
    } else {
        Box(
            modifier = Modifier
                .fillMaxWidth()
                .height(height.dp)
                .clip(RoundedCornerShape(26.dp))
                .background(Brush.verticalGradient(listOf(PurpleSoft, Color(0xFFF8E8EF)))),
            contentAlignment = Alignment.Center
        ) {
            Text(name.take(1).uppercase(), color = Purple, fontSize = 56.sp, fontWeight = FontWeight.ExtraBold)
        }
    }
}

@Composable
private fun ProfileAvatar(imageUrl: String?, name: String, locked: Boolean = false, sizeDp: Int = 58) {
    var imageFailed by remember(imageUrl) { mutableStateOf(false) }
    if (!imageUrl.isNullOrBlank() && !locked && !imageFailed) {
        val context = LocalContext.current
        val density = LocalDensity.current
        val imageModel = remember(imageUrl, sizeDp) {
            mediaUrl(imageUrl)
        }?.let { resolved ->
            val targetPx = with(density) { sizeDp.dp.roundToPx() }
            remember(resolved, targetPx) {
                ImageRequest.Builder(context)
                    .data(resolved)
                    .crossfade(false)
                    .size(targetPx)
                    .build()
            }
        }
        AsyncImage(
            model = imageModel,
            contentDescription = "$name avatar",
            modifier = Modifier
                .size(sizeDp.dp)
                .clip(CircleShape),
            contentScale = ContentScale.Crop,
            onError = { imageFailed = true }
        )
    } else {
        Box(
            modifier = Modifier
                .size(sizeDp.dp)
                .clip(CircleShape)
                .background(if (locked) Color(0xFFE7DFD6) else PurpleSoft),
            contentAlignment = Alignment.Center
        ) {
            Text(if (locked) "?" else name.take(1).uppercase(), color = if (locked) Muted else Purple, fontWeight = FontWeight.ExtraBold)
        }
    }
}

@Composable
private fun PromptCard(prompt: String, answer: String) {
    Card(colors = CardDefaults.cardColors(containerColor = PurpleSoft), shape = RoundedCornerShape(20.dp)) {
        Column(Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Text(prompt, color = Purple, fontWeight = FontWeight.ExtraBold, fontSize = 14.sp)
            Text(answer, color = Ink, fontSize = 16.sp, lineHeight = 22.sp)
        }
    }
}

@Composable
private fun VibelyPrimaryButton(
    label: String,
    modifier: Modifier = Modifier,
    loading: Boolean = false,
    enabled: Boolean = true,
    compact: Boolean = false,
    onClick: () -> Unit
) {
    Button(
        modifier = modifier.heightIn(min = if (compact) 40.dp else 48.dp),
        enabled = enabled && !loading,
        onClick = onClick,
        colors = ButtonDefaults.buttonColors(
            containerColor = Purple,
            contentColor = Color.White,
            disabledContainerColor = Color(0xFFDAD1E9),
            disabledContentColor = Color.White.copy(alpha = 0.82f)
        ),
        shape = RoundedCornerShape(999.dp),
        contentPadding = PaddingValues(horizontal = if (compact) 14.dp else 18.dp, vertical = 0.dp),
        elevation = ButtonDefaults.buttonElevation(defaultElevation = 2.dp, pressedElevation = 0.dp)
    ) {
        if (loading) {
            CircularProgressIndicator(modifier = Modifier.size(18.dp), color = Color.White, strokeWidth = 2.dp)
        } else {
            Text(
                label,
                color = Color.White,
                fontWeight = FontWeight.ExtraBold,
                fontSize = if (compact) 12.sp else 13.sp,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis
            )
        }
    }
}

@Composable
private fun VibelySecondaryButton(
    label: String,
    modifier: Modifier = Modifier,
    enabled: Boolean = true,
    compact: Boolean = false,
    danger: Boolean = false,
    onClick: () -> Unit
) {
    OutlinedButton(
        modifier = modifier.heightIn(min = if (compact) 40.dp else 48.dp),
        enabled = enabled,
        onClick = onClick,
        shape = RoundedCornerShape(999.dp),
        border = BorderStroke(1.dp, if (danger) Color(0xFFF0B7C3) else Color(0xFFDCCEF9)),
        colors = ButtonDefaults.outlinedButtonColors(
            containerColor = if (danger) Color(0xFFFFF7F8) else Color.White.copy(alpha = 0.72f),
            contentColor = if (danger) Color(0xFFB14B63) else Ink,
            disabledContentColor = Muted.copy(alpha = 0.58f)
        ),
        contentPadding = PaddingValues(horizontal = if (compact) 13.dp else 18.dp, vertical = 0.dp)
    ) {
        Text(
            label,
            fontSize = if (compact) 12.sp else 13.sp,
            fontWeight = FontWeight.Bold,
            maxLines = 1,
            overflow = TextOverflow.Ellipsis
        )
    }
}

@Composable
private fun VibelyPillChip(
    label: String,
    modifier: Modifier = Modifier,
    selected: Boolean = false,
    compact: Boolean = false,
    muted: Boolean = false
) {
    val background = when {
        selected -> Purple
        muted -> Color(0xFFF8F2FA)
        else -> PurpleSoft
    }
    val content = when {
        selected -> Color.White
        muted -> Muted
        else -> Purple
    }
    Text(
        text = label,
        color = content,
        fontSize = if (compact) 10.sp else 12.sp,
        lineHeight = if (compact) 12.sp else 15.sp,
        fontWeight = FontWeight.ExtraBold,
        maxLines = 1,
        overflow = TextOverflow.Ellipsis,
        modifier = modifier
            .widthIn(max = if (compact) 118.dp else 172.dp)
            .clip(RoundedCornerShape(999.dp))
            .background(background)
            .border(1.dp, if (selected) Purple.copy(alpha = 0.22f) else Color(0xFFE8DDF9), RoundedCornerShape(999.dp))
            .padding(horizontal = if (compact) 8.dp else 11.dp, vertical = if (compact) 5.dp else 7.dp)
    )
}

@Composable
private fun VibelySectionHeader(
    title: String,
    subtitle: String? = null,
    modifier: Modifier = Modifier
) {
    Column(modifier = modifier, verticalArrangement = Arrangement.spacedBy(3.dp)) {
        Text(title, color = Ink, fontSize = 17.sp, lineHeight = 21.sp, fontWeight = FontWeight.ExtraBold)
        if (!subtitle.isNullOrBlank()) {
            Text(subtitle, color = Muted, fontSize = 12.sp, lineHeight = 17.sp, fontWeight = FontWeight.Medium)
        }
    }
}

@Composable
private fun VibelySurfaceCard(
    modifier: Modifier = Modifier,
    containerColor: Color = Panel,
    cornerRadius: Dp = 24.dp,
    contentPadding: PaddingValues = PaddingValues(16.dp),
    content: @Composable ColumnScope.() -> Unit
) {
    Card(
        modifier = modifier,
        colors = CardDefaults.cardColors(containerColor = containerColor),
        shape = RoundedCornerShape(cornerRadius),
        border = BorderStroke(1.dp, Color(0xFFECE2FB)),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(contentPadding),
            verticalArrangement = Arrangement.spacedBy(10.dp),
            content = content
        )
    }
}

@Composable
private fun Badge(label: String) {
    VibelyPillChip(label = label, compact = true)
}

@Composable
private fun PremiumTierPill(label: String) {
    VibelyPillChip(label = label)
}

@Composable
private fun MiniBadge(label: String) {
    VibelyPillChip(label = label, compact = true)
}

private fun likesCountLabel(count: Int): String {
    val safeCount = count.coerceAtLeast(0)
    return if (safeCount == 1) "1 person liked you" else "$safeCount people liked you"
}

@Composable
private fun VibelyEmptyState(
    title: String,
    message: String,
    modifier: Modifier = Modifier,
    actionLabel: String? = null,
    onAction: (() -> Unit)? = null
) {
    Card(
        modifier = modifier.fillMaxWidth(),
        colors = CardDefaults.cardColors(containerColor = Panel),
        shape = RoundedCornerShape(26.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 3.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .background(
                    Brush.verticalGradient(
                        listOf(
                            Color(0xFFFFFFFF),
                            Color(0xFFFFFBFD),
                            Color(0xFFFAF6FF)
                        )
                    )
                )
                .padding(18.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(10.dp)
        ) {
            VibelyStateIcon()
            Text(
                title,
                color = Ink,
                fontSize = 18.sp,
                lineHeight = 22.sp,
                fontWeight = FontWeight.ExtraBold,
                textAlign = TextAlign.Center
            )
            Text(
                message,
                color = Muted,
                fontSize = 13.sp,
                lineHeight = 19.sp,
                fontWeight = FontWeight.Medium,
                textAlign = TextAlign.Center
            )
            if (!actionLabel.isNullOrBlank() && onAction != null) {
                VibelyStateActionButton(actionLabel, onAction)
            }
        }
    }
}

@Composable
private fun VibelyLoadingState(message: String, modifier: Modifier = Modifier) {
    Card(
        modifier = modifier.fillMaxWidth(),
        colors = CardDefaults.cardColors(containerColor = Panel),
        shape = RoundedCornerShape(24.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .background(Color(0xFFFFFDFA))
                .padding(16.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Box(
                modifier = Modifier
                    .size(42.dp)
                    .clip(CircleShape)
                    .background(PurpleSoft),
                contentAlignment = Alignment.Center
            ) {
                CircularProgressIndicator(
                    modifier = Modifier.size(22.dp),
                    color = Purple,
                    strokeWidth = 2.dp
                )
            }
            Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                Text(
                    "Loading",
                    color = Ink,
                    fontSize = 14.sp,
                    fontWeight = FontWeight.ExtraBold
                )
                Text(
                    message,
                    color = Muted,
                    fontSize = 13.sp,
                    lineHeight = 18.sp,
                    fontWeight = FontWeight.Medium
                )
            }
        }
    }
}

@Composable
private fun VibelyRetryState(
    title: String,
    message: String,
    actionLabel: String = "Retry",
    onRetry: () -> Unit,
    modifier: Modifier = Modifier
) {
    VibelyEmptyState(
        title = title,
        message = message,
        modifier = modifier,
        actionLabel = actionLabel,
        onAction = onRetry
    )
}

@Composable
private fun VibelySkeletonCard(
    modifier: Modifier = Modifier,
    lines: Int = 3,
    mediaHeight: Dp = 0.dp
) {
    Card(
        modifier = modifier.fillMaxWidth(),
        colors = CardDefaults.cardColors(containerColor = Panel),
        shape = RoundedCornerShape(24.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Column(
            modifier = Modifier.padding(14.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp)
        ) {
            if (mediaHeight > 0.dp) {
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(mediaHeight)
                        .clip(RoundedCornerShape(20.dp))
                        .background(
                            Brush.horizontalGradient(
                                listOf(Color(0xFFEFE9FF), Color(0xFFF9E6F1))
                            )
                        )
                )
            }
            repeat(lines) { index ->
                Box(
                    modifier = Modifier
                        .fillMaxWidth(
                            when (index) {
                                0 -> 0.72f
                                1 -> 0.52f
                                else -> 0.38f
                            }
                        )
                        .height(if (index == 0) 14.dp else 11.dp)
                        .clip(RoundedCornerShape(999.dp))
                        .background(if (index % 2 == 0) PurpleSoft else Color(0xFFF6E8F1))
                )
            }
        }
    }
}

@Composable
private fun VibelyStateIcon() {
    Box(
        modifier = Modifier
            .size(52.dp)
            .clip(CircleShape)
            .background(PurpleSoft),
        contentAlignment = Alignment.Center
    ) {
        Box(
            modifier = Modifier
                .size(28.dp)
                .clip(CircleShape)
                .background(
                    Brush.linearGradient(
                        listOf(Purple, Color(0xFFE7529B))
                    )
                ),
            contentAlignment = Alignment.Center
        ) {
            Text(
                "V",
                color = Color.White,
                fontSize = 13.sp,
                fontWeight = FontWeight.ExtraBold
            )
        }
    }
}

@Composable
private fun VibelyStateActionButton(label: String, onClick: () -> Unit) {
    VibelyPrimaryButton(label = label, compact = true, onClick = onClick)
}

@Composable
private fun LoadingCard(text: String) {
    VibelyLoadingState(text)
}

@Composable
private fun EmptyStateCard(title: String, body: String, action: String, onAction: () -> Unit) {
    if (action.equals("retry", ignoreCase = true)) {
        VibelyRetryState(title = title, message = body, actionLabel = action, onRetry = onAction)
    } else {
        VibelyEmptyState(title = title, message = body, actionLabel = action, onAction = onAction)
    }
}

@Composable
private fun ProfileCard(
    modifier: Modifier = Modifier,
    user: UserPayload?,
    saving: Boolean,
    subscriptionStatus: SubscriptionStatusData?,
    superLikes: LikeLimitPayload?,
    notificationSettings: NotificationSettingsPayload,
    referralDashboard: ReferralDashboardData?,
    referralLoading: Boolean,
    blockedUsers: List<BlockedUserPayload>,
    safetyLoading: Boolean,
    onLoadBlockedUsers: () -> Unit,
    onUnblockUser: (Int) -> Unit,
    onLoadAccountSettings: () -> Unit,
    onSaveProfile: (String, Set<String>, Map<String, String>, Boolean) -> Unit,
    onSaveInterests: (Set<String>) -> Unit,
    onSavePrompts: (Map<String, String>) -> Unit,
    onUploadPhotos: (Context, List<Uri>) -> Unit,
    onSetMainPhoto: (Int) -> Unit,
    onDeletePhoto: (Int) -> Unit,
    onMovePhoto: (Int, Int) -> Unit,
    onSavePrivacy: (Boolean) -> Unit,
    onSaveNotifications: (NotificationSettingsPayload) -> Unit,
    onDeleteAccount: () -> Unit,
    onOpenPremium: () -> Unit,
    onActivateBoost: () -> Unit,
    onLoadReferralDashboard: () -> Unit,
    onSendTestNotification: () -> Unit,
    onOpenSupport: () -> Unit,
    onOpenProfileVerification: () -> Unit,
    onOpenSafetyVerification: () -> Unit,
    onRefreshProfile: () -> Unit,
    onLogout: () -> Unit
) {
    var panel by rememberSaveable { mutableStateOf("overview") }
    var editSectionName by rememberSaveable { mutableStateOf(ProfileEditSection.About.name) }
    val overviewScrollState = rememberScrollState()
    var profilePullRefreshing by remember { mutableStateOf(false) }
    var supportDataLoaded by rememberSaveable { mutableStateOf(false) }
    LaunchedEffect(supportDataLoaded) {
        if (!supportDataLoaded) {
            supportDataLoaded = true
            onLoadBlockedUsers()
            onLoadAccountSettings()
        }
    }
    LaunchedEffect(profilePullRefreshing, saving) {
        if (profilePullRefreshing && !saving) {
            delay(850)
            profilePullRefreshing = false
        }
    }
    BackHandler(enabled = panel != "overview") {
        panel = "overview"
    }
    val editSection = runCatching { ProfileEditSection.valueOf(editSectionName) }
        .getOrDefault(ProfileEditSection.About)
    when (panel) {
        "edit" -> ProfileEditPanel(
            user = user,
            saving = saving,
            onBack = { panel = "overview" },
            onSaveProfile = onSaveProfile,
            onUploadPhotos = onUploadPhotos,
            onSetMainPhoto = onSetMainPhoto,
            onDeletePhoto = onDeletePhoto,
            onMovePhoto = onMovePhoto,
            initialSection = editSection
        )
        "settings" -> SettingsPanel(
            user = user,
            subscriptionStatus = subscriptionStatus,
            superLikes = superLikes,
            notificationSettings = notificationSettings,
            onBack = { panel = "overview" },
            onSavePrivacy = onSavePrivacy,
            onSaveNotifications = onSaveNotifications,
            onOpenPremium = onOpenPremium,
            onActivateBoost = onActivateBoost,
            onOpenSupport = onOpenSupport,
            onDeleteAccount = onDeleteAccount,
            onLogout = onLogout
        )
        "safety" -> SafetyCenterPanel(
            blockedUsers = blockedUsers,
            loading = safetyLoading,
            onBack = { panel = "overview" },
            onRefresh = onLoadBlockedUsers,
            onUnblockUser = onUnblockUser,
            onOpenVerification = onOpenSafetyVerification,
            onOpenSettings = { panel = "settings" },
            onOpenSupport = onOpenSupport
        )
        "refer" -> ReferEarnScreen(
            modifier = modifier
                .verticalScroll(overviewScrollState)
                .padding(bottom = 28.dp),
            user = user,
            dashboard = referralDashboard,
            loading = referralLoading,
            onBack = { panel = "overview" },
            onRefresh = onLoadReferralDashboard
        )
        else -> VibelyPullRefresh(
            isRefreshing = profilePullRefreshing || (user == null && saving),
            onRefresh = {
                profilePullRefreshing = true
                onRefreshProfile()
            },
            modifier = modifier
        ) {
            ProfileOverviewPanel(
                modifier = Modifier
                    .fillMaxSize()
                    .verticalScroll(overviewScrollState)
                    .padding(bottom = 28.dp),
                user,
                subscriptionStatus,
                superLikes,
                onEditProfile = {
                    editSectionName = ProfileEditSection.About.name
                    panel = "edit"
                },
                onEditPhotos = {
                    editSectionName = ProfileEditSection.Photos.name
                    panel = "edit"
                },
                onEditInterests = {
                    editSectionName = ProfileEditSection.Interests.name
                    panel = "edit"
                },
                onEditPrompts = {
                    editSectionName = ProfileEditSection.Prompts.name
                    panel = "edit"
                },
                onSettings = {
                    onLoadAccountSettings()
                    panel = "settings"
                },
                onOpenVerification = onOpenProfileVerification,
                onSafety = { panel = "safety" },
                onRefer = {
                    panel = "refer"
                    onLoadReferralDashboard()
                },
                onSupport = onOpenSupport,
                onSendTestNotification = onSendTestNotification,
                onLogout = onLogout,
                onOpenPremium = onOpenPremium,
                onActivateBoost = onActivateBoost
            )
        }
    }
}

@Composable
private fun ProfileOverviewPanel(
    modifier: Modifier = Modifier,
    user: UserPayload?,
    subscriptionStatus: SubscriptionStatusData?,
    superLikes: LikeLimitPayload?,
    onEditProfile: () -> Unit,
    onEditPhotos: () -> Unit,
    onEditInterests: () -> Unit,
    onEditPrompts: () -> Unit,
    onSettings: () -> Unit,
    onOpenVerification: () -> Unit,
    onSafety: () -> Unit,
    onRefer: () -> Unit,
    onSupport: () -> Unit,
    onSendTestNotification: () -> Unit,
    onLogout: () -> Unit,
    onOpenPremium: () -> Unit,
    onActivateBoost: () -> Unit
) {
    val sectionGap = 18.dp
    val profile = user?.profile
    val photo = profile?.photos?.firstOrNull { it.is_primary } ?: profile?.photos?.firstOrNull()
    val completion = profile?.completion ?: user?.profile_completion
    val photoCount = maxOf(completion?.photo_count ?: 0, profile?.photos?.size ?: 0)
    val promptCount = maxOf(completion?.prompt_count ?: 0, profile?.prompts?.size ?: 0)
    val interestCount = maxOf(completion?.interest_count ?: 0, profile?.interests?.size ?: 0)
    val completionPercent = profileCompletionPercent(completion)
    val strengthStatus = profileStrengthStatus(completionPercent)
    val cityText = profile?.city?.takeIf { it.isNotBlank() } ?: "Add location"
    val displayName = profile?.name?.takeIf { it.isNotBlank() } ?: "Your Profile"
    val heroName = displayName
        .trim()
        .split(Regex("\\s+"))
        .firstOrNull()
        ?.takeIf { it.isNotBlank() }
        ?: displayName
    val nameAndAge = if ((profile?.age ?: 0) > 0) "$heroName, ${profile?.age}" else heroName
    val premiumLabel = activePremiumLabel(user, subscriptionStatus)
    val premiumSubtitle = when {
        premiumLabel != null -> "$premiumLabel - Active"
        else -> "Free - Explore plans"
    }
    val verificationSubtitle = if (user?.is_verified == true) {
        "Verified - ID & Photo"
    } else {
        profile?.verification?.status
            ?.replace('_', ' ')
            ?.replaceFirstChar { if (it.isLowerCase()) it.titlecase() else it.toString() }
            ?.let { "$it - Complete review" }
            ?: "Pending verification"
    }
    val actionRows = listOf(
        listOf(
            ProfileActionItem(
                title = "Photos",
                subtitle = if (photoCount <= 0) "Add your best photos" else if (photoCount == 1) "1 photo added" else "$photoCount photos added",
                icon = ProfileActionIcon.Photos,
                background = Color(0xFFF2EBFF),
                tint = Purple,
                onClick = onEditPhotos
            ),
            ProfileActionItem(
                title = "About Me",
                subtitle = "Edit your profile info",
                icon = ProfileActionIcon.AboutMe,
                background = Color(0xFFFFEEF4),
                tint = Color(0xFFD6578E),
                onClick = onEditProfile
            )
        ),
        listOf(
            ProfileActionItem(
                title = "Interests",
                subtitle = if (interestCount <= 0) "Add your interests" else "$interestCount interests added",
                icon = ProfileActionIcon.Interests,
                background = Color(0xFFEFF7FF),
                tint = Color(0xFF4A7DCC),
                onClick = onEditInterests
            ),
            ProfileActionItem(
                title = "Prompts",
                subtitle = if (promptCount <= 0) "Show your personality" else "$promptCount prompts answered",
                icon = ProfileActionIcon.Prompts,
                background = Color(0xFFFFF1F7),
                tint = Color(0xFFD15E94),
                onClick = onEditPrompts
            )
        ),
        listOf(
            ProfileActionItem(
                title = "Verification",
                subtitle = verificationSubtitle,
                icon = ProfileActionIcon.Verification,
                background = Color(0xFFEAF8F1),
                tint = Color(0xFF1E8D63),
                onClick = onOpenVerification,
                verified = user?.is_verified == true
            ),
            ProfileActionItem(
                title = "Vibely Premium",
                subtitle = premiumSubtitle,
                icon = ProfileActionIcon.Premium,
                background = Color(0xFFF4EFFF),
                tint = Purple,
                onClick = onOpenPremium
            )
        ),
        listOf(
            ProfileActionItem(
                title = "Safety Center",
                subtitle = "Tools & privacy settings",
                icon = ProfileActionIcon.Safety,
                background = Color(0xFFF4F7FF),
                tint = Color(0xFF5C74C8),
                onClick = onSafety
            ),
            ProfileActionItem(
                title = "Need Support?",
                subtitle = "We're here to help",
                icon = ProfileActionIcon.Support,
                background = Color(0xFFFFF3F8),
                tint = Color(0xFFD05E94),
                onClick = onSupport
            )
        ),
        listOf(
            ProfileActionItem(
                title = "Refer & Earn",
                subtitle = "Invite friends & earn perks",
                icon = ProfileActionIcon.Refer,
                background = Color(0xFFFFF4ED),
                tint = Color(0xFFD5742C),
                onClick = onRefer
            ),
            ProfileActionItem(
                title = "Account Settings",
                subtitle = "Manage your account",
                icon = ProfileActionIcon.Settings,
                background = Color(0xFFF5F2FF),
                tint = Color(0xFF7357EE),
                onClick = onSettings
            )
        )
    )
    Column(modifier = modifier, verticalArrangement = Arrangement.spacedBy(sectionGap)) {
        ProfileTopHeader(onEdit = onEditProfile)
        ProfileHeroCard(
            imageUrl = photoDisplayUrl(photo),
            nameAndAge = nameAndAge,
            verified = user?.is_verified == true,
            premiumLabel = premiumLabel,
            city = cityText,
            datingIntention = profile?.dating_intention?.takeIf { it.isNotBlank() } ?: "Add your dating intention",
            completionPercent = completionPercent,
            strengthStatus = strengthStatus,
            onEditPhotos = onEditPhotos
        )
        ProfileActionGrid(rows = actionRows)
        PromptsCarousel(
            prompts = profile?.prompts.orEmpty(),
            onEdit = onEditPrompts
        )
        ProfilePremiumUpgradeCard(
            premiumLabel = premiumLabel,
            isPremium = premiumLabel != null,
            onOpenPremium = onOpenPremium
        )
        Spacer(Modifier.height(28.dp))
    }
}

private data class ProfileActionItem(
    val title: String,
    val subtitle: String,
    val icon: ProfileActionIcon,
    val background: Color,
    val tint: Color,
    val onClick: () -> Unit,
    val verified: Boolean = false
)

private enum class ProfileActionIcon {
    Photos,
    AboutMe,
    Interests,
    Prompts,
    Verification,
    Premium,
    Safety,
    Support,
    Refer,
    Settings
}

private fun profileCompletionPercent(completion: CompletionPayload?): Int {
    if (completion == null) return 0
    if (completion.complete) return 100
    val total = 5f
    val done = (total - completion.missing.size.coerceAtMost(total.toInt())).coerceAtLeast(0f)
    return ((done / total) * 100f).toInt().coerceIn(0, 100)
}

private fun profileStrengthStatus(percent: Int): String = when {
    percent >= 90 -> "Excellent"
    percent >= 70 -> "Strong"
    percent >= 40 -> "Growing"
    else -> "Getting started"
}

private fun activePremiumLabel(user: UserPayload?, status: SubscriptionStatusData?): String? {
    return when {
        status?.is_premium == true -> status.premium_badge
            ?: status.active_plan_name
            ?: status.display_name.takeIf { !it.equals("Free", ignoreCase = true) }
        !user?.premium_badge.isNullOrBlank() -> user?.premium_badge
        user?.is_premium == true && !user.active_plan_name.isNullOrBlank() -> user.active_plan_name
        user?.premium_plan?.equals("free", ignoreCase = true) == false -> user?.premium_plan
            ?.replace('_', ' ')
            ?.replaceFirstChar { if (it.isLowerCase()) it.titlecase() else it.toString() }
        else -> null
    }
}

@Composable
private fun ProfileTopHeader(onEdit: () -> Unit) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .padding(top = 6.dp, bottom = 2.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Spacer(Modifier.size(36.dp))
        Text(
            text = "My Profile",
            color = Purple,
            fontSize = 19.sp,
            fontWeight = FontWeight.ExtraBold,
            textAlign = TextAlign.Center,
            modifier = Modifier.weight(1f)
        )
        Surface(
            modifier = Modifier
                .size(36.dp)
                .clickable(onClick = onEdit),
            color = Color.White,
            shape = CircleShape,
            tonalElevation = 0.dp,
            shadowElevation = 1.dp,
            border = BorderStroke(1.dp, Color(0xFFE9DDFB))
        ) {
            Box(contentAlignment = Alignment.Center) {
                ProfileEditGlyph()
            }
        }
    }
}

@Composable
private fun ProfileHeroCard(
    imageUrl: String?,
    nameAndAge: String,
    verified: Boolean,
    premiumLabel: String?,
    city: String,
    datingIntention: String,
    completionPercent: Int,
    strengthStatus: String,
    onEditPhotos: () -> Unit
) {
    BoxWithConstraints {
        val compactHero = maxWidth < 350.dp
        val avatarSize = if (compactHero) 66 else 70
        val heroGap = if (compactHero) 10.dp else 14.dp
        val strengthWidth = if (compactHero) 84.dp else 92.dp
        VibelySurfaceCard(
            cornerRadius = 30.dp,
            contentPadding = PaddingValues(horizontal = 18.dp, vertical = 17.dp)
        ) {
            Column(verticalArrangement = Arrangement.spacedBy(13.dp)) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(heroGap)
                ) {
                    ProfileHeroAvatar(
                        imageUrl = imageUrl,
                        nameAndAge = nameAndAge,
                        onEdit = onEditPhotos,
                        avatarSize = avatarSize
                    )
                    ProfileHeroIdentity(
                        modifier = Modifier.weight(1f),
                        nameAndAge = nameAndAge,
                        verified = verified,
                        premiumLabel = premiumLabel,
                        city = city,
                        compact = compactHero
                    )
                    ProfileStrengthPane(
                        modifier = Modifier.width(strengthWidth),
                        percent = completionPercent,
                        status = strengthStatus,
                        compact = compactHero
                    )
                }
                ProfileIntentionPill(
                    modifier = Modifier.fillMaxWidth(),
                    datingIntention = datingIntention
                )
            }
        }
    }
}

@Composable
private fun ProfileLocationLine(city: String, modifier: Modifier = Modifier) {
    Row(
        modifier = modifier,
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(6.dp)
    ) {
        ProfileLocationGlyph()
        Text(
            text = city,
            color = Muted,
            fontSize = 12.5.sp,
            lineHeight = 16.sp,
            maxLines = 1,
            overflow = TextOverflow.Ellipsis
        )
    }
}

@Composable
private fun ProfileStrengthPane(
    percent: Int,
    status: String,
    compact: Boolean,
    modifier: Modifier = Modifier
) {
    Column(
        modifier = modifier
            .clip(RoundedCornerShape(20.dp))
            .background(Color(0xFFF8F3FF))
            .border(1.dp, Color(0xFFE9DDFB), RoundedCornerShape(20.dp))
            .padding(horizontal = 8.dp, vertical = 8.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.spacedBy(if (compact) 5.dp else 6.dp)
    ) {
        Text(
            "Profile Strength",
            color = Muted,
            fontSize = 10.sp,
            lineHeight = 12.sp,
            textAlign = TextAlign.Center,
            fontWeight = FontWeight.SemiBold
        )
        Box(
            modifier = Modifier.size(if (compact) 48.dp else 50.dp),
            contentAlignment = Alignment.Center
        ) {
            Canvas(modifier = Modifier.matchParentSize()) {
                val stroke = 5.dp.toPx()
                drawCircle(
                    color = Color(0xFFEEE5FA),
                    style = Stroke(width = stroke)
                )
                drawArc(
                    color = Purple,
                    startAngle = -90f,
                    sweepAngle = 360f * (percent.coerceIn(0, 100) / 100f),
                    useCenter = false,
                    style = Stroke(width = stroke, cap = StrokeCap.Round)
                )
            }
            Text(
                text = "${percent.coerceIn(0, 100)}%",
                color = Ink,
                fontSize = if (compact) 11.sp else 12.sp,
                fontWeight = FontWeight.ExtraBold
            )
        }
        Text(
            text = status,
            color = Purple,
            fontSize = 11.sp,
            fontWeight = FontWeight.ExtraBold,
            maxLines = 1,
            overflow = TextOverflow.Ellipsis,
            textAlign = TextAlign.Center
        )
        Text(
            "${percent.coerceIn(0, 100)}% done",
            color = Muted,
            fontSize = 9.5.sp,
            lineHeight = 12.sp,
            textAlign = TextAlign.Center
        )
    }
}

@Composable
private fun ProfileHeroAvatar(
    imageUrl: String?,
    nameAndAge: String,
    onEdit: () -> Unit,
    avatarSize: Int
) {
    Box {
        ProfileAvatar(imageUrl, nameAndAge, sizeDp = avatarSize)
        Surface(
            modifier = Modifier
                .align(Alignment.BottomEnd)
                .size(22.dp)
                .clickable(onClick = onEdit),
            color = Color.White,
            shape = CircleShape,
            shadowElevation = 1.5.dp,
            border = BorderStroke(1.dp, Color(0xFFEADDFC))
        ) {
            Box(contentAlignment = Alignment.Center) {
                ProfileMiniCameraGlyph()
            }
        }
    }
}

@Composable
private fun ProfileHeroIdentity(
    nameAndAge: String,
    verified: Boolean,
    premiumLabel: String?,
    city: String,
    compact: Boolean,
    modifier: Modifier = Modifier
) {
    Column(
        modifier = modifier,
        verticalArrangement = Arrangement.spacedBy(6.dp)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(6.dp)
        ) {
            Text(
                text = nameAndAge,
                color = Ink,
                fontSize = if (compact) 18.sp else 19.5.sp,
                lineHeight = if (compact) 22.sp else 24.sp,
                fontWeight = FontWeight.ExtraBold,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
                modifier = Modifier.weight(1f)
            )
            if (verified) {
                ChatVerifiedTick()
            }
        }
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            ProfileLocationLine(city, modifier = Modifier.weight(1f))
            premiumLabel?.let {
                VibelyPillChip(label = it, compact = true)
            }
        }
    }
}

@Composable
private fun ProfileIntentionPill(
    datingIntention: String,
    modifier: Modifier = Modifier
) {
    Box(
        modifier = modifier
            .clip(RoundedCornerShape(20.dp))
            .background(Color(0xFFFCF7FF))
            .border(1.dp, Color(0xFFEADCFB), RoundedCornerShape(20.dp))
            .padding(horizontal = 13.dp, vertical = 9.dp)
    ) {
        Text(
            text = datingIntention,
            color = Ink,
            fontSize = 12.sp,
            lineHeight = 16.sp,
            fontWeight = FontWeight.Medium,
            maxLines = 1,
            overflow = TextOverflow.Ellipsis
        )
    }
}

@Composable
private fun ProfileActionGrid(rows: List<List<ProfileActionItem>>) {
    Column(verticalArrangement = Arrangement.spacedBy(13.dp)) {
        rows.forEach { rowItems ->
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(13.dp)
            ) {
                rowItems.forEach { item ->
                    ProfileActionCard(
                        item = item,
                        modifier = Modifier.weight(1f)
                    )
                }
            }
        }
    }
}

@Composable
private fun ProfileActionCard(item: ProfileActionItem, modifier: Modifier = Modifier) {
    VibelySurfaceCard(
        modifier = modifier
            .height(116.dp)
            .clickable(onClick = item.onClick),
        cornerRadius = 24.dp,
        contentPadding = PaddingValues(horizontal = 14.dp, vertical = 13.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .fillMaxHeight(),
            verticalArrangement = Arrangement.SpaceBetween
        ) {
            Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Box(
                        modifier = Modifier
                            .size(42.dp)
                            .clip(CircleShape)
                            .background(item.background),
                        contentAlignment = Alignment.Center
                    ) {
                        ProfileActionGlyph(
                            icon = item.icon,
                            tint = item.tint,
                            modifier = Modifier.size(20.dp)
                        )
                    }
                    Spacer(Modifier.weight(1f))
                    ProfileChevronGlyph()
                }
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(6.dp)
                ) {
                    Text(
                        text = item.title,
                        color = Ink,
                        fontSize = 14.sp,
                        lineHeight = 18.sp,
                        fontWeight = FontWeight.ExtraBold,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                        modifier = Modifier.weight(1f)
                    )
                    if (item.verified) {
                        ChatVerifiedTick()
                    }
                }
            }
            Text(
                text = item.subtitle,
                color = Muted,
                fontSize = 12.75.sp,
                lineHeight = 16.5.sp,
                maxLines = 2,
                overflow = TextOverflow.Ellipsis
            )
        }
    }
}

@Composable
private fun PromptsCarousel(prompts: List<PromptPayload>, onEdit: () -> Unit) {
    Column(verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text("Prompts", color = Ink, fontSize = 17.sp, fontWeight = FontWeight.ExtraBold, modifier = Modifier.weight(1f))
            TextButton(onClick = onEdit, contentPadding = PaddingValues(horizontal = 0.dp, vertical = 0.dp)) {
                Text("Edit", color = Purple, fontSize = 13.sp, fontWeight = FontWeight.ExtraBold)
            }
        }
        BoxWithConstraints(modifier = Modifier.fillMaxWidth()) {
            val cardWidth = if (maxWidth > 360.dp) 292.dp else maxWidth * 0.88f
            LazyRow(
                horizontalArrangement = Arrangement.spacedBy(12.dp),
                contentPadding = PaddingValues(end = 18.dp)
            ) {
                if (prompts.isEmpty()) {
                    item {
                        PromptPreviewCard(
                            modifier = Modifier.width(cardWidth),
                            prompt = "Add a prompt",
                            answer = "Let people know your vibe.",
                            empty = true,
                            onClick = onEdit
                        )
                    }
                } else {
                    items(prompts.take(6)) { prompt ->
                        PromptPreviewCard(
                            modifier = Modifier.width(cardWidth),
                            prompt = prompt.prompt,
                            answer = prompt.answer,
                            empty = false,
                            onClick = onEdit
                        )
                    }
                }
            }
        }
    }
}

@Composable
private fun PromptPreviewCard(
    modifier: Modifier = Modifier,
    prompt: String,
    answer: String,
    empty: Boolean,
    onClick: () -> Unit
) {
    Card(
        modifier = modifier.clickable(onClick = onClick),
        colors = CardDefaults.cardColors(containerColor = if (empty) Color(0xFFFFF8FC) else Color(0xFFFEF3FA)),
        shape = RoundedCornerShape(28.dp),
        border = BorderStroke(1.dp, Color(0xFFF0D9E8)),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .heightIn(min = 138.dp)
                .padding(horizontal = 16.dp, vertical = 16.dp),
            verticalArrangement = Arrangement.spacedBy(11.dp)
        ) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Text(
                    text = prompt,
                    color = if (empty) Purple else Color(0xFFC45789),
                    fontSize = 11.5.sp,
                    lineHeight = 15.sp,
                    fontWeight = FontWeight.ExtraBold,
                    modifier = Modifier.weight(1f),
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis
                )
                ProfileChevronGlyph()
            }
            Text(
                text = answer,
                color = Ink,
                fontSize = 15.sp,
                lineHeight = 22.sp,
                fontWeight = if (empty) FontWeight.Medium else FontWeight.SemiBold,
                maxLines = 5,
                overflow = TextOverflow.Ellipsis
            )
        }
    }
}

@Composable
private fun ProfilePremiumUpgradeCard(
    premiumLabel: String?,
    isPremium: Boolean,
    onOpenPremium: () -> Unit
) {
    Card(
        colors = CardDefaults.cardColors(containerColor = if (isPremium) Color(0xFFF8F2FF) else Color(0xFFF4ECFF)),
        shape = RoundedCornerShape(28.dp),
        border = BorderStroke(1.dp, Color(0xFFE7D8FB)),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.5.dp)
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp, vertical = 15.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(13.dp)
        ) {
            Box(
                modifier = Modifier
                    .size(44.dp)
                    .clip(CircleShape)
                    .background(Color.White.copy(alpha = 0.88f)),
                contentAlignment = Alignment.Center
            ) {
                Text("âœ¦", color = Purple, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
            }
            Column(
                modifier = Modifier.weight(1f),
                verticalArrangement = Arrangement.spacedBy(3.dp)
            ) {
                Text(
                    text = if (isPremium) "Vibely Premium Active" else "Upgrade to Premium",
                    color = Ink,
                    fontSize = 16.5.sp,
                    fontWeight = FontWeight.ExtraBold
                )
                Text(
                    text = if (isPremium) {
                        "${premiumLabel ?: "Premium"} plan is active on your account."
                    } else {
                        "See who likes you, unlimited likes, advanced filters & more."
                    },
                    color = Muted,
                    fontSize = 12.5.sp,
                    lineHeight = 17.sp
                )
            }
            VibelyPrimaryButton(
                label = if (isPremium) "Manage" else "Upgrade",
                compact = true,
                onClick = onOpenPremium
            )
        }
    }
}

@Composable
private fun ProfileEditGlyph() {
    Canvas(modifier = Modifier.size(15.dp)) {
        val bodyHeight = size.height * 0.16f
        val bodyLeft = size.width * 0.24f
        val bodyTop = size.height * 0.46f
        val bodyWidth = size.width * 0.46f
        val tipStartX = bodyLeft + bodyWidth
        rotate(degrees = -38f, pivot = Offset(size.width * 0.5f, size.height * 0.5f)) {
            drawRoundRect(
                color = Purple,
                topLeft = Offset(bodyLeft, bodyTop),
                size = Size(bodyWidth, bodyHeight),
                cornerRadius = CornerRadius(bodyHeight / 2f, bodyHeight / 2f)
            )
            drawRoundRect(
                color = Color(0xFFE5D4FF),
                topLeft = Offset(bodyLeft - size.width * 0.10f, bodyTop),
                size = Size(size.width * 0.11f, bodyHeight),
                cornerRadius = CornerRadius(bodyHeight / 2f, bodyHeight / 2f)
            )
            val tip = Path().apply {
                moveTo(tipStartX, bodyTop)
                lineTo(tipStartX + size.width * 0.14f, bodyTop + bodyHeight / 2f)
                lineTo(tipStartX, bodyTop + bodyHeight)
                close()
            }
            drawPath(tip, color = Purple)
        }
        drawLine(
            color = Purple.copy(alpha = 0.78f),
            start = Offset(size.width * 0.22f, size.height * 0.80f),
            end = Offset(size.width * 0.44f, size.height * 0.80f),
            strokeWidth = 1.6.dp.toPx(),
            cap = StrokeCap.Round
        )
    }
}

@Composable
private fun ProfileMiniCameraGlyph() {
    Canvas(modifier = Modifier.size(14.dp)) {
        val bodyColor = Purple
        drawRoundRect(
            color = bodyColor,
            topLeft = Offset(size.width * 0.16f, size.height * 0.30f),
            size = Size(size.width * 0.68f, size.height * 0.44f),
            cornerRadius = CornerRadius(size.width * 0.10f, size.width * 0.10f)
        )
        drawRoundRect(
            color = bodyColor,
            topLeft = Offset(size.width * 0.28f, size.height * 0.20f),
            size = Size(size.width * 0.18f, size.height * 0.12f),
            cornerRadius = CornerRadius(size.width * 0.05f, size.width * 0.05f)
        )
        drawCircle(
            color = Color.White,
            radius = size.minDimension * 0.13f,
            center = Offset(size.width * 0.50f, size.height * 0.52f)
        )
    }
}

@Composable
private fun ProfileLocationGlyph() {
    Canvas(modifier = Modifier.size(12.dp)) {
        drawCircle(color = Purple, radius = size.minDimension * 0.22f, center = Offset(size.width / 2f, size.height * 0.38f))
        drawLine(
            color = Purple,
            start = Offset(size.width / 2f, size.height * 0.48f),
            end = Offset(size.width / 2f, size.height * 0.88f),
            strokeWidth = 1.8.dp.toPx(),
            cap = StrokeCap.Round
        )
    }
}

@Composable
private fun ProfileChevronGlyph() {
    Canvas(modifier = Modifier.size(14.dp)) {
        val stroke = 1.8.dp.toPx()
        drawLine(
            color = Muted.copy(alpha = 0.84f),
            start = Offset(size.width * 0.34f, size.height * 0.22f),
            end = Offset(size.width * 0.68f, size.height * 0.50f),
            strokeWidth = stroke,
            cap = StrokeCap.Round
        )
        drawLine(
            color = Muted.copy(alpha = 0.84f),
            start = Offset(size.width * 0.34f, size.height * 0.78f),
            end = Offset(size.width * 0.68f, size.height * 0.50f),
            strokeWidth = stroke,
            cap = StrokeCap.Round
        )
    }
}

@Composable
private fun ProfileActionGlyph(
    icon: ProfileActionIcon,
    tint: Color,
    modifier: Modifier = Modifier
) {
    Canvas(modifier = modifier) {
        val w = size.width
        val h = size.height
        val stroke = 1.8.dp.toPx()

        when (icon) {
            ProfileActionIcon.Photos -> {
                drawRoundRect(
                    color = tint,
                    topLeft = Offset(w * 0.14f, h * 0.28f),
                    size = Size(w * 0.72f, h * 0.48f),
                    cornerRadius = CornerRadius(w * 0.10f, w * 0.10f)
                )
                drawRoundRect(
                    color = tint,
                    topLeft = Offset(w * 0.28f, h * 0.18f),
                    size = Size(w * 0.18f, h * 0.12f),
                    cornerRadius = CornerRadius(w * 0.05f, w * 0.05f)
                )
                drawCircle(
                    color = Color.White,
                    radius = w * 0.11f,
                    center = Offset(w * 0.50f, h * 0.52f)
                )
            }

            ProfileActionIcon.AboutMe -> {
                drawCircle(color = tint, radius = w * 0.16f, center = Offset(w * 0.50f, h * 0.30f))
                drawRoundRect(
                    color = tint,
                    topLeft = Offset(w * 0.24f, h * 0.52f),
                    size = Size(w * 0.52f, h * 0.18f),
                    cornerRadius = CornerRadius(w * 0.12f, w * 0.12f)
                )
            }

            ProfileActionIcon.Interests -> {
                val heart = Path().apply {
                    moveTo(w * 0.50f, h * 0.78f)
                    cubicTo(w * 0.16f, h * 0.52f, w * 0.16f, h * 0.22f, w * 0.38f, h * 0.22f)
                    cubicTo(w * 0.47f, h * 0.22f, w * 0.50f, h * 0.30f, w * 0.50f, h * 0.30f)
                    cubicTo(w * 0.50f, h * 0.30f, w * 0.53f, h * 0.22f, w * 0.62f, h * 0.22f)
                    cubicTo(w * 0.84f, h * 0.22f, w * 0.84f, h * 0.52f, w * 0.50f, h * 0.78f)
                    close()
                }
                drawPath(heart, color = tint)
            }

            ProfileActionIcon.Prompts -> {
                drawRoundRect(
                    color = tint,
                    topLeft = Offset(w * 0.14f, h * 0.20f),
                    size = Size(w * 0.72f, h * 0.50f),
                    cornerRadius = CornerRadius(w * 0.14f, w * 0.14f)
                )
                val tail = Path().apply {
                    moveTo(w * 0.34f, h * 0.70f)
                    lineTo(w * 0.28f, h * 0.88f)
                    lineTo(w * 0.48f, h * 0.72f)
                    close()
                }
                drawPath(tail, color = tint)
                drawCircle(color = Color.White, radius = w * 0.05f, center = Offset(w * 0.38f, h * 0.46f))
                drawCircle(color = Color.White, radius = w * 0.05f, center = Offset(w * 0.50f, h * 0.46f))
                drawCircle(color = Color.White, radius = w * 0.05f, center = Offset(w * 0.62f, h * 0.46f))
            }

            ProfileActionIcon.Verification -> {
                val shield = Path().apply {
                    moveTo(w * 0.50f, h * 0.10f)
                    lineTo(w * 0.80f, h * 0.22f)
                    lineTo(w * 0.74f, h * 0.60f)
                    quadraticBezierTo(w * 0.66f, h * 0.82f, w * 0.50f, h * 0.90f)
                    quadraticBezierTo(w * 0.34f, h * 0.82f, w * 0.26f, h * 0.60f)
                    lineTo(w * 0.20f, h * 0.22f)
                    close()
                }
                drawPath(shield, color = tint)
                drawLine(
                    color = Color.White,
                    start = Offset(w * 0.34f, h * 0.52f),
                    end = Offset(w * 0.46f, h * 0.64f),
                    strokeWidth = stroke,
                    cap = StrokeCap.Round
                )
                drawLine(
                    color = Color.White,
                    start = Offset(w * 0.46f, h * 0.64f),
                    end = Offset(w * 0.68f, h * 0.38f),
                    strokeWidth = stroke,
                    cap = StrokeCap.Round
                )
            }

            ProfileActionIcon.Premium -> {
                val crown = Path().apply {
                    moveTo(w * 0.16f, h * 0.66f)
                    lineTo(w * 0.26f, h * 0.30f)
                    lineTo(w * 0.46f, h * 0.50f)
                    lineTo(w * 0.54f, h * 0.22f)
                    lineTo(w * 0.68f, h * 0.50f)
                    lineTo(w * 0.82f, h * 0.30f)
                    lineTo(w * 0.84f, h * 0.66f)
                    close()
                }
                drawPath(crown, color = tint)
                drawRoundRect(
                    color = tint,
                    topLeft = Offset(w * 0.22f, h * 0.70f),
                    size = Size(w * 0.56f, h * 0.10f),
                    cornerRadius = CornerRadius(w * 0.04f, w * 0.04f)
                )
            }

            ProfileActionIcon.Safety -> {
                val shield = Path().apply {
                    moveTo(w * 0.50f, h * 0.12f)
                    lineTo(w * 0.78f, h * 0.24f)
                    lineTo(w * 0.72f, h * 0.58f)
                    quadraticBezierTo(w * 0.65f, h * 0.80f, w * 0.50f, h * 0.88f)
                    quadraticBezierTo(w * 0.35f, h * 0.80f, w * 0.28f, h * 0.58f)
                    lineTo(w * 0.22f, h * 0.24f)
                    close()
                }
                drawPath(shield, color = tint)
                drawLine(
                    color = Color.White,
                    start = Offset(w * 0.50f, h * 0.30f),
                    end = Offset(w * 0.50f, h * 0.55f),
                    strokeWidth = stroke,
                    cap = StrokeCap.Round
                )
                drawCircle(color = Color.White, radius = w * 0.04f, center = Offset(w * 0.50f, h * 0.66f))
            }

            ProfileActionIcon.Support -> {
                drawRoundRect(
                    color = tint,
                    topLeft = Offset(w * 0.14f, h * 0.18f),
                    size = Size(w * 0.58f, h * 0.42f),
                    cornerRadius = CornerRadius(w * 0.16f, w * 0.16f)
                )
                val tail = Path().apply {
                    moveTo(w * 0.40f, h * 0.60f)
                    lineTo(w * 0.34f, h * 0.82f)
                    lineTo(w * 0.52f, h * 0.66f)
                    close()
                }
                drawPath(tail, color = tint)
                drawCircle(
                    color = tint,
                    radius = w * 0.12f,
                    center = Offset(w * 0.74f, h * 0.34f)
                )
                val question = Path().apply {
                    moveTo(w * 0.32f, h * 0.33f)
                    quadraticTo(w * 0.32f, h * 0.24f, w * 0.44f, h * 0.24f)
                    quadraticTo(w * 0.56f, h * 0.24f, w * 0.56f, h * 0.35f)
                    quadraticTo(w * 0.56f, h * 0.42f, w * 0.48f, h * 0.46f)
                    lineTo(w * 0.45f, h * 0.48f)
                    lineTo(w * 0.45f, h * 0.54f)
                }
                drawPath(
                    path = question,
                    color = Color.White,
                    style = Stroke(width = stroke, cap = StrokeCap.Round)
                )
                drawCircle(color = Color.White, radius = w * 0.035f, center = Offset(w * 0.45f, h * 0.64f))
                drawLine(
                    color = Color.White,
                    start = Offset(w * 0.74f, h * 0.29f),
                    end = Offset(w * 0.74f, h * 0.39f),
                    strokeWidth = stroke,
                    cap = StrokeCap.Round
                )
                drawCircle(color = Color.White, radius = w * 0.03f, center = Offset(w * 0.74f, h * 0.45f))
            }

            ProfileActionIcon.Refer -> {
                drawRoundRect(
                    color = tint,
                    topLeft = Offset(w * 0.18f, h * 0.30f),
                    size = Size(w * 0.64f, h * 0.48f),
                    cornerRadius = CornerRadius(w * 0.08f, w * 0.08f)
                )
                drawLine(
                    color = Color.White,
                    start = Offset(w * 0.50f, h * 0.30f),
                    end = Offset(w * 0.50f, h * 0.78f),
                    strokeWidth = stroke,
                    cap = StrokeCap.Round
                )
                drawLine(
                    color = Color.White,
                    start = Offset(w * 0.18f, h * 0.50f),
                    end = Offset(w * 0.82f, h * 0.50f),
                    strokeWidth = stroke,
                    cap = StrokeCap.Round
                )
                drawLine(
                    color = Color.White,
                    start = Offset(w * 0.38f, h * 0.18f),
                    end = Offset(w * 0.50f, h * 0.34f),
                    strokeWidth = stroke,
                    cap = StrokeCap.Round
                )
                drawLine(
                    color = Color.White,
                    start = Offset(w * 0.62f, h * 0.18f),
                    end = Offset(w * 0.50f, h * 0.34f),
                    strokeWidth = stroke,
                    cap = StrokeCap.Round
                )
            }

            ProfileActionIcon.Settings -> {
                drawCircle(
                    color = tint,
                    radius = w * 0.16f,
                    center = Offset(w * 0.50f, h * 0.50f),
                    style = Stroke(width = stroke)
                )
                listOf(
                    Offset(w * 0.50f, h * 0.12f) to Offset(w * 0.50f, h * 0.26f),
                    Offset(w * 0.50f, h * 0.74f) to Offset(w * 0.50f, h * 0.88f),
                    Offset(w * 0.12f, h * 0.50f) to Offset(w * 0.26f, h * 0.50f),
                    Offset(w * 0.74f, h * 0.50f) to Offset(w * 0.88f, h * 0.50f),
                    Offset(w * 0.24f, h * 0.24f) to Offset(w * 0.34f, h * 0.34f),
                    Offset(w * 0.66f, h * 0.66f) to Offset(w * 0.76f, h * 0.76f),
                    Offset(w * 0.66f, h * 0.34f) to Offset(w * 0.76f, h * 0.24f),
                    Offset(w * 0.24f, h * 0.76f) to Offset(w * 0.34f, h * 0.66f)
                ).forEach { (start, end) ->
                    drawLine(color = tint, start = start, end = end, strokeWidth = stroke, cap = StrokeCap.Round)
                }
                drawCircle(color = tint, radius = w * 0.05f, center = Offset(w * 0.50f, h * 0.50f))
            }
        }
    }
}

@Composable
private fun ReferEarnEntryCard(onClick: () -> Unit) {
    Card(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick),
        colors = CardDefaults.cardColors(containerColor = Color(0xFFFAF2F8)),
        shape = RoundedCornerShape(22.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Row(
            modifier = Modifier.padding(15.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Box(
                modifier = Modifier
                    .size(42.dp)
                    .clip(CircleShape)
                    .background(PurpleSoft),
                contentAlignment = Alignment.Center
            ) {
                Text("Rs", color = Purple, fontSize = 13.sp, fontWeight = FontWeight.ExtraBold)
            }
            Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                Text("Refer & Earn", color = Ink, fontSize = 16.sp, fontWeight = FontWeight.ExtraBold)
                Text("Invite friends and earn Vibely Credits", color = Muted, fontSize = 12.sp, lineHeight = 16.sp)
            }
        }
    }
}

@Composable
private fun ReferEarnScreen(
    modifier: Modifier = Modifier,
    user: UserPayload?,
    dashboard: ReferralDashboardData?,
    loading: Boolean,
    onBack: () -> Unit,
    onRefresh: () -> Unit
) {
    val context = LocalContext.current
    var referralNotice by remember { mutableStateOf<String?>(null) }
    var referralNoticeType by remember { mutableStateOf(VibelyNoticeType.Info) }
    LaunchedEffect(referralNotice) {
        if (referralNotice != null) {
            delay(1800)
            referralNotice = null
        }
    }
    val code = dashboard?.referral_code.orEmpty()
    val displayCode = code.ifBlank { "Code unavailable" }
    val shareMessage = buildString {
        append("Join me on Vibely. Meet real people nearby. Use my invite code: ")
        append(displayCode)
        dashboard?.share_link?.takeIf { it.isNotBlank() }?.let {
            append("\n")
            append(it)
        }
    }

    Column(modifier = modifier, verticalArrangement = Arrangement.spacedBy(14.dp)) {
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            VibelyBackButton(onBack)
            LogoMark(size = 34)
            Column(Modifier.weight(1f)) {
                Text("Refer & Earn", color = Ink, fontSize = 22.sp, fontWeight = FontWeight.ExtraBold)
                Text("Share your code and track referral credits.", color = Muted, fontSize = 12.sp, lineHeight = 17.sp)
            }
        }
        VibelyNoticeHost(
            message = referralNotice,
            type = referralNoticeType,
            onDismiss = { referralNotice = null }
        )

        if (dashboard == null) {
            if (loading) {
                LoadingCard("Loading referral details...")
            } else {
                EmptyStateCard(
                    title = "Referral dashboard unavailable",
                    body = "We could not load your invite details just now. Try again in a moment.",
                    action = "Retry",
                    onAction = onRefresh
                )
            }
            return@Column
        }

        Card(colors = CardDefaults.cardColors(containerColor = Panel), shape = RoundedCornerShape(30.dp), elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)) {
            Column(Modifier.padding(18.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
                Eyebrow("Invite")
                Text("Invite friends. Earn credits.", color = Ink, fontSize = 23.sp, fontWeight = FontWeight.ExtraBold, lineHeight = 29.sp)
                Text("Earn Rs. 20 Vibely Credits for every verified friend who joins Vibely.", color = Muted, fontSize = 14.sp, lineHeight = 21.sp)
            }
        }

        Card(colors = CardDefaults.cardColors(containerColor = PurpleSoft), shape = RoundedCornerShape(26.dp), elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)) {
            Column(Modifier.padding(17.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Text("Reward rules", color = Ink, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
                Text("You get Rs. ${dashboard?.reward_amount ?: 20} credits", color = Ink, fontWeight = FontWeight.Bold)
                Text("Your friend gets Rs. ${dashboard?.friend_reward_amount ?: 20} welcome credits", color = Ink, fontWeight = FontWeight.Bold)
                Text("Reward unlocks after your friend completes onboarding and stays active for 24 hours.", color = Muted, fontSize = 13.sp, lineHeight = 19.sp)
            }
        }

        Row(horizontalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.fillMaxWidth()) {
            ReferStatCard("Total", (dashboard?.total_referrals ?: 0).toString(), Modifier.weight(1f))
            ReferStatCard("Verified", (dashboard?.verified_referrals ?: 0).toString(), Modifier.weight(1f))
        }
        Row(horizontalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.fillMaxWidth()) {
            ReferStatCard("Earned", "Rs. ${dashboard?.credits_earned ?: 0}", Modifier.weight(1f))
            ReferStatCard("Pending", "Rs. ${dashboard?.pending_credits ?: 0}", Modifier.weight(1f))
        }

        SettingsGroupCard(
            title = "Share your invite",
            subtitle = "Friends join with your code and both of you unlock Vibely Credits once they verify.",
            symbol = "R",
            accentColor = Color(0xFFFFE9F5)
        ) {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .clip(RoundedCornerShape(22.dp))
                    .background(Brush.horizontalGradient(listOf(Color(0xFFF7ECFF), Color(0xFFFFF3F8))))
                    .border(1.dp, Color(0xFFEBDCFB), RoundedCornerShape(22.dp))
                    .padding(horizontal = 16.dp, vertical = 16.dp)
            ) {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Text("Your referral code", color = Muted, fontSize = 12.sp, fontWeight = FontWeight.Bold)
                    Text(
                        displayCode,
                        color = Purple,
                        fontSize = 28.sp,
                        fontWeight = FontWeight.ExtraBold,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )
                    Text(
                        if (code.isBlank()) "Your code will appear here once everything is ready." else "Share your code or send the invite link directly to friends.",
                        color = Muted,
                        fontSize = 12.sp,
                        lineHeight = 18.sp
                    )
                }
            }
            Row(horizontalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.fillMaxWidth()) {
                VibelyPrimaryButton(
                    label = "Share invite",
                    modifier = Modifier.weight(1f),
                    loading = loading,
                    compact = true,
                    enabled = code.isNotBlank()
                ) {
                    val intent = Intent(Intent.ACTION_SEND).apply {
                        type = "text/plain"
                        putExtra(Intent.EXTRA_TEXT, shareMessage)
                    }
                    context.startActivity(Intent.createChooser(intent, "Share Vibely invite"))
                }
                VibelySecondaryButton(
                    label = "Copy code",
                    modifier = Modifier.weight(1f),
                    compact = true
                ) {
                    if (code.isBlank()) {
                        referralNoticeType = VibelyNoticeType.Loading
                        referralNotice = "Referral code is loading."
                        return@VibelySecondaryButton
                    }
                    val clipboard = context.getSystemService(Context.CLIPBOARD_SERVICE) as android.content.ClipboardManager
                    clipboard.setPrimaryClip(android.content.ClipData.newPlainText("Vibely referral code", code))
                    referralNoticeType = VibelyNoticeType.Success
                    referralNotice = "Referral code copied."
                }
            }
            if (loading) {
                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    CircularProgressIndicator(modifier = Modifier.size(18.dp), color = Purple, strokeWidth = 2.dp)
                    Text("Refreshing referral details...", color = Muted, fontSize = 12.sp)
                }
            }
        }
    }
}

@Composable
private fun ReferStatCard(title: String, value: String, modifier: Modifier = Modifier) {
    VibelySurfaceCard(
        modifier = modifier,
        containerColor = Color.White.copy(alpha = 0.84f),
        cornerRadius = 22.dp,
        contentPadding = PaddingValues(horizontal = 14.dp, vertical = 14.dp)
    ) {
        Column(
            modifier = Modifier.heightIn(min = 76.dp),
            verticalArrangement = Arrangement.spacedBy(6.dp)
        ) {
            Text(title.uppercase(), color = Muted, fontSize = 10.sp, fontWeight = FontWeight.ExtraBold, letterSpacing = 0.8.sp)
            Text(value, color = Ink, fontSize = 20.sp, fontWeight = FontWeight.ExtraBold, maxLines = 1, overflow = TextOverflow.Ellipsis)
        }
    }
}

@Composable
private fun PremiumAccountSummaryCard(
    status: SubscriptionStatusData?,
    superLikes: LikeLimitPayload?,
    onOpenPremium: () -> Unit,
    onActivateBoost: () -> Unit
) {
    val active = status?.subscription != null
    Card(
        colors = CardDefaults.cardColors(containerColor = if (active) PurpleSoft else Panel),
        shape = RoundedCornerShape(26.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Column(Modifier.padding(18.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Column(Modifier.weight(1f)) {
                    Text("Premium", color = Muted, fontSize = 13.sp)
                    Text(status?.display_name ?: "Free", color = Ink, fontSize = 20.sp, fontWeight = FontWeight.ExtraBold)
                }
                Badge(status?.premium_badge ?: if (active) "Active" else "Free")
            }
            Text("Active until: ${status?.premium_expires_at ?: status?.subscription?.end_date ?: "Not active"}", color = Muted, fontSize = 13.sp)
            if (superLikes != null && hasPremiumFeature(status, "super_likes")) {
                InfoLine("Super Likes", "${superLikes.remaining ?: 0} left this week")
            }
            if (hasPremiumFeature(status, "profile_boosts")) {
                val boosts = status?.boosts
                InfoLine("Boosts", if (boosts?.boost_active == true) "Active until ${boosts.boost_expires_at ?: "soon"}" else "${boosts?.boosts_available ?: 0} available")
                if (boosts?.boost_active != true) {
                    PrimaryButton("Activate boost", false, onActivateBoost)
                }
            }
            SecondaryButton(if (active) "Manage Premium" else "Upgrade to Vibely Premium", onOpenPremium)
        }
    }
}

@Composable
private fun ProfileCompletionBar(completion: CompletionPayload?) {
    val total = 5
    val done = (total - (completion?.missing?.size ?: total)).coerceIn(0, total)
    Column(Modifier.fillMaxWidth(), verticalArrangement = Arrangement.spacedBy(6.dp)) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Text("Profile completion", color = Ink, fontWeight = FontWeight.ExtraBold, modifier = Modifier.weight(1f))
            Text("${done * 20}%", color = Purple, fontWeight = FontWeight.ExtraBold)
        }
        Box(Modifier.fillMaxWidth().height(8.dp).clip(RoundedCornerShape(999.dp)).background(Color(0xFFE8DFD5))) {
            Box(Modifier.fillMaxWidth(done / total.toFloat()).height(8.dp).clip(RoundedCornerShape(999.dp)).background(Purple))
        }
    }
}

@Composable
private fun ProfileDetailSection(profile: ProfilePayload?) {
    Card(colors = CardDefaults.cardColors(containerColor = Panel), shape = RoundedCornerShape(26.dp), elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)) {
        Column(Modifier.padding(18.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            Eyebrow("Profile")
            InfoLine("Dating intention", profile?.dating_intention?.ifBlank { "Not set" } ?: "Not set")
            InfoLine("Discoverability", if (profile?.is_visible != false) "Visible" else "Hidden")
            if (!profile?.bio.isNullOrBlank()) Text(profile?.bio.orEmpty(), color = Ink, fontSize = 14.sp, lineHeight = 20.sp)
            InterestRow(profile?.interests ?: emptyList())
            profile?.prompts?.take(3)?.forEach { PromptCard(it.prompt, it.answer) }
        }
    }
}

@Composable
private fun InfoLine(label: String, value: String) {
    Row(Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        Text(label, color = Muted, modifier = Modifier.weight(1f), fontSize = 13.sp)
        Text(value, color = Ink, fontWeight = FontWeight.Bold, fontSize = 13.sp)
    }
}

@OptIn(ExperimentalFoundationApi::class)
@Composable
private fun ProfileEditPanel(
    user: UserPayload?,
    saving: Boolean,
    onBack: () -> Unit,
    onSaveProfile: (String, Set<String>, Map<String, String>, Boolean) -> Unit,
    onUploadPhotos: (Context, List<Uri>) -> Unit,
    onSetMainPhoto: (Int) -> Unit,
    onDeletePhoto: (Int) -> Unit,
    onMovePhoto: (Int, Int) -> Unit,
    initialSection: ProfileEditSection = ProfileEditSection.About
) {
    val context = LocalContext.current
    val profile = user?.profile
    var name by rememberSaveable(profile?.name) { mutableStateOf(profile?.name.orEmpty()) }
    var city by rememberSaveable(profile?.city) { mutableStateOf(profile?.city.orEmpty()) }
    var bio by rememberSaveable(profile?.bio) { mutableStateOf(profile?.bio.orEmpty()) }
    var intention by rememberSaveable(profile?.dating_intention) { mutableStateOf(profile?.dating_intention.orEmpty()) }
    val initialInterests = remember(profile?.interests) { profile?.interests?.toSet() ?: emptySet() }
    val initialPrompts = remember(profile?.prompts) { profile?.prompts?.associate { it.prompt to it.answer } ?: emptyMap() }
    var interests by rememberSaveable(initialInterests.joinToString()) { mutableStateOf(initialInterests) }
    var prompts by rememberSaveable(initialPrompts.values.joinToString()) { mutableStateOf(initialPrompts) }
    var showDiscardDialog by rememberSaveable { mutableStateOf(false) }
    var saveRequested by rememberSaveable { mutableStateOf(false) }
    var wasSaving by rememberSaveable { mutableStateOf(false) }
    val aboutRequester = remember { BringIntoViewRequester() }
    val photosRequester = remember { BringIntoViewRequester() }
    val interestsRequester = remember { BringIntoViewRequester() }
    val promptsRequester = remember { BringIntoViewRequester() }
    val bioChanged = bio.trim() != profile?.bio.orEmpty().trim()
    val interestsChanged = interests != initialInterests
    val promptsChanged = prompts.filterValues { it.isNotBlank() } != initialPrompts.filterValues { it.isNotBlank() }
    val hasChanges = bioChanged || interestsChanged || promptsChanged
    val promptOnly = promptsChanged && !bioChanged && !interestsChanged

    fun resetLocalChanges() {
        name = profile?.name.orEmpty()
        city = profile?.city.orEmpty()
        bio = profile?.bio.orEmpty()
        intention = profile?.dating_intention.orEmpty()
        interests = initialInterests
        prompts = initialPrompts
        saveRequested = false
    }

    fun handleBack() {
        if (hasChanges && !saving) {
            showDiscardDialog = true
        } else {
            onBack()
        }
    }

    BackHandler(onBack = ::handleBack)
    LaunchedEffect(initialSection) {
        delay(120)
        when (initialSection) {
            ProfileEditSection.About -> aboutRequester.bringIntoView()
            ProfileEditSection.Photos -> photosRequester.bringIntoView()
            ProfileEditSection.Interests -> interestsRequester.bringIntoView()
            ProfileEditSection.Prompts -> promptsRequester.bringIntoView()
        }
    }
    LaunchedEffect(saving, saveRequested) {
        if (wasSaving && !saving && saveRequested) {
            saveRequested = false
            onBack()
        }
        wasSaving = saving
    }

    val picker = rememberLauncherForActivityResult(ActivityResultContracts.PickMultipleVisualMedia(maxItems = 6)) { uris ->
        if (uris.isNotEmpty()) {
            val cachedUris = uris.mapNotNull { uri ->
                runCatching {
                    ImageUploadOptimizer.cachePickedImageUri(
                        context = context,
                        uri = uri,
                        readErrorMessage = "Could not read selected photo."
                    )
                }.getOrNull()
            }
            if (cachedUris.isNotEmpty()) {
                onUploadPhotos(context, cachedUris)
            }
        }
    }
    Box(Modifier.fillMaxSize()) {
        AccountPanelScaffold("Edit Profile", ::handleBack) {
            ReadOnlyProfileField("Name", name)
            ReadOnlyProfileField("City", city)
            ReadOnlyProfileField("Dating intention", intention)
            SettingsInfoCard("Locked details", listOf("To update name, city, or dating intention, contact support."))
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .bringIntoViewRequester(aboutRequester)
            ) {
                OutlinedTextField(modifier = Modifier.fillMaxWidth(), value = bio, onValueChange = { bio = it.take(500) }, label = { Text("Bio") }, minLines = 3, shape = RoundedCornerShape(18.dp))
            }
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .bringIntoViewRequester(photosRequester)
            ) {
                PhotoManagementSection(profile, saving, { picker.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageOnly)) }, onSetMainPhoto, onDeletePhoto, onMovePhoto)
            }
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .bringIntoViewRequester(interestsRequester)
            ) {
                EditInterestsSection(interests) { interests = it }
            }
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .bringIntoViewRequester(promptsRequester)
            ) {
                EditPromptsSection(prompts) { prompts = it }
            }
            if (hasChanges) {
                Spacer(Modifier.height(92.dp))
            }
        }
        if (hasChanges) {
            SaveProfileActionCard(
                modifier = Modifier
                    .align(Alignment.BottomCenter)
                    .navigationBarsPadding()
                    .padding(start = 20.dp, end = 20.dp, bottom = 8.dp),
                saving = saving,
                promptOnly = promptOnly,
                onUndo = { resetLocalChanges() },
                onSave = {
                    saveRequested = true
                    onSaveProfile(bio, interests, prompts.filterValues { it.isNotBlank() }, promptOnly)
                }
            )
        }
    }

    if (showDiscardDialog) {
        AlertDialog(
            onDismissRequest = { showDiscardDialog = false },
            containerColor = Panel,
            shape = RoundedCornerShape(30.dp),
            tonalElevation = 0.dp,
            title = {
                VibelyDialogHeader(
                    title = "Unsaved changes",
                    icon = "V"
                )
            },
            text = {
                VibelyDialogMessage("Save your profile changes before leaving, or discard them and go back.")
            },
            confirmButton = {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp, Alignment.End)
                ) {
                    VibelyDialogSecondaryButton(
                        label = "Stay",
                        onClick = { showDiscardDialog = false }
                    )
                    VibelyDialogSecondaryButton(
                        label = "Discard",
                        danger = true,
                        onClick = {
                            showDiscardDialog = false
                            resetLocalChanges()
                            onBack()
                        }
                    )
                    VibelyDialogPrimaryButton(
                        label = "Save",
                        onClick = {
                            showDiscardDialog = false
                            saveRequested = true
                            onSaveProfile(bio, interests, prompts.filterValues { it.isNotBlank() }, promptOnly)
                        }
                    )
                }
            },
            dismissButton = {}
        )
    }
}

@Composable
private fun ReadOnlyProfileField(label: String, value: String) {
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(18.dp))
            .background(Color.White.copy(alpha = .52f))
            .border(1.dp, Color(0xFFE7DFD6), RoundedCornerShape(18.dp))
            .padding(horizontal = 14.dp, vertical = 12.dp),
        verticalArrangement = Arrangement.spacedBy(4.dp)
    ) {
        Text(label, color = Muted, fontSize = 12.sp, fontWeight = FontWeight.Bold)
        Text(value.ifBlank { "Not set" }, color = Ink, fontSize = 15.sp, fontWeight = FontWeight.ExtraBold)
        Text("To update this, contact support.", color = Muted, fontSize = 11.sp)
    }
}

@Composable
private fun SaveProfileActionCard(modifier: Modifier = Modifier, saving: Boolean, promptOnly: Boolean, onUndo: () -> Unit, onSave: () -> Unit) {
    Card(modifier = modifier.widthIn(max = 316.dp), colors = CardDefaults.cardColors(containerColor = Color(0xFFFFFDFA)), shape = RoundedCornerShape(22.dp), elevation = CardDefaults.cardElevation(defaultElevation = 9.dp)) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .clip(RoundedCornerShape(22.dp))
                .border(1.dp, Color(0xFFE0D2FF), RoundedCornerShape(22.dp))
                .background(Brush.horizontalGradient(listOf(Color(0xFFFFFDFA), Color(0xFFF8F2FF))))
                .padding(horizontal = 10.dp, vertical = 8.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            TextButton(
                enabled = !saving,
                onClick = onUndo,
                contentPadding = PaddingValues(horizontal = 10.dp, vertical = 0.dp),
                modifier = Modifier
                    .weight(1f)
                    .height(38.dp)
            ) {
                Text(
                    if (promptOnly) "Undo prompt" else "Unsaved changes",
                    color = Ink,
                    fontWeight = FontWeight.ExtraBold,
                    fontSize = 12.sp,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )
            }
            Button(
                modifier = Modifier.height(36.dp),
                enabled = !saving,
                onClick = onSave,
                shape = RoundedCornerShape(999.dp),
                colors = ButtonDefaults.buttonColors(containerColor = Purple, contentColor = Color.White),
                contentPadding = PaddingValues(horizontal = 18.dp, vertical = 0.dp)
            ) {
                if (saving) {
                    CircularProgressIndicator(modifier = Modifier.size(16.dp), color = Color.White, strokeWidth = 2.dp)
                } else {
                    Text("Save", fontWeight = FontWeight.ExtraBold, fontSize = 12.sp)
                }
            }
        }
    }
}

@Composable
private fun PhotoManagementSection(profile: ProfilePayload?, saving: Boolean, onAdd: () -> Unit, onSetMainPhoto: (Int) -> Unit, onDeletePhoto: (Int) -> Unit, onMovePhoto: (Int, Int) -> Unit) {
    Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text("Photos", color = Ink, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
        profile?.photos.orEmpty().forEachIndexed { index, photo ->
            Card(colors = CardDefaults.cardColors(containerColor = Color.White.copy(alpha = .58f)), shape = RoundedCornerShape(20.dp)) {
                Row(Modifier.fillMaxWidth().padding(10.dp), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    ProfileAvatar(photoDisplayUrl(photo), "Photo")
                    Column(Modifier.weight(1f)) {
                        Text(if (photo.is_primary) "Main photo" else "Photo ${index + 1}", color = Ink, fontWeight = FontWeight.ExtraBold)
                        Text(photo.moderation_status, color = Muted, fontSize = 12.sp)
                    }
                    Text("Up", color = Purple, modifier = Modifier.clickable(enabled = index > 0 && !saving) { onMovePhoto(photo.id, -1) }, fontWeight = FontWeight.Bold)
                    Text("Main", color = Purple, modifier = Modifier.clickable(enabled = !photo.is_primary && !saving) { onSetMainPhoto(photo.id) }, fontWeight = FontWeight.Bold)
                    Text("Remove", color = Color(0xFF9A3B4F), modifier = Modifier.clickable(enabled = !saving) { onDeletePhoto(photo.id) }, fontWeight = FontWeight.Bold)
                }
            }
        }
        SecondaryButton("Add photo", onAdd)
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun EditInterestsSection(selected: Set<String>, onChange: (Set<String>) -> Unit) {
    val options = listOf("Coffee", "Films", "Travel", "Books", "Fitness", "Live music", "Food", "Art", "Startups", "Outdoors", "Gaming", "Wellness")
    var local by rememberSaveable(selected.joinToString()) { mutableStateOf(selected) }
    LaunchedEffect(local) { onChange(local) }
    Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text("Interests", color = Ink, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
        FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            options.forEach { item ->
                val active = item in local
                Text(item, color = if (active) Purple else Ink, fontWeight = FontWeight.Bold, modifier = Modifier.clip(RoundedCornerShape(999.dp)).background(if (active) PurpleSoft else Color.White.copy(alpha = .58f)).border(1.dp, if (active) Purple else Color(0xFFE7DFD6), RoundedCornerShape(999.dp)).clickable { local = if (active) local - item else local + item }.padding(horizontal = 12.dp, vertical = 8.dp))
            }
        }
    }
}

@Composable
private fun EditPromptsSection(values: Map<String, String>, onChange: (Map<String, String>) -> Unit) {
    val options = listOf("My perfect Sunday is...", "I'll fall for you if...", "Green flag I look for...")
    var local by rememberSaveable(values.values.joinToString()) { mutableStateOf(values) }
    LaunchedEffect(local) { onChange(local) }
    Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text("Prompts", color = Ink, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
        options.forEach { prompt -> PremiumPromptAnswerCard(prompt, local[prompt].orEmpty()) { answer -> local = local + (prompt to answer) } }
    }
}

@Composable
private fun SettingsPanel(
    user: UserPayload?,
    subscriptionStatus: SubscriptionStatusData?,
    superLikes: LikeLimitPayload?,
    notificationSettings: NotificationSettingsPayload,
    onBack: () -> Unit,
    onSavePrivacy: (Boolean) -> Unit,
    onSaveNotifications: (NotificationSettingsPayload) -> Unit,
    onOpenPremium: () -> Unit,
    onActivateBoost: () -> Unit,
    onOpenSupport: () -> Unit,
    onDeleteAccount: () -> Unit,
    onLogout: () -> Unit
) {
    var visible by rememberSaveable(user?.profile?.is_visible) { mutableStateOf(user?.profile?.is_visible != false) }
    var pushEnabled by rememberSaveable(notificationSettings.push_enabled) { mutableStateOf(notificationSettings.push_enabled) }
    var newMatches by rememberSaveable(notificationSettings.new_matches) { mutableStateOf(notificationSettings.new_matches) }
    var newMessages by rememberSaveable(notificationSettings.new_messages) { mutableStateOf(notificationSettings.new_messages) }
    var likes by rememberSaveable(notificationSettings.likes) { mutableStateOf(notificationSettings.likes) }
    var promotions by rememberSaveable(notificationSettings.promotions) { mutableStateOf(notificationSettings.promotions) }
    var showLogoutDialog by rememberSaveable { mutableStateOf(false) }
    var showDeleteDialog by rememberSaveable { mutableStateOf(false) }
    LaunchedEffect(notificationSettings) {
        pushEnabled = notificationSettings.push_enabled
        newMatches = notificationSettings.new_matches
        newMessages = notificationSettings.new_messages
        likes = notificationSettings.likes
        promotions = notificationSettings.promotions
    }
    fun saveNotificationState(
        nextPushEnabled: Boolean = pushEnabled,
        nextNewMatches: Boolean = newMatches,
        nextNewMessages: Boolean = newMessages,
        nextLikes: Boolean = likes,
        nextPromotions: Boolean = promotions
    ) {
        pushEnabled = nextPushEnabled
        newMatches = nextNewMatches
        newMessages = nextNewMessages
        likes = nextLikes
        promotions = nextPromotions
        onSaveNotifications(
            NotificationSettingsPayload(
                new_matches = nextNewMatches,
                new_messages = nextNewMessages,
                likes = nextLikes,
                promotions = nextPromotions,
                push_enabled = nextPushEnabled
            )
        )
    }
    AccountPanelScaffold(
        title = "Settings",
        onBack = onBack,
        subtitle = "Privacy, alerts, support, and account actions for this device."
    ) {
        SettingsGroupCard(
            title = "Account",
            subtitle = "Your core Vibely India details and visibility controls.",
            symbol = "A"
        ) {
            SettingsValueRow("Email", user?.email ?: "Google linked")
            SettingsValueRow("Phone", user?.phone ?: "Not added")
            SettingsToggleCard(
                section = "Privacy",
                title = "Profile visibility",
                body = "Hide your profile temporarily without losing your account.",
                checked = visible
            ) {
                visible = it
                onSavePrivacy(it)
            }
            Text(
                "Need to change email, phone, or password? Vibely Support can help.",
                color = Muted,
                fontSize = 12.sp,
                lineHeight = 18.sp
            )
        }
        SettingsGroupCard(
            title = "Notifications",
            subtitle = "Choose which moments deserve a gentle nudge.",
            symbol = "N"
        ) {
            SettingsToggleCard("Master", "Push notifications", "Main switch for all Vibely alerts.", pushEnabled) {
                saveNotificationState(nextPushEnabled = it)
            }
            SettingsToggleCard("Activity", "New matches", "Know when the vibe is mutual.", newMatches) {
                saveNotificationState(nextNewMatches = it)
            }
            SettingsToggleCard("Activity", "New messages", "Stay updated when a match replies.", newMessages) {
                saveNotificationState(nextNewMessages = it)
            }
            SettingsToggleCard("Activity", "Likes", "Get updates when someone likes your profile.", likes) {
                saveNotificationState(nextLikes = it)
            }
            SettingsToggleCard("Updates", "Promotions", "Premium, billing, and launch updates.", promotions) {
                saveNotificationState(nextPromotions = it)
            }
            Text(
                "Changes save as soon as you adjust a toggle.",
                color = Muted,
                fontSize = 12.sp,
                lineHeight = 17.sp
            )
        }
        PremiumAccountSummaryCard(subscriptionStatus, superLikes, onOpenPremium, onActivateBoost)
        SettingsGroupCard(
            title = "Subscription",
            subtitle = "Check your current plan and premium access.",
            symbol = "V"
        ) {
            SettingsValueRow("Current plan", subscriptionStatus?.display_name ?: user?.premium_plan ?: "Free")
            SettingsValueRow("Active until", subscriptionStatus?.subscription?.end_date ?: user?.premium_until ?: "Not active")
            VibelySecondaryButton(
                label = "Manage Premium",
                modifier = Modifier.fillMaxWidth(),
                compact = true,
                onClick = onOpenPremium
            )
        }
        SettingsGroupCard(
            title = "Support",
            subtitle = "Get help with access, safety, notifications, or premium questions.",
            symbol = "S"
        ) {
            SettingsValueRow("Chat", "Talk with Vibely Support directly from the app.")
            SettingsValueRow("Response", "Replies usually come back quickly during active hours.")
            VibelyPrimaryButton(
                label = "Open Support Chat",
                modifier = Modifier.fillMaxWidth(),
                compact = true,
                onClick = onOpenSupport
            )
        }
        SettingsGroupCard(
            title = "Danger zone",
            subtitle = "Protected actions that always ask for confirmation first.",
            symbol = "!",
            accentColor = Color(0xFFFFE8EE)
        ) {
            Text(
                "Logging out affects only this device. Deleting your account permanently removes your Vibely profile.",
                color = Muted,
                fontSize = 12.sp,
                lineHeight = 18.sp
            )
            VibelySecondaryButton(
                label = "Log out",
                modifier = Modifier.fillMaxWidth(),
                compact = true,
                danger = true,
                onClick = { showLogoutDialog = true }
            )
            VibelySecondaryButton(
                label = "Delete account",
                modifier = Modifier.fillMaxWidth(),
                compact = true,
                danger = true,
                onClick = { showDeleteDialog = true }
            )
        }
    }

    if (showLogoutDialog) {
        AlertDialog(
            onDismissRequest = { showLogoutDialog = false },
            containerColor = Panel,
            shape = RoundedCornerShape(30.dp),
            tonalElevation = 0.dp,
            title = { VibelyDialogHeader(title = "Log out", icon = "L") },
            text = { VibelyDialogMessage("You will be signed out on this device and can log back in whenever you want.") },
            confirmButton = {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp, Alignment.End)
                ) {
                    VibelyDialogSecondaryButton(label = "Stay", onClick = { showLogoutDialog = false })
                    VibelyDialogPrimaryButton(
                        label = "Log out",
                        onClick = {
                            showLogoutDialog = false
                            onLogout()
                        }
                    )
                }
            },
            dismissButton = {}
        )
    }

    if (showDeleteDialog) {
        AlertDialog(
            onDismissRequest = { showDeleteDialog = false },
            containerColor = Panel,
            shape = RoundedCornerShape(30.dp),
            tonalElevation = 0.dp,
            title = { VibelyDialogHeader(title = "Delete account", icon = "!", tone = Color(0xFFD6578E)) },
            text = { VibelyDialogMessage("This permanently removes your Vibely account after confirmation. You will be logged out immediately.") },
            confirmButton = {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp, Alignment.End)
                ) {
                    VibelyDialogSecondaryButton(label = "Cancel", onClick = { showDeleteDialog = false })
                    VibelyDialogPrimaryButton(
                        label = "Delete account",
                        danger = true,
                        onClick = {
                            showDeleteDialog = false
                            onDeleteAccount()
                        }
                    )
                }
            },
            dismissButton = {}
        )
    }
}

@OptIn(ExperimentalFoundationApi::class)
@Composable
private fun SafetyCenterPanel(
    blockedUsers: List<BlockedUserPayload>,
    loading: Boolean,
    onBack: () -> Unit,
    onRefresh: () -> Unit,
    onUnblockUser: (Int) -> Unit,
    onOpenVerification: () -> Unit,
    onOpenSettings: () -> Unit,
    onOpenSupport: () -> Unit
) {
    val blockedUsersRequester = remember { BringIntoViewRequester() }
    val coroutineScope = rememberCoroutineScope()
    AccountPanelScaffold(
        title = "Safety Center",
        onBack = onBack,
        subtitle = "Stay protected, stay in control, and reach support fast."
    ) {
        SettingsGroupCard(
            title = "Your safety comes first",
            subtitle = "Verification, privacy controls, and support all live here so your experience stays calm and trusted.",
            symbol = "S"
        ) {
            Text(
                "Use this space to manage who can see you, review blocked users, and quickly reach Vibely India Support if something feels off.",
                color = Muted,
                fontSize = 13.sp,
                lineHeight = 19.sp
            )
        }
        SafetyActionCard(
            glyph = "V",
            title = "Verification",
            eyebrow = "Identity",
            lines = listOf(
                "Finish your verification so people can trust your profile at a glance.",
                "Your verified badge appears once the review is approved."
            ),
            statusLabel = "Action",
            actionLabel = "Open verification",
            onAction = onOpenVerification
        )
        SafetyActionCard(
            glyph = "P",
            title = "Privacy settings",
            eyebrow = "Control",
            lines = listOf(
                "Manage profile visibility and notification preferences from account settings.",
                "Hide your profile anytime without losing your account."
            ),
            statusLabel = "Manage",
            actionLabel = "Open settings",
            onAction = onOpenSettings
        )
        SafetyActionCard(
            glyph = "B",
            title = "Blocked users",
            eyebrow = "Review",
            lines = listOf(
                "Blocked people stay hidden from Discover and can no longer message you.",
                "Open the list below to review or unblock someone."
            ),
            statusLabel = if (blockedUsers.isEmpty()) "Refresh" else "${blockedUsers.size} blocked",
            actionLabel = if (blockedUsers.isEmpty()) "Refresh blocked users" else "View blocked users",
            onAction = {
                onRefresh()
                coroutineScope.launch {
                    blockedUsersRequester.bringIntoView()
                }
            }
        )
        SafetyActionCard(
            glyph = "R",
            title = "Report & Block",
            eyebrow = "Take action",
            lines = listOf(
                "Open the three-dot menu in chat or discover.",
                "Report suspicious, abusive, fake, underage, or spam behavior.",
                "Block instantly when you do not want contact."
            ),
            statusLabel = "In chat",
            footerNote = "Reporting is available from Discover cards and chat menus."
        )
        SafetyActionCard(
            glyph = "G",
            title = "Community Guidelines",
            eyebrow = "Respect",
            lines = listOf(
                "18+ only.",
                "Use your real photos and honest profile details.",
                "Keep conversations respectful and consent-first."
            ),
            statusLabel = "Info",
            footerNote = "Detailed in-app guidelines will appear here in a future update."
        )
        SafetyActionCard(
            glyph = "T",
            title = "Dating Safety Tips",
            eyebrow = "Meet smart",
            lines = listOf(
                "Only share what feels comfortable.",
                "Keep early conversations inside Vibely.",
                "Meet in public places when you are ready."
            ),
            statusLabel = "Guide"
        )
        SafetyActionCard(
            glyph = "?",
            title = "Need help?",
            eyebrow = "Support",
            lines = listOf(
                "Chat with Vibely Support for safety help, reporting questions, or account access issues."
            ),
            statusLabel = "Live",
            actionLabel = "Open support chat",
            onAction = onOpenSupport
        )
        SafetySettingsSection(
            blockedUsers = blockedUsers,
            loading = loading,
            onRefresh = onRefresh,
            onUnblockUser = onUnblockUser,
            modifier = Modifier.bringIntoViewRequester(blockedUsersRequester)
        )
        SettingsGroupCard(
            title = "Support access",
            subtitle = "Need help with safety, account access, or reporting questions?",
            symbol = "H"
        ) {
            VibelyPrimaryButton(
                label = "Open Vibely Support",
                modifier = Modifier.fillMaxWidth(),
                compact = true,
                onClick = onOpenSupport
            )
        }
    }
}

@Composable
private fun SafetyActionCard(
    glyph: String,
    title: String,
    eyebrow: String,
    lines: List<String>,
    statusLabel: String? = null,
    actionLabel: String? = null,
    onAction: (() -> Unit)? = null,
    footerNote: String? = null
) {
    VibelySurfaceCard(
        cornerRadius = 24.dp,
        contentPadding = PaddingValues(16.dp)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.Top,
            horizontalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Box(
                modifier = Modifier
                    .size(42.dp)
                    .clip(CircleShape)
                    .background(PurpleSoft),
                contentAlignment = Alignment.Center
            ) {
                Text(glyph.take(1), color = Purple, fontSize = 15.sp, fontWeight = FontWeight.ExtraBold)
            }
            Column(
                modifier = Modifier.weight(1f),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                Text(eyebrow.uppercase(), color = Purple, fontSize = 10.sp, fontWeight = FontWeight.ExtraBold, letterSpacing = 1.sp)
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    Text(title, color = Ink, fontSize = 17.sp, fontWeight = FontWeight.ExtraBold, modifier = Modifier.weight(1f))
                    statusLabel?.let { MiniBadge(it) }
                }
                lines.firstOrNull()?.let {
                    Text(it, color = Muted, fontSize = 13.sp, lineHeight = 19.sp)
                }
                lines.drop(1).forEach { line ->
                    Row(
                        verticalAlignment = Alignment.Top,
                        horizontalArrangement = Arrangement.spacedBy(8.dp)
                    ) {
                        Box(
                            modifier = Modifier
                                .padding(top = 6.dp)
                                .size(6.dp)
                                .clip(CircleShape)
                                .background(Color(0xFFE3D6FA))
                        )
                        Text(line, color = Muted, fontSize = 12.sp, lineHeight = 18.sp, modifier = Modifier.weight(1f))
                    }
                }
                footerNote?.let {
                    Text(it, color = Muted, fontSize = 12.sp, lineHeight = 17.sp)
                }
                if (!actionLabel.isNullOrBlank() && onAction != null) {
                    VibelySecondaryButton(
                        label = actionLabel,
                        modifier = Modifier.fillMaxWidth(),
                        compact = true,
                        onClick = onAction
                    )
                }
            }
        }
    }
}

@Composable
private fun AccountPanelScaffold(
    title: String,
    onBack: () -> Unit,
    subtitle: String? = null,
    content: @Composable ColumnScope.() -> Unit
) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(bottom = 28.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            VibelyBackButton(onClick = onBack)
            Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                Eyebrow("Account")
                Text(title, color = Ink, fontSize = 24.sp, fontWeight = FontWeight.ExtraBold)
                if (!subtitle.isNullOrBlank()) {
                    Text(subtitle, color = Muted, fontSize = 12.sp, lineHeight = 18.sp)
                }
            }
        }
        Card(
            colors = CardDefaults.cardColors(containerColor = Panel),
            shape = RoundedCornerShape(30.dp),
            border = BorderStroke(1.dp, Color(0xFFECE2FB)),
            elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
        ) {
            Column(
                Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 18.dp, vertical = 18.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp),
                content = content
            )
        }
    }
}

private fun photoDisplayUrl(photo: PhotoPayload?): String? {
    return photo?.thumbnail_url?.takeIf { it.isNotBlank() }
        ?: photo?.url?.takeIf { it.isNotBlank() }
}

@Composable
private fun SettingsGroupCard(
    title: String,
    subtitle: String? = null,
    symbol: String,
    accentColor: Color = PurpleSoft,
    modifier: Modifier = Modifier,
    content: @Composable ColumnScope.() -> Unit
) {
    VibelySurfaceCard(modifier = modifier, cornerRadius = 26.dp, contentPadding = PaddingValues(16.dp)) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.Top,
            horizontalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Box(
                modifier = Modifier
                    .size(40.dp)
                    .clip(CircleShape)
                    .background(accentColor),
                contentAlignment = Alignment.Center
            ) {
                Text(symbol.take(1), color = Purple, fontSize = 15.sp, fontWeight = FontWeight.ExtraBold)
            }
            Column(
                modifier = Modifier.weight(1f),
                verticalArrangement = Arrangement.spacedBy(4.dp)
            ) {
                Text(title, color = Ink, fontSize = 17.sp, fontWeight = FontWeight.ExtraBold)
                if (!subtitle.isNullOrBlank()) {
                    Text(subtitle, color = Muted, fontSize = 12.sp, lineHeight = 18.sp)
                }
            }
        }
        content()
    }
}

@Composable
private fun SettingsValueRow(label: String, value: String) {
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(18.dp))
            .background(Color.White.copy(alpha = 0.72f))
            .border(1.dp, Color(0xFFF0E7FB), RoundedCornerShape(18.dp))
            .padding(horizontal = 14.dp, vertical = 12.dp),
        verticalArrangement = Arrangement.spacedBy(4.dp)
    ) {
        Text(label.uppercase(), color = Muted, fontSize = 10.sp, fontWeight = FontWeight.ExtraBold, letterSpacing = 0.8.sp)
        Text(value.ifBlank { "Not available" }, color = Ink, fontSize = 14.sp, lineHeight = 19.sp, fontWeight = FontWeight.SemiBold)
    }
}

@Composable
private fun SettingsInfoCard(title: String, lines: List<String>) {
    Column(
        Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(20.dp))
            .background(Color.White.copy(alpha = .78f))
            .border(1.dp, Color(0xFFECE1FB), RoundedCornerShape(20.dp))
            .padding(14.dp),
        verticalArrangement = Arrangement.spacedBy(6.dp)
    ) {
        Text(title, color = Ink, fontSize = 15.sp, fontWeight = FontWeight.ExtraBold)
        lines.forEach { Text(it, color = Muted, fontSize = 12.sp, lineHeight = 18.sp) }
    }
}

@Composable
private fun SettingsToggleCard(section: String, title: String, body: String, checked: Boolean, onChange: (Boolean) -> Unit) {
    Row(
        Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(20.dp))
            .background(Color.White.copy(alpha = 0.74f))
            .border(1.dp, Color(0xFFEEE5FC), RoundedCornerShape(20.dp))
            .padding(horizontal = 14.dp, vertical = 13.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Text(section.uppercase(), color = Purple, fontSize = 10.sp, fontWeight = FontWeight.ExtraBold, letterSpacing = 0.9.sp)
            Text(title, color = Ink, fontSize = 14.sp, lineHeight = 18.sp, fontWeight = FontWeight.ExtraBold)
            Text(body, color = Muted, fontSize = 12.sp, lineHeight = 17.sp)
        }
        Switch(
            checked = checked,
            onCheckedChange = onChange,
            colors = SwitchDefaults.colors(
                checkedThumbColor = Color.White,
                checkedTrackColor = Purple,
                uncheckedThumbColor = Color.White,
                uncheckedTrackColor = Color(0xFFE3DAD2),
                uncheckedBorderColor = Color.Transparent,
                checkedBorderColor = Color.Transparent
            )
        )
    }
}

@OptIn(ExperimentalFoundationApi::class)
@Composable
private fun SafetySettingsSection(
    blockedUsers: List<BlockedUserPayload>,
    loading: Boolean,
    onRefresh: () -> Unit,
    onUnblockUser: (Int) -> Unit,
    modifier: Modifier = Modifier
) {
    SettingsGroupCard(
        title = "Blocked users",
        subtitle = "People you block stay hidden from Discover and can no longer message you.",
        symbol = "B",
        accentColor = Color(0xFFF7ECFF),
        modifier = modifier
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(10.dp)
        ) {
            Text(
                if (blockedUsers.isEmpty()) "No blocked profiles right now." else "${blockedUsers.size} blocked ${if (blockedUsers.size == 1) "profile" else "profiles"}",
                color = Muted,
                fontSize = 12.sp,
                modifier = Modifier.weight(1f)
            )
            if (loading) {
                CircularProgressIndicator(modifier = Modifier.size(18.dp), color = Purple, strokeWidth = 2.dp)
            } else {
                VibelySecondaryButton(
                    label = "Refresh",
                    compact = true,
                    onClick = onRefresh
                )
            }
        }
        if (blockedUsers.isEmpty()) {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .clip(RoundedCornerShape(18.dp))
                    .background(Color(0xFFF9F4FF))
                    .border(1.dp, Color(0xFFEEE3FD), RoundedCornerShape(18.dp))
                    .padding(horizontal = 14.dp, vertical = 16.dp)
            ) {
                Text("No blocked users yet. If you block someone, they will appear here for quick review.", color = Muted, fontSize = 12.sp, lineHeight = 18.sp)
            }
        } else {
            blockedUsers.forEach { blocked ->
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    modifier = Modifier
                        .fillMaxWidth()
                        .clip(RoundedCornerShape(18.dp))
                        .background(Color.White.copy(alpha = 0.72f))
                        .border(1.dp, Color(0xFFF0E7FB), RoundedCornerShape(18.dp))
                        .padding(horizontal = 12.dp, vertical = 10.dp),
                    horizontalArrangement = Arrangement.spacedBy(10.dp)
                ) {
                    ProfileAvatar(blocked.image_url, blocked.name, sizeDp = 46)
                    Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                        Text(blocked.name, color = Ink, fontSize = 14.sp, maxLines = 1, overflow = TextOverflow.Ellipsis, fontWeight = FontWeight.Bold)
                        Text(blocked.city.ifBlank { "Unknown city" }, color = Muted, fontSize = 12.sp)
                    }
                    VibelySecondaryButton(
                        label = "Unblock",
                        compact = true,
                        enabled = !loading,
                        onClick = { onUnblockUser(blocked.user_id) }
                    )
                }
            }
        }
    }
}

@Composable
private fun ScreenFrame(content: @Composable ColumnScope.() -> Unit) {
    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(
                Brush.verticalGradient(
                    colors = listOf(Color(0xFFEFE9FF), Warm, Color(0xFFF7EFE9))
                )
            )
            .padding(horizontal = 26.dp, vertical = 28.dp)
    ) {
        Column(
            modifier = Modifier.fillMaxSize(),
            content = content
        )
    }
}

@Composable
private fun LogoMark(size: Int) {
    Image(
        painter = painterResource(id = R.drawable.vibely_brand_logo),
        contentDescription = "Vibely logo",
        modifier = Modifier.size(size.dp),
        contentScale = ContentScale.Fit
    )
}

@Composable
private fun Eyebrow(text: String) {
    Text(
        text.uppercase(),
        color = Purple,
        fontSize = 13.sp,
        fontWeight = FontWeight.ExtraBold
    )
}

@Composable
private fun PrimaryButton(label: String, loading: Boolean, onClick: () -> Unit) {
    VibelyPrimaryButton(
        label = label,
        loading = loading,
        modifier = Modifier.fillMaxWidth(),
        onClick = onClick
    )
}

@Composable
private fun SecondaryButton(label: String, onClick: () -> Unit, danger: Boolean = false) {
    VibelySecondaryButton(
        label = label,
        modifier = Modifier.fillMaxWidth(),
        danger = danger,
        onClick = onClick
    )
}

@Composable
private fun InputField(
    label: String,
    value: String,
    onChange: (String) -> Unit,
    keyboardType: KeyboardType = KeyboardType.Text,
    isPassword: Boolean = false
) {
    OutlinedTextField(
        modifier = Modifier.fillMaxWidth(),
        value = value,
        onValueChange = onChange,
        label = { Text(label) },
        singleLine = true,
        keyboardOptions = KeyboardOptions(keyboardType = keyboardType),
        visualTransformation = if (isPassword) PasswordVisualTransformation() else androidx.compose.ui.text.input.VisualTransformation.None,
        shape = RoundedCornerShape(18.dp)
    )
}

private fun formatDobForDisplay(value: String): String {
    return runCatching {
        LocalDate.parse(value).format(DateTimeFormatter.ofPattern("dd/MM/yyyy"))
    }.getOrDefault(value)
}

private fun ageFromIsoDob(value: String): Int? {
    if (value.isBlank()) return null
    return runCatching {
        java.time.Period.between(LocalDate.parse(value), LocalDate.now()).years
    }.getOrNull()
}

private fun isValidCityInput(value: String): Boolean {
    val clean = value.trim().replace(Regex("\\s+"), " ")
    if (clean.length !in 2..80) return false
    if (clean.all { it.isDigit() }) return false
    if (clean.none { it.isLetter() }) return false
    return clean.all { it.isLetter() || it.isWhitespace() || it == '-' || it == '\'' || it == '.' }
}

private fun normalizeIndianMobileDigits(value: String): String {
    val digits = value.filter { it in '0'..'9' }
    val nationalNumber = when {
        digits.length > 10 && digits.startsWith("91") -> digits.drop(2)
        digits.length > 10 && digits.startsWith("0") -> digits.drop(1)
        else -> digits
    }
    return nationalNumber.take(10)
}

private fun autoCapitalizeNameCity(value: String): String {
    return value.replace(Regex("(^|[\\s.'-])([a-z])")) { match ->
        match.groupValues[1] + match.groupValues[2].uppercase()
    }
}

private fun createSelfieCaptureUri(context: Context): Uri {
    val selfieDir = File(context.cacheDir, "selfies").apply { mkdirs() }
    val selfieFile = File.createTempFile("vibely-selfie-", ".jpg", selfieDir)
    return FileProvider.getUriForFile(
        context,
        "${context.packageName}.fileprovider",
        selfieFile
    )
}

private fun createChatCaptureUri(context: Context): Uri {
    val chatDir = File(context.cacheDir, "chat-media").apply { mkdirs() }
    val photoFile = File.createTempFile("vibely-chat-", ".jpg", chatDir)
    return FileProvider.getUriForFile(
        context,
        "${context.packageName}.fileprovider",
        photoFile
    )
}

private fun createVoiceNoteFile(context: Context): File {
    val voiceDir = File(context.cacheDir, "voice-notes").apply { mkdirs() }
    return File.createTempFile("vibely-voice-", ".m4a", voiceDir)
}

private fun formatVoiceDuration(seconds: Int): String {
    val safe = seconds.coerceAtLeast(0)
    val minutes = safe / 60
    val remaining = safe % 60
    return "%d:%02d".format(minutes, remaining)
}

private fun mediaUrl(url: String?): String? {
    val raw = url?.trim()?.replace("\\", "/") ?: return null
    if (raw.isBlank()) return null
    if (raw.startsWith("content://") || raw.startsWith("file://")) {
        return raw
    }
    if (raw.matches(Regex("^[A-Za-z]:/.*")) || raw.startsWith("/storage/") || raw.startsWith("/data/")) {
        return File(raw).toURI().toString()
    }

    val base = Uri.parse(BuildConfig.API_BASE_URL)
    val origin = "${base.scheme}://${base.encodedAuthority}"
    val appRoot = BuildConfig.API_BASE_URL
        .substringBefore("/api/")
        .substringBeforeLast("/api", BuildConfig.API_BASE_URL.substringBefore("/api/"))
        .trimEnd('/')

    fun fixMediaPath(path: String): String {
        val clean = path.trim().replace("\\", "/")
        return clean
            .replaceFirst("/api/uploads/", "/uploads/")
            .replaceFirst("/api/storage/", "/storage/")
            .removePrefix("api/uploads/")
            .removePrefix("api/storage/")
            .removePrefix("api/")
            .trimStart('/')
    }

    if (raw.startsWith("http://") || raw.startsWith("https://")) {
        val parsed = Uri.parse(raw)
        val fixedPath = parsed.encodedPath
            ?.replaceFirst("/api/uploads/", "/uploads/")
            ?.replaceFirst("/api/storage/", "/storage/")
        val mediaPath = fixedPath?.trimStart('/')
        return if (mediaPath != null && (mediaPath.startsWith("uploads/") || mediaPath.startsWith("storage/"))) {
            "$origin/$mediaPath"
        } else {
            raw
        }
    }

    if (raw.startsWith("//")) {
        return "${base.scheme}:$raw"
    }

    val fixedPath = fixMediaPath(raw)
    return if (raw.startsWith("/")) {
        "$origin/$fixedPath"
    } else {
        "$appRoot/$fixedPath"
    }
}

private fun friendlyDate(value: String?): String {
    if (value.isNullOrBlank()) return "recently"
    val datePart = value.take(10)
    if (datePart.length == 10) {
        val pieces = datePart.split("-")
        if (pieces.size == 3) {
            return "${pieces[2]}/${pieces[1]}"
        }
    }
    return value.take(10)
}

private fun launchApprovedPaymentHandoff(context: Context, checkout: PayuStartData): Boolean {
    val checkoutUrl = checkout.payu.checkout_page_url?.takeIf { it.isNotBlank() } ?: return false
    val uri = runCatching { Uri.parse(checkoutUrl) }.getOrNull() ?: return false
    return runCatching {
        CustomTabsIntent.Builder()
            .setShowTitle(false)
            .setUrlBarHidingEnabled(true)
            .setShareState(CustomTabsIntent.SHARE_STATE_OFF)
            .setToolbarColor(0xFFFBF7F2.toInt())
            .setNavigationBarColor(0xFFFBF7F2.toInt())
            .setSecondaryToolbarColor(0xFFFBF7F2.toInt())
            .build()
            .launchUrl(context, uri)
        true
    }.recoverCatching {
        val intent = Intent(Intent.ACTION_VIEW, uri).addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
        context.startActivity(intent)
        true
    }.getOrDefault(false)
}

@SuppressLint("SetJavaScriptEnabled")
@Composable
private fun PayUCheckoutScreen(
    checkout: PayuStartData,
    onClose: () -> Unit,
    onSuccess: () -> Unit,
    onFailure: () -> Unit
) {
    val context = LocalContext.current
    var loading by rememberSaveable(checkout.payment.id) { mutableStateOf(true) }
    var error by rememberSaveable(checkout.payment.id) { mutableStateOf<String?>(null) }
    var result by rememberSaveable(checkout.payment.id) { mutableStateOf<PayUCheckoutResult?>(null) }
    val checkoutPageUrl = remember(checkout.payment.id) { checkout.payu.checkout_page_url?.takeIf { it.isNotBlank() } }
    val fallbackHtml = remember(checkout.payment.id) { payuCheckoutHtml(checkout) }
    val postBody = remember(checkout.payment.id) { payuPostBody(checkout) }

    BackHandler {
        if (result == PayUCheckoutResult.Success) {
            onSuccess()
        } else {
            onClose()
        }
    }

    Scaffold(
        containerColor = Warm,
        topBar = {
            Surface(color = Panel, tonalElevation = 2.dp, shadowElevation = 2.dp) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .systemBarsPadding()
                        .padding(horizontal = 14.dp, vertical = 10.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    VibelyBackButton(onClick = {
                        if (result == PayUCheckoutResult.Success) onSuccess() else onClose()
                    })
                    Spacer(Modifier.width(12.dp))
                    Column(Modifier.weight(1f)) {
                        Text("Secure Payment", color = Ink, fontSize = 18.sp, fontWeight = FontWeight.ExtraBold)
                        Text("Encrypted checkout", color = Muted, fontSize = 12.sp)
                    }
                    Badge("Secure")
                }
            }
        }
    ) { padding ->
        Box(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .background(Warm)
        ) {
            when (result) {
                PayUCheckoutResult.Success -> PaymentResultCard(
                    title = "Payment received",
                    body = "Vibely is refreshing your premium status after backend verification.",
                    action = "Continue",
                    success = true,
                    onAction = onSuccess
                )
                PayUCheckoutResult.Failure -> PaymentResultCard(
                    title = "Payment not completed",
                    body = "Your plan was not activated. You can retry the payment safely.",
                    action = "Back to Premium",
                    success = false,
                    onAction = onFailure
                )
                null -> {
                    AndroidView(
                        modifier = Modifier.fillMaxSize(),
                        factory = { ctx ->
                            WebView(ctx).apply {
                                setLayerType(android.view.View.LAYER_TYPE_HARDWARE, null)
                                clearCache(true)
                                settings.javaScriptEnabled = true
                                settings.domStorageEnabled = true
                                settings.javaScriptCanOpenWindowsAutomatically = true
                                settings.setSupportMultipleWindows(true)
                                settings.loadsImagesAutomatically = true
                                settings.useWideViewPort = true
                                settings.loadWithOverviewMode = true
                                settings.cacheMode = WebSettings.LOAD_NO_CACHE
                                settings.databaseEnabled = true
                                settings.userAgentString = mobileChromeUserAgent()
                                settings.allowFileAccess = false
                                settings.allowContentAccess = false
                                settings.allowFileAccessFromFileURLs = false
                                settings.allowUniversalAccessFromFileURLs = false
                                settings.mixedContentMode = WebSettings.MIXED_CONTENT_NEVER_ALLOW
                                CookieManager.getInstance().setAcceptCookie(true)
                                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.LOLLIPOP) {
                                    CookieManager.getInstance().setAcceptThirdPartyCookies(this, true)
                                }
                                webChromeClient = object : WebChromeClient() {
                                    override fun onCreateWindow(
                                        view: WebView,
                                        isDialog: Boolean,
                                        isUserGesture: Boolean,
                                        resultMsg: Message
                                    ): Boolean {
                                        val transport = resultMsg.obj as? WebView.WebViewTransport ?: return false
                                        transport.webView = WebView(ctx).apply {
                                            settings.javaScriptEnabled = true
                                            settings.domStorageEnabled = true
                                            webViewClient = object : WebViewClient() {
                                                override fun shouldOverrideUrlLoading(popupView: WebView, request: WebResourceRequest): Boolean {
                                                    view.loadUrl(request.url.toString())
                                                    return true
                                                }

                                                @Deprecated("Deprecated in Android framework")
                                                override fun shouldOverrideUrlLoading(popupView: WebView, url: String): Boolean {
                                                    view.loadUrl(url)
                                                    return true
                                                }
                                            }
                                        }
                                        resultMsg.sendToTarget()
                                        return true
                                    }
                                }
                                webViewClient = object : WebViewClient() {
                                    override fun shouldOverrideUrlLoading(view: WebView, request: WebResourceRequest): Boolean {
                                        return handlePayuUrl(
                                            context = context,
                                            webView = view,
                                            url = request.url.toString(),
                                            onLoading = { loading = it },
                                            onError = { error = it },
                                            onResult = { result = it }
                                        )
                                    }

                                    @Deprecated("Deprecated in Android framework")
                                    override fun shouldOverrideUrlLoading(view: WebView, url: String): Boolean {
                                        return handlePayuUrl(
                                            context = context,
                                            webView = view,
                                            url = url,
                                            onLoading = { loading = it },
                                            onError = { error = it },
                                            onResult = { result = it }
                                        )
                                    }

                                    override fun onPageStarted(view: WebView?, url: String?, favicon: android.graphics.Bitmap?) {
                                        loading = true
                                        error = null
                                    }

                                    override fun onPageFinished(view: WebView?, url: String?) {
                                        loading = false
                                        payuCallbackResult(url ?: "")?.let { callbackResult ->
                                            view?.stopLoading()
                                            result = callbackResult
                                        }
                                    }

                                    override fun onReceivedError(view: WebView?, request: WebResourceRequest?, errorResponse: WebResourceError?) {
                                        if (request?.isForMainFrame == true) {
                                            loading = false
                                            error = "Could not load secure payment. Check your connection and try again."
                                        }
                                    }
                                }
                                if (postBody.isNotEmpty()) {
                                    postUrl(checkout.payu.checkout_url, postBody)
                                } else if (!checkoutPageUrl.isNullOrBlank()) {
                                    loadUrl(checkoutPageUrl)
                                } else {
                                    loadDataWithBaseURL(checkout.payu.checkout_url, fallbackHtml, "text/html", "UTF-8", null)
                                }
                            }
                        }
                    )
                    if (loading) {
                        PaymentLoadingOverlay("Loading secure checkout...")
                    }
                    error?.let { message ->
                        PaymentResultCard(
                            title = "Checkout unavailable",
                            body = message,
                            action = "Back to Premium",
                            success = false,
                            onAction = onFailure
                        )
                    }
                }
            }
        }
    }
}

@Composable
private fun PaymentLoadingOverlay(message: String) {
    Box(
        Modifier
            .fillMaxSize()
            .background(Warm.copy(alpha = 0.88f)),
        contentAlignment = Alignment.Center
    ) {
        Card(colors = CardDefaults.cardColors(containerColor = Panel), shape = RoundedCornerShape(24.dp), elevation = CardDefaults.cardElevation(defaultElevation = 4.dp)) {
            Row(Modifier.padding(18.dp), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                CircularProgressIndicator(color = Purple, strokeWidth = 2.dp, modifier = Modifier.size(22.dp))
                Text(message, color = Ink, fontWeight = FontWeight.Bold, fontSize = 14.sp)
            }
        }
    }
}

@Composable
private fun PaymentResultCard(title: String, body: String, action: String, success: Boolean, onAction: () -> Unit) {
    Box(
        Modifier
            .fillMaxSize()
            .background(Warm)
            .padding(22.dp),
        contentAlignment = Alignment.Center
    ) {
        Card(colors = CardDefaults.cardColors(containerColor = Panel), shape = RoundedCornerShape(30.dp), elevation = CardDefaults.cardElevation(defaultElevation = 5.dp)) {
            Column(Modifier.padding(22.dp), horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.spacedBy(12.dp)) {
                Box(Modifier.size(52.dp).clip(CircleShape).background(if (success) PurpleSoft else Color(0xFFFFEEF2)), contentAlignment = Alignment.Center) {
                    Text(if (success) "V" else "!", color = if (success) Purple else Color(0xFFB34B5A), fontSize = 22.sp, fontWeight = FontWeight.ExtraBold)
                }
                Text(title, color = Ink, fontSize = 22.sp, fontWeight = FontWeight.ExtraBold, textAlign = TextAlign.Center)
                Text(body, color = Muted, fontSize = 14.sp, lineHeight = 21.sp, textAlign = TextAlign.Center)
                PrimaryButton(action, false, onAction)
            }
        }
    }
}

private fun handlePayuUrl(
    context: Context,
    webView: WebView,
    url: String,
    onLoading: (Boolean) -> Unit,
    onError: (String?) -> Unit,
    onResult: (PayUCheckoutResult) -> Unit
): Boolean {
    payuCallbackResult(url)?.let {
        webView.stopLoading()
        onLoading(false)
        onResult(it)
        return true
    }

    val scheme = runCatching { Uri.parse(url).scheme?.lowercase().orEmpty() }.getOrDefault("")
    if (scheme in listOf("http", "https", "about", "data")) {
        return false
    }

    val launched = launchPaymentApp(context, url)
    onLoading(false)
    onError(if (launched) null else "No compatible payment app was found for this payment option.")
    return true
}

private fun launchPaymentApp(context: Context, url: String): Boolean {
    return runCatching {
        val intent = if (url.startsWith("intent://", ignoreCase = true)) {
            Intent.parseUri(url, Intent.URI_INTENT_SCHEME)
        } else {
            Intent(Intent.ACTION_VIEW, Uri.parse(url))
        }.apply {
            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
        }
        context.startActivity(intent)
        true
    }.getOrDefault(false)
}

private fun payuCallbackResult(url: String): PayUCheckoutResult? {
    if (url.isBlank()) return null
    val parsed = runCatching { Uri.parse(url) }.getOrNull() ?: return null
    val host = parsed.host.orEmpty().lowercase()
    val configuredHost = runCatching { Uri.parse(BuildConfig.API_BASE_URL).host.orEmpty().lowercase() }.getOrDefault("")
    if (configuredHost.isNotBlank() && host != configuredHost) return null
    val route = parsed.getQueryParameter("route").orEmpty()
    val normalized = Uri.decode(route).trim().lowercase()
    val path = Uri.decode(parsed.path.orEmpty()).trim('/').lowercase()
    val full = Uri.decode(url).lowercase()
    return when {
        normalized == "payments/payu/success" || path == "payments/payu/success" || full.contains("route=payments/payu/success") -> PayUCheckoutResult.Success
        normalized == "payments/payu/failure" || normalized == "payments/payu/cancel" || path == "payments/payu/failure" || path == "payments/payu/cancel" || full.contains("route=payments/payu/failure") || full.contains("route=payments/payu/cancel") -> PayUCheckoutResult.Failure
        else -> null
    }
}

private fun payuCheckoutHtml(checkout: PayuStartData): String {
    val fields = checkout.payu.payload.entries.joinToString(separator = "\n") { (key, value) ->
        "<input type=\"hidden\" name=\"${htmlEscape(key)}\" value=\"${htmlEscape(value)}\" />"
    }
    return """
        <!doctype html>
        <html>
        <head>
            <meta name="viewport" content="width=device-width, initial-scale=1" />
            <title>Vibely Secure Checkout</title>
            <style>
                body { font-family: sans-serif; background: #FBF7F2; color: #171514; padding: 28px; }
                button { width: 100%; border: 0; border-radius: 18px; background: #6F55EF; color: white; padding: 16px; font-weight: 700; font-size: 16px; }
                p { color: #746D66; line-height: 1.5; }
            </style>
        </head>
        <body>
            <h2>Opening secure checkout...</h2>
            <p>Vibely activates premium only after backend verification.</p>
            <form id="payu" method="${htmlEscape(checkout.payu.method)}" action="${htmlEscape(checkout.payu.checkout_url)}">
                $fields
                <button type="submit">Continue</button>
            </form>
            <script>document.getElementById('payu').submit();</script>
        </body>
        </html>
    """.trimIndent()
}

private fun payuPostBody(checkout: PayuStartData): ByteArray {
    if (checkout.payu.checkout_url.isBlank() || checkout.payu.payload.isEmpty()) {
        return ByteArray(0)
    }

    return checkout.payu.payload.entries.joinToString("&") { (key, value) ->
        "${urlEncode(key)}=${urlEncode(value)}"
    }.toByteArray(Charsets.UTF_8)
}

private fun urlEncode(value: String): String {
    return URLEncoder.encode(value, "UTF-8")
}

private fun mobileChromeUserAgent(): String {
    return "Mozilla/5.0 (Linux; Android 13; Mobile) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36"
}

private enum class PayUCheckoutResult { Success, Failure }

private fun htmlEscape(value: String): String {
    return value
        .replace("&", "&amp;")
        .replace("\"", "&quot;")
        .replace("<", "&lt;")
        .replace(">", "&gt;")
}

private enum class HomeTab(val label: String) {
    Home("Home"),
    Discover("Discover"),
    Likes("Likes"),
    Messages("Chats"),
    Profile("Profile")
}

private fun HomeTab.next(): HomeTab? = when (this) {
    HomeTab.Home -> HomeTab.Discover
    HomeTab.Discover -> HomeTab.Likes
    HomeTab.Likes -> HomeTab.Messages
    HomeTab.Messages -> HomeTab.Profile
    HomeTab.Profile -> null
}

private fun HomeTab.previous(): HomeTab? = when (this) {
    HomeTab.Home -> null
    HomeTab.Discover -> HomeTab.Home
    HomeTab.Likes -> HomeTab.Discover
    HomeTab.Messages -> HomeTab.Likes
    HomeTab.Profile -> HomeTab.Messages
}

