# Release 4.4.0 plan

Branch `release/4.4.0`, cut from `main` at a2fdd55f. Local only until review.

## Scope

1. Land the validated community PRs: #759, #749, #758, #751. #755 is superseded by our migrations-table fix (handles both config forms). #750 is superseded by #751.
2. Housekeeping to the standard used across the other packages: Rector 2.8 config, dev dependencies trimmed (rector/jack, spatie/laravel-ray) and widened (Pest 5, PHPUnit 13), PHPUnit config ready for a coverage driver, workflows pinned and running Pest with PCOV, `.claude/` ignored.
3. Test suite standards: architecture tests, coverage wiring, Test Impact Analysis (Pest 5 `--tia`) for local runs and the PHP 8.4+ CI leg.
4. Guard-aware permissions (issue #754 part two, discussion #723): entities carry the guards of the panels they belong to, custom permissions can declare a guard, the role form offers a guard select constrained by the authenticatable model, and every write path respects the guard. Model-based entities (#754 part one) are out of scope; the guard work is designed so they slot in later.
5. Performance review of Filament 5.11 APIs for the role form.
6. README rewrite in the shared format.

## Phases and tasks

### Phase 0: baseline (done)
- Merge #759, #749, #758, #751. Drop rector/jack and laravel-ray. Allow Pest 5 and PHPUnit 13.
- Acceptance: `composer finalize` green. Result: 211 tests, PHPStan clean, type coverage 100%.

### Phase 1: housekeeping
- Rector: `withPhpSets()` without arguments, drop the deprecated strict-types rule. Accept Rector's pending cleanup in `PublishCommand`.
- `SetupCommand::manageMigrations()`: resolve the migrations table the way Laravel does (array or string config).
- README: fix the undefined `$resource` in the permission-key example.
- `phpunit.xml.dist`: keep `<source>` on `src`, add a coverage `<report>` only through CLI flags (no XML report block, it fails runs without a driver).
- Workflows: `run-tests` keeps `pest --ci --parallel`, installs PCOV on every leg and adds PHP 8.4 and 8.5; a separate `tia-baseline` workflow records the Test Impact Analysis graph on pushes to `main`.
- Composer scripts: `test:coverage`, `test:tia`.
- Acceptance: finalize green, workflow YAML valid, no behavior change in commands.

### Phase 2: test suite standards
- `tests/Arch/` with Pest architecture expectations scoped to `BezhanSalleh\FilamentShield`: strict types, no debug functions, no `env()` outside config, final-free traits and contracts honoured, commands extend the Laravel command.
- Align `tests/Pest.php` bindings with real directories (`Unit` does not exist).
- Acceptance: arch tests fail when a rule is violated (verified once by introducing a violation locally), suite stays green in parallel.

### Phase 2b: Testbench Workbench (adopted from awcodes/filament-curator)
- `workbench/` app with two panels on two guards, user model with `HasRoles` and `HasPanelShield`, migrations guarded against tables the test case creates, a seeder that generates permissions for both panels and seeds a super admin.
- `testbench.yaml` for `composer serve` (browsable at `/admin`, login `admin@example.com` / `password`); `composer build` prepares the skeleton.
- `WorkbenchTestCase` + `tests/Workbench` for page and form tests; unit and feature tests keep the lean base case.
- Acceptance: role resource pages respond 200 through the workbench panel and mount as Livewire components.

### Phase 3: guard-aware permissions
Red-to-green, each test named for the regression it catches.

1. Catalogue: entities record `guards` (set) from the panels that register them; cross-panel discovery keeps the panel. Custom permissions accept `key => label` or `key => ['label' => ..., 'guard' => ...]`.
2. Role form: guard select, options = the guards the panel manages (its own guard, plus `guards()` on the plugin, plus every panel's guards on the central app), labels from the plugin then the `guards` config, default = panel guard. Entity tabs, counts, select-all and bulk links filter by the selected guard. See `GUARDS-REVIEW.md` for the modes and D20 to D23 for the decisions.
3. Write path: `CreateRole`/`EditRole` keep only entity keys whose guards include the selected guard before syncing. Uniqueness: (name, guard) and (name, guard, team) under tenancy.
4. Generation: `Utils::createPermission(string $name, ?string $guard = null)`; generator passes each entity's guards. `shield:generate --panel` keeps selecting the catalogue.
5. Super admin: `SuperAdminCommand` and `Utils::giveSuperAdminPermission()` sync only permissions whose guard matches the role.
6. Seeder: no change expected; add a two-guard round-trip test.
7. Relationship generation (tenancy): untouched, guard is orthogonal to the tenant relationship; verified by the existing tenancy suite.
8. README: guards section including the spatie default-guard note for policy checks.

### Phase 4: performance review
- Candidates: `Tab::lazyLoadedBadge()`, `partiallyRenderComponentsAfterStateUpdated()` for select-all, `Schema::lazyLoaded()`. Apply only what reduces work on the role form. Findings in DECISIONS.md.

### Phase 5: README rewrite
- Active voice section by section, code blocks and images untouched, Compatibility block replaced by Version Support before Changelog, hidden TOC kept, guards documented.

### Phase 6: validation
- v5-playground path repository pointed at this worktree; role form exercised in the browser including the guard select; `composer finalize`; final report.

## Out of scope
- Model-based entities (#754 part one). The catalogue changes in phase 3 make it a follow-up without rework.
- Per-guard policies.
