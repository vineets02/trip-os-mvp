# 04 Mobile Blueprint: Trip OS MVP (Refined)

## 1. Stack & Architecture
- **Framework:** Expo (React Native).
- **Navigation:** React Navigation (Drawer + Bottom Tabs).
- **State Management:** 
    - **Global:** Zustand (Auth, Trip Session).
    - **Server:** React Query (Fetching, Caching, Mutating).
    - **Drafts:** Feature-specific draft stores (Itinerary, Packing, Budget).
- **Auth:** Laravel Sanctum (Token stored in `expo-secure-store`, Axios Bearer header).
- **Styling:** Standard `StyleSheet` with a "Premium Minimalist" design system (Deep Teal, Soft Gold, Off-white).
- **AI Integration:** Interaction-only from backend (Suggested -> Merged flows).

---

## 2. Feature-Oriented Folder Structure
```text
src/
├── api/                 # Global Axios client & interceptors
├── common/              # Shared UI components (Button, Input, Card)
├── navigation/          # App/Auth/Trip navigators
├── store/               # Global Zustand stores
├── theme/               # Colors (Teal/Gold/Off-white), Spacing, Typography
├── features/            # Feature-specific logic & UI
│   ├── auth/            # Login, Register, Profile, Settings
│   ├── trips/           # Trip List, Create, Sharing, Dashboard
│   ├── itinerary/       # Days, Activities, AI Suggestion
│   ├── wallet/          # Expenses, AI Budget forecast
│   ├── checklist/       # Packing items (Shared/Personal), AI Packing
│   ├── vault/           # Documents, Notes, Emergency Contacts
│   └── logistics/       # Booking tracker, Reminders
└── utils/               # Formatters, Validation helpers
```

---

## 3. Navigation Strategy
- **Root Stack:**
    - `AuthStack` (Login, Register)
    - `MainDrawer`
- **MainDrawer (Top Level):**
    - `Trip List` (Home)
    - `Profile`
    - `Settings`
    - `ActiveTripTabs` (Navigates contextually)
- **ActiveTripTabs (Bottom Tabs):**
    - `Dashboard` (Summary, Quick Actions)
    - `Itinerary` (Days & Activities)
    - `Wallet` (Financials & Forecasts)
    - `Vault` (Documents & Notes)
    - `Checklist` (Packing & Tasks)

---

## 4. Feature Coverage (Screen List)
- **Auth:** `Login`, `Register`, `Profile`, `Settings`.
- **Trips:** `Trip List`, `Create/Edit Trip`, `Trip Sharing / Invite Partner`.
- **Logistics:** `Booking Tracker`, `Reminder Create/Edit`.
- **Vault:** `Notes List/Create`, `Emergency Contacts List/Create`, `Document Viewer / Download Flow`.
- **AI/Insights:** `AI Itinerary SuggestionFlow`, `AI Packing Flow`, `AI Budget Details View`.

---

## 5. Offline & Conflict Strategy (MVP)
- **Caching:** React Query manages in-memory/cached GET results.
- **Mutations:** Queue failed mutations for simple retry; notify user of error.
- **Refresh:** Manual pull-to-refresh for all lists.
- **Sync:** Basic "Synced" indicator; Last-Write-Wins based on `updated_at`.
- **Drafts:** AI results held in local temporary state (separated by feature) until "Merged/Saved".

---

## 6. Authentication Details
1.  **Backend:** Laravel Sanctum returns `plainTextToken` on success.
2.  **Secure Storage:** Token saved to `Expo.SecureStore`.
3.  **Persistence:** App checks SecureStore on boot; if token exists, sets `authStore.isAuthenticated = true`.
4.  **Interceptor:** Axios request interceptor attaches `Authorization: Bearer <token>` to all outgoing calls.

---

## 7. Premium Styling Design System
- **Primary:** Deep Teal (#004D40 - Deep, elegant foundation).
- **Accent:** Soft Gold (#D4AF37 - Luxury highlights).
- **Background:** Off-white (#F5F5F5 - Clean, premium workspace).
- **Typography:** Serif for headings, clean Sans-serif for body.
- **Aesthetic:** Minimalist, high contrast, avoiding translucent glassmorphism for clarity.

---

## 8. Approval Checkpoint
- [ ] Bottom tabs (Dashboard/Itinerary/Wallet/Vault/Checklist) approved?
- [ ] Feature-oriented structure approved?
- [ ] AI feature-separated draft state clear?
- [ ] Teal/Gold/Off-white styling approved?
