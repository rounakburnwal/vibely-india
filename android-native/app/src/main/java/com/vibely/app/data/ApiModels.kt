package com.vibely.app.data

import com.google.gson.annotations.SerializedName

data class ApiEnvelope<T>(
    val success: Boolean,
    val message: String,
    val data: T? = null
)

data class TokenPayload(
    val token: String,
    val token_type: String,
    val expires_at: String
)

data class AuthData(
    val token: TokenPayload,
    val user: UserPayload
)

data class MeData(
    val user: UserPayload
)

data class ProfileData(
    val profile: ProfilePayload?,
    val completion: CompletionPayload? = null,
    val is_premium: Boolean = false,
    val active_plan_key: String? = null,
    val active_plan_name: String? = null,
    val premium_expires_at: String? = null,
    val premium_badge: String? = null,
    val available_features: List<String> = emptyList()
)

data class AccountSettingsData(
    val privacy: PrivacySettingsPayload = PrivacySettingsPayload(),
    val notifications: NotificationSettingsPayload = NotificationSettingsPayload()
)

data class ProfilePreviewData(
    val profile: ProfilePayload,
    val verification: VerificationPayload
)

data class DiscoverData(
    val profile: DiscoverProfilePayload?,
    val like_limit: LikeLimitPayload,
    val super_likes: LikeLimitPayload? = null
)

data class RewindData(
    val profile: DiscoverProfilePayload? = null
)

data class LikesData(
    val likes: List<LikeReceivedPayload> = emptyList(),
    val locked: Boolean = false,
    val tier: String = "free",
    val teaser_count: Int = 0,
    val visible_count: Int = 0,
    val can_see_full_likes: Boolean = false,
    val upgrade_message: String? = null
)

data class MatchesData(
    val matches: List<MatchPayload> = emptyList()
)

data class MatchData(
    val match: MatchPayload
)

data class ChatData(
    val match_id: Int,
    val match: ChatMatchPayload? = null,
    val other_user: ChatUserPayload,
    val is_blocked: Boolean = false,
    val can_message: Boolean = true,
    val read_receipts_enabled: Boolean = false,
    val chat_limit: LikeLimitPayload? = null,
    val typing: ChatTypingPayload? = null,
    val messages: List<ChatMessagePayload> = emptyList(),
    val has_more: Boolean = false,
    val next_before_message_id: Int? = null,
    val page_limit: Int = 30
)

data class SupportChatData(
    val conversation: SupportConversationPayload,
    val messages: List<SupportMessagePayload> = emptyList()
)

data class SupportSendMessageData(
    val conversation: SupportConversationPayload,
    val message: SupportMessagePayload
)

data class SupportConversationPayload(
    val id: Long,
    val user_id: Int,
    val status: String = "open",
    val last_message_at: String? = null,
    val created_at: String? = null,
    val updated_at: String? = null
)

data class SupportMessagePayload(
    val id: Long,
    val conversation_id: Long,
    val sender_type: String,
    val sender_user_id: Int? = null,
    val admin_user_id: Int? = null,
    val body: String = "",
    val read_at: String? = null,
    val created_at: String? = null
)

data class ChatTypingPayload(
    val is_typing: Boolean = false,
    val user_id: Int? = null,
    val name: String? = null,
    val last_typed_at: String? = null
)

data class ChatReceiptsData(
    val match_id: Int,
    val read_receipts_enabled: Boolean = false,
    val receipts: List<ChatReceiptPayload> = emptyList()
)

data class ChatSeenData(
    val match_id: Int,
    val updated: Int = 0,
    val last_seen_message_id: Int? = null
)

data class BlockedUsersData(
    val users: List<BlockedUserPayload> = emptyList()
)

data class PlansData(
    val plans: List<PremiumPlanPayload> = emptyList()
)

