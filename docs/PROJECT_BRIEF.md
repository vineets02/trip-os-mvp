# Trip OS MVP

## Project Name
Trip OS MVP

## Goal
Build a low-cost, mobile-first travel planner for couples and repeat travelers that we can use personally on our Bali honeymoon and future domestic/international trips, then later publish publicly.

## Locked Stack
- Mobile app: React Native
- Backend API: Laravel
- Database: MySQL or MariaDB
- Notifications: Expo Notifications + Firebase Cloud Messaging
- Auth: Laravel Sanctum or JWT
- File storage: local backend/server storage for MVP
- Maps: no paid maps SDK in V1; use deep links to open Google Maps / Apple Maps
- AI: Gemini Developer API using API key
- Deployment priority: low recurring cost, simple hosting, production-safe code

## AI Features INCLUDED in MVP
1. AI itinerary suggestions
2. Smart packing suggestions
3. Budget prediction and spend risk insights

## AI Model Strategy
- Use `gemini-2.5-flash` for itinerary suggestions and structured day plan generation
- Use `gemini-2.5-flash-lite` for smart packing suggestions and budget prediction when possible
- Always prefer specific stable model names, not preview aliases
- Keep prompts compact and token-efficient
- Use backend-controlled AI calls only; never expose Gemini API key in the mobile app
- Add graceful fallback to deterministic rule-based outputs if AI quota is exhausted or API fails
- Cache AI outputs where practical to reduce repeat token usage
- AI outputs must be returned in structured JSON where possible
- AI features are assistant features, not blockers for core app usage

## MVP Scope = Phase 1 + Phase 2 + Phase 3 combined

### Phase 1
- User auth
- Couple/shared trip collaboration
- Create and manage trips
- Day-wise itinerary planner
- Expense tracker with planned vs actual spend
- Booking tracker
- Packing checklist
- Passport/visa/document vault
- Offline notes
- Emergency contacts
- Reminders and notifications
- Location cards with open-in-maps deep links

### Phase 2
- AI itinerary suggestions
- AI smart packing suggestions
- AI budget prediction and overspend insights
- Saved reusable trip templates
- Better offline sync handling
- More polished empty/loading/error states

### Phase 3
- Personalization based on trip type, season, and destination inputs
- AI-assisted refinement of itinerary
- AI-assisted packing edits based on destination and duration
- AI budget alert recommendations
- History-based reuse of previous trip patterns where practical

## Phase 4 - LATER ONLY
- Public launch expansion
- Premium plans
- Referral systems
- Affiliate bookings
- Advanced analytics
- Admin-heavy public operations
- Large-scale third-party integrations

## Target Users
- Couples
- Personal travelers
- Small friend/family groups later

## Non-Goals for MVP
- No paid Google Maps integration
- No expensive AI stack beyond Gemini free tier usage
- No flight fare scraping
- No hotel booking engine integration
- No heavy geolocation dependency
- No enterprise-grade admin panel in MVP

## Product Principles
- Mobile-first
- Offline-friendly where practical
- Elegant but simple UI
- Reusable for every trip
- Low operating cost
- Production-minded folder structure and code quality
- Clean handoff between agents
- Avoid overengineering
- AI should enhance the travel workflow, not dominate it
- Every AI feature must have fallback logic

## Expected MVP Modules
- Authentication
- Profile
- Trips
- Itinerary Days
- Expenses
- Bookings
- Checklists
- Documents
- Notes
- Notifications
- Settings
- AI Suggestions

## Rules
- Do not introduce paid third-party services unless explicitly approved
- Do not change the stack
- Do not move Phase 4 items into MVP
- Prefer practical implementation over fancy abstractions
- Every change must be traceable to a feature requirement
- Every agent must produce structured outputs and explicit handoffs
- Never delete or refactor major code/files without clearly stating impact first
- Keep Gemini API key on backend only
- AI outputs must be validated before saving or displaying
- Design all AI flows so the app still works without AI responses

## Expected Output Style
- Clear, structured, implementation-ready
- Mention assumptions
- Mention blockers
- Mention what another agent should do next