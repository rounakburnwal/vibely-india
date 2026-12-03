package com.vibely.app.ui

import android.content.Context
import android.net.Uri
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.vibely.app.BuildConfig
import com.vibely.app.data.AuthRepository
import com.vibely.app.data.AudioWaveformExtractor
import com.vibely.app.data.BlockedUserPayload
import com.vibely.app.data.ChatData
import com.vibely.app.data.DiscoverProfilePayload
import com.vibely.app.data.DiscoverRepository
import com.vibely.app.data.ImageUploadOptimizer
import com.vibely.app.data.LikeLimitPayload
import com.vibely.app.data.LikeReceivedPayload
import com.vibely.app.data.MatchPayload
import com.vibely.app.data.ADMIN_LOGOUT_MESSAGE
import com.vibely.app.data.NotificationSettingsPayload
import com.vibely.app.data.PendingChatMessage
import com.vibely.app.data.PendingChatMessageStore
import com.vibely.app.data.PayuStartData
import com.vibely.app.data.PremiumPlanPayload
import com.vibely.app.data.ProfilePayload
import com.vibely.app.data.ProfilePreviewData
import com.vibely.app.data.ProfileRepository
import com.vibely.app.data.ProfileUpdateRequest
import com.vibely.app.data.PushTokenManager
import com.vibely.app.data.ReferralDashboardData
import com.vibely.app.data.ReplyPreviewPayload
import com.vibely.app.data.SubscriptionStatusData
import com.vibely.app.data.SupportConversationPayload
import com.vibely.app.data.SupportMessagePayload
import com.vibely.app.data.SupportRepository
import com.vibely.app.data.UserPayload
import com.vibely.app.notifications.NotificationRoute
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.io.File
import java.time.LocalDate
import java.time.Period
import java.time.format.DateTimeFormatter
import java.util.Locale
import java.util.UUID

const val ALREADY_VERIFIED_MESSAGE = "Your verification is already done."

data class VibelyUiState(
    val route: AppRoute = AppRoute.Splash,
    val user: UserPayload? = null,
    val profile: ProfilePayload? = null,
    val preview: ProfilePreviewData? = null,
    val setupStep: SetupStep = SetupStep.Basic,
    val setupEntryMode: SetupEntryMode = SetupEntryMode.FullSetup,
    val loading: Boolean = false,
    val saving: Boolean = false,
    val discoverLoading: Boolean = false,
    val actionLoading: Boolean = false,
    val discoverProfile: DiscoverProfilePayload? = null,
    val discoverFilters: Map<String, String> = emptyMap(),
    val likeLimit: LikeLimitPayload? = null,
    val likes: List<LikeReceivedPayload> = emptyList(),
    val likesLocked: Boolean = false,
    val likesUpgradeMessage: String? = null,
    val likesTier: String = "free",
    val likesTeaserCount: Int = 0,
    val likesVisibleCount: Int = 0,
    val canSeeFullLikes: Boolean = false,
    val matches: List<MatchPayload> = emptyList(),
    val activeChatMatchId: Int? = null,
    val chat: ChatData? = null,
    val chatLoading: Boolean = false,
    val chatPagingLoading: Boolean = false,
    val supportChatOpen: Boolean = false,
    val supportConversation: SupportConversationPayload? = null,
    val supportMessages: List<SupportMessagePayload> = emptyList(),
    val supportChatLoading: Boolean = false,
    val supportSendingMessage: Boolean = false,
    val sendingMessage: Boolean = false,
    val safetyLoading: Boolean = false,
    val blockedUsers: List<BlockedUserPayload> = emptyList(),
    val notificationSettings: NotificationSettingsPayload = NotificationSettingsPayload(),
    val premiumLoading: Boolean = false,
    val paymentLoading: Boolean = false,
    val plans: List<PremiumPlanPayload> = emptyList(),
    val subscriptionStatus: SubscriptionStatusData? = null,
    val superLikesStatus: LikeLimitPayload? = null,
    val referralDashboard: ReferralDashboardData? = null,
    val referralLoading: Boolean = false,
    val payuCheckout: PayuStartData? = null,
    val matchUser: DiscoverProfilePayload? = null,
    val matchId: Int? = null,
    val message: String? = null
)

enum class AppRoute {
    Splash,
    Welcome,
    Signup,
    Login,
    ProfileSetup,
    Home
}

enum class SetupStep {
    Basic,
    Intention,
    Interests,
    Photos,
    Prompts,
    Verification,
    Preview
}

enum class SetupEntryMode {
    FullSetup,
    VerificationOnlyProfile,
    VerificationOnlySafety
}

