# 03 Backend Blueprint: Trip OS MVP (Final)

## 1. Backend Architecture
- **Framework:** Laravel 11.x (or latest stable).
- **Authentication:** Laravel Sanctum (Token-based).
- **API Versioning:** `/api/v1/`.
- **Primary Design:** Resource-based controllers with FormRequest validation and API Resources for consistent JSON output.
- **AI Orchestration:** Dedicated `GeminiService` for prompt handling and API communication.
- **Conflict Strategy:** "Last-Write-Wins" for MVP.

---

## 2. Database Schema

### 2. Core Entities
- **users:** `id, name, email, password, profile_photo_path, timezone`.
- **user_devices:** `id, user_id, fcm_token, device_type (ios/android), last_seen_at`.
- **trips:** `id, name, destination, start_date, end_date, total_budget, currency, cover_image_path, invite_code (unique, nullable), invite_expiry (nullable)`.
- **trip_user:** `trip_id, user_id, role ('owner', 'editor')`.
- **categories:** `id, name, type ('expense', 'document', 'checklist'), icon`.
- **trip_days:** `id, trip_id, date, day_number, theme_title`.
- **itinerary_items:** `id, trip_day_id, title, description, time, location_name, map_link, sort_order, created_by_user_id`.
- **expenses:** `id, trip_id, category_id, amount, currency, title, date, type ('planned', 'actual'), created_by_user_id`.
- **checklist_items:** `id, trip_id, category_id, name, is_checked, is_shared (boolean), assigned_user_id (nullable), created_by_user_id`.
- **bookings:** `id, trip_id, trip_day_id (nullable), type ('flight', 'hotel', 'transport'), reference_number, details (json), provider_name, start_time, end_time`.
- **documents:** `id, trip_id, category_id, file_name, file_path, file_type, uploaded_by_user_id, size_bytes`.
- **notes:** `id, trip_id, title, content, is_locked, created_by_user_id`.
- **emergency_contacts:** `id, trip_id, name, relationship, phone, email, notes`.
- **reminders:** `id, trip_id, user_id, title, body, scheduled_at, status ('pending', 'processing', 'completed')`.
- **notification_logs:** `id, user_id, reminder_id (nullable), title, body, data (json), sent_at`.
- **ai_generation_logs:** `id, trip_id, feature, model, prompt_hash, response_payload (json, nullable), error_message (text, nullable), token_count, status ('success', 'failure'), created_by_user_id, expires_at (nullable)`.

---

## 3. Relationships
- **User** has many **Devices**, **Trips** (through `trip_user`), **Reminders**, and **Logs**.
- **Trip** has many **Trip_Days**, **Expenses**, **Checklist_Items**, **Bookings**, **Documents**, **Notes**, **Emergency_Contacts**, and **Reminders**.
- **Trip_Day** has many **Itinerary_Items**.
- **Category** has many **Expenses**, **Documents**, and **Checklist_Items**.

---

## 4. API Endpoints by Module

### 4.1 Auth & Profile
- `POST /api/v1/login` / `POST /api/v1/register`
- `GET /api/v1/profile` (Show User Profile)
- `PATCH /api/v1/profile` (Update User Profile)
- `POST /api/v1/logout`
- `POST /api/v1/devices` (Register/Update FCM Token)

### 4.2 Trips & Collaboration
- `GET /api/v1/trips` (Trip List)
- `POST /api/v1/trips` (Create Trip)
- `GET /api/v1/trips/{trip}` (Show Details)
- `PATCH /api/v1/trips/{trip}` (Update Trip)
- `DELETE /api/v1/trips/{trip}` (Owner only)
- `POST /api/v1/trips/{trip}/invite/generate` (Generate new code; invalidates old)
- `POST /api/v1/trips/join` (Body: `invite_code` - Accept invite)

### 4.3 Itinerary & Days
- `GET /api/v1/trips/{trip}/days`
- `POST /api/v1/trips/{trip}/days`
- `PATCH /api/v1/days/{day}`
- `DELETE /api/v1/days/{day}`
- `POST /api/v1/days/{day}/activities`
- `PATCH /api/v1/activities/{activity}`
- `DELETE /api/v1/activities/{activity}`

### 4.4 Financials (Expenses - Explicit)
- `GET /api/v1/trips/{trip}/expenses`
- `POST /api/v1/trips/{trip}/expenses`
- `PATCH /api/v1/expenses/{expense}`
- `DELETE /api/v1/expenses/{expense}`

### 4.5 Checklist (Explicit)
- `GET /api/v1/trips/{trip}/checklist`
- `POST /api/v1/trips/{trip}/checklist`
- `PATCH /api/v1/checklist/{item}`
- `DELETE /api/v1/checklist/{item}`
- **Permissions:** Shared items are viewable/editable by all. Personal items are only visible to the creator. `assigned_user_id` toggle allows focusing a shared item on a specific user.

### 4.6 Logistics & Vault (Explicit)
- `GET /api/v1/trips/{trip}/bookings`
- `POST /api/v1/trips/{trip}/bookings`
- `PATCH /api/v1/bookings/{booking}`
- `DELETE /api/v1/bookings/{booking}`
- `GET /api/v1/trips/{trip}/documents` (List)
- `POST /api/v1/trips/{trip}/documents` (Upload)
- `GET /api/v1/documents/{document}/download` (Stream)
- `DELETE /api/v1/documents/{document}` (Owner/Uploader)
- `GET /api/v1/trips/{trip}/notes`
- `POST /api/v1/trips/{trip}/notes`
- `PATCH /api/v1/notes/{note}`
- `DELETE /api/v1/notes/{note}`
- `GET /api/v1/trips/{trip}/emergency-contacts`
- `POST /api/v1/trips/{trip}/emergency-contacts`
- `PATCH /api/v1/emergency-contacts/{contact}`
- `DELETE /api/v1/emergency-contacts/{contact}`
- `GET /api/v1/trips/{trip}/reminders`
- `POST /api/v1/trips/{trip}/reminders`
- `PATCH /api/v1/reminders/{reminder}`
- `DELETE /api/v1/reminders/{reminder}`

### 4.7 AI Orchestration (Trip Scoped)
- `POST /api/v1/trips/{trip}/ai/itinerary/suggest` (Gemini-2.5-Flash)
- `POST /api/v1/trips/{trip}/ai/packing/suggest` (Gemini-2.5-Flash-Lite)
- `POST /api/v1/trips/{trip}/ai/budget/forecast` (Gemini-2.5-Flash-Lite)

---

## 5. Validation and Auth Rules
- **Policies:**
    - Explicit resource policies for `Expense`, `Checklist`, `Booking`, `Note`, `EmergencyContact`, `Reminder`.
    - Generally: Member view; Creator/Owner/Editor update; Creator/Owner delete.
- **File Validation:**
    - Allowed Types: `pdf, jpg, jpeg, png, docx`.
    - Max Size: `5MB`.
    - Sanitization: Store in `storage/app/private/`.

---

## 6. Invite/Join Logic
- Generating a new `invite_code` automatically invalidates the previous one (Last-code-wins).
- `invite_expiry` is set at generation (e.g., 7 days).

---

## 7. JSON Response Standard
- Always return `success`, `data`/`error`, and `message`.

---

## 8. Gemini Integration Strategy
- Prompt using Blade templates.
- Log full response payload in `ai_generation_logs` for "Draft" recovery.

---

## 9. Handoff Notes for Frontend and QA
- Use trip-scoped routes for all list operations.
- Handle multi-device device registration on app start.
