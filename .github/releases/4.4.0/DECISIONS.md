# Decisions log, release/4.4.0

Each entry: what came up, what I chose, why. For review.

## D1. #755 superseded instead of merged
`config('database.migrations.table')` is null on the string form of the config that Laravel still accepts. Our fix mirrors Laravel's `MigrationServiceProvider`: array with `table` key, else the string, else `migrations`. Closing #755 as superseded keeps a single correct implementation; the contributor is credited in the release notes.

## D2. #750 closed as superseded by #751
Same README line. #751 additionally fixes the example crashing on custom permissions where `$affix` is null.

## D3. Pest 5 and Test Impact Analysis, following Pest's documented CI layout
Pest 5 requires PHP 8.4. The package supports PHP 8.2+, so `run-tests` keeps 8.2 and 8.3 (Pest 4) and adds PHP 8.4 (Pest 5), all with `coverage: pcov` so the driver is present. Pest's docs prescribe: the test workflow runs `pest --ci` without TIA flags, and a separate `tia-baseline` workflow on pushes to `main` records the graph with `pest --parallel --tia --coverage --fresh` on PHP 8.4 and uploads it as the `pest-tia-baseline` artifact. Developers run `composer test:tia`, which is `pest --tia --locally --parallel`: TIA locally, skipped on CI. The graph stays in Pest's default location under the home directory, so nothing is committed or ignored. Fetching the CI baseline is opt-in (`--baselined`) and needs an authenticated `gh`; it is documented, not forced.

## D4. PCOV over Xdebug in CI
PCOV is the lighter driver and setup-php installs it with `coverage: pcov`. TIA only needs line coverage.

## D5. Rector's pending `PublishCommand` cleanup accepted
`shortcut: null` is the parameter's default; Rector removes it. Accepting it keeps `composer finalize` idempotent on main, which it is not today.

## D6. A panel manages its own guard; corrected by D20
First written as "guard options come from the authenticatable model", which tied the role form to the logged-in panel's model. The rule that survives: a panel manages its own auth guard by default, and any further guard it manages must be carried by its authenticatable model (`Guard::getNames()`), since spatie rejects assignments under any other. The `guards` config map provides labels only.

## D7. Entities carry guards from their panels
Guard is a property of the panel an entity is registered in, so the catalogue records the set of guards per entity instead of deduplicating panels away. Entities registered in several panels with different guards carry all of them. This is also the hook the future model-based entities will use (explicit guard in config).

## D8. Server-side filtering of submitted permissions
Today a typed guard creates permissions for every submitted entity. With guards per entity, the mutators keep only keys whose guards include the selected guard. This is a behaviour change for anyone who relied on typing an arbitrary guard; it is the correct one, because a permission under a guard no entity belongs to can never authorise anything.

## D9. Super admin syncs only matching-guard permissions
`shield:super-admin` and `giveSuperAdminPermission()` currently sync every permission and throw `GuardDoesNotMatch` as soon as one permission has another guard. Filtering by the role's guard fixes a latent crash and is required once custom permissions can declare a guard.

## D10. Policy checks follow the request guard
spatie resolves the guard of a check from the model, preferring `auth.defaults.guard` when the model carries it, and Laravel's and Filament's authenticate middleware call `Auth::shouldUse()` on success, which sets that default to the request's guard. So one model behind several guards resolves to the guard the request came through; `$guard_name` or an explicit guard only matters outside authenticated requests. An earlier version of this entry claimed non-default guards were inert; that came from a tinker run without the middleware. Sanctum's guard has no provider and resolves to `web`.

## D12. Testbench Workbench for page and form tests, scoped to its own test case
awcodes/filament-curator boots a `workbench/` application (panel providers, models, migrations, seeders declared in `testbench.yaml`) through Testbench's `WithWorkbench`, which gives tests real panel routes and `composer serve` a browsable app. Adopted, with one adaptation: the workbench is bound to a dedicated `WorkbenchTestCase` and the `tests/Workbench` directory instead of the base test case, so the existing unit and feature tests keep their lean fixtures and catalogue counts. The base test case fixes its provider list, so `WorkbenchTestCase` registers the workbench providers explicitly rather than relying on the trait's yaml lookup, which that override would shadow. The workbench ships two panels on two guards (`admin` on `web`, `staff` on `staff`) with one shared and one guard-specific resource, which is exactly the shape the guard feature needs.

