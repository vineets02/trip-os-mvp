# 01 Project Blueprint: Trip OS MVP (Revised v2)

## 1. Project Understanding
Trip OS MVP is a mobile-first travel planning application designed primarily for couples (specifically for a Bali honeymoon initially) but reusable for any trip. It aims to provide a low-cost, high-utility tool for itinerary management, expense tracking, packing lists, and document storage, enhanced by Gemini AI for smart suggestions.

**Core Vision:** A production-safe, simple-to-host, and highly functional personal travel assistant that works offline-first where possible and leverages AI to accelerate planning without removing user control.

---

## 2. MVP Scope
The MVP consists of **Phase 1, Phase 2, and Phase 3** as defined in the `PROJECT_BRIEF.md`.

### Included in MVP (Phase 1-3)
- **User Management:** Auth (Laravel Sanctum), Profile, Couple/Collaboration sharing.
- **Trip Management:** Create, Read, Update, Delete (CRUD) for Trips.
- **Itinerary:** Day-wise planning, location cards (deep links to maps).
- **Financials:** Expense tracker (Planned vs. Actual), Budget prediction (AI).
- **Checklists:** Packing lists (Manual + AI suggestions).
- **Logistics:** Booking tracker (Flights, Hotels, Transport), Document vault (Passport/Visa).
- **Communications:** Reminders and Push Notifications (Expo + FCM).
- **AI Integration:** Itinerary suggestions, Smart packing, Budget risk insights, Personalization.

### Explicitly Excluded (Phase 4)
- Public launch features (referrals, premium plans).
- Affiliate/Direct bookings.
- Paid Maps SDK (Google/Apple Maps SDKs).
- Third-party flight/hotel scraping.
- High-scale enterprise admin panels.

---

## 3. Architecture
A standard Client-Server architecture optimized for mobile and low-cost hosting.

- **Mobile Client:** React Native (Expo) - Logic and UI.
- **Backend API:** Laravel - Auth, Database logic, Gemini API Orchestration, Push Notification trigger.
- **Database:** MySQL/MariaDB - Persistent storage.
- **AI Engine:** Gemini 2.5 Flash / Flash Lite (via Backend only).
- **Notifications:** Firebase Cloud Messaging (FCM) + Expo.
- **Deep Linking:** Native Map apps for navigation (Google/Apple Maps).

---

## 4. Product Rules
- **AI-User Interaction:** AI output must always be reviewable and editable before saving.
- **Manual Control:** Manual creation and editing of all data (itinerary, packing, budget) must always function without AI.
- **Data Integrity:** AI must never auto-overwrite user-created content; suggestions are additions or drafts only.
- **Stability:** Every AI feature must have a deterministic fallback or template for offline/failure scenarios.

---

## 5. Collaboration & Permissions
- **Roles:**
    - **Owner:**
        - Can create, edit, delete the trip.
        - Can invite editors.
        - Can create, edit, and delete any component (Itinerary, Expense, Note, etc.).
        - Can upload/delete **any** document.
    - **Editor:**
        - Can create and edit itinerary, expenses, and checklists.
        - Cannot delete the trip itself or manage invitations.
        - Can upload any document.
        - Can delete **only** documents they uploaded.
- **Delete Permissions:** Editors generally delete items they created; Owners can delete anything.
- **Document Permissions:** Shared documents are viewable by all collaborators.
- **Conflict Strategy:** Simple "Last-Write-Wins" for shared edits in MVP to keep logic lean.

---

## 6. Modules

### Backend (Laravel)
- **Auth Module:** Laravel Sanctum for API token management.
- **Collaboration Module:** Multi-user access to a single trip ID (Sharing).
- **Trip Module:** Logic for managing trips, days, and items.
- **AI Orchestrator:** Prompt management, Gemini API calls, Output validation, Fallback logic.
- **Notification Module:** Schedulers for reminders and FCM triggers.
- **Vault Module:** Secure file meta-data for documents.

### Frontend (React Native)
- **Auth Screens:** Login, Register, Profile.
- **Dashboard:** Active Trip overview, upcoming tasks.
- **Trip Planner:** Itinerary timeline, Day-wise detail view.
- **Expense Center:** Split-view for budgeting and actual spending.
- **Checklist/Packing:** Interactive lists.
- **Document Vault:** Secure-looking list for travel docs.

