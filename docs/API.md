# API Documentation

The application is server-rendered; JSON endpoints exist for the public QR flow and the payment webhook.

## Public QR (no auth; CSRF token from the page; rate-limited)
| Method | Path | Body | Response |
|---|---|---|---|
| POST | `/r/{publicId}/session` | `{language, item_id?}` | `{ok, session}` (uuid) · 429 if per-IP cap hit |
| POST | `/r/{publicId}/session/{uuid}/answers` | `{answers: {questionId: {value, other?}}, comments?}` | `{ok, ai_available}` · 422 with per-question errors |
| POST | `/r/{publicId}/session/{uuid}/generate` | `{request_id}` (client UUID, idempotency) | `{ok:true, review, remaining_regenerations}` or `{ok:false, code: incomplete|unavailable|regen_limit|ai_failed|duplicate, error}` |
| POST | `/r/{publicId}/event` | `{type: copied|write_own, session?}` | `{ok}` |
| GET | `/r/{publicId}/google?s={uuid}` | — | 302 to the validated Google review URL |

Answer value types: single_select/dropdown/like_dislike/yes_no → option string (or `"__other"`), multi_select → array, star/emoji → int, text → string.

## Razorpay webhook
`POST /webhooks/razorpay` — header `X-Razorpay-Signature` (HMAC-SHA256 of raw body with webhook secret), `X-Razorpay-Event-Id`.
200 `{ok}` processed · 200 `{ok, duplicate:true}` already processed · 400 invalid signature · 500 processing error (Razorpay retries).

## Internal service API
Business operations are exposed as service classes (see ARCHITECTURE.md) — e.g. `CheckoutService::build`, `PaymentService::confirmCaptured`, `ExtensionService::extend`, `CommissionService::recordForOrder`, `WalletService::debit` — so a future REST API can wrap them without duplicating rules.
