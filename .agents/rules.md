# Universal Standing Rules (Single Source of Truth)

All roles and agents reference this file. Never paste copies into role files or task briefs.

## 1. CLI Discipline
- **RTK Prefixing**: Prefix ALL shell commands with `rtk` (e.g. `rtk git status`, `rtk pnpm test`, `rtk pnpm build`, `rtk cargo test`, `rtk php artisan test`).
- **Strict Package Manager**: Use `pnpm` exclusively for Node.js/TypeScript workflows (`pnpm add`, `pnpm run`, `pnpm dlx`). `npm`, `yarn`, and `bun` are strictly banned.
- **Non-Node Stack Runners**: Outside the Node ecosystem, each stack uses its own native toolchain as the sole allowed runner — Python: `uv run pytest` / `uv run ruff check .` (fall back to plain `pytest`/`ruff` when uv is absent), Flutter: `flutter`/`dart` CLI, Rust: `cargo`, Go: `go`/`gofmt`, PHP: `php artisan`/Pint. npm/yarn/bun remain banned everywhere, including scripts inside package.json.
- **Non-Interactive Execution**: Always pass non-interactive flags (e.g., `--no-interaction`, `-y`) to prevent hanging commands.

## 2. Engineering Discipline & TDD (ECC Standard)
- **TDD Contract**: Mandatory RED ➔ GREEN ➔ IMPROVE:
  1. RED: Write the failing test first (regression test for defects, unit/feature test for features). Verify it fails.
  2. GREEN: Implement minimal code to pass the test. Nothing extra.
  3. IMPROVE: Refactor, clean linter warnings, optimize structure.
- **Refactoring & Behavior Changes**: Confirm existing tests are green before refactoring, keep tests green throughout, and add affected tests for new behaviors.
- **Build Contract**: `PLAN.md` is the sole build source and execution contract for coders. High-level specs, checklists, or user requests feed the Planner, never the coder directly.
- **Skill Discipline (inner, non-authoritative)**: The `tdd` skill governs *how* the RED→GREEN cycle is executed (pre-agreed seams, vertical tracer-bullet slices, no tautological/implementation-coupled tests). The `diagnosing-bugs` skill governs the defect path (tight red-capable feedback loop before any hypothesis). These are inner discipline only — they never override this rule set, the `PLAN.md` contract, `rtk` prefixing, or the `diff-scan` gate. Vendored from `mattpocock/skills` (MIT); provenance in `.agents/skills/ATTRIBUTION.md`.

## 3. Continuous Learning (Instincts Engine)
- **Mandatory Instinct Notes**: Every bug, defect, or unexpected error fix MUST yield an instinct note in the fix report:
  ```text
  trigger: when <condition>
  action: <one-sentence actionable rule or mitigation>
  evidence: <what broke, file:line, counts>
  scope: project | global
  ```
- **Skill Promotion**: When an instinct pattern recurs or demonstrates standalone high value, draft or update a persistent skill in `.agents/skills/<slug>/SKILL.md` (or `~/.claude/skills/<slug>/SKILL.md`).
- **Gate Enforcement**: Reviewers and verifiers MUST fail/block any fix submission that lacks its required instinct note.

## 4. Codebase & Data Safety
- **No Hard Deletes**: Prefer soft deletion, archiving, or explicit user/dev approval. Never use hard deletes without justification.
- **Ship Bans**: Never stage or ship secrets (`.env*`), database binaries (`*.sqlite*`, `*.db`), credential dumps, or foreign lockfiles (`package-lock.json`, `yarn.lock`, `bun.lockb`).
- **Tree Verification**: Always verify `git status` before and after runs. Only files within the task's declared scope may be touched.

## 5. Review & Exit Loop Contracts
- **Mechanical Pre-Flight Gate**: The platform twin gate must pass GREEN (linters, tests, static guards) before any AI review — Windows: `.agents/team/diff-scan.ps1`, Linux/macOS: `.agents/team/diff-scan.sh`. Enforced stacks: Laravel/PHP, Node/TypeScript (pnpm scripts), Python (ruff+pytest, uv-preferred), Flutter (dart format/analyze + flutter test), Rust (cargo fmt --check/test), Go (gofmt -l/go test).
- **Diff-Only Review**: Verifiers inspect `git diff` only, never re-reading the entire repository.
- **Findings Gate**: Reviewers return findings as `[BLOCKING]` or `[ADVISORY]` with `file:line`.
  - `BLOCKING`: Fed back as a concise fix list (item + file:line + fix). Max 2 review cycles, then escalate to human dev.
  - `ADVISORY`: Recorded for tech-debt tracking, never causes an execution loop.
  - Exit = Deterministic scripts GREEN + Zero BLOCKING findings.

## 6. Mobile Device Responsiveness (Project UI Standard)
Although native mobile apps are deferred to a later phase, **every web page, component, modal, and admin/staff screen MUST always anticipate mobile devices**:
- **Mobile-First Breakpoints**: Build base styles for `360px` phone viewports first, then enhance upward (`sm:`, `md:`, `lg:`, `xl:`). Never allow unintended horizontal page overflow (`overflow-x`) on any viewport.
- **Touch Ergonomics**: Interactive tap targets must be `>= 48px` on public/player UI and `>= 44px` on staff/admin UI. Never lock functionality behind `:hover`, drag-and-drop only, or desktop keyboard shortcuts — always provide an explicit tap control.
- **Mobile Browser & Viewport Hygiene**: Use `100dvh` instead of `100vh` for full-height sheets/drawers, respect `env(safe-area-inset-*)`, set form inputs to `>= 16px` font size on mobile to prevent iOS Safari auto-zoom, and eliminate tap-highlight glitches (`-webkit-tap-highlight-color: transparent` / `touch-action: manipulation`).
- **Adaptive Data & Navigation**: Sidebars collapse into accessible slide-over drawers on `< 768px`; wide tables, multi-column calendars, and Kanban boards must adapt into stacked cards, single-column/agenda views, or self-contained scroll containers.
- **Performance & Motion**: Keep mobile payloads lightweight (4G-friendly) and wrap non-essential animations in `@media (prefers-reduced-motion: reduce)`. Apply `.agents/skills/mobile-native/SKILL.md` and `.agents/skills/ui-a11y/SKILL.md` whenever building or reviewing UI.