---

## 7. Data Entities

| Entity | Description |
| :--- | :--- |
| **User** | System user (Email, Name, Hashed Password). |
| **Trip** | Root entity (Name, Destination, From Date, To Date, Budget, Type). |
| **Trip_User** | Pivot for collaboration (TripID, UserID, Role: Owner/Editor). |
| **Trip_Day** | Day-specific metadata (TripID, Date, DayNumber, Summary/Theme). |
| **Itinerary_Item** | Activities per day (TripDayID, Time, Location, Description, MapLink, SortOrder). |
| **Expense** | Spending records (TripID, CategoryID, Amount, Type: Planned/Actual). |
| **Category** | Shared lookup table (Name, Type: 'expense' or 'document'). |
| **Checklist_Item** | Packing/Task items (TripID, ItemName, IsChecked, CategoryID). |
| **Booking** | Logistics details (TripID, Type: Flight/Hotel, Reference, Details). |
| **Document** | Meta-data for travel docs (TripID, CategoryID, FileName, Path, UploadedByUserID). |
| **Note** | General or specific travel notes (TripID, Title, Content, IsLocked). |
| **Emergency_Contact** | Safety info (TripID, Name, Relation, Phone, Address). |
| **Notification_Reminder** | Scheduled alerts (TripID, UserID, Message, ScheduledAt, IsSent). |
| **AI_Generation_Log** | Tracking usage (TripID, Feature, PromptHash, Model, TokenCount, Status). |

---

## 8. AI Feature Placement & Strategy
AI handles "Drafting" and "Insight" generation.

- **Model Selection:**
    - **Gemini-2.5-Flash:** Used for complex Itinerary generation and structured day planning.
    - **Gemini-2.5-Flash-Lite:** Used for Packing List suggestions and Budget risk/spending insights where suitable.
- **Features:**
    - **AI Itinerary:** Triggered via "Suggest Activities". Gemini generates JSON day-blocks.
    - **AI Packing:** Triggered via "Smart Packing". Gemini generates items based on Destination + Season.
    - **AI Budget:** Triggered via "Get Insights". Gemini analyzes Planned vs Actual spend.

**Fallback Strategy:** If AI fails or quota is met, provide localized static templates (e.g., "Standard Bali Honeymoon Packing List").

---

## 9. Milestones

1.  **M1: Foundation:** Scaffold Laravel (Sanctum, Base Tables) and React Native (Nav, Auth Screens).
2.  **M2: Trip Core:** CRUD for Trips, Days, and Collaboration logic (Owner/Editor).
3.  **M3: Logistics & Financials:** Expenses, Bookings, Notes, and Checklists (Manual flows).
4.  **M4: AI Integration:** Gemini API implementation on backend + Suggestions workflows on frontend (Draft/Review/Save).
5.  **M5: Notifications & Safety:** FCM setup, Reminders, Emergency Contacts, Offline/Sync polish.
6.  **M6: Quality & QA:** Full test run (Manual + AI), Bug fixes, Performance check.

---

## 10. Handoffs

- **To @uiux:** Design a "Honeymoon-First" premium UI. Ensure AI suggestions are clearly marked as "Drafts" that require user confirmation/editing. Support category filtering for expenses and documents based on the `Category` lookup table.
- **To @laravel_backend:** Use Laravel Sanctum. Implement the AI_Generation_Log early. Use the "Last-Write-Wins" conflict strategy. Ensure `Itinerary_Item` uses `TripDayID`.
- **To @react_native:** Focus on local state and smooth transitions. Ensure manual flows are first-class citizens.
- **To @qa:** Verify Owner vs Editor permissions, especially for document deletion. Test that manual itinerary creation works even if AI is disabled.

---

## 11. Risks
- **AI Cost/Quota:** Gemini Free Tier limits. Mitigation: AI_Generation_Log tracking and fallbacks.
- **Offline Sync:** Conflicts in shared trips. Mitigation: "Last-Write-Wins" simple logic.
- **Notification Reliability:** Firebase/Expo configuration complexity. Mitigation: Pre-validate FCM early.