data class SubscriptionStatusData(
    val tier: String = "free",
    val display_name: String = "Free",
    val features: Map<String, Any> = emptyMap(),
    val is_premium: Boolean = false,
    val active_plan_key: String? = null,
    val active_plan_name: String? = null,
    val premium_expires_at: String? = null,
    val premium_badge: String? = null,
    val available_features: List<String> = emptyList(),
    val boosts: BoostStatusData? = null,
    val subscription: SubscriptionPayload? = null,
    val pending_payment: PendingPaymentPayload? = null
)

data class PayuStartData(
    val payment: PendingPaymentPayload,
    val payu: PayuCheckoutPayload
)

data class VerificationPayload(
    val status: String,
    val created_at: String?
)

data class CompletionPayload(
    val complete: Boolean,
    val missing: List<String> = emptyList(),
    val photo_count: Int = 0,
    val prompt_count: Int = 0,
    val interest_count: Int = 0
)

data class SignupRequest(
    val name: String,
    val email: String? = null,
    val phone: String? = null,
    val password: String,
    val device_name: String = "Android"
)

data class LoginRequest(
    val login: String,
    val password: String,
    val device_name: String = "Android"
)

data class GoogleLoginRequest(
    val id_token: String,
    val device_name: String = "Android"
)

data class UserPayload(
    val id: Int,
    val email: String?,
    val phone: String?,
    val role: String,
    val account_status: String,
    val is_verified: Boolean,
    val premium_plan: String,
    val premium_until: String?,
    val is_premium: Boolean = false,
    val active_plan_key: String? = null,
    val active_plan_name: String? = null,
    val premium_expires_at: String? = null,
    val premium_badge: String? = null,
    val available_features: List<String> = emptyList(),
    val free_likes_remaining: Int,
    val profile_complete: Boolean,
    val profile_completion: CompletionPayload? = null,
    val profile: ProfilePayload?
)

data class ProfilePayload(
    val user_id: Int,
    val name: String,
    val age: Int,
    val date_of_birth: String?,
    val gender: String,
    val interested_in: String = "everyone",
    val city: String,
    val bio: String?,
    val distance_km: Int = 25,
    val interests: List<String> = emptyList(),
    val dating_intention: String,
    val is_complete: Boolean,
    val is_visible: Boolean = true,
    val premium_badge: String? = null,
    val completion: CompletionPayload? = null,
    val verification: VerificationPayload? = null,
    val photos: List<PhotoPayload> = emptyList(),
    val prompts: List<PromptPayload> = emptyList()
)

data class DiscoverProfilePayload(
    val user_id: Int,
    val name: String,
    val age: Int,
    val city: String,
    val location: String? = null,
    val gender: String? = null,
    val interested_in: String = "everyone",
    val bio: String? = null,
    val dating_intention: String,
    val distance_km: Int = 25,
    val distance_text: String? = null,
    val is_verified: Boolean = false,
    val premium_plan: String = "free",
    val premium_badge: String? = null,
    val compatibility_score: Int? = null,
    val is_boosted: Boolean = false,
    val boost_expires_at: String? = null,
    val visibility_score: Double = 1.0,
    val interests: List<String> = emptyList(),
    val primary_photo_url: String? = null,
    val photo: PhotoPayload? = null,
    val photos: List<PhotoPayload> = emptyList(),
    val prompts: List<PromptPayload> = emptyList()
)

data class LikeLimitPayload(
    val allowed: Boolean = true,
    val tier: String = "free",
    val remaining: Int? = null,
    val limit: Int? = null,
    val message: String? = null
)

data class SwipeRequest(
    val target_user_id: Int
)

data class ChatSeenRequest(
    val visible_message_id: Int
)

data class SwipeData(
    val choice: String,
    val matched: Boolean = false,
    val is_match: Boolean = false,
    val match_id: Int? = null,
    val matched_user: DiscoverProfilePayload? = null,
    val super_likes: LikeLimitPayload? = null
)