class AuthViewModel(
    private val authRepository: AuthRepository,
    private val profileRepository: ProfileRepository,
    private val discoverRepository: DiscoverRepository,
    private val supportRepository: SupportRepository,
    private val pushTokenManager: PushTokenManager,
    private val pendingChatMessageStore: PendingChatMessageStore
) : ViewModel() {
    private val _state = MutableStateFlow(VibelyUiState())
    val state: StateFlow<VibelyUiState> = _state
    private var pendingNotificationMatchId: Int? = null
    private var lastTypingSentAt: Long = 0L
    private var lastTypingMatchId: Int? = null
    private var chatRefreshInFlight: Boolean = false
    private var chatPagingInFlight: Boolean = false
    private var lastChatRefreshAt: Long = 0L
    private var lastSeenMatchId: Int? = null
    private var lastSeenVisibleMessageId: Int? = null
    private var chatSeenInFlight: Boolean = false
    private var prefetchedDiscoverProfile: DiscoverProfilePayload? = null
    private var prefetchedDiscoverFilters: Map<String, String> = emptyMap()
    private var discoverPrefetchInFlight: Boolean = false
    private var nextOptimisticMessageId: Int = -1

    fun bootstrap() {
        viewModelScope.launch {
            _state.update { it.copy(route = AppRoute.Splash, loading = true, message = null) }
            if (!authRepository.hasToken()) {
                _state.update { it.copy(route = AppRoute.Welcome, loading = false) }
                return@launch
            }

            authRepository.me()
                .onSuccess(::routeAfterAuth)
                .onFailure { _state.update { it.copy(route = AppRoute.Welcome, loading = false) } }
        }
    }

    fun go(route: AppRoute) {
        _state.update {
            it.copy(
                route = route,
                message = null,
                setupEntryMode = if (route == AppRoute.ProfileSetup) it.setupEntryMode else SetupEntryMode.FullSetup
            )
        }
    }

    fun signup(name: String, email: String, phone: String, password: String) {
        val cleanName = normalizeNameInput(name)
        val cleanPhone = normalizeIndianMobileDigits(phone)
        if (cleanName.isBlank() || email.isBlank() || cleanPhone.isBlank() || password.length < 8) {
            _state.update { it.copy(message = "Add your name, email, phone number, and an 8 character password.") }
            return
        }
        if (!isValidIndianMobileDigits(cleanPhone)) {
            _state.update { it.copy(message = "Enter a valid 10-digit Indian mobile number.") }
            return
        }
        viewModelScope.launch {
            _state.update { it.copy(loading = true, message = null) }
            authRepository.signup(cleanName, email, cleanPhone, password)
                .onSuccess(::routeAfterAuth)
                .onFailure { error -> _state.update { it.copy(loading = false, message = error.message ?: "Signup failed.") } }
        }
    }

    fun googleLogin(idToken: String) {
        if (idToken.isBlank()) {
            _state.update { it.copy(message = "Could not complete Google sign in.") }
            return
        }
        viewModelScope.launch {
            _state.update { it.copy(loading = true, message = null) }
            authRepository.googleLogin(idToken)
                .onSuccess(::routeAfterAuth)
                .onFailure { error -> _state.update { it.copy(loading = false, message = error.message ?: "Google sign in failed.") } }
        }
    }

    fun googleLoginFailed(message: String) {
        _state.update { it.copy(loading = false, message = message) }
    }

    fun showForgotPasswordPlaceholder() {
        _state.update { it.copy(message = "Password reset will be available soon.") }
    }

    fun clearMessage() {
        _state.update { it.copy(message = null) }
    }

    fun login(identifier: String, password: String) {
        if (identifier.isBlank() || password.isBlank()) {
            _state.update { it.copy(message = "Enter your login and password.") }
            return
        }
        viewModelScope.launch {
            _state.update { it.copy(loading = true, message = null) }
            authRepository.login(identifier, password)
                .onSuccess(::routeAfterAuth)
                .onFailure { error -> _state.update { it.copy(loading = false, message = error.message ?: "Login failed.") } }
        }
    }

    fun saveBasic(name: String, dob: String, gender: String, city: String, bio: String) {
        val cleanName = normalizeNameInput(name)
        val cleanCity = normalizeCityInput(city)
        if (cleanName.isBlank() || dob.isBlank() || gender.isBlank() || cleanCity == null) {
            _state.update { it.copy(message = "Complete name, date of birth, gender, and city.") }
            return
        }
        if (ageFromDob(dob) < 18) {
            _state.update { it.copy(message = "Vibely is only available for users 18 and above.") }
            return
        }

        val current = _state.value.profile
        saveProfileUpdate(
            ProfileUpdateRequest(
                name = cleanName,
                date_of_birth = dob.trim(),
                gender = gender.trim(),
                city = cleanCity,
                bio = bio.trim(),
                dating_intention = current?.dating_intention?.takeIf { it.isNotBlank() }
            ),
            next = SetupStep.Intention
        )
    }

    fun saveIntention(intention: String) {
        val current = _state.value.profile
        if (current == null || current.name.isBlank() || current.date_of_birth.isNullOrBlank() || current.gender.isBlank() || current.city.isBlank()) {
            _state.update { it.copy(message = "Save basic details first.") }
            return
        }
        saveProfileUpdate(
            ProfileUpdateRequest(
                name = current.name,
                date_of_birth = current.date_of_birth,
                gender = current.gender,
                city = current.city,
                bio = current.bio ?: "",
                dating_intention = intention
            ),
            next = SetupStep.Interests
        )
    }

    fun saveInterests(interests: Set<String>) {
        if (interests.size < 3) {
            _state.update { it.copy(message = "Choose at least 3 interests to continue.") }
            return
        }
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = null) }
            profileRepository.saveInterests(interests.toList())
                .onSuccess { data -> updateProfileState(data.profile) { it.copy(setupStep = SetupStep.Photos, saving = false) } }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun uploadPhotos(context: Context, uris: List<Uri>) {
        if (uris.size < 2) {
            _state.update { it.copy(message = "Add at least 2 photos to continue.") }
            return
        }
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = "Uploading your photos...") }
            profileRepository.uploadPhotos(context, uris)
                .onSuccess { data -> updateProfileState(data.profile) { it.copy(setupStep = SetupStep.Prompts, saving = false, message = "Photos uploaded successfully.") } }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun continueAfterExistingPhotos() {
        _state.update { it.copy(setupStep = SetupStep.Prompts, message = null, saving = false) }
    }

    fun continueAfterExistingVerification() {
        if (_state.value.setupEntryMode == SetupEntryMode.FullSetup) {
            loadPreview()
        } else {
            exitVerificationOnlySetup()
        }
    }

    fun savePrompts(prompts: Map<String, String>) {
        val answered = prompts.filterValues { it.isNotBlank() }
        if (answered.size < 3) {
            _state.update { it.copy(message = "Answer 3 prompts to continue.") }
            return
        }
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = null) }
            profileRepository.savePrompts(answered)
                .onSuccess { data -> updateProfileState(data.profile) { it.copy(setupStep = SetupStep.Verification, saving = false) } }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun uploadSelfie(context: Context, uri: Uri?) {
        if (uri == null) {
            _state.update { it.copy(message = "Click a picture to continue.") }
            return
        }
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = "Submitting your selfie...") }
            profileRepository.uploadSelfie(context, uri)
                .onSuccess {
                    if (_state.value.setupEntryMode == SetupEntryMode.FullSetup) {
                        loadPreview("Your selfie was submitted for verification.")
                    } else {
                        refreshAfterVerificationOnly("Your selfie was submitted for verification.")
                    }
                }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun loadPreview(message: String? = null) {
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = message) }
            profileRepository.preview()
                .onSuccess {
                    preview ->
                    updateProfileState(preview.profile) {
                        it.copy(
                            preview = preview,
                            setupStep = SetupStep.Preview,
                            setupEntryMode = SetupEntryMode.FullSetup,
                            saving = false,
                            message = message
                        )
                    }
                }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun finishSetup() {
        viewModelScope.launch {
            authRepository.me()
                .onSuccess {
                    user ->
                    _state.update {
                        it.copy(
                            route = AppRoute.Home,
                            user = user,
                            profile = user.profile,
                            loading = false,
                            saving = false,
                            message = null,
                            setupEntryMode = SetupEntryMode.FullSetup
                        )
                    }
                }
                .onFailure {
                    _state.update {
                        it.copy(
                            route = AppRoute.Home,
                            loading = false,
                            saving = false,
                            message = null,
                            setupEntryMode = SetupEntryMode.FullSetup
                        )
                    }
                }
        }
    }

    fun editSetup(step: SetupStep) {
        _state.update { it.copy(setupStep = step, message = null) }
    }

    fun previousSetupStep() {
        if (_state.value.setupEntryMode != SetupEntryMode.FullSetup) {
            exitVerificationOnlySetup()
            return
        }
        val previous = when (_state.value.setupStep) {
            SetupStep.Basic -> null
            SetupStep.Intention -> SetupStep.Basic
            SetupStep.Interests -> SetupStep.Intention
            SetupStep.Photos -> SetupStep.Interests
            SetupStep.Prompts -> SetupStep.Photos
            SetupStep.Verification -> SetupStep.Prompts
            SetupStep.Preview -> SetupStep.Verification
        }
        if (previous != null) {
            _state.update { it.copy(setupStep = previous, message = null) }
        }
    }

    fun leaveSetup() {
        _state.update {
            it.copy(
                route = if (it.user?.profile_complete == true) AppRoute.Home else AppRoute.Welcome,
                message = null,
                saving = false,
                loading = false,
                setupEntryMode = SetupEntryMode.FullSetup
            )
        }
    }

    fun openVerificationFromProfile() {
        openVerificationOnly(SetupEntryMode.VerificationOnlyProfile)
    }

    fun openVerificationFromSafety() {
        openVerificationOnly(SetupEntryMode.VerificationOnlySafety)
    }

    fun exitVerificationOnlySetup() {
        _state.update {
            it.copy(
                route = AppRoute.Home,
                setupStep = SetupStep.Verification,
                setupEntryMode = SetupEntryMode.FullSetup,
                loading = false,
                saving = false,
                message = null
            )
        }
    }

    fun refreshMe() {
        viewModelScope.launch {
            authRepository.me().onSuccess { user ->
                _state.update { current ->
                    if (current.user == user) current else current.copy(user = user)
                }
            }
        }
    }

    fun loadDiscover(filters: Map<String, String> = _state.value.discoverFilters) {
        val cleanFilters = filters.filterValues { it.isNotBlank() }
        if (cleanFilters != _state.value.discoverFilters) {
            clearDiscoverPrefetch()
        }
        viewModelScope.launch {
            _state.update { it.copy(discoverLoading = true, message = null, discoverFilters = cleanFilters) }
            discoverRepository.discover(cleanFilters)
                .onSuccess { data ->
                    _state.update {
                        it.copy(
                            discoverProfile = data.profile,
                            likeLimit = data.like_limit,
                            superLikesStatus = data.super_likes ?: it.superLikesStatus,
                            discoverLoading = false
                        )
                    }
                    prefetchDiscoverNext(cleanFilters, data.profile?.user_id)
                }
                .onFailure { error ->
                    clearDiscoverPrefetch()
                    _state.update { it.copy(discoverLoading = false, message = friendly(error)) }
                }
        }
    }

    fun applyDiscoverFilters(filters: Map<String, String>) {
        loadDiscover(filters)
    }

    fun clearDiscoverFilters() {
        loadDiscover(emptyMap())
    }

    fun likeCurrent() {
        swipeCurrent(like = true)
    }

    fun passCurrent() {
        swipeCurrent(like = false)
    }

    fun likeFromLikes(userId: Int) {
        if (userId <= 0) return
        viewModelScope.launch {
            _state.update { it.copy(actionLoading = true, message = null) }
            discoverRepository.like(userId)
                .onSuccess { result ->
                    val isMatch = result.is_match || result.matched
                    _state.update {
                        val remainingLikes = it.likes.filterNot { like -> like.user_id == userId }
                        val removedCount = (it.likes.size - remainingLikes.size).coerceAtLeast(0)
                        it.copy(
                            actionLoading = false,
                            likes = remainingLikes,
                            likesTeaserCount = (it.likesTeaserCount - removedCount).coerceAtLeast(0),
                            likesVisibleCount = (it.likesVisibleCount - removedCount).coerceAtLeast(0),
                            matchUser = if (isMatch) result.matched_user else it.matchUser,
                            matchId = if (isMatch) result.match_id else it.matchId
                        )
                    }
                    loadMatches()
                }
                .onFailure { error -> _state.update { it.copy(actionLoading = false, message = friendly(error)) } }
        }
    }

    fun loadLikes() {
        viewModelScope.launch {
            _state.update { it.copy(discoverLoading = true, message = null) }
            discoverRepository.likesReceived()
                .onSuccess { data ->
                    _state.update {
                        it.copy(
                            likes = data.likes,
                            likesLocked = data.locked,
                            likesUpgradeMessage = data.upgrade_message,
                            likesTier = data.tier,
                            likesTeaserCount = data.teaser_count,
                            likesVisibleCount = data.visible_count,
                            canSeeFullLikes = data.can_see_full_likes,
                            discoverLoading = false
                        )
                    }
                }
                .onFailure { error -> _state.update { it.copy(discoverLoading = false, message = friendly(error)) } }
        }
    }

    fun loadMatches() {
        viewModelScope.launch {
            _state.update { it.copy(discoverLoading = true, message = null) }
            discoverRepository.matches()
                .onSuccess { data -> _state.update { it.copy(matches = data.matches, discoverLoading = false) } }
                .onFailure { error -> _state.update { it.copy(discoverLoading = false, message = friendly(error)) } }
        }
    }

    fun openSupportChat() {
        viewModelScope.launch {
            _state.update {
                it.copy(
                    route = AppRoute.Home,
                    supportChatOpen = true,
                    supportConversation = null,
                    supportMessages = emptyList(),
                    supportChatLoading = true,
                    supportSendingMessage = false,
                    message = null
                )
            }
            refreshSupportChat(showLoader = true, showErrors = true)
        }
    }

    fun closeSupportChat() {
        _state.update {
            it.copy(
                supportChatOpen = false,
                supportConversation = null,
                supportMessages = emptyList(),
                supportChatLoading = false,
                supportSendingMessage = false,
                message = null
            )
        }
    }

    fun refreshSupportChat(showLoader: Boolean = false, showErrors: Boolean = false) {
        if (!_state.value.supportChatOpen && !showLoader) return
        viewModelScope.launch {
            if (showLoader) {
                _state.update { it.copy(supportChatLoading = true, message = null) }
            }
            supportRepository.getSupportChat()
                .onSuccess { data ->
                    _state.update {
                        it.copy(
                            supportChatOpen = true,
                            supportConversation = data.conversation,
                            supportMessages = mergeSupportMessages(data.messages, it.supportMessages),
                            supportChatLoading = false
                        )
                    }
                }
                .onFailure { error ->
                    _state.update {
                        it.copy(
                            supportChatLoading = false,
                            message = if (showErrors) friendly(error) else it.message
                        )
                    }
                }
        }
    }

    fun sendSupportMessage(body: String, onSent: () -> Unit = {}) {
        val trimmedBody = body.trim()
        if (trimmedBody.isBlank()) {
            _state.update { it.copy(message = "Write a message first.") }
            return
        }
        if (_state.value.supportSendingMessage) return

        viewModelScope.launch {
            _state.update { it.copy(supportSendingMessage = true, message = null) }
            supportRepository.sendSupportMessage(trimmedBody)
                .onSuccess { data ->
                    _state.update {
                        it.copy(
                            supportChatOpen = true,
                            supportConversation = data.conversation,
                            supportMessages = mergeSupportMessages(it.supportMessages, listOf(data.message)),
                            supportSendingMessage = false
                        )
                    }
                    onSent()
                }
                .onFailure { error ->
                    _state.update { it.copy(supportSendingMessage = false, message = friendly(error)) }
                }
        }
    }

    fun openChat(matchId: Int) {
        openChatInternal(matchId)
    }

    private fun openChatFromNotification(matchId: Int) {
        openChatInternal(matchId, "Conversation unavailable.")
    }

    private fun openChatInternal(matchId: Int, fallbackMessage: String? = null) {
        viewModelScope.launch {
            pushTokenManager.setActiveChatMatchId(matchId)
            lastSeenMatchId = matchId
            lastSeenVisibleMessageId = null
            chatSeenInFlight = false
            _state.update {
                it.copy(
                    route = AppRoute.Home,
                    activeChatMatchId = matchId,
                    chat = null,
                    chatLoading = true,
                    chatPagingLoading = false,
                    message = null
                )
            }
            refreshChatInternal(
                matchId = matchId,
                force = true,
                showErrors = true,
                showLoader = true,
                fallbackMessage = fallbackMessage,
                onFailure = {
                    val currentMessage = _state.value.message
                    pushTokenManager.setActiveChatMatchId(null)
                    _state.update {
                        it.copy(
                            activeChatMatchId = null,
                            chat = null,
                            chatLoading = false,
                            chatPagingLoading = false,
                            message = currentMessage ?: fallbackMessage ?: "Conversation unavailable."
                        )
                    }
                }
            )
        }
    }

    fun handleNotificationRoute(route: NotificationRoute) {
        if (route.matchId <= 0 || (route.type != "match" && route.type != "message")) {
            return
        }
        pendingNotificationMatchId = route.matchId
        val current = _state.value
        if (current.route == AppRoute.Home && current.user?.profile_complete == true) {
            consumePendingNotificationRoute()
        }
    }

    fun refreshChat(force: Boolean = false, showErrors: Boolean = true) {
        val matchId = _state.value.activeChatMatchId ?: return
        viewModelScope.launch {
            refreshChatInternal(
                matchId = matchId,
                force = force,
                showErrors = showErrors,
                showLoader = false
            )
        }
    }

    fun closeChat() {
        sendTypingStatus(false, force = true)
        pushTokenManager.setActiveChatMatchId(null)
        lastSeenMatchId = null
        lastSeenVisibleMessageId = null
        chatSeenInFlight = false
        _state.update {
            it.copy(
                activeChatMatchId = null,
                chat = null,
                chatLoading = false,
                chatPagingLoading = false,
                sendingMessage = false,
                message = null
            )
        }
        loadMatches()
    }

    fun markVisibleMessagesSeen(visibleMessageId: Int) {
        val matchId = _state.value.activeChatMatchId ?: return
        val chat = _state.value.chat ?: return
        if (!chat.can_message || visibleMessageId <= 0) return
        if (chatSeenInFlight) return

        val lastSeen = if (lastSeenMatchId == matchId) lastSeenVisibleMessageId else null
        if (lastSeen != null && visibleMessageId <= lastSeen) return

        chatSeenInFlight = true
        viewModelScope.launch {
            discoverRepository.markChatSeen(matchId, visibleMessageId)
                .onSuccess { result ->
                    if (_state.value.activeChatMatchId == matchId) {
                        lastSeenMatchId = matchId
                        lastSeenVisibleMessageId = maxOf(
                            lastSeenVisibleMessageId ?: 0,
                            result.last_seen_message_id ?: visibleMessageId
                        )
                    }
                }
                .onFailure {
                    // Keep chat calm; polling/next visible update can retry if needed.
                }
            chatSeenInFlight = false
        }
    }

    fun reactToChatMessage(messageId: Int, reaction: String) {
        val matchId = _state.value.activeChatMatchId ?: return
        if (messageId <= 0 || reaction.isBlank()) return
        val chat = _state.value.chat ?: return
        if (!chat.can_message) return

        viewModelScope.launch {
            discoverRepository.reactToMessage(matchId, messageId, reaction)
                .onSuccess { data ->
                    _state.update { state ->
                        if (state.activeChatMatchId != matchId || state.chat == null) {
                            state
                        } else {
                            state.copy(
                                chat = state.chat.copy(
                                    messages = state.chat.messages.map { message ->
                                        if (message.id == data.message_id) {
                                            message.copy(
                                                reactions = data.reactions,
                                                my_reaction = data.my_reaction
                                            )
                                        } else {
                                            message
                                        }
                                    }
                                )
                            )
                        }
                    }
                }
                .onFailure { error ->
                    _state.update { it.copy(message = friendly(error)) }
                }
        }
    }

    fun sendChatMessage(body: String, replyToMessageId: Int? = null, onSent: () -> Unit = {}) {
        val matchId = _state.value.activeChatMatchId ?: return
        val trimmedBody = body.trim()
        if (trimmedBody.isBlank()) {
            _state.update { it.copy(message = "Write a message first.") }
            return
        }

        viewModelScope.launch {
            val pendingMessage = buildPendingMessage(
                matchId = matchId,
                body = trimmedBody,
                messageType = "text",
                replyToMessageId = replyToMessageId
            )
            pendingChatMessageStore.save(pendingMessage)
            syncPendingMessagesForActiveChat()
            _state.update { it.copy(message = null) }
            onSent()
            viewModelScope.launch { runCatching { discoverRepository.typing(matchId, false) } }
            sendPendingMessageInternal(pendingMessage, allowAutoRetryOnFailure = true)
        }
    }

    fun sendChatPhoto(context: Context, uri: Uri, replyToMessageId: Int? = null, onSent: () -> Unit = {}) {
        val matchId = _state.value.activeChatMatchId ?: return
        if (_state.value.sendingMessage) return

        viewModelScope.launch {
            runCatching {
                val uploadFile = withContext(Dispatchers.IO) {
                    cachePendingPhotoUpload(context, uri)
                }
                val pendingMessage = buildPendingMessage(
                    matchId = matchId,
                    body = "Sent a photo",
                    messageType = "image",
                    localMediaUri = uploadFile.toURI().toString(),
                    uploadFilePath = uploadFile.absolutePath,
                    replyToMessageId = replyToMessageId
                )
                pendingChatMessageStore.save(pendingMessage)
                syncPendingMessagesForActiveChat()
                _state.update { it.copy(sendingMessage = true, message = null) }
                onSent()
                viewModelScope.launch { runCatching { discoverRepository.typing(matchId, false) } }
                sendPendingMessageInternal(pendingMessage, allowAutoRetryOnFailure = true)
            }.onFailure { error ->
                _state.update { it.copy(sendingMessage = false, message = friendly(error)) }
            }
        }
    }

    fun sendChatVoice(file: File, durationSeconds: Int, replyToMessageId: Int? = null, onSent: () -> Unit = {}) {
        val matchId = _state.value.activeChatMatchId ?: return
        if (_state.value.sendingMessage) return

        viewModelScope.launch {
            val waveformSamples = AudioWaveformExtractor.extract(file)
            val pendingMessage = buildPendingMessage(
                matchId = matchId,
                body = "Sent a voice note",
                messageType = "audio",
                localMediaUri = file.toURI().toString(),
                uploadFilePath = file.absolutePath,
                mediaDurationSeconds = durationSeconds,
                waveformSamples = waveformSamples,
                replyToMessageId = replyToMessageId
            )
            pendingChatMessageStore.save(pendingMessage)
            syncPendingMessagesForActiveChat()
            _state.update { it.copy(sendingMessage = true, message = null) }
            onSent()
            viewModelScope.launch { runCatching { discoverRepository.typing(matchId, false) } }
            sendPendingMessageInternal(pendingMessage, allowAutoRetryOnFailure = true)
        }
    }

    fun retryChatMessage(message: com.vibely.app.data.ChatMessagePayload) {
        val clientMessageId = message.client_message_id ?: return
        val pending = pendingChatMessageStore.find(clientMessageId) ?: return
        if (_state.value.sendingMessage) return
        viewModelScope.launch {
            pendingChatMessageStore.save(
                pending.copy(
                    status = "sending",
                    auto_retry = true
                )
            )
            syncPendingMessagesForActiveChat()
            _state.update { it.copy(sendingMessage = true, message = null) }
            sendPendingMessageInternal(pending.copy(status = "sending", auto_retry = true), allowAutoRetryOnFailure = true)
        }
    }

    fun onNetworkAvailable() {
        if (_state.value.sendingMessage) return
        viewModelScope.launch {
            while (true) {
                val nextPending = pendingChatMessageStore.pendingAutoRetry().firstOrNull() ?: break
                _state.update { it.copy(sendingMessage = true) }
                sendPendingMessageInternal(nextPending, allowAutoRetryOnFailure = false)
                if (_state.value.sendingMessage) {
                    break
                }
            }
        }
    }

    fun loadOlderMessages() {
        val current = _state.value
        val matchId = current.activeChatMatchId ?: return
        val chat = current.chat ?: return
        val beforeMessageId = chat.next_before_message_id ?: return
        if (!chat.has_more || current.chatPagingLoading || chatPagingInFlight) return

        viewModelScope.launch {
            chatPagingInFlight = true
            _state.update { it.copy(chatPagingLoading = true, message = null) }
            discoverRepository.chat(matchId, beforeMessageId = beforeMessageId, limit = 30)
                .onSuccess { olderPage ->
                    _state.update { state ->
                        if (state.activeChatMatchId != matchId || state.chat == null) {
                            state
                        } else {
                            state.copy(
                                chat = withPendingMessages(mergeOlderChatPage(state.chat, olderPage), matchId),
                                chatPagingLoading = false
                            )
                        }
                    }
                }
                .onFailure { error ->
                    _state.update { it.copy(chatPagingLoading = false, message = friendly(error)) }
                }
            chatPagingInFlight = false
        }
    }

    fun sendTypingStatus(isTyping: Boolean, force: Boolean = false) {
        val matchId = _state.value.activeChatMatchId ?: return
        if (_state.value.chat?.can_message != true) return
        val now = System.currentTimeMillis()
        if (!force && isTyping && lastTypingMatchId == matchId && now - lastTypingSentAt < 650L) {
            return
        }
        lastTypingMatchId = matchId
        lastTypingSentAt = now
        viewModelScope.launch {
            runCatching { discoverRepository.typing(matchId, isTyping) }
        }
    }

    fun reportUser(userId: Int, reason: String, note: String, onDone: () -> Unit = {}) {
        val matchId = _state.value.activeChatMatchId
        if (reason.isBlank()) {
            _state.update { it.copy(message = "Choose a report reason.") }
            return
        }
        viewModelScope.launch {
            _state.update { it.copy(safetyLoading = true, message = null) }
            discoverRepository.reportUser(userId, matchId, reason, note)
                .onSuccess { message ->
                    _state.update { it.copy(safetyLoading = false, message = message) }
                    onDone()
                }
                .onFailure { error -> _state.update { it.copy(safetyLoading = false, message = friendly(error)) } }
        }
    }

    fun blockUser(userId: Int, onDone: () -> Unit = {}) {
        val matchId = _state.value.activeChatMatchId
        viewModelScope.launch {
            _state.update { it.copy(safetyLoading = true, message = null) }
            discoverRepository.blockUser(userId, matchId)
                .onSuccess {
                    _state.update { current ->
                        current.copy(
                            safetyLoading = false,
                            message = if (matchId != null) "This chat is no longer available." else "User blocked.",
                            chat = current.chat?.copy(is_blocked = true, can_message = false)
                                ?: current.chat,
                            discoverProfile = if (current.discoverProfile?.user_id == userId) null else current.discoverProfile
                        )
                    }
                    loadMatches()
                    loadDiscover()
                    onDone()
                }
                .onFailure { error -> _state.update { it.copy(safetyLoading = false, message = friendly(error)) } }
        }
    }

    fun unmatchCurrent(onDone: () -> Unit = {}) {
        val matchId = _state.value.activeChatMatchId ?: return
        viewModelScope.launch {
            _state.update { it.copy(safetyLoading = true, message = null) }
            discoverRepository.unmatch(matchId)
                .onSuccess { message ->
                    _state.update {
                        it.copy(
                            activeChatMatchId = null,
                            chat = null,
                            chatLoading = false,
                            safetyLoading = false,
                            message = message
                        )
                    }
                    loadMatches()
                    loadDiscover()
                    onDone()
                }
                .onFailure { error -> _state.update { it.copy(safetyLoading = false, message = friendly(error)) } }
        }
    }

    fun loadBlockedUsers() {
        viewModelScope.launch {
            _state.update { it.copy(safetyLoading = true, message = null) }
            discoverRepository.blockedUsers()
                .onSuccess { data -> _state.update { it.copy(blockedUsers = data.users, safetyLoading = false) } }
                .onFailure { error -> _state.update { it.copy(safetyLoading = false, message = friendly(error)) } }
        }
    }

    fun uploadManagedPhotos(context: Context, uris: List<Uri>) {
        if (uris.isEmpty()) {
            _state.update { it.copy(message = "Choose photos to add.") }
            return
        }
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = "Uploading your photos...") }
            profileRepository.uploadPhotos(context, uris)
                .onSuccess { data ->
                    _state.update {
                        it.copy(
                            profile = data.profile,
                            user = it.user?.copy(profile = data.profile, profile_complete = data.profile?.is_complete == true),
                            saving = false,
                            message = "Photos uploaded successfully."
                        )
                    }
                    refreshMe()
                }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun setMainPhoto(photoId: Int) {
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = null) }
            profileRepository.setMainPhoto(photoId)
                .onSuccess { data ->
                    _state.update { it.copy(profile = data.profile, user = it.user?.copy(profile = data.profile), saving = false, message = "Main photo updated.") }
                    refreshMe()
                }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun deletePhoto(photoId: Int) {
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = null) }
            profileRepository.deletePhoto(photoId)
                .onSuccess { data ->
                    _state.update { it.copy(profile = data.profile, user = it.user?.copy(profile = data.profile), saving = false, message = "Photo removed.") }
                    refreshMe()
                }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun movePhoto(photoId: Int, direction: Int) {
        val photos = (_state.value.user?.profile ?: _state.value.profile)?.photos ?: return
        val index = photos.indexOfFirst { it.id == photoId }
        val target = index + direction
        if (index < 0 || target !in photos.indices) return
        val ids = photos.map { it.id }.toMutableList()
        val moved = ids.removeAt(index)
        ids.add(target, moved)
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = null) }
            profileRepository.reorderPhotos(ids)
                .onSuccess { data ->
                    _state.update { it.copy(profile = data.profile, user = it.user?.copy(profile = data.profile), saving = false, message = "Photo order saved.") }
                    refreshMe()
                }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun saveProfileFromSettings(name: String, city: String, bio: String, datingIntention: String) {
        val current = _state.value.user?.profile ?: _state.value.profile
        if (current == null) {
            _state.update { it.copy(message = "Profile not loaded yet.") }
            return
        }
        val cleanCity = normalizeCityInput(city)
        val cleanName = normalizeNameInput(name)
        if (cleanName.isBlank() || cleanCity == null) {
            _state.update { it.copy(message = "Name and city are required.") }
            return
        }
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = null) }
            profileRepository.updateBasic(
                ProfileUpdateRequest(
                    name = cleanName,
                    date_of_birth = current.date_of_birth.orEmpty(),
                    gender = current.gender,
                    city = cleanCity,
                    bio = bio.trim(),
                    dating_intention = datingIntention.trim().ifBlank { current.dating_intention }
                )
            )
                .onSuccess { data ->
                    _state.update { it.copy(profile = data.profile, user = it.user?.copy(profile = data.profile), saving = false, message = "Profile updated.") }
                    refreshMe()
                }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun saveProfileEdit(bio: String, interests: Set<String>, prompts: Map<String, String>, promptOnly: Boolean) {
        val current = _state.value.user?.profile ?: _state.value.profile
        if (current == null) {
            _state.update { it.copy(message = "Profile not loaded yet.") }
            return
        }
        if (interests.size < 3) {
            _state.update { it.copy(message = "Choose at least 3 interests to continue.") }
            return
        }
        val answered = prompts.filterValues { it.isNotBlank() }
        if (answered.size < 3) {
            _state.update { it.copy(message = "Answer 3 prompts to continue.") }
            return
        }
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = null) }
            profileRepository.updateBasic(
                ProfileUpdateRequest(
                    name = current.name,
                    date_of_birth = current.date_of_birth.orEmpty(),
                    gender = current.gender,
                    city = current.city,
                    bio = bio.trim(),
                    dating_intention = current.dating_intention
                )
            )
                .onFailure { error ->
                    _state.update { it.copy(saving = false, message = friendly(error)) }
                    return@launch
                }

            profileRepository.saveInterests(interests.toList())
                .onFailure { error ->
                    _state.update { it.copy(saving = false, message = friendly(error)) }
                    return@launch
                }

            profileRepository.savePrompts(answered)
                .onSuccess { data ->
                    _state.update { it.copy(profile = data.profile, user = it.user?.copy(profile = data.profile), saving = false, message = if (promptOnly) "Prompt saved" else "Profile saved") }
                    refreshMe()
                }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun loadAccountSettings() {
        viewModelScope.launch {
            profileRepository.accountSettings()
                .onSuccess { data -> _state.update { it.copy(notificationSettings = data.notifications) } }
                .onFailure { error -> _state.update { it.copy(message = friendly(error)) } }
        }
    }

    fun savePrivacy(isVisible: Boolean) {
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = null) }
            profileRepository.updatePrivacy(isVisible)
                .onSuccess { data ->
                    _state.update { it.copy(profile = data.profile, user = it.user?.copy(profile = data.profile), saving = false, message = "Privacy settings saved.") }
                    refreshMe()
                }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun saveNotificationSettings(settings: NotificationSettingsPayload) {
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = null) }
            profileRepository.updateNotifications(settings)
                .onSuccess { data -> _state.update { it.copy(notificationSettings = data.notifications, saving = false, message = "Notification settings saved.") } }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun deleteAccount() {
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = null) }
            profileRepository.deleteAccount()
                .onSuccess {
                    authRepository.logout()
                    _state.update { VibelyUiState(route = AppRoute.Welcome, message = "Your account has been removed from Vibely.") }
                }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    fun unblockUser(userId: Int) {
        viewModelScope.launch {
            _state.update { it.copy(safetyLoading = true, message = null) }
            discoverRepository.unblockUser(userId)
                .onSuccess { message ->
                    _state.update {
                        it.copy(
                            blockedUsers = it.blockedUsers.filterNot { blocked -> blocked.user_id == userId },
                            safetyLoading = false,
                            message = message
                        )
                    }
                    loadMatches()
                    loadDiscover()
                }
                .onFailure { error -> _state.update { it.copy(safetyLoading = false, message = friendly(error)) } }
        }
    }

    fun loadPremium() {
        viewModelScope.launch {
            _state.update { it.copy(premiumLoading = true, message = null) }
            val plansResult = discoverRepository.plans()
            val statusResult = discoverRepository.subscriptionStatus()
            val status = statusResult.getOrNull()
            val superLikesResult = if (status?.available_features?.contains("super_likes") == true) {
                discoverRepository.superLikesStatus()
            } else {
                null
            }
            _state.update { current ->
                current.copy(
                    plans = plansResult.getOrNull()?.plans ?: current.plans,
                    subscriptionStatus = status ?: current.subscriptionStatus,
                    superLikesStatus = superLikesResult?.getOrNull()?.super_likes ?: current.superLikesStatus,
                    premiumLoading = false,
                    message = plansResult.exceptionOrNull()?.let(::friendly)
                        ?: statusResult.exceptionOrNull()?.let(::friendly)
                        ?: superLikesResult?.exceptionOrNull()?.let(::friendly)
                )
            }
        }
    }

    fun refreshSubscriptionStatus() {
        viewModelScope.launch {
            _state.update { it.copy(premiumLoading = true, message = null) }
            discoverRepository.subscriptionStatus()
                .onSuccess { status ->
                    val superLikesResult = if (status.available_features.contains("super_likes")) discoverRepository.superLikesStatus() else null
                    _state.update {
                        it.copy(
                            subscriptionStatus = status,
                            superLikesStatus = superLikesResult?.getOrNull()?.super_likes ?: it.superLikesStatus,
                            premiumLoading = false
                        )
                    }
                    refreshMe()
                    loadLikes()
                    loadDiscover()
                }
                .onFailure { error -> _state.update { it.copy(premiumLoading = false, message = friendly(error)) } }
        }
    }

    fun startPayu(planSlug: String) {
        if (_state.value.paymentLoading) return
        viewModelScope.launch {
            _state.update { it.copy(paymentLoading = true, message = null, payuCheckout = null) }
            discoverRepository.startPayu(planSlug)
                .onSuccess { checkout ->
                    _state.update {
                        it.copy(
                            payuCheckout = checkout,
                            paymentLoading = false,
                            message = if (checkout.payu.ready) "Opening secure checkout..." else "Secure payment setup is not ready yet."
                        )
                    }
                }
                .onFailure { error -> _state.update { it.copy(paymentLoading = false, message = friendly(error)) } }
        }
    }

    fun activateBoost() {
        if (_state.value.premiumLoading) return
        viewModelScope.launch {
            _state.update { it.copy(premiumLoading = true, message = null) }
            val boostResult = discoverRepository.activateBoost()
            if (boostResult.isSuccess) {
                val statusResult = discoverRepository.subscriptionStatus()
                _state.update { current ->
                    current.copy(
                        subscriptionStatus = statusResult.getOrNull() ?: current.subscriptionStatus,
                        premiumLoading = false,
                        message = statusResult.exceptionOrNull()?.let(::friendly) ?: "Your Aura boost is active."
                    )
                }
                loadDiscover()
            } else {
                _state.update { it.copy(premiumLoading = false, message = friendly(boostResult.exceptionOrNull() ?: IllegalStateException("Could not activate boost."))) }
            }
        }
    }

    fun loadReferralDashboard() {
        viewModelScope.launch {
            _state.update { it.copy(referralLoading = true, message = null) }
            discoverRepository.referralDashboard()
                .onSuccess { dashboard ->
                    _state.update { it.copy(referralDashboard = dashboard, referralLoading = false) }
                }
                .onFailure { error ->
                    _state.update { it.copy(referralLoading = false, message = friendly(error)) }
                }
        }
    }

    fun markPayuCheckoutOpened() {
        _state.update { it.copy(payuCheckout = null) }
    }

    fun payuCheckoutReturned() {
        _state.update { it.copy(payuCheckout = null, paymentLoading = false, message = "Checking your payment status...") }
        refreshSubscriptionStatus()
    }

    fun payuCheckoutCancelled() {
        _state.update { it.copy(payuCheckout = null, paymentLoading = false, message = "Payment not completed.") }
    }

    fun payuCheckoutFailed() {
        _state.update { it.copy(payuCheckout = null, paymentLoading = false, message = "Payment failed or was cancelled. You can try again.") }
        refreshSubscriptionStatus()
    }

    fun payuCheckoutCompleted() {
        _state.update { it.copy(payuCheckout = null, paymentLoading = false, message = "Payment received. Refreshing your premium status...") }
        refreshSubscriptionStatus()
    }

    fun dismissMatch() {
        _state.update { it.copy(matchUser = null, matchId = null) }
    }

    fun logout() {
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = null) }
            pushTokenManager.setActiveChatMatchId(null)
            pushTokenManager.cachedToken()?.let { token ->
                runCatching {
                    discoverRepository.unregisterDeviceToken(
                        deviceToken = token,
                        appVersion = BuildConfig.VERSION_NAME,
                        deviceId = pushTokenManager.deviceId()
                    )
                }
            }
            authRepository.logout()
            _state.update { VibelyUiState(route = AppRoute.Welcome, message = "You have been logged out.") }
        }
    }

    fun acknowledgeAdminLogout() {
        pushTokenManager.setActiveChatMatchId(null)
        lastSeenMatchId = null
        lastSeenVisibleMessageId = null
        chatSeenInFlight = false
        _state.value = VibelyUiState(route = AppRoute.Login)
    }

    private fun swipeCurrent(like: Boolean) {
        val targetId = _state.value.discoverProfile?.user_id ?: return
        viewModelScope.launch {
            _state.update { it.copy(actionLoading = true, message = null) }
            val call = if (like) discoverRepository.like(targetId) else discoverRepository.pass(targetId)
            call
                .onSuccess { result ->
                    val isMatch = result.is_match || result.matched
                    val nextProfile = consumePrefetchedDiscoverProfile(_state.value.discoverFilters, targetId)
                    _state.update {
                        it.copy(
                            actionLoading = false,
                            discoverProfile = nextProfile,
                            matchUser = if (isMatch) result.matched_user else it.matchUser,
                            matchId = if (isMatch) result.match_id else it.matchId
                        )
                    }
                    if (nextProfile != null) {
                        prefetchDiscoverNext(_state.value.discoverFilters, nextProfile.user_id)
                    } else {
                        loadDiscover()
                    }
                    if (isMatch) {
                        loadMatches()
                    }
                }
                .onFailure { error ->
                    val rawMessage = error.message.orEmpty()
                    if (like && isDiscoverLikeLimitError(rawMessage)) {
                        _state.update { current ->
                            current.copy(
                                actionLoading = false,
                                likeLimit = discoverLockedLikeLimit(current.likeLimit, rawMessage),
                                message = null
                            )
                        }
                    } else {
                        _state.update { it.copy(actionLoading = false, message = friendly(error)) }
                    }
                }
        }
    }

    private fun routeAfterAuth(user: UserPayload) {
        clearDiscoverPrefetch()
        val route = if (user.profile_complete) AppRoute.Home else AppRoute.ProfileSetup
        val step = firstMissingStep(user.profile_completion?.missing ?: emptyList())
        _state.update {
            it.copy(
                route = route,
                user = user,
                profile = user.profile,
                setupStep = step,
                setupEntryMode = SetupEntryMode.FullSetup,
                loading = false,
                saving = false,
                message = null
            )
        }
        if (route == AppRoute.ProfileSetup) {
            loadProfile()
        } else {
            consumePendingNotificationRoute()
        }
        registerPushToken()
    }

    private fun clearDiscoverPrefetch() {
        prefetchedDiscoverProfile = null
        prefetchedDiscoverFilters = emptyMap()
        discoverPrefetchInFlight = false
    }

    private fun openVerificationOnly(mode: SetupEntryMode) {
        if (isCurrentUserVerified()) {
            _state.update { it.copy(message = ALREADY_VERIFIED_MESSAGE) }
            return
        }
        _state.update {
            it.copy(
                route = AppRoute.ProfileSetup,
                setupStep = SetupStep.Verification,
                setupEntryMode = mode,
                loading = false,
                saving = false,
                message = null
            )
        }
    }

    private fun refreshAfterVerificationOnly(message: String? = null) {
        viewModelScope.launch {
            authRepository.me()
                .onSuccess { user ->
                    _state.update {
                        it.copy(
                            route = AppRoute.Home,
                            user = user,
                            profile = user.profile,
                            preview = null,
                            setupStep = SetupStep.Verification,
                            setupEntryMode = SetupEntryMode.FullSetup,
                            loading = false,
                            saving = false,
                            message = message
                        )
                    }
                }
                .onFailure {
                    error ->
                    _state.update {
                        it.copy(
                            route = AppRoute.Home,
                            preview = null,
                            setupStep = SetupStep.Verification,
                            setupEntryMode = SetupEntryMode.FullSetup,
                            loading = false,
                            saving = false,
                            message = message ?: friendly(error)
                        )
                    }
                }
        }
    }

    private fun isCurrentUserVerified(): Boolean {
        val current = _state.value
        val verificationStatus = current.preview?.verification?.status
            ?: current.profile?.verification?.status
        return current.user?.is_verified == true || verificationStatus.equals("approved", ignoreCase = true)
    }

    private fun consumePrefetchedDiscoverProfile(filters: Map<String, String>, currentProfileId: Int): DiscoverProfilePayload? {
        if (prefetchedDiscoverFilters != filters) {
            clearDiscoverPrefetch()
            return null
        }
        val next = prefetchedDiscoverProfile?.takeIf { it.user_id != currentProfileId }
        prefetchedDiscoverProfile = null
        return next
    }

    private fun prefetchDiscoverNext(filters: Map<String, String>, currentProfileId: Int?) {
        val activeProfileId = currentProfileId ?: return
        if (discoverPrefetchInFlight) return

        val excludeIds = buildList {
            add(activeProfileId)
            _state.value.discoverProfile?.user_id
                ?.takeIf { it != activeProfileId }
                ?.let(::add)
            prefetchedDiscoverProfile?.user_id
                ?.takeIf { it != activeProfileId }
                ?.let(::add)
        }.distinct()

        discoverPrefetchInFlight = true
        viewModelScope.launch {
            discoverRepository.discover(filters, excludeIds)
                .onSuccess { data ->
                    if (_state.value.discoverFilters == filters) {
                        prefetchedDiscoverProfile = data.profile?.takeIf { it.user_id !in excludeIds }
                        prefetchedDiscoverFilters = filters
                    }
                }
                .onFailure {
                    if (_state.value.discoverFilters == filters) {
                        prefetchedDiscoverProfile = null
                        prefetchedDiscoverFilters = filters
                    }
                }
            discoverPrefetchInFlight = false
        }
    }

    private suspend fun refreshChatInternal(
        matchId: Int,
        force: Boolean,
        showErrors: Boolean,
        showLoader: Boolean,
        fallbackMessage: String? = null,
        onFailure: (() -> Unit)? = null
    ) {
        val now = System.currentTimeMillis()
        if (chatRefreshInFlight) return
        if (!force && now - lastChatRefreshAt < 900L) return

        chatRefreshInFlight = true
        lastChatRefreshAt = now
        if (showLoader) {
            _state.update { it.copy(chatLoading = true) }
        }

        discoverRepository.chat(matchId)
            .onSuccess { chat ->
                _state.update { current ->
                    if (current.activeChatMatchId != matchId) {
                        current
                    } else {
                        current.copy(
                            chat = withPendingMessages(current.chat?.let { mergeLatestChatPage(it, chat) } ?: chat, matchId),
                            chatLoading = false
                        )
                    }
                }
            }
            .onFailure { error ->
                val friendlyMessage = friendly(error)
                if (onFailure != null) {
                    _state.update {
                        it.copy(
                            message = friendlyMessage,
                            chatLoading = false,
                            chatPagingLoading = false
                        )
                    }
                    onFailure()
                } else if (showErrors) {
                    _state.update { it.copy(message = friendlyMessage, chatLoading = false, chatPagingLoading = false) }
                } else if (showLoader) {
                    _state.update { it.copy(chatLoading = false, chatPagingLoading = false) }
                }
                if (fallbackMessage != null
                    && showErrors
                    && onFailure == null
                    && (friendlyMessage.isBlank()
                        || friendlyMessage.equals("Network error. Please retry.", true)
                        || friendlyMessage.equals("Something went wrong. Please try again.", true))
                ) {
                    _state.update { it.copy(message = fallbackMessage) }
                }
            }

        chatRefreshInFlight = false
    }

    private fun updateActiveMatchPreview(chat: ChatData) {
        val matchId = chat.match?.id ?: _state.value.activeChatMatchId ?: return
        val latest = chat.messages.lastOrNull() ?: return
        val preview = when (latest.message_type.lowercase()) {
            "image" -> "Sent a photo"
            "audio" -> "Sent a voice note"
            else -> latest.body.trim().ifBlank { "New message" }
        }
        _state.update { current ->
            current.copy(
                matches = current.matches.map { match ->
                    if (match.id == matchId) {
                        match.copy(
                            last_message = preview,
                            last_message_at = latest.created_at ?: latest.time,
                            unread_count = 0
                        )
                    } else {
                        match
                    }
                }
            )
        }
    }

    private fun consumePendingNotificationRoute() {
        val matchId = pendingNotificationMatchId ?: return
        pendingNotificationMatchId = null
        openChatFromNotification(matchId)
    }

    private fun registerPushToken() {
        viewModelScope.launch {
            runCatching {
                val token = pushTokenManager.currentToken() ?: return@runCatching
                discoverRepository.registerDeviceToken(
                    deviceToken = token,
                    appVersion = BuildConfig.VERSION_NAME,
                    deviceId = pushTokenManager.deviceId()
                )
            }
        }
    }

    fun sendTestNotification() {
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = null) }
            runCatching {
                val token = pushTokenManager.currentToken() ?: throw IllegalStateException("Push token is not ready yet.")
                discoverRepository.registerDeviceToken(token, BuildConfig.VERSION_NAME, pushTokenManager.deviceId()).getOrThrow()
                discoverRepository.sendTestNotification().getOrThrow()
            }
                .onSuccess { message -> _state.update { it.copy(saving = false, message = message) } }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    private fun loadProfile() {
        viewModelScope.launch {
            profileRepository.me()
                .onSuccess { data -> updateProfileState(data.profile) { it.copy(loading = false) } }
                .onFailure { error -> _state.update { it.copy(message = friendly(error), loading = false) } }
        }
    }

    private fun saveProfileUpdate(request: ProfileUpdateRequest, next: SetupStep) {
        viewModelScope.launch {
            _state.update { it.copy(saving = true, message = null) }
            profileRepository.updateBasic(request)
                .onSuccess { data -> updateProfileState(data.profile) { it.copy(setupStep = next, saving = false) } }
                .onFailure { error -> _state.update { it.copy(saving = false, message = friendly(error)) } }
        }
    }

    private fun updateProfileState(profile: ProfilePayload?, transform: (VibelyUiState) -> VibelyUiState = { it }) {
        _state.update { current ->
            transform(
                current.copy(
                    profile = profile,
                    user = current.user?.copy(
                        profile = profile,
                        profile_complete = profile?.is_complete ?: current.user.profile_complete
                    )
                )
            )
        }
    }

    private fun firstMissingStep(missing: List<String>): SetupStep {
        return when {
            "basic_details" in missing -> SetupStep.Basic
            "dating_intention" in missing -> SetupStep.Intention
            "interests" in missing -> SetupStep.Interests
            "photos" in missing -> SetupStep.Photos
            "prompts" in missing -> SetupStep.Prompts
            "verification" in missing -> SetupStep.Verification
            else -> SetupStep.Verification
        }
    }

    private fun ageFromDob(dob: String): Int {
        return runCatching {
            Period.between(LocalDate.parse(dob), LocalDate.now()).years
        }.getOrDefault(0)
    }

    private fun normalizeCityInput(city: String): String? {
        val clean = city.trim().replace(Regex("\\s+"), " ")
        if (clean.length !in 2..80) return null
        if (clean.all { it.isDigit() }) return null
        if (clean.none { it.isLetter() }) return null
        val allowed = clean.all { it.isLetter() || it.isWhitespace() || it == '-' || it == '\'' || it == '.' }
        return if (allowed) normalizeNameInput(clean) else null
    }

    private fun normalizeIndianMobileDigits(phone: String): String {
        val digits = phone.filter { it in '0'..'9' }
        val nationalNumber = when {
            digits.length > 10 && digits.startsWith("91") -> digits.drop(2)
            digits.length > 10 && digits.startsWith("0") -> digits.drop(1)
            else -> digits
        }
        return nationalNumber.take(10)
    }

    private fun isValidIndianMobileDigits(phone: String): Boolean {
        return Regex("^[6-9][0-9]{9}$").matches(phone)
    }

    private fun normalizeNameInput(name: String): String {
        return name
            .trim()
            .replace(Regex("\\s+"), " ")
            .replace(Regex("(^|[\\s.'-])([a-z])")) { match ->
                match.groupValues[1] + match.groupValues[2].uppercase()
            }
    }

    private fun friendly(error: Throwable): String {
        val message = error.message ?: return "Network error. Please retry."
        if (message == ADMIN_LOGOUT_MESSAGE) {
            return ADMIN_LOGOUT_MESSAGE
        }
        return if (message.contains("Unable to resolve", true) || message.contains("timeout", true)) {
            "You seem offline. Check your connection and retry."
        } else if (message.contains("failed", true) || message.contains("error", true)) {
            "Something went wrong. Please try again."
        } else {
            message
        }
    }

    private fun isDiscoverLikeLimitError(message: String): Boolean {
        if (message.isBlank()) return false
        val normalized = message.lowercase()
        return (
            "out of likes" in normalized ||
                "out of free likes" in normalized ||
                "daily like limit" in normalized ||
                "likes for today" in normalized
            ) && (
            "upgrade" in normalized ||
                "premium" in normalized ||
                "plus" in normalized ||
                "elite" in normalized
            )
    }

    private fun discoverLockedLikeLimit(current: LikeLimitPayload?, message: String): LikeLimitPayload {
        return (current ?: LikeLimitPayload()).copy(
            allowed = false,
            remaining = 0,
            message = message
                .replace("Vibely Plus", "Vibely Premium")
                .replace("Vibely Elite", "Vibely Premium")
                .replace("Plus likes", "Premium likes")
        )
    }

    private fun buildPendingMessage(
        matchId: Int,
        body: String,
        messageType: String,
        localMediaUri: String? = null,
        uploadFilePath: String? = null,
        mediaDurationSeconds: Int? = null,
        waveformSamples: List<Int> = emptyList(),
        replyToMessageId: Int? = null
    ): PendingChatMessage {
        val replyPreview = replyToMessageId?.let { replyId ->
            _state.value.chat?.messages
                ?.firstOrNull { it.id == replyId }
                ?.let { source ->
                    val replyBody = when (source.message_type.lowercase(Locale.ENGLISH)) {
                        "image" -> "Photo"
                        "audio" -> "Voice note"
                        else -> source.body.ifBlank { "Original message unavailable" }
                    }
                    ReplyPreviewPayload(
                        id = source.id,
                        sender_user_id = source.sender_user_id,
                        sender_name = source.sender_name,
                        body = source.reply?.takeIf { it.unavailable }?.body ?: replyBody,
                        unavailable = false
                    )
                }
        }
        return PendingChatMessage(
            local_message_id = nextOptimisticMessageId--,
            client_message_id = UUID.randomUUID().toString(),
            match_id = matchId,
            body = body,
            message_type = messageType,
            local_media_uri = localMediaUri,
            upload_file_path = uploadFilePath,
            media_duration_seconds = mediaDurationSeconds,
            waveform_samples = waveformSamples,
            reply_to_message_id = replyToMessageId,
            reply = replyPreview,
            status = "sending",
            auto_retry = true
        )
    }

    private fun syncPendingMessagesForActiveChat() {
        _state.update { current ->
            val chat = current.chat ?: return@update current
            val activeMatchId = current.activeChatMatchId ?: return@update current
            current.copy(
                chat = withPendingMessages(chat, activeMatchId)
            )
        }
    }

    private fun withPendingMessages(chat: ChatData, matchId: Int): ChatData {
        val serverClientIds = chat.messages.mapNotNull { it.client_message_id }.toSet()
        if (serverClientIds.isNotEmpty()) {
            pendingChatMessageStore.removeByClientIds(serverClientIds)
        }
        val pendingMessages = pendingChatMessageStore.forMatch(matchId).map { pending ->
            pendingChatMessageStore.toChatMessage(pending, _state.value.user)
        }
        return chat.copy(
            messages = mergeMessagesAscending(chat.messages, pendingMessages)
        )
    }

    private suspend fun sendPendingMessageInternal(
        pendingMessage: PendingChatMessage,
        allowAutoRetryOnFailure: Boolean
    ) {
        val matchId = pendingMessage.match_id
        val updatedPending = pendingMessage.copy(
            status = "sending",
            last_attempt_at_ms = System.currentTimeMillis(),
            retry_count = pendingMessage.retry_count + 1
        )
        pendingChatMessageStore.save(updatedPending)
        syncPendingMessagesForActiveChat()

        viewModelScope.launch { runCatching { discoverRepository.typing(matchId, false) } }
        val result = when (updatedPending.message_type) {
            "image" -> {
                val localUri = updatedPending.upload_file_path?.let { Uri.fromFile(File(it)) }
                    ?: updatedPending.local_media_uri?.let(Uri::parse)
                if (localUri == null) {
                    Result.failure(IllegalStateException("Photo is no longer available."))
                } else {
                    discoverRepository.sendPhotoMessage(
                        context = pushTokenManager.appContext(),
                        matchId = matchId,
                        uri = localUri,
                        replyToMessageId = updatedPending.reply_to_message_id,
                        clientMessageId = updatedPending.client_message_id
                    )
                }
            }
            "audio" -> {
                val uploadFilePath = updatedPending.upload_file_path
                if (uploadFilePath.isNullOrBlank()) {
                    Result.failure(IllegalStateException("Voice note is no longer available."))
                } else {
                    discoverRepository.sendAudioMessage(
                        matchId = matchId,
                        file = File(uploadFilePath),
                        durationSeconds = updatedPending.media_duration_seconds ?: 1,
                        waveformSamples = updatedPending.waveform_samples.orEmpty(),
                        replyToMessageId = updatedPending.reply_to_message_id,
                        clientMessageId = updatedPending.client_message_id
                    )
                }
            }
            else -> {
                discoverRepository.sendMessage(
                    matchId = matchId,
                    body = updatedPending.body,
                    replyToMessageId = updatedPending.reply_to_message_id,
                    clientMessageId = updatedPending.client_message_id
                )
            }
        }

        result.onSuccess { chat ->
            pendingChatMessageStore.remove(updatedPending.client_message_id)
            updatedPending.upload_file_path?.let { path ->
                runCatching { File(path).delete() }
            }
            _state.update { current ->
                current.copy(
                    chat = if (current.activeChatMatchId == matchId) {
                        val merged = current.chat?.let { mergeLatestChatPage(it, chat) } ?: chat
                        withPendingMessages(merged, matchId)
                    } else {
                        current.chat
                    },
                    sendingMessage = false
                )
            }
            updateActiveMatchPreview(chat)
        }.onFailure { error ->
            val retryable = isRetryableSendError(error)
            pendingChatMessageStore.save(
                updatedPending.copy(
                    status = "failed",
                    auto_retry = retryable && allowAutoRetryOnFailure
                )
            )
            syncPendingMessagesForActiveChat()
            _state.update {
                it.copy(
                    sendingMessage = false,
                    message = friendly(error)
                )
            }
        }
    }

    private fun isRetryableSendError(error: Throwable): Boolean {
        val message = error.message.orEmpty()
        return message.contains("offline", true)
            || message.contains("timeout", true)
            || message.contains("Unable to resolve", true)
            || message.contains("connection", true)
            || message.contains("network", true)
            || message.contains("stream was reset", true)
    }

    private fun cachePendingPhotoUpload(context: Context, uri: Uri): File {
        val directory = File(context.cacheDir, "pending-chat-media").apply { mkdirs() }
        val file = File(directory, "chat-photo-${System.currentTimeMillis()}.jpg")
        return ImageUploadOptimizer.compressedJpegFile(
            context = context,
            uri = uri,
            outputFile = file,
            maxDimension = 1600,
            maxBytes = 10 * 1024 * 1024,
            readErrorMessage = "Could not read selected photo.",
            sizeErrorMessage = "Photo must be 10MB or smaller."
        )
    }

    private fun mergeLatestChatPage(existing: ChatData, latestPage: ChatData): ChatData {
        val committedExisting = existing.messages.filter { it.id > 0 }
        val latestFirstId = latestPage.messages.firstOrNull()?.id ?: Int.MAX_VALUE
        val preservedOlder = committedExisting.filter { it.id < latestFirstId }
        val mergedMessages = mergeMessagesAscending(preservedOlder, latestPage.messages)
        val preserveCursor = preservedOlder.isNotEmpty()

        return latestPage.copy(
            messages = mergedMessages,
            has_more = if (preserveCursor) existing.has_more else latestPage.has_more,
            next_before_message_id = if (preserveCursor) existing.next_before_message_id else latestPage.next_before_message_id,
            page_limit = if (preserveCursor) existing.page_limit else latestPage.page_limit
        )
    }

    private fun mergeOlderChatPage(existing: ChatData, olderPage: ChatData): ChatData {
        return existing.copy(
            match = olderPage.match ?: existing.match,
            other_user = olderPage.other_user,
            is_blocked = olderPage.is_blocked,
            can_message = olderPage.can_message,
            read_receipts_enabled = olderPage.read_receipts_enabled,
            chat_limit = olderPage.chat_limit ?: existing.chat_limit,
            typing = olderPage.typing,
            messages = mergeMessagesAscending(olderPage.messages, existing.messages),
            has_more = olderPage.has_more,
            next_before_message_id = olderPage.next_before_message_id,
            page_limit = olderPage.page_limit
        )
    }

    private fun mergeMessagesAscending(first: List<com.vibely.app.data.ChatMessagePayload>, second: List<com.vibely.app.data.ChatMessagePayload>): List<com.vibely.app.data.ChatMessagePayload> {
        return (first + second)
            .associateBy { it.id }
            .toSortedMap()
            .values
            .toList()
    }

    private fun mergeSupportMessages(
        first: List<SupportMessagePayload>,
        second: List<SupportMessagePayload>
    ): List<SupportMessagePayload> {
        return (first + second)
            .associateBy { it.id }
            .toSortedMap()
            .values
            .toList()
    }
}

class AuthViewModelFactory(
    private val authRepository: AuthRepository,
    private val profileRepository: ProfileRepository,
    private val discoverRepository: DiscoverRepository,
    private val supportRepository: SupportRepository,
    private val pushTokenManager: PushTokenManager,
    private val pendingChatMessageStore: PendingChatMessageStore
) : ViewModelProvider.Factory {
    @Suppress("UNCHECKED_CAST")
    override fun <T : ViewModel> create(modelClass: Class<T>): T {
        return AuthViewModel(authRepository, profileRepository, discoverRepository, supportRepository, pushTokenManager, pendingChatMessageStore) as T
    }
}
