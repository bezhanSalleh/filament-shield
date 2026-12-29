# Guards review: what the stack gives us, what Shield meant, and what 4.4.0 should do

Written after the guard feature went wrong twice. Sources: Laravel 12 authentication docs, spatie/laravel-permission v6 docs ("Using multiple guards", "Teams permissions"), the `Guard` class in the installed spatie version, Filament 5 docs (users, tenancy, panel configuration), Shield's own history (`af6c4995` discovery, `centralApp()` trait, `Utils::getFilamentAuthGuard()`) and the issues and discussions #263, #392, #480, #584, #647, #689, #723, #754.

## 1. Laravel: guards and providers

- A **guard** says how a request is authenticated (session, token, Sanctum, Passport). A **provider** says where users come from (an Eloquent model and table). Several guards may share one provider; several providers mean several models.
- `auth.defaults.guard` is the guard `auth()->user()` uses when none is named. `Auth::guard('admin')` picks another one. Laravel's docs keep guards and providers apart from roles and permissions on purpose.
- Shapes Laravel apps take:
  1. **One guard, one model.** The starter kits. The vast majority.
  2. **Session plus token on the same model**: `web` and `api` (Sanctum or Passport) both on the `users` provider. Very common once an app has a mobile client or SPA.
  3. **Separate user types**: an `admins` table with its own model behind an `admin` guard next to `users` on `web`. Common for products with a back office.
  4. **One model behind two session guards** (same table, two cookies). Works for authentication but is an outlier; nothing in the ecosystem is built around it.

## 2. spatie: a guard is a namespace

- Every role and permission belongs to exactly one guard. Uniqueness is `(name, guard_name)`, or `(team_id, name, guard_name)` with teams. A permission that must exist under two guards is two rows, by design.
- Assigning a role or permission to a user requires the guard to match the user's guards, otherwise `GuardDoesNotMatch`.
- The guard used for a **check** is resolved from the model in this order, stopping at the first hit: `guardName()` or `$guard_name` on the model (string or array), then every `auth.guards` entry whose provider is that model, with `auth.defaults.guard` preferred when it is among them, then the default guard.
- **The default guard follows the request.** Laravel's `Authenticate` middleware, and Filament's, call `Auth::shouldUse($guard)` once the guard authenticates, which rewrites `auth.defaults.guard` for the rest of the request. spatie reads that key. So a model that carries several guards resolves to **the guard the request came through**, with no `$guard_name` needed. Verified in tinker: one `User` carrying `web` and `api`, holding an `api` role, fails `can('Api:Export')` and passes `can('ViewAny:Post')` before `shouldUse('api')`, and the two flip after it. Outside an authenticated request (queues, console, `setUser()` without middleware) the configured default applies, and that is where `$guard_name` or an explicit guard argument matters.
- Sanctum is the exception: its `sanctum` guard registers without a provider, so it is never among the model's guards and a token request still resolves to `web`. A Passport or custom `api` guard with the `users` provider resolves to `api`.
- spatie's own recommendations: with one guard besides `web`, make it the default and first; when roles are the same across guards, give the model a single `$guard_name` and create each role once; a model that uses roles of several guards outside requests must declare them all as an array.
- Consequences per shape: shapes 1 and 3 are clean, one model resolves to one guard. Shape 2 with Sanctum stays under `web`; with a real `api` guard the API resolves to `api` and can carry its own roles. Shape 4 works per request in Filament because its middleware calls `shouldUse()`; it is unusual, not broken.

### 2b. spatie: teams

- With `permission.teams` on, **roles** carry a `team_id` and are unique per `(team_id, name, guard_name)`. A role with a null team is **global** and unique across teams. **Permissions are never team-scoped**; only the role and the `model_has_*` pivots carry the team key.
- The active team is request state: the app calls `setPermissionsTeamId()` in middleware, before `SubstituteBindings`, and every assignment and check from then on uses it. After switching teams the cached `roles` and `permissions` relations must be unset.
- Guards and teams are orthogonal: a team role still belongs to one guard, and the super admin pattern is a role per team.

### 2c. Global roles and the nullable team key