data class SuperLikeStatusData(
    val super_likes: LikeLimitPayload
)

data class BoostStatusData(
    val boosts_available: Int = 0,
    val boost_active: Boolean = false,
    val boost_expires_at: String? = null,
    val active_boost: ActiveBoostPayload? = null
)

data class ActiveBoostPayload(
    val id: Int,
    val activated_at: String? = null,
    val expires_at: String? = null,
    val status: String = ""
)

data class BoostHistoryData(
    val history: List<BoostHistoryPayload> = emptyList(),
    val status: BoostStatusData = BoostStatusData()
)

data class BoostHistoryPayload(
    val id: Int,
    val boost_id: Int? = null,
    val action: String = "",
    val status: String = "",
    val granted_for_week_start: String? = null,
    val activated_at: String? = null,
    val expires_at: String? = null,
    val created_at: String? = null
)

data class ReferralDashboardData(
    val referral_code: String = "",
    val share_link: String = "",
    val reward_amount: Int = 20,
    val friend_reward_amount: Int = 20,
    val total_referrals: Int = 0,
    val verified_referrals: Int = 0,
    val pending_referrals: Int = 0,
    val credits_earned: Int = 0,
    val pending_credits: Int = 0
)

data class LikeReceivedPayload(
    val user_id: Int,
    val name: String,
    val age: Int = 0,
    val city: String = "",
    val is_verified: Boolean = false,
    val image_url: String? = null,
    val bio: String? = null,
    val interests: List<String> = emptyList(),
    val liked_at: String? = null,
    val locked: Boolean = false,
    val can_like_back: Boolean = true
)

data class MatchPayload(
    val id: Int,
    val other_user_id: Int,
    val name: String,
    val age: Int = 0,
    val city: String,
    val is_verified: Boolean = false,
    val premium_plan: String = "free",
    val image_url: String? = null,
    val last_message: String? = null,
    val last_message_at: String? = null,
    val unread_count: Int = 0,
    val created_at: String
)

data class ChatMatchPayload(
    val id: Int,
    val created_at: String
)

data class ChatUserPayload(
    val user_id: Int,
    val name: String,
    val age: Int = 0,
    val city: String = "",
    val is_verified: Boolean = false,
    val premium_plan: String = "free",
    val image_url: String? = null
)

data class ChatMessagePayload(
    val id: Int = 0,
    @SerializedName(value = "sender_user_id", alternate = ["sender_id"])
    val sender_user_id: Int = 0,
    val sender_name: String? = null,
    val mine: Boolean = false,
    @SerializedName(value = "body", alternate = ["message"])
    val body: String = "",
    val message_type: String = "text",
    val image_url: String? = null,
    val audio_url: String? = null,
    val media_mime: String? = null,
    val media_width: Int? = null,
    val media_height: Int? = null,
    @SerializedName(value = "media_size", alternate = ["media_size_bytes"])
    val media_size: Int? = null,
    @SerializedName(value = "media_duration_seconds", alternate = ["duration_seconds"])
    val media_duration_seconds: Int? = null,
    val waveform_samples: List<Int>? = null,
    val time: String = "",
    val created_at: String? = null,
    val client_message_id: String? = null,
    val reply_to_message_id: Int? = null,
    val reply: ReplyPreviewPayload? = null,
    val status: String = "delivered",
    val is_read: Boolean = false,
    @SerializedName(value = "read_at", alternate = ["seen_at"])
    val read_at: String? = null,
    val read_receipt_visible: Boolean = false,
    val reactions: List<MessageReactionPayload> = emptyList(),
    val my_reaction: String? = null
)

data class MessageReactionPayload(
    val reaction: String,
    val count: Int = 0,
    val mine: Boolean = false
)

data class MessageReactionData(
    val message_id: Int,
    val reactions: List<MessageReactionPayload> = emptyList(),
    val my_reaction: String? = null,
    val removed: Boolean = false
)

