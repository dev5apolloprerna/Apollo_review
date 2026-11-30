# Apollo Review REST API (v1)

Base URL: `https://YOUR-DOMAIN/api/v1` (local: `http://127.0.0.1:8000/api/v1`).
Every response is JSON in this form: `{ "ok": true, "data": … }` or `{ "ok": false, "error": "message", "code": "machine_code" }`.
Validation errors return **422** with `{ "message": …, "errors": { "field": ["…"] } }`.

There are two parts:

| Part | Who uses it | Auth |
|---|---|---|
| **Review flow API** `/review/{publicId}/…` | A mobile app, tablet/kiosk, or the business's own website that shows the review questions to end customers | None (public, rate-limited 60/min per IP; AI 4/min) |
| **Business API** `/business/…` | The business's own systems (CRM, reports, WhatsApp bot…) to read its feedback & reviews | API key (read-only) |

> **Google policy:** the API follows the same rules as the QR page. Every customer, whatever rating they give, must be offered the Google review link — do **not** hide it for poor ratings ("review gating" is against Google's policy and can get reviews removed).

---

## 1. Review flow API (public)

`{publicId}` is the campaign's public ID — the last part of the QR link `https://YOUR-DOMAIN/r/{publicId}`. The business can also copy it from the Business API (`/business/campaigns`).

### Flow

```
GET  /review/{publicId}                       1. load business, questions and rating rules
POST /review/{publicId}/sessions              2. start (optionally with product/service)
POST /review/{publicId}/sessions/{id}/answers 3. submit answers
POST /review/{publicId}/sessions/{id}/generate 4. (optional) AI review draft — customer edits it
POST /review/{publicId}/sessions/{id}/events  5. (optional) log "copied" / "write_own"
POST /review/{publicId}/sessions/{id}/google  6. log click → open returned Google URL
```

### 1.1 `GET /review/{publicId}` — load the questionnaire

```bash
curl https://YOUR-DOMAIN/api/v1/review/AbC123xYz
```

```json
{
  "ok": true,
  "data": {
    "campaign": { "public_id": "AbC123xYz", "name": "Front desk", "welcome_message": null, "thank_you_message": null,
                  "brand_color": "#4f46e5", "qr_url": "https://YOUR-DOMAIN/r/AbC123xYz",
                  "languages": { "en": "English", "hi": "हिन्दी", "gu": "ગુજરાતી" }, "default_language": "en" },
    "business": { "name": "Smile Dental", "city": "Ahmedabad", "logo_url": null },
    "collecting": true,
    "ai_available": true,
    "google_review_url": "https://g.page/r/xxxx/review",
    "items": [ { "id": 12, "name": "Dental Cleaning", "type": "service" } ],
    "questions": [
      { "id": 101, "title": "How would you rate your overall experience?", "type": "star_rating", "options": [1,2,3,4,5],
        "required": true, "scale": 5, "show_for": [] },
      { "id": 102, "title": "Sorry about that. What went wrong?", "type": "multi_select",
        "options": ["Long waiting time","Staff behaviour"], "required": false, "allow_other": true, "show_for": ["poor"] },
      { "id": 103, "title": "Glad you liked it! What did you like the most?", "type": "multi_select",
        "options": ["Friendly staff","Quick service"], "required": false, "allow_other": true, "show_for": ["good"] }
    ],
    "rating_flow": {
      "rating_question_id": 101,
      "groups": { "poor": { "label": "Poor", "values": [1,2] }, "average": { "label": "Average", "values": [3] }, "good": { "label": "Good", "values": [4,5] } },
      "rule": "Ask a question when its show_for is empty, or when the answer to rating_question_id falls in one of its show_for groups."
    }
  }
}
```

If `collecting` is `false` (campaign paused / not published), show a short "not collecting feedback" message and still offer `google_review_url`.

**Question types** and the value to send back:

| type | options | answer value |
|---|---|---|
| `single_select`, `dropdown` | list of strings | one option string, or `"__other"` + `other` text |
| `multi_select` | list of strings | array of option strings (respect `min_select` / `max_select`) |
| `yes_no` | `Yes`, `No` (+ `Partially`) | one option string |
| `like_dislike` | `Like`, `Dislike` (+ `Neutral`) | one option string |
| `star_rating` | `[1 … scale]` | integer 1…scale |
| `emoji_rating` | 5 emojis | integer 1…5 (position) |
| `short_text`, `long_text` | — | string (≤ `max_chars`) |

**Rating-based questions:** ask `rating_question_id` first. When the customer answers it, find their group from `rating_flow.groups` and only show questions whose `show_for` is empty or contains that group. The server applies the same rule: questions not shown are not required and their answers are ignored.

### 1.2 `POST /review/{publicId}/sessions` — start

```bash
curl -X POST https://YOUR-DOMAIN/api/v1/review/AbC123xYz/sessions \
  -H "Content-Type: application/json" -d '{"language":"en","item_id":12}'
```
`201` → `{ "ok": true, "data": { "session_id": "9b1c…-uuid", "language": "en" } }`
Errors: `409 not_collecting`, `429 rate_limited`.

### 1.3 `POST /review/{publicId}/sessions/{session_id}/answers` — submit

```bash
curl -X POST https://YOUR-DOMAIN/api/v1/review/AbC123xYz/sessions/9b1c…/answers \
  -H "Content-Type: application/json" \
  -d '{"answers": {"101": 2, "102": {"value": ["Long waiting time","__other"], "other": "Parking was full"}}, "comments": "Waited 40 minutes"}'
```
Answers are keyed by question id. Each value is either the plain value or `{ "value": …, "other": "text" }`.

`200` →
```json
{ "ok": true, "data": { "session_id": "9b1c…", "rating": { "value": 2, "max": 5, "group": "poor" },
  "ai_available": true, "google_review_url": "https://g.page/r/xxxx/review" } }
```
`422` if a shown required question is missing / an option is invalid, or if the session was already submitted.

### 1.4 `POST /review/{publicId}/sessions/{session_id}/generate` — AI review draft (optional)

```bash
curl -X POST …/sessions/9b1c…/generate -H "Content-Type: application/json" -d '{"request_id":"a-unique-id-per-click"}'
```
`200` → `{ "ok": true, "data": { "review": "I visited Smile Dental for …", "remaining_regenerations": 1, "google_review_url": "…" } }`

Call again with a **new** `request_id` to regenerate. Errors (`ok:false`): `403 unavailable` (trial over / no AI allowance — let the customer write their own), `409 duplicate` (same request_id), `422 incomplete` (answers not submitted), `429 regen_limit`, `503 ai_failed` (try again or write own). Failed generations never use the business's AI allowance.

The draft is a suggestion — show it in an **editable** text box. The customer posts it on Google themselves and chooses their own stars.

### 1.5 `POST /review/{publicId}/sessions/{session_id}/events`

`{"type": "copied"}` when the review text is copied, `{"type": "write_own"}` when the customer writes their own. → `{ "ok": true }`

### 1.6 `POST /review/{publicId}/sessions/{session_id}/google` (or `POST /review/{publicId}/google` without a session)

Logs the Google click (for analytics) and returns the link to open:
`{ "ok": true, "data": { "url": "https://g.page/r/xxxx/review" } }` — `404 no_google_link` if the business has not set one.

---

## 2. Business API (API key)

**Get a key:** Business panel → **Account → API Access** → *Create API key*. The key (`ar_live_…`) is shown **once** — store it safely on your server. Revoke it there at any time. Never put the key in a mobile app or web page; it is for server-to-server use.

Send it in a header (either works):
```
Authorization: Bearer ar_live_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
X-Api-Key: ar_live_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```
`401 unauthenticated` = missing/invalid/revoked key, `403 account_inactive` = account suspended. Limit: 120 requests/min per key.

| Method & path | Returns |
|---|---|
| `GET /business/me` | account name, status, number of profiles and campaigns |
| `GET /business/profiles` | each business profile with its QR campaigns and each campaign's plan (trial/paid, expiry, AI used) |
| `GET /business/campaigns` | all QR campaigns: `public_id`, `qr_url`, `review_api_url`, status, plan |
| `GET /business/feedback` | paginated feedback & reviews (newest first) |
| `GET /business/feedback/{id}` | one feedback (id = `session_id`) |
| `GET /business/summary` | totals for a period (default last 30 days) |

### `GET /business/feedback`

Filters (all optional): `campaign` (public_id), `rating` (`poor` \| `average` \| `good`), `sentiment` (`positive` \| `neutral` \| `negative` \| `mixed`), `from`, `to` (`YYYY-MM-DD`), `per_page` (1–100, default 25), `page`.

```bash
curl "https://YOUR-DOMAIN/api/v1/business/feedback?rating=poor&from=2026-11-01" -H "Authorization: Bearer ar_live_…"
```
```json
{
  "ok": true,
  "data": [{
    "id": "9b1c…", "submitted_at": "2026-11-30T12:10:00+05:30",
    "campaign": { "public_id": "AbC123xYz", "name": "Front desk" }, "business_profile": "Smile Dental",
    "product_service": "Dental Cleaning", "language": "en",
    "rating": { "value": 2, "max": 5, "group": "poor" }, "sentiment": "negative", "comments": "Waited 40 minutes",
    "answers": [
      { "question_id": 101, "question": "How would you rate your overall experience?", "type": "star_rating", "asked_for": "everyone", "value": 2, "other": null },
      { "question_id": 102, "question": "Sorry about that. What went wrong?", "type": "multi_select", "asked_for": ["poor"], "value": ["Long waiting time","Other"], "other": "Parking was full" }
    ],
    "review_drafts": [ { "attempt": 1, "text": "…", "language": "en", "created_at": "…" } ],
    "actions": [ { "type": "started", "at": "…" }, { "type": "completed", "at": "…" }, { "type": "google_click", "at": "…" } ]
  }],
  "meta": { "page": 1, "per_page": 25, "total": 1, "last_page": 1, "next_page_url": null }
}
```
`review_drafts` are AI suggestions the customer could edit and post; Apollo Review cannot see whether a review was actually published on Google.

### `GET /business/summary?from=2026-11-01&to=2026-11-30&campaign=AbC123xYz`
```json
{ "ok": true, "data": { "from": "2026-11-01", "to": "2026-11-30", "qr_visits": 340, "feedback_received": 118,
  "average_rating_out_of_5": 4.31, "ratings": { "poor": 9, "average": 14, "good": 95 },
  "ai_review_drafts": 87, "reviews_copied": 70, "google_clicks": 101 } }
```

---

## 3. Quick JavaScript example (review flow)

```js
const API = 'https://YOUR-DOMAIN/api/v1/review/AbC123xYz';
const post = (url, body) => fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body) }).then(r => r.json());

const { data } = await fetch(API).then(r => r.json());
const { data: s } = await post(`${API}/sessions`, { language: 'en' });

const rating = 5;                                             // from your star widget
const group = Object.entries(data.rating_flow.groups).find(([, g]) => g.values.includes(rating))?.[0];
const toAsk = data.questions.filter(q => q.id === data.rating_flow.rating_question_id || !q.show_for.length || q.show_for.includes(group));

await post(`${API}/sessions/${s.session_id}/answers`, { answers: { [data.rating_flow.rating_question_id]: rating /* , …others */ }, comments: '' });
const draft = await post(`${API}/sessions/${s.session_id}/generate`, { request_id: crypto.randomUUID() });
const { data: g } = await post(`${API}/sessions/${s.session_id}/google`, {});
window.open(g.url, '_blank');                                 // customer pastes the (edited) draft on Google
```
