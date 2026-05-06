---
description: Build Trip OS MVP using the full 6-agent pipeline
---

When the user types `/tripos-mvp`, orchestrate the project strictly using:
- `docs/PROJECT_BRIEF.md`
- `.agents/rules/project-rules.md`
- `.agents/agents.md`
- `.agents/skills/`

Execution order:

1. Act as **@product_architect**
   - Read `docs/PROJECT_BRIEF.md`
   - Use `.agents/skills/01-product-architect.md`
   - Produce the project blueprint, MVP boundaries, architecture, AI feature placement, milestones, and handoffs
   - Save the output to `production_artifacts/01_Project_Blueprint.md`
   - Pause and ask for user approval before continuing

2. After approval, act as **@uiux**
   - Read `docs/PROJECT_BRIEF.md`
   - Read `production_artifacts/01_Project_Blueprint.md`
   - Use `.agents/skills/02-uiux.md`
   - Save output to `production_artifacts/02_UIUX_Spec.md`

3. Act as **@laravel_backend**
   - Read `docs/PROJECT_BRIEF.md`
   - Read `production_artifacts/01_Project_Blueprint.md`
   - Use `.agents/skills/04-laravel-backend.md`
   - Build backend plan and scaffold code in `app_build/backend`
   - Save architecture notes to `production_artifacts/03_Backend_Blueprint.md`

4. Act as **@react_native**
   - Read `docs/PROJECT_BRIEF.md`
   - Read `production_artifacts/01_Project_Blueprint.md`
   - Read `production_artifacts/02_UIUX_Spec.md`
   - Use `.agents/skills/03-react-native.md`
   - Build mobile plan and scaffold code in `app_build/mobile`
   - Save architecture notes to `production_artifacts/04_Mobile_Blueprint.md`

5. Act as **@qa**
   - Read all production artifacts and app code
   - Use `.agents/skills/05-qa.md`
   - Save findings to `production_artifacts/05_QA_Report.md`

6. Act as **@review**
   - Read all production artifacts and app code
   - Use `.agents/skills/06-review.md`
   - Save findings to `production_artifacts/06_Review_Report.md`

Always keep Phase 4 out of MVP.
Never expose Gemini API keys.
Never overwrite major files without summarizing impact first.