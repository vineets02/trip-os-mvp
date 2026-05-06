# Trip OS MVP - Global Rules

## Core Project Rules
- Never perform destructive file operations, mass refactors, dependency changes, or major architecture changes without first summarizing the impact and asking for approval.
- Never expose the Gemini API key to the client application.
- Every AI output must be treated as untrusted until validated by backend rules and reviewed in the UI before final save.
- Read `docs/PROJECT_BRIEF.md` before making architecture or implementation decisions.
- Keep all generated code inside `app_build/`.
- Phase 4 is out of scope for MVP.

## Stack Rules
- Locked stack must remain:
  - React Native for mobile app
  - Laravel for backend API
  - MySQL or MariaDB for database
  - Expo Notifications + Firebase Cloud Messaging
  - Gemini Developer API via backend only
- Do not replace the stack unless explicitly approved.
- Do not introduce paid third-party dependencies unless explicitly approved.

## AI Rules
- Gemini API calls must happen only from backend code.
- Request structured JSON responses wherever possible.
- Validate and sanitize all AI outputs before saving or displaying.
- Provide deterministic fallback logic for itinerary, packing, and budget AI features.
- Keep prompts compact and cost-aware.
- Cache AI outputs where practical to reduce repeated calls.

## MVP Scope Rules
- MVP includes Phase 1 + Phase 2 + Phase 3 together.
- Phase 4 is for later only.
- Manual flows must always exist for core features even if AI fails.
- Prioritize usable travel workflows over fancy features.

## Engineering Rules
- Prefer simple and production-safe architecture.
- Avoid overengineering and unnecessary abstractions.
- Keep modules clean and traceable to business requirements.
- Mention assumptions, blockers, and next handoff clearly in every major output.
- Do not silently overwrite major files.