## D13. PHP 8.5 in the test matrix
Laravel 13 supports PHP 8.5 and the package constraint already admits it (`^8.3` includes 8.5). Added to the matrix alongside 8.4, 8.3 and 8.2.

## D14. Two behaviours left as they were
Custom permission labels pass through `Str::headline()` as before, so an explicit label of `Special API Call` renders as `Special Api Call`; changing that would alter existing labels. Filament's Dashboard page stays excluded from the catalogue by default, so `View:Dashboard` is not a grantable permission out of the box. Both surfaced while writing the guard tests and the tests were adjusted, not the code.

## D15. Performance review of Filament 5.11 APIs: nothing further to apply
Reviewed against the role form after #758: `partiallyRenderAfterStateUpdated()` on every checkbox list and on select-all already confines re-renders to the changed component, and `partiallyRender()` covers the bulk links. `Tab::lazyLoadedBadge()` would defer badge counts to a follow-up request, but the counts are sums over the memoised catalogue and cost nothing measurable. `Schema::lazyLoaded()` and the `Livewire` component's `lazyLoaded()` target embedded Livewire components, not a validated form. The new guard select is deliberately a full `live()` re-render: a guard change must re-evaluate every section's visibility, options and badges at once, and it is a rare interaction. No change made.

## D16. Plugin labels resolve lazily (bug found by the workbench)
Filament registers resource routes while its own provider boots and asks `RoleResource::getParentResource()`, which plugin-essentials answers from `getPluginDefaults()`. Those defaults translated eagerly with `__()`, so whenever Filament's provider booted before Shield's (as it does in the workbench, and in any app whose provider order puts `filament/filament` first) the translator cached an empty `filament-shield` group and every label rendered as its key. The defaults are now closures, which plugin-essentials evaluates on access. A regression test reproduces the ordering with a translator that gains the namespace only after the resource property has been resolved; it fails on the eager version and passes on the lazy one.

## D17. Tests stay independent of the workbench skeleton
`composer build` writes the skeleton's `.env` (Laravel 13 defaults `CACHE_STORE=database`), which standalone, non-parallel test runs then read. The base test case now pins the cache and session stores to `array` instead of purging the skeleton before every test run as curator does, so `composer serve` can keep running while tests execute.

## D18. The guard select only offers grantable guards; edits keep out-of-reach permissions
With panel-scoped discovery (the default) the catalogue holds only the current panel's entities, so every other guard the user model carries would produce an empty form. The select now lists a guard only when at least one catalogue permission is reachable under it (the panel's own guard always stays), which also keeps guards that only custom permissions use. Separately, `EditRole` used to replace a role's permissions with whatever the form submitted, so editing a role from a panel that cannot see its entities dropped them; that predates this release but the guard select made it easy to reach. Edit now keeps permissions of the role's guard that the current catalogue cannot grant. Both are covered by red-to-green tests, and the workbench gained a `SHIELD_DISCOVER_ALL` switch to serve either mode.

## D19. Cross-panel guards are the central app's job, not the default; corrected by D20
A second cut unioned every panel's guards into the role form by default and made entities carry their registering panels' guards whenever discovery spanned panels. That turned the management case into the default and changed what the 2023 discovery flags meant. Reverted by D20.

## D20. Three modes: panel guard, managed guards, central app
Reviewed from first principles in `GUARDS-REVIEW.md`. Default: a panel manages its own guard, every entity it sees carries it, the discovery flags keep their 2023 meaning. `FilamentShieldPlugin::guards()` lets a panel manage more guards of its own model, for users who also hold an API console; each must be carried by the model or Shield throws. `centralApp()`, the switch Shield already had for tenancy, makes one panel manage every panel: its catalogue spans all panels, entities carry their registering panels' guards, the select lists every panel's guard resolved through that panel's own model, and generation keeps a super admin per guard. `FilamentShield::resolveEntityGuardsUsing()` is the hook for mappings that follow neither.