- **Roles** carry a nullable team key: a role with a null team is global and `Role::findByName()` and the `roles()` relation both accept it under any team (`whereNull(roles.team_id) or roles.team_id = current`).
- **Assignments** do not: `model_has_roles.team_id` is `NOT NULL` and part of the primary key, `assignRole()` writes the current team id into the pivot, and `roles()` filters the pivot with `wherePivot(team_id, getPermissionsTeamId())`. A global role is therefore still assigned **per team**, which is why spatie's docs say to assign the super admin role whenever a team is created.
- **The common practice** for a cross-team super admin, and for a central panel, is to make the pivot team key nullable (adjusting the primary key, since it cannot contain null), assign global roles with the team id set to null, and widen the relation so null-pivot rows count inside every team. The widening happens by overriding `roles()` and `permissions()` on the user model, or by a custom `permission.team_resolver` that returns null where the app wants the global context. Laravel turns `where(team_id, null)` into `whereNull`, so a null team context already matches null pivots once the column allows them.
- **Why Shield depends on it.** A central panel has no tenant, so `SyncShieldTenant` never runs there and the team context is null. `HasPanelShield::canAccessPanel()` then asks `hasRole(super_admin)` with a null team, which can only match a null pivot. With the stock migration no such row can exist, so the super admin cannot enter the central panel at all. The same applies to any role granted from the central form with the "global" placeholder: it is created, but no assignment can reach it from a null context.
- **What Shield does today.** `Utils::createRole()` without a tenant creates the global super admin role, so generation maintains it. The central form offers "global" as the team. `shield:super-admin` refuses to run without `--tenant` when teams are on, so the command cannot produce a global assignment, and nothing in Shield widens the relation or checks that the pivot allows null. The feature is half present.

## 3. Filament: panels

