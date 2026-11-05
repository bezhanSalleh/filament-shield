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

## D6. Guard options come from the authenticatable model, not from config
spatie resolves a model's guards through `Guard::getNames()`: an explicit `$guard_name` or `guardName()` on the model, else every `auth.guards` entry whose provider is that model. The role form offers exactly that set for the panel's auth provider model, so a role can never be created under a guard the panel's users cannot carry. A `guards` config map provides optional display labels only; it never adds guards.

## D7. Entities carry guards from their panels
Guard is a property of the panel an entity is registered in, so the catalogue records the set of guards per entity instead of deduplicating panels away. Entities registered in several panels with different guards carry all of them. This is also the hook the future model-based entities will use (explicit guard in config).

## D8. Server-side filtering of submitted permissions
Today a typed guard creates permissions for every submitted entity. With guards per entity, the mutators keep only keys whose guards include the selected guard. This is a behaviour change for anyone who relied on typing an arbitrary guard; it is the correct one, because a permission under a guard no entity belongs to can never authorise anything.

## D9. Super admin syncs only matching-guard permissions
`shield:super-admin` and `giveSuperAdminPermission()` currently sync every permission and throw `GuardDoesNotMatch` as soon as one permission has another guard. Filtering by the role's guard fixes a latent crash and is required once custom permissions can declare a guard.

## D10. Policy checks and the default guard, documented not changed
spatie's `hasPermissionTo()` without an explicit guard uses `auth.defaults.guard` when the model carries it. Apps that authorise API requests against a non-default guard must either set the model's `$guard_name` or pass the guard explicitly. Shield documents this in the README rather than changing policy generation.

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

## D19. Guard options span every panel Shield manages
The first cut resolved the guard select from the current panel's authenticatable only, which tied a management form to the authentication of whoever is logged in. A central panel manages roles for other panels on other guards and other models, so the options are now the union of every registered panel's guards, each resolved through that panel's own model (`Utils::getGuards()`), with the current panel's guards first; the grantable filter from D18 still narrows them. The workbench moved to one model per guard (`User` on `web`, `Staff` on `staff`) because a single model behind two session guards is not a setup that works with spatie's default-guard resolution. D10 shrinks accordingly: with one model per guard, policy checks need nothing further.

## D11. Plan and decisions live in `.github/releases/4.4.0/`
`docs/` is gitignored in this repository, so the files went under `.github/`, which is export-ignored: they never ship in the dist archive and stay in the repository for review history.
