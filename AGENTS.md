# toGift — Development Guidelines

## 1. Project Context

toGift is a graduation MVP for a social gifting platform targeting Jordan.

The project must remain professional, maintainable, secure, and understandable by a junior full-stack developer who needs to explain its implementation during a graduation defense.

Prioritize working features, clean architecture, and user experience over unnecessary complexity.

## 2. Code Quality

- Write clean, readable, and junior-developer-friendly code.
- Use meaningful variable, method, class, and file names.
- Follow consistent naming conventions and existing project standards.
- Keep methods focused and reasonably short.
- Apply DRY, KISS, YAGNI, and practical SOLID principles.
- Avoid overengineering, premature optimization, and unnecessary abstractions.
- Add comments only when they explain non-obvious logic or important decisions.
- Remove unused code introduced by your changes.

## 3. Laravel Architecture

- Follow Laravel conventions and the MVC architecture.
- Keep controllers focused on request handling and responses.
- Keep complex business logic in appropriate services.
- Reuse existing models, relationships, services, middleware, and Blade components.
- Use Form Requests where validation complexity justifies them.
- Use Eloquent relationships and eager loading appropriately.
- Avoid unnecessary database queries and N+1 problems.
- Do not introduce repository layers, design patterns, or architectural changes without a clear need.

## 4. Frontend Architecture

- Preserve the existing Blade, Bootstrap, CSS, JavaScript, and Vite architecture.
- Reuse existing components and design tokens.
- Keep CSS and JavaScript organized and modular.
- Avoid duplicated styles, excessive inline CSS, and unnecessary !important declarations.
- Resolve CSS conflicts at their source.
- Do not introduce new frameworks or dependencies without approval.

## 5. UI/UX and Branding

- Official brand name: toGift.
- Target market: Jordan.
- Currency: JOD.
- Default language: English.
- Secondary language: Arabic.
- Support responsive desktop, tablet, and mobile layouts.
- Maintain complete RTL and LTR support.
- Reuse the approved logo, typography, and color tokens.
- Use the default warm palette: cherry `#861D3C`, deep cherry `#64152D`, warm ivory `#FAF5EF`, white surface `#FFFFFF`, warm beige `#E9DFD5`, borders `#D9CFC5`, primary text `#292326`, and secondary text `#716763`.
- Use warm beige for default decorative surfaces. Preserve semantic status colors and keep seasonal theme assets separate from the default palette.
- Maintain a modern, premium, social gifting experience.
- Keep seasonal styling separate from core branding and layout.
- Prepare visual components for future admin-controlled themes.
- Respect accessibility, keyboard navigation, and reduced-motion preferences.
- Do not make unrequested design decisions.
- Minimize cognitive load with self-explanatory interfaces and clear actions.
- Avoid redundant eyebrows, subtitles, filler, and repetitive descriptions.
- Use concise, meaningful microcopy while preserving accessibility labels, validation messages, and functional guidance.
- Prioritize usability over decorative complexity.

## 6. Database Rules

- Treat the existing database schema and migrations as the source of truth.
- Never modify the database schema without explicit approval.
- Do not invent tables, columns, relationships, or enum values.
- Preserve existing approved JSON columns.
- Do not introduce new JSON columns without approval.
- Never run migrate:fresh, destructive migrations, or destructive seeders without explicit approval.
- Never run destructive tests against the development database.
- Preserve existing data and relationships.

## 7. Security

- Validate and authorize all user input and protected actions.
- Preserve authentication, role-based authorization, and ownership checks.
- All public user and vendor sign-in and registration entry points must support Google OAuth alongside email/password authentication. Reuse one centralized authentication flow instead of duplicating OAuth logic, and preserve intended destinations such as vendor onboarding.
- Prevent duplicate accounts, unsafe account linking, and unauthorized role escalation. Google authentication must never bypass store approval or role authorization.
- Never show fake or non-functional Google authentication buttons. Support English, Arabic, RTL, and LTR; report missing OAuth implementation or configuration as a blocker.
- Respect wishlist, collection, profile, and occasion privacy.
- Protect against SQL injection, XSS, CSRF, IDOR, and mass assignment.
- Never expose API keys, passwords, tokens, or sensitive user data.
- Preserve existing rate limits and payment security.
- Never bypass security checks to make a feature work.

## 8. Business Logic

- Understand the existing implementation before modifying a feature.
- Preserve working business logic and existing user flows.
- Do not duplicate existing services or features.
- Use real database data rather than hardcoded production content.
- Handle empty states, loading states, validation errors, and failures gracefully.
- Do not invent functionality that has not been approved.
- If requirements conflict with the existing implementation, report the conflict before making architectural changes.

## 9. Task Scope and Token Efficiency

- Implement only the explicitly requested task.
- Inspect only files relevant to that task.
- Avoid unnecessary full-repository scans.
- Do not refactor unrelated working code.
- Do not redesign unrelated pages.
- Prefer the smallest maintainable solution.
- Do not repeat large code blocks in the final report.
- Ask for approval before expanding the task scope.

## 10. Testing and Verification

- Verify relevant functionality after implementation.
- Check authentication, authorization, validation, and relevant edge cases.
- Verify both English and Arabic layouts when modifying UI.
- Check responsive behavior.
- Use existing tests and add focused tests when appropriate.
- Verify the isolated testing database before running database-dependent tests.
- Never claim that a test passed unless it was actually executed successfully.

## 11. Git and File Safety

- Never commit, push, merge, switch branches, reset, or delete branches without explicit approval.
- Never discard existing local changes.
- Never overwrite unrelated teammate work.
- Do not modify environment secrets or configuration without approval.

## 12. Completion Report

After each task, provide a concise report containing:

- What was implemented.
- Which files were modified.
- Important implementation decisions.
- Tests or verification actually performed.
- Remaining issues, limitations, or required approvals.

Do not claim completion when requirements remain unresolved.

## 13. Execution Efficiency

- Read only files directly relevant to the current task.
- Avoid full repository scans unless strictly necessary.
- Reuse existing components, styles, and business logic.
- Do not explore unrelated improvements or perform unnecessary refactoring.
- Implement the approved visual reference without generating alternative designs.
- Run focused tests appropriate to the changes.
- Keep final reports concise.
- Prioritize correctness, security, and maintainability over token savings when necessary.

## Golden Rule

Build only what is requested, reuse what already works, and keep every implementation understandable, secure, and maintainable.