- A panel owns its routes, resources, pages, widgets, `authGuard()` and optionally a tenant. There is no per-panel user model: the model is whatever the guard's provider points at. `canAccessPanel(Panel $panel)` on the model decides who gets in where.
- Shapes Filament apps take:
  1. **One panel.** The default install.
  2. **Several panels, same users, same guard.** `admin` and `app` for the same `User`, access branched in `canAccessPanel()`. Issue #584 is this shape.
  3. **Several panels, different user types.** Back office on `admin` with an `Admin` model, product on `web` with `User`. Discussion #723, issues #647 and #689 are this shape.
  4. **Tenant panels plus a non-tenant central panel.** The SaaS shape (#688, #689). Filament does not document it but supports it; Shield's `centralApp()` was written for it.
  5. **A panel plus an API** on the same model (`web` plus `api`), issue #754.

### 3b. Filament: tenancy

- Tenancy is **per panel**: `->tenant(Team::class)` on the panel, `HasTenants` on the user (`getTenants()`, `canAccessTenant()`), `Filament::getTenant()` for the current request, tenant middleware for per-request state, a tenant global scope on tenant-aware resources, `scopeToTenant(false)` to opt a resource out.
- Filament says nothing about roles; it points at policies. A non-tenant admin panel beside tenant panels is undocumented but ordinary: the central panel has no tenant, so `Filament::getTenant()` is null there, and its users are often a different model on a different guard.

## 4. What Shield was and meant

- **One guard per panel.** `Utils::getFilamentAuthGuard()` returns the current panel's `authGuard()`. Generation, the super admin, the panel user role and the role form's default all use it. The role form's guard was a free-text field defaulting to it. A panel manages its own roles.
- **Discovery flags** (`discover_all_*`, August 2023, "show all resources, pages, widgets from different panels on a single panel"). Built for shape 2: one panel generates and manages the permissions of all panels. Guards never entered it: everything lands under the managing panel's guard, which is right when all panels share the guard.
- **`centralApp()`** on the plugin. Written for shape 4: the non-tenant panel that manages roles for tenant panels. Today it only drives the team select and column in the role resource; the install prompt for it is commented out. It is the switch that says "this panel manages roles for others".
- **Tenancy support as it stands.** Tenancy means spatie teams (`permission.teams`), with `filament-shield.tenant_model` naming the tenant model. `shield:install --tenant` makes the panel tenantable and adds `SyncShieldTenant` to its tenant middleware, which copies `Filament::getTenant()` into `setPermissionsTeamId()` on every request, unsets the user's cached relations and flushes spatie's cache. On a **tenant panel** the role form has no team control: the team key defaults to the current tenant, the role list is scoped to it through the essentials `BelongsToTenant` trait (`scopeToTenant`, `tenantRelationshipName`, `tenantOwnershipRelationshipName`), and name uniqueness is per team and guard. On a **central panel** (`centralApp()` and teams on) the form shows a team select over every tenant with a "global" placeholder, the list shows a team column with "Global", and the chosen team is dehydrated into the role. `shield:super-admin` requires `--tenant` when teams are on and creates the super admin role for that team under the panel guard. `shield:generate --relationships` writes the tenant relationships on the panel's models. `shield:seeder` exports roles with their team key. The `team.name` column expects a `team()` relation on the app's Role model.
- **Known pain**, all from shapes 3 and 4: `shield:super-admin` picked the wrong guard (#647, fixed by D9); editing from panel A dropped panel B's permissions (#584, fixed by the edit preservation); a guard select with filtering when one panel manages two guards (#723, #689, the ask behind this feature); `api` custom permissions (#754, the array-form custom permissions).

## 5. Where the implementation went wrong

- D6 took "the guard is discernable through the authenticatable" to mean the **logged-in** panel's model and built the select from it. That tied a management form to authentication.
- D19 then widened the select to **every panel by default** and made entities carry their registering panel's guard **whenever discovery spans panels**. That turned the opt-in management case into the default and changed what the 2023 discovery flags mean for everyone who has them on today.
- The workbench was built on shape 4 of section 1, which hid the mistake about **where options come from** until a separate `Staff` model exposed it. The shape itself works; the tinker run that "proved" a staff role inert used `setUser()` without the middleware that sets the request guard, so D10 overstated the problem.

## 6. The matrix: what each shape needs

| Shape | Guards | Who manages roles | Guard select | Catalogue and entity guards | Status |
|---|---|---|---|---|---|
| One panel | one | that panel | one option | the panel's entities under its guard | default, unchanged |
| Several panels, same users and guard | one | one panel with `discover_all_*` on | one option | all panels' entities under the managing panel's guard | default, unchanged (2023 behaviour) |
| Several panels, different user types, Shield in each | one per panel | each panel for itself | one option each | each panel's own entities under its own guard | default, unchanged; D9 and edit preservation fix the bugs |
| Several panels, different user types, managed from one panel | one per panel | the panel marked `centralApp()` | every panel's guard, resolved through that panel's provider model | all panels' entities, each under its registering panels' guards, filtered by the selected guard | **opt-in: the feature** |
| Tenant panels plus central panel, same users | one | the `centralApp()` panel | one option | the tenant panels' entities, team select, team roles plus global roles | opt-in via the same switch, works today |
| Tenant panels plus central panel, global super admin across teams | one | the `centralApp()` panel | one option | global roles (null team) assigned with a null pivot; requires the nullable pivot and the widened relation | **opt-in, the normal central setup; half supported today** |
| Tenant panels on `web` plus a central back office on `admin` with its own model | one per panel | the `centralApp()` panel | the tenant panels' guard first, resolved through **their** provider model, never only the central panel's own | all panels' entities under their registering panels' guards, team select for the tenant panels' roles | **opt-in: the combined feature.** The central panel's own users cannot carry the roles it manages, which is exactly why the select must not come from the logged-in model |
| Panel plus API on the same model, one guard (Sanctum) | `web` | the panel | one option | the panel's entities under `web`; token abilities are a per-token layer on top | default, unchanged |
| Panel plus API on the same model, own `api` guard | `web` plus `api` | the panel | `web` and `api` | the panel's entities under every guard the panel manages, plus custom permissions naming `api`; API requests resolve to `api` through `shouldUse()` | **opt-in: the guards a panel manages** (section 6b) |
| One model behind two session guards | two on one model | each panel for itself, or a central panel | as the rows above | as the rows above | works per request; no special handling |

### 6b. A single model with several guards: the "API console" scenario

Authentication decides which guards a model can carry; authorization decides what each guard's roles contain. One `User` serving the admin panel on `web` and an API on `api` is legitimate, and spatie supports it per request as section 2 shows. The question for Shield is **which guards a panel manages**, and the answer cannot be derived from other panels because there is no panel on `api`.

- **Source of truth: the panel's managed guards.** Default: the panel's own `authGuard()`. Opt-in: a list of extra guards the panel manages, each of which the panel's provider model must carry (spatie rejects the rest). Every entity of the panel is generated under every managed guard, which is the duplication spatie prescribes; custom permissions keep their own guard. The existing `filament-shield.guards` label map is the natural home, as keys with labels, provided the panel guard is always included; a plugin method would do the same per panel.
- **The role form** lists the managed guards, filters the catalogue by the selected guard, and keeps the grantable filter. A user may hold a `web` role and an `api` role at once; spatie accepts both because the model carries both guards.
- **Checks** need nothing from Shield: `auth:api` routes call `shouldUse('api')`, so `$user->can('ViewAny:Post')` reads the `api` rows there and the `web` rows inside the panel. Policies generated by Shield work unchanged on both channels.
- **Self-service API tokens** (users choosing what a token may do) are a per-token layer, Sanctum abilities or Passport scopes, checked with `tokenCan()`. The natural rule is "a token may carry only abilities its owner holds under `api`", which Shield can feed from `getEntitiesPermissionsFor('api')` and the role's permissions. Shield does not need to own tokens.
- **Wildcards** (`posts.*`) are spatie's wildcard-permission mode, off by default and not something Shield generates today; if it ever does, the guard handling above is unchanged, only the key shape differs.
- **Relation to `centralApp()`:** different axis. Managed guards answer "which guards does this panel's catalogue exist under"; `centralApp()` answers "does this panel also manage other panels' catalogues and tenants". A central panel can carry extra managed guards too.

## 7. Recommendation

**Default stays what Shield was.** Without `centralApp()`, a panel manages its own guard: the select offers the guards of the current panel's provider model (normally one; the select stays because a `$guard_name` array is legitimate), entities carry the current panel's guard, and the discovery flags keep their 2023 meaning. Existing installs see no change in what gets generated or granted.

**`centralApp()` is the opt-in for cross-panel management.** On the panel that carries it: discovery spans all panels; each entity carries the guards of the panels that register it; the guard select lists every panel's guard, resolved through that panel's provider model and labelled from `filament-shield.guards`; the grantable filter narrows that list; `shield:generate --panel <central>` generates every panel's entities under their guards and keeps a super admin per guard. The team select it already drives stays as is, so the tenancy shape and the multi-guard shape share one switch.

**Tenancy requirements the central mode must honour, unchanged:** the team select and column stay driven by `centralApp()` plus teams; the team key stays part of the uniqueness rule; the super admin stays one role per team and per guard; `SyncShieldTenant` stays a tenant-panel concern (a central panel has no tenant, so the team comes from the form, not the request); permissions stay global while roles carry the team.

**Global roles, the missing half of the central app (section 2c):** Shield should own the pattern instead of leaving it to each app. A migration stub published by `shield:setup --tenant` (opt-in, named, idempotent) that makes the pivot team keys nullable and rebuilds the primary keys as unique indexes. A `HasGlobalRoles` trait beside `HasPanelShield` that widens `roles()` and `permissions()` to include null-pivot rows under any team, so a global super admin and any global role work inside tenant panels without touching the resolver. `shield:super-admin` without `--tenant` assigns the global role with a null team when teams are on, and refuses with a clear message when the pivot column is still `NOT NULL`. The central form keeps "global" as a choice; a tenant panel never offers it. Documented as the standard central-app setup, with the per-team assignment on team creation as the alternative for apps that keep the stock migration.

**Tenancy gaps found while reading, to fix in this release because the central mode makes them reachable:** the name uniqueness rule reads the team from `Filament::getTenant()`, which is null on a central panel, instead of from the form's team select; `shield:super-admin` looks the user up in the configured auth model rather than the chosen panel's provider model, so a central setup with two models cannot create the tenant panels' super admin from the command.

**Keep from the current work, in both modes:** server-side filtering of submitted permissions, uniqueness per guard and team, super admin syncing only matching-guard permissions, custom permissions with an explicit guard, edit preserving out-of-reach permissions, Select All scoped to the visible lists.

**Revert from the current work:** `Utils::getGuards()` as the default source of options, and per-panel entity guards whenever discovery spans panels. Both move behind `isCentralApp()`.

**Tests and workbench:** default-mode tests on the existing fixture panels; central-mode tests on a fixture panel with `centralApp()`; the workbench's admin panel becomes the central panel over `User` on `web` and `Staff` on `staff`, which is shape 3 managed centrally, the real target.

**Managed guards (section 6b):** the panel's guard by default; extra guards for the same panel are opt-in through the `guards` config (keys plus labels, validated against the panel's provider model), and every entity of the panel is generated under each of them. The role form offers exactly the managed guards, or, on a central panel, the managed guards of every panel.

**Docs:** a "Multiple panels" section in the README walking the shapes in section 3 and naming the switch for each; a "Several guards on one model" section for 6b; D6 and D19 corrected in the decisions log; D10 rewritten: the request guard drives spatie's resolution through `shouldUse()`, and `$guard_name` only matters outside authenticated requests.

**Out of scope for 4.4.0:** reviving the install prompt for `centralApp()`, and model-based permission groups without a resource (#754 part 1).

## 8. Final matrix

Switches: **none** (default), **`guards()`** (managed guards per panel), **`centralApp()`** (one panel manages other panels and tenants). Everything else is a closure hook or config, never a published resource.

| # | Shape | Guards and models | Who manages roles | Switch | Guard select | Catalogue and entity guards | Teams | Status |
|---|---|---|---|---|---|---|---|---|
| 1 | One panel | one guard, one model | the panel | none | one option | the panel's entities under its guard | off | default, unchanged |
| 2 | Several panels, same users, same guard | one guard, one model | one panel with `discover_all_*` on | none | one option | all panels' entities under the managing panel's guard | off | default, 2023 behaviour kept |
| 3 | Several panels, different user types, Shield in each | one guard per panel, one model per guard | each panel for itself | none | one option each | each panel's own entities under its own guard | off | default; D9 and edit preservation fix the known bugs |
| 4 | Several panels, different user types, managed from one | one guard per panel, one model per guard | the central panel | `centralApp()` | every managed panel's guard, resolved through that panel's provider model, labelled from config | all panels' entities, each under its registering panels' guards, filtered by the selected guard; generation and super admin per guard | off | opt-in, the multi-panel feature |
| 5 | Panel plus API, same model, Sanctum | `web` only for spatie (Sanctum's guard has no provider) | the panel | none | one option | the panel's entities under `web`; token abilities are a per-token layer | off | default, unchanged |
| 6 | Panel plus API, same model, own `api` guard | `web` plus `api` on one model | the panel | `guards()` | the managed guards | the panel's entities under every managed guard, custom permissions under their own guard; API requests resolve to `api` through `shouldUse()` | off | opt-in, the managed-guards feature |
| 7 | One model behind two session guards | two guards, one model | each panel for itself, or a central one | none, or `centralApp()` | as rows 3 or 4 | as rows 3 or 4; checks follow the request guard | off | works per request, nothing special |
| 8 | Tenant panels, roles managed inside each tenant | one guard, one model | each tenant panel for its tenant | none | one option | the panel's entities under its guard; role list scoped to the tenant | per-team roles, `SyncShieldTenant`, super admin per team via `--tenant` | default tenancy, unchanged |
| 9 | Tenant panels plus a central non-tenant panel, same users | one guard, one model | the central panel | `centralApp()` | one option | the tenant panels' entities under their guard | team select with "global"; global roles need the nullable pivot, `HasGlobalRoles`, and `shield:super-admin` without `--tenant` | opt-in; half supported today, completed in 4.4.0 |
| 10 | Tenant panels on `web` plus a central back office on `admin` with its own model | one guard per panel, one model per guard | the central panel | `centralApp()` | the tenant panels' guard first, resolved through their provider model, never only the central panel's own | all panels' entities under their registering panels' guards | as row 9, super admin per guard and per team | opt-in, the combined feature and the reason options never come from the logged-in model |

Guarantees in every row: submitted permissions filtered server-side by guard; role names unique per guard and per team; super admin receives only matching-guard permissions; custom permissions carry their own guard; editing keeps permissions the form cannot see; Select All scoped to the visible lists; policy checks follow the request guard through `shouldUse()`.

Customisation surface: `guards(array|Closure)` and `centralApp(bool|Closure)` on the plugin, `filament-shield.guards` labels and fallback, a facade hook for resolving an entity's guards from its panels, `HasPanelShield` and `HasGlobalRoles` traits for the user model, the published migration stub for the nullable pivot.

Out of scope: every other combination. Apps with a shape outside this table use the hooks.
