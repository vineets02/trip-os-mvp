# 02 UI/UX Specification: Trip OS MVP (Revised)

## 1. Brand and UX Direction
- **Brand Personality:** Elegant, Calm, Trustworthy, Romantic (but mature).
- **Visual Style:** "Modern Minimalist" with "Premium Travel Boutique" aesthetics.
- **Core Experience:** Shared adventure planning that is additive and non-destructive.

---

## 2. User Personas & Role-Aware UI
- **Owner:** Full control. Can invite/manage collaborators, delete the trip, and manage all content/documents.
- **Editor:** Contributor role. Can add/edit itinerary, expenses, and checklists. Cannot manage collaborators or delete the trip. Can delete only their own uploaded documents.
- **UI Guidance:** Features restricted to Owners (like "Invite Partner" or "Delete Trip") should be hidden or disabled for Editors with a clear tooltip/explanation.

---

## 3. Navigation Map (Updated)
- **Root:** Tab Navigation
    - **Dashboard (Home):** Summary & Quick Actions.
    - **Itinerary:** Day-wise vertical timeline.
    - **Wallet:** Budget tracking and AI insights.
    - **Vault:** Documents, Notes, and Emergency Contacts.
    - **Checklist:** Individual/Shared packing lists.
- **Top Level / Drawer:**
    - **Trip List:** Overview of all previous/upcoming trips.
    - **Profile/Settings:** User preferences, FCM permission toggle.

---

## 4. Screen-by-Screen UX Spec

### 4.1 Trip List & Management
- **Trip List:** Card-based list showing Destination, Dates, and "Owner/Editor" badge.
- **Create/Edit Trip:** Simple form with Destination (Text), Dates (Picker), and Initial Budget (Currency Input).
- **Trip Sharing / Invite Partner:** QR Code scan or Share Link generator (Owner only).

### 4.2 Dashboard (The "Command Center")
- **Header:** Countdown to Bali + Destination Banner.
- **Status Summary:** Compact overview showing "Spent X of Y Budget".
- **Upcoming Reminders:** List of top 3 nearest reminders (Flight, Check-in, etc.).
- **Recent Expenses:** Horizontal scroll or simple list of last 3 spends.
- **Quick Document Access:** "Pinned" documents area (e.g., Passport, Booking Confirmation).
- **Quick Actions:** FAB (Add Activity) and Quick Icons (Add Expense, Add Note).

### 4.3 Itinerary & Activities
- **Activities:** Vertical timeline with `Trip_Day` headers.
- **Booking Tracker:** Special cards within the itinerary for Flights/Hotels with "View Details" button.
- **AI Suggestion Flow:** "Suggest with AI" sidebar/modal showing draft activities.
- **AI Merge Rule:** New suggestions appear as draft additions that can be individually "Merged" or "Discarded". Original user content is NEVER auto-overwritten.

### 4.4 Wallet (Financials)
- **Overview Area:** Clear breakdown of **Planned Budget**, **Actual Spend**, and AI-calculated **Forecasted Spend**.
- **AI Insight Area:** A card powered by Gemini-2.5-Flash-Lite showing risk patterns (e.g., "Dining spend higher than planned").
- **Budget Details View:** Drill-down into category-wise spending with a "Risk Level" indicator.

### 4.5 The Vault (Documents, Notes, Contacts)
- **Structure:** 3 Main Cards/Sections:
    - **Documents Area:** Category-grouped files (ID, Transport, Accommodation).
    - **Notes Area:** List of rich text cards (General ideas, "Stuff to do later").
    - **Emergency Contacts:** Tap-to-call cards for local police, embassy, and insurance.

### 4.6 Checklist (Packing/Tasks)
- **Grouping:** Grouped by `Category` (Clothes, Electronics, Toiletries).
- **Personal vs Shared:** Toggle to show "My Items" vs "Shared Trip Items".
- **AI Packing Flow:** "Get Smart Recommendations" -> Review draft items -> "Add All" or "Selectively Add".
- **States:** Checked items are struck through and moved to a collapsible "Completed" section at the bottom.

### 4.7 Logistics & Profile
- **Reminder Create/Edit:** Time picker, Message, and "Send Notify" toggle.
- **Settings/Profile:** Edit Name, Notification preferences, Logout.

---

## 5. AI Interaction Design
- **Draft & Review Pattern:** All AI responses (Gemini-2.5-Flash/Lite) are presented as "Draft" overlays.
- **UI State:** Draft items have a "Suggested" badge and a subtle glow/border.
- **Action Pattern:** [Apply Suggestions] (Merges new items) | [Dismiss] | [Regenerate].
- **Accessibility:** Ensure buttons have clear focus states and draft text is high-contrast.

---

## 6. Form & Validation UX Guidance
- **Date/Time Pickers:** Use native pickers for best mobile experience; date ranges for trips.
- **Currency Input:** Formatted numeric input (auto-prefix/suffix based on locale).
- **File Upload States:** Show progress bar during upload; Thumbnail preview for images; PDF icon for docs.
- **States:**
    - **Loading:** Shimmer effect on cards.
    - **Error:** Inline red text on forms; Toast for API failures.
    - **Success:** Subtle "Checkmark" animation or Toast for saves.

---

## 7. Design System
- **Colors:** Deep Teal (#004D40), Soft Gold (#D4AF37), Off-white (#F5F5F5).
- **Typography:** Serif (Titles), Sans-Serif (Body).
- **Component Inventory:** Custom Card, FAB, Progress Bar, Status Badge, Currency Field, Location Button.

---

## 8. Offline & Sync UX
- **Offline Mode:** Visible "Offline" banner. Allow local edits.
- **Sync Behavior:** Queue edits and sync using "Last-Write-Wins" logic on restore.
- **Conflict UI:** If a major conflict occurs, show "Update Conflict" resolve button.

---

## 9. Handoff Notes for React Native Engineer
- **Navigation:** Root Drawer + Bottom Tab navigation structure.
- **State:** Use separate "draft" state for AI suggestions to prevent unintended DB writes.
- **Permissions:** Implement role-based UI toggles using the `TripID` and `UserID` mapping.