## D21. Global roles: documented migration, shipped trait and command support
spatie's pivot team key is `NOT NULL` and part of the primary key, so a global role is still assigned per team, and a central app, which has no team, cannot see any assignment. The practice is to make the pivot key nullable. Shield documents that migration in the README instead of publishing one, and ships what the behaviour needs: `HasGlobalRoles`, which widens reads to include null-team rows while every write stays inside the current team: the two spatie pivots use a `TeamScopedMorphToMany` relation whose pivot query is always scoped and whose attach records the team, so spatie's methods, a Filament relationship field and direct relation calls all behave (a plain widened relation would have deleted every team's rows on sync, which the automated review caught); `Utils::supportsGlobalRoles()`, a schema check; and `shield:super-admin` without `--tenant` assigning globally, or stopping with a pointer to the README while the column is still `NOT NULL`.

## D22. Uniqueness takes the team from the form only on the central app
The role name rule read the team from `Filament::getTenant()`, which is null on a central panel, so every central role counted as global. It now reads the form's team select on the central app and the request tenant everywhere else, never input on a tenant panel, with an explicit null check for global roles. The `shield:super-admin` user lookup already went through the chosen panel's guard provider, so the gap noted in the review was not one.

## D23. Workbench as the central shape
The admin panel is the central app and manages `web`, an `api` guard on the same `User`, and the staff panel's `staff` guard on `Staff`. One generate run from it produces every panel's permissions and a super admin per guard, which is the setup the matrix calls the combined feature.

## D24. Post-feature audit: safe items applied, design changes deferred
Two read-only audits (performance, security, optimisation; developer experience and functionality) ran after the guards work. Every behaviour-preserving finding was verified in the code and applied as its own checkpoint; the list and the deferred items that change behaviour or design are in `AUDIT.md`. Two audit suggestions were declined on the spot: shipping the nullable-pivot migration (D21 keeps it in the README) and renaming command flags (a soft break, deferred).

## D25. Toolchain and test matrix
Dev dependencies moved to the tested stack (Pest 5.5, PHPUnit 13, Testbench 11, Rector 2.9); `composer audit` is clean. CI tests PHP 8.6 and 8.5 on Laravel 13, lowest and stable. Rector 2.9 bundles rector-laravel: the three quality sets are on, the upgrade-to-installed-Laravel set is not, because the package still allows older Laravel. Two rules are skipped: class-name strings inside generator templates, and `Event::dispatch()` to `event()`.

## D26. spatie/laravel-permission: `^6.0|^7.0|^8.0` stays, and the code follows spatie's own source of truth
The global-roles code used `Spatie\Permission\Support\Config`, which exists from 7.4 only, so `shield:super-admin` crashed on 6.x and early 7.x. 6.x is the only line that supports PHP 8.2 and Laravel 11, so the constraint cannot move. Teams and the team key now come from `PermissionRegistrar` (`teams`, `teamsKey`), which is what `HasRoles` reads on every version (7.4's `Config` class resolves to the same properties); table and model names come from the permission config. An architecture test forbids the 7.4-only class. The suite passes on 6.12.0, 6.25.0, 7.2.1, 7.4.2, 8.0.0 and 8.6.7.

## D27. Declared floors that Composer no longer installs
With Composer's advisory blocking on, no Laravel 11 release installs, and PHP 8.2 cannot install any advisory-free Filament (its export dependency needs PHP 8.3). The constraints are left as they are by decision; they change nothing for anyone who can still install. On PHP 8.3 with Laravel 12, Filament 4.17, Livewire 3 and spatie 6.12 the suite passes except one test that calls a Pest 4 method.

## D28. Evidence before change
Every deferred audit item and review finding was first written as a test. A failing test led to a fix; a passing one closed the item without a change. The outcomes are in `AUDIT.md`.

## D29. A role counts under the guard it belongs to
The super admin gate and `canAccessPanel()` now name the guard: the gate uses the guard spatie resolves for the user (the request guard when the model carries it), panel access uses the panel's guard. This changes who passes for a model behind several guards: a role of one guard no longer opens another.

## D30. Tenant isolation needs no policy check
Asked by the security review, disproven by tests: Filament's tenant scope keeps the role resource inside the current tenant, a non-member gets 404 before any Shield code runs, a role created in a tenant panel is filed under that tenant whatever the input says, and roles held in one tenant are invisible on a request without a tenant. spatie resets the team after each Octane operation on every supported version.

## D31. The Shield traits are starting points
`HasPanelShield`, `HasPageShield` and `HasWidgetShield` get people running; they do not try to fit every project. `HasPanelShield` changes in one way only: it names the panel's guard. It still knows nothing about teams, and a first attempt to make it look across a user's teams at sign-in was withdrawn, because how a tenant app admits users depends on the app. Each trait carries a docblock that says what it covers, and the README tells projects with tenancy or rules of their own to write the method themselves.

## D11. Plan and decisions live in `.github/releases/4.4.0/`
`docs/` is gitignored in this repository, so the files went under `.github/`, which is export-ignored: they never ship in the dist archive and stay in the repository for review history.