data class MessageReactionRequest(
    val reaction: String
)

data class ReplyPreviewPayload(
    val id: Int = 0,
    @SerializedName(value = "sender_user_id", alternate = ["sender_id"])
    val sender_user_id: Int? = null,
    val sender_name: String? = null,
    @SerializedName(value = "body", alternate = ["message"])
    val body: String = "Original message unavailable",
    val unavailable: Boolean = false
)

data class ChatReceiptPayload(
    val message_id: Int,
    val is_read: Boolean = false,
    val read_at: String? = null,
    val status: String = "delivered"
)

data class SendMessageRequest(
    val body: String,
    val reply_to_message_id: Int? = null,
    val client_message_id: String? = null
)

data class SupportSendMessageRequest(
    val body: String
)

data class TypingRequest(
    val is_typing: Boolean = true
)

data class ReportUserRequest(
    val reported_user_id: Int,
    val match_id: Int? = null,
    val reason: String,
    val note: String? = null
)

data class BlockUserRequest(
    val blocked_user_id: Int,
    val match_id: Int? = null
)

data class PhotoIdRequest(
    val photo_id: Int
)

data class PhotoReorderRequest(
    val photo_ids: List<Int>
)

data class PrivacySettingsPayload(
    val show_age: Boolean = true,
    val show_city: Boolean = true,
    val is_visible: Boolean = true,
    val discoverable: Boolean = true
)

data class PrivacyUpdateRequest(
    val is_visible: Boolean,
    val discoverable: Boolean = is_visible
)

data class NotificationSettingsPayload(
    val new_matches: Boolean = true,
    val new_messages: Boolean = true,
    val likes: Boolean = true,
    val promotions: Boolean = true,
    val push_enabled: Boolean = true
)

data class DeleteAccountRequest(
    val confirmation: String
)

data class UnmatchRequest(
    val match_id: Int
)

data class BlockedUserPayload(
    val user_id: Int,
    val name: String,
    val age: Int = 0,
    val city: String = "",
    val is_verified: Boolean = false,
    val image_url: String? = null,
    val blocked_at: String? = null
)

data class PremiumPlanPayload(
    val id: Int,
    val slug: String,
    val name: String,
    val price_inr: Int,
    val duration_days: Int,
    val weekly_like_limit: Int? = null,
    val boost_uses: Int = 0,
    val features: List<String> = emptyList(),
    val savings_label: String = "",
    val badge: String = ""
)

data class SubscriptionPayload(
    val id: Int,
    val plan_slug: String,
    val plan_name: String,
    val start_date: String,
    val end_date: String,
    val status: String
)

data class PendingPaymentPayload(
    val id: Int,
    val txnid: String,
    val amount: Int,
    val currency: String,
    val status: String,
    val plan_slug: String,
    val plan_name: String,
    val created_at: String? = null
)

data class PayuCheckoutPayload(
    val checkout_url: String,
    val checkout_page_url: String? = null,
    val method: String = "POST",
    val ready: Boolean = false,
    val payload: Map<String, String> = emptyMap()
)

data class PayuStartRequest(
    val plan_slug: String
)

data class DeviceTokenRequest(
    val device_token: String,
    val platform: String = "android",
    val device_id: String? = null,
    val app_version: String? = null
)

data class ReferralApplyRequest(
    val code: String
)

data class PromptPayload(
    val prompt: String,
    val answer: String
)

data class PhotoPayload(
    val id: Int,
    val url: String,
    val thumbnail_url: String,
    val moderation_status: String,
    val is_primary: Boolean
)

data class ProfileUpdateRequest(
    val name: String,
    val date_of_birth: String,
    val gender: String,
    val city: String,
    val bio: String,
    val dating_intention: String? = null,
    val distance_km: Int = 25
)

data class InterestsRequest(
    val interests: List<String>
)

data class PromptsRequest(
    val prompts: Map<String, String>
)
