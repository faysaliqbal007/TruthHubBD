# API list

Made from `php artisan route:list`. Send `Accept: application/json` with every request. The rules for each address are in the controllers.

For actions that change something, first request `/sanctum/csrf-cookie` and then send the cookie and its `X-XSRF-TOKEN` header.

## Open to everyone

No sign-in needed.

| Method | Address | Code |
| --- | --- | --- |
| GET | `/api/advertisement-ticker` | `AdvertisementController@ticker` |
| GET | `/api/advertisements` | `AdvertisementController@index` |
| GET | `/api/businesses` | `BusinessController@index` |
| GET | `/api/businesses/{business}/profile-image` | `BusinessProfileImageController@show` |
| GET | `/api/businesses/{slug}` | `BusinessController@show` |
| GET | `/api/businesses/{slug}/scam-cases` | `ScamCaseController@businessCases` |
| GET | `/api/community-overview` | `CommunityOverviewController` |
| GET | `/api/directory-data` | `Closure` |
| POST | `/api/email/verification-notification` | `VerificationController@resend` |
| POST | `/api/email/verify-code` | `VerificationController@verifyCode` |
| POST | `/api/forgot-password` | `PasswordResetLinkController@store` |
| GET | `/api/health` | `Closure` |
| POST | `/api/location/resolve` | `LocationResolverController@resolve` |
| GET | `/api/location/search` | `LocationResolverController@search` |
| POST | `/api/reset-password` | `NewPasswordController@store` |
| GET | `/api/reviews` | `ReviewFeedController` |
| GET | `/api/reviews/recent` | `BusinessController@recentReviews` |
| GET | `/api/reviews/{review}` | `CommunityController@show` |
| GET | `/api/reviews/{review}/attachments/{index}` | `CommunityController@attachment` |
| GET | `/api/reviews/{review}/image` | `CommunityController@image` |
| GET | `/api/scam-cases` | `ScamCaseController@index` |
| GET | `/api/scam-cases/{caseCode}` | `ScamCaseController@show` |
| GET | `/api/scam-national-tally` | `CommunityOverviewController@scamNationalTally` |
| GET | `/api/search/omni` | `OmniSearchController@search` |
| GET | `/api/sponsored` | `OperationsController@sponsored` |
| GET | `/api/sponsored/showcase` | `OperationsController@sponsoredShowcase` |
| POST | `/api/sponsored/{id}/events` | `OperationsController@campaignEvent` |

## Signed-in members

Need a verified email and an account that is not restricted. Many also check ownership or role.

| Method | Address | Code |
| --- | --- | --- |
| GET | `/api/activity` | `OperationsController@activity` |
| GET | `/api/business-center` | `OperationsController@center` |
| POST | `/api/businesses` | `BusinessController@store` |
| POST | `/api/businesses/{business}/claims` | `BusinessClaimController@store` |
| GET | `/api/businesses/{business}/saved` | `OperationsController@savedState` |
| PUT | `/api/businesses/{business}/saved` | `OperationsController@save` |
| POST | `/api/businesses/{business}/scam-cases` | `ScamCaseController@store` |
| PATCH|POST | `/api/businesses/{id}` | `BusinessController@update` |
| POST | `/api/businesses/{id}/reviews` | `BusinessController@storeReview` |
| PATCH | `/api/moderation/content/{type}/{id}` | `OperationsController@moderateContent` |
| GET | `/api/moderation/evidence/{evidence}` | `OperationsController@evidence` |
| GET | `/api/moderation/reports` | `OperationsController@reports` |
| PATCH | `/api/moderation/reports/{id}` | `OperationsController@handleReport` |
| POST | `/api/moderation/reports/{id}/respond` | `OperationsController@respondToReport` |
| GET | `/api/moderation/reviews/{review}/attachments` | `OperationsController@reviewAttachments` |
| GET | `/api/moderation/reviews/{review}/attachments/{index}` | `OperationsController@reviewAttachment` |
| GET | `/api/moderation/scam-cases` | `ScamCaseController@queue` |
| PATCH | `/api/moderation/scam-cases/{scamCase}` | `ScamCaseController@transition` |
| GET | `/api/my-cases/{caseCode}` | `ScamCaseController@myCase` |
| GET | `/api/notifications` | `CommunityController@notifications` |
| PATCH | `/api/notifications/{id}/read` | `CommunityController@markRead` |
| PATCH | `/api/profile` | `ProfileController@update` |
| POST | `/api/reports` | `CommunityController@report` |
| DELETE | `/api/reviews/{id}` | `AdminController@deleteReview` |
| PATCH | `/api/reviews/{review}` | `OperationsController@editReview` |
| POST | `/api/reviews/{review}/comments` | `CommunityController@comment` |
| PUT | `/api/reviews/{review}/official-response` | `OperationsController@respond` |
| PUT | `/api/reviews/{review}/reaction` | `CommunityController@react` |
| POST | `/api/scam-cases/{scamCase}/appeals` | `OperationsController@appeal` |
| POST | `/api/scam-cases/{scamCase}/evidence` | `ScamCaseController@addEvidence` |
| POST | `/api/scam-cases/{scamCase}/reporter-response` | `ScamCaseController@reporterResponse` |
| POST | `/api/scam-cases/{scamCase}/resolve` | `ScamCaseController@resolve` |
| POST | `/api/scam-cases/{scamCase}/subject-response` | `ScamCaseController@subjectResponse` |
| POST | `/api/security/enroll` | `SecurityController@enroll` |
| GET | `/api/security/status` | `SecurityController@status` |
| POST | `/api/security/verify` | `SecurityController@verify` |
| GET | `/api/user` | `Closure` |

## Staff

Addresses under `/api/admin`. The controllers check for the moderator or admin role.

| Method | Address | Code |
| --- | --- | --- |
| GET | `/api/admin/advertisement-ticker` | `AdvertisementController@adminTicker` |
| PATCH | `/api/admin/advertisement-ticker` | `AdvertisementController@updateTicker` |
| GET | `/api/admin/advertisements` | `AdvertisementController@adminIndex` |
| POST | `/api/admin/advertisements` | `AdvertisementController@store` |
| POST | `/api/admin/advertisements/upload-image` | `AdvertisementController@uploadImage` |
| PATCH | `/api/admin/advertisements/{advertisement}` | `AdvertisementController@update` |
| GET | `/api/admin/appeals` | `OperationsController@appeals` |
| PATCH | `/api/admin/appeals/{id}` | `OperationsController@decideAppeal` |
| GET | `/api/admin/audit-logs` | `OperationsController@auditLog` |
| POST | `/api/admin/broadcast-notification` | `AdminController@broadcastNotification` |
| GET | `/api/admin/business-claims` | `BusinessClaimController@queue` |
| PATCH | `/api/admin/business-claims/{businessClaim}` | `BusinessClaimController@decide` |
| GET | `/api/admin/businesses` | `AdminController@allBusinesses` |
| PATCH | `/api/admin/businesses/{business}/facts` | `DirectoryCorrectionController@update` |
| POST | `/api/admin/businesses/{business}/merge` | `OperationsController@merge` |
| DELETE | `/api/admin/businesses/{id}` | `AdminController@deleteOrganization` |
| POST | `/api/admin/businesses/{id}/approve` | `AdminController@approve` |
| GET | `/api/admin/businesses/{id}/details` | `AdminController@getOrganization` |
| PATCH|POST | `/api/admin/businesses/{id}/edit` | `AdminController@editOrganization` |
| POST | `/api/admin/businesses/{id}/reject` | `AdminController@reject` |
| GET | `/api/admin/campaigns` | `OperationsController@campaigns` |
| POST | `/api/admin/campaigns` | `OperationsController@createCampaign` |
| PATCH | `/api/admin/campaigns/{id}` | `OperationsController@updateCampaign` |
| GET | `/api/admin/claim-evidence/{businessClaim}` | `OperationsController@claimEvidence` |
| GET | `/api/admin/lookup` | `AdminController@lookup` |
| GET | `/api/admin/metrics` | `AdminController@metrics` |
| GET | `/api/admin/organization-images` | `BusinessProfileImageController@queue` |
| PATCH | `/api/admin/organization-images/{organizationImage}` | `BusinessProfileImageController@decide` |
| GET | `/api/admin/organization-images/{organizationImage}/preview` | `BusinessProfileImageController@preview` |
| GET | `/api/admin/pending-businesses` | `AdminController@pendingBusinesses` |
| DELETE | `/api/admin/reviews/{id}` | `AdminController@deleteReview` |
| DELETE | `/api/admin/reviews/{id}/broadcast` | `AdminController@declineReviewBroadcast` |
| POST | `/api/admin/reviews/{id}/broadcast` | `AdminController@broadcastReview` |
| DELETE | `/api/admin/scam-cases/{id}` | `AdminController@deleteScamCase` |
| PATCH | `/api/admin/scam-cases/{id}/alert` | `AdminController@toggleCaseAlert` |
| GET | `/api/admin/users` | `AdminController@users` |
| DELETE | `/api/admin/users/{id}` | `AdminController@deleteUser` |
| PATCH | `/api/admin/users/{id}/claim-access` | `AdminController@toggleClaimAccess` |
| PATCH | `/api/admin/users/{id}/restrict` | `AdminController@toggleUserRestriction` |
| PATCH | `/api/admin/users/{id}/role` | `AdminController@updateUserRole` |
| POST | `/api/admin/users/{id}/verify-email` | `AdminController@verifyUserEmail` |

## Sign-in and account

These do not use the `/api` prefix.

| Method | Address | Code |
| --- | --- | --- |
| GET | `/auth/google/callback` | `GoogleAuthController@callback` |
| GET | `/auth/google/redirect` | `GoogleAuthController@redirect` |
| POST | `/email/verification-notification` | `VerificationController@resend` |
| POST | `/email/verify-code` | `VerificationController@verifyCode` |
| GET | `/email/verify/{id}/{hash}` | `VerificationController@verify` |
| POST | `/forgot-password` | `PasswordResetLinkController@store` |
| GET | `/login` | `Closure` |
| POST | `/login` | `AuthenticatedSessionController@store` |
| POST | `/logout` | `AuthenticatedSessionController@destroy` |
| POST | `/register` | `RegisteredUserController@store` |
| POST | `/reset-password` | `NewPasswordController@store` |
| GET | `/storage/scam-media/{filename}` | `Closure` |
