# Audit after the guards work: performance, security, optimisation, DX

Two read-only passes over `src/`, `config/`, `stubs/` and the README, each finding verified against the code before anything changed. Applied items are one checkpoint each (commits `603f77f4` through `flushCatalogue`). Deferred items change behaviour or design and wait for a decision.

## Applied (behaviour-preserving)

| Area | Finding | Checkpoint |
|---|---|---|
| Perf | `Utils::getConfig()` rebuilt the config tree per entity, per permission key, per label and twice per Gate check | Read config once per catalogue build and per gate check |
| Perf | `registerEnforcedPolicies()` built the full catalogue on every panel request | Register enforced policies from the discovered resources |
| Perf | Filesystem and composer.json reads at boot before the flag check; eager `about` section; wrong lang path | Defer boot-time filesystem work |
| Perf | `once()` around work cheaper than `once()` | Drop once() where it costs more than the work it saves |
| Perf | A spatie lookup per checkbox when hydrating a role | Hydrate role permissions from one name set |
| Perf | Tenant models hydrated and the permission query repeated per tenant and guard in generation | Grant super admin permissions with one query per guard |
| Perf | `firstOrCreate` per permission on role save, duplicated form splitting | Create missing permissions in one query on role save |
| Perf | Models and entities instantiated for `instanceof`; a throwaway plugin to read its id | Check classes without instantiating them |
| Security | Gate hook threw on user models without `HasRoles`; tenant middleware reset the default guard's user | Harden the super admin gate hook and the tenant middleware |
| Security | Sub-commands as shell strings with ignored exit codes; `exit()` in setup; hardcoded model in a message | Run sub-commands as argv and stop on failure in setup and install |
| Security | Permission keys unescaped in generated policies; `addslashes` in translation files | Escape generated code in policies and translation files |
| Security | `shield:seeder` ignored the prohibit flag; hardcoded table names; per-user hashing; guard-less stub check | Seeder: honour the prohibit flag, use configured tables, create per guard |
| Bug | `shield:generate --widget=` crashed on a key the catalogue never had; dead `--option=tenant_relationships` | Fix shield:generate --widget and drop the dead generator option |
| Cleanup | Dead `__callStatic`, `generateModelName`, tenant class written into `centralApp()`, `App\Models` templates under the autoload root, substring published-resource check | Remove dead code and move the model templates out of the autoload root |
| DX | Empty guard name outside a panel | Fall back to the auth default guard outside a panel |
| DX | Guard API only on `Utils`; facade docblock gaps | Expose the guard API on the facade |
| DX | No way to create the super admin of a managed guard | Add --guard to shield:super-admin |
| DX | Guard validation late and from the schema; unmanaged custom permission guards silent | Validate managed guards at panel boot and warn on unmanaged custom guards |
| DX | Database error on a global assignment with the stock pivot | Explain a global assignment on the stock pivot |
| DX | Live select with one option; no list filters; hardcoded "Global" | Role form and list polish |
| DX | Config comments from the first cut; thin command help | Config comments and command help for the guard modes |
| DX | Nothing to listen to after generate | Dispatch PermissionsGenerated after shield:generate |
| DX | Two plugin setters took only booleans | Accept closures on the remaining plugin setters |
| DX | Catalogue memo could not be reset in tests | Add FilamentShield::flushCatalogue() and a testing note |

## Deferred items: outcome

Each item was first proven or disproven with a test, then fixed only where the test failed. "Group" is the Pest group that holds its tests (`vendor/bin/pest --group=audit-3`).

| # | Item | Evidence | Outcome | Group |
|---|---|---|---|---|
| 1 | Super admin gate matches the role across guards | A super admin of `api` passed every check on `web` | Fixed: the role must be one of the guard spatie checks the user under (`Guard::getDefaultName()`) | audit-1 |
| 2 | `HasPanelShield` ignores the panel guard; role lookup on every model boot | A `web` role admitted to a panel on `admin`; one query per boot | Fixed: `canAccessPanel()` checks the panel's guard. The role lookup at boot stays: the trait is a starting point and the lookup is what makes the role exist | audit-2 |
| 3 | `SyncShieldTenant` forgets spatie's cache on every tenant request | The cache was cold after each request; per-tenant answers stay correct with it warm | Fixed: the flush is gone, the relation reset stays | audit-3 |
| 4 | Select All recomputed per permission list on load | 6 passes for 6 lists, 153 for 150 resources | Fixed: one pass from the tabs container; 489 ms to 301 ms at 150 resources | audit-4 |
| 5 | Super admin granted once per entity in generate | 3 role lookups and 3 grant writes for 3 entities | Fixed: `Utils::grantSuperAdminOnce()` holds the grants and writes them once | audit-5 |
| 6 | Seeder export surface | Export, wiped database, `db:seed`: ids, tenants, pivots, roles and non-fillable attributes all return (seeders run unguarded); hashes only with the opt-in flag; hidden attributes never exported | No defect: no change, round-trip tests kept | audit-6 |
| 7 | Deprecated contract and unused public helpers | They work; removing them breaks callers | No change in a minor; pinned by tests for the next major | audit-7 |
| 8 | `shield:translation` outside `prohibitDestructiveCommands()` | It wrote a file while the others were prohibited | Fixed: added to the list | audit-8 |
| 9 | `--tenant` means three things | Declined in D24 | No rename; `shield:install` now describes its options | audit-9 |
| 10 | `shield:install` assumes the provider path | A provider outside `app/Providers/Filament` was not found | Fixed: the file comes from the provider class that registers the panel; the convention stays as fallback | audit-10 |
| 11 | Locales lack the team keys | Every key shows a label in every locale through the English fallback | No change; left to translators | audit-11 |

## Security review findings (review of `main` at da640cc)

| # | Finding | Evidence | Outcome | Group |
|---|---|---|---|---|
| 1 | Dependabot action updates auto-merge into a write-token workflow | `main` unprotected; #757, #760, #763 merged by the workflow | 4.4.0 stopped the merge step for `github_actions` updates. Afterwards the workflow itself was removed: Dependabot here only updates actions, so it could merge nothing, yet it still ran a third-party action with a write token on `pull_request_target`. A `CODEOWNERS` entry covers `.github/` | review-1 |
| 2 | Tenant state leaks across requests; policies lack a tenant check | Every supported spatie resets the team after each Octane operation (6.2.0 to 8.6.7); Filament scopes the role resource to the tenant; a non-member gets 404; roles held in one tenant count for nothing outside it | Guard mismatch was fixed earlier; nothing else reproduces, so no policy change | review-2 |
| 3 | Basename permission keys collide | Same key for two models, two pages, or a page and a widget that share a class name | `FilamentShield::getPermissionKeyCollisions()` and a warning in `shield:generate`; the default key format is unchanged (changing it breaks stored permissions) | review-3 |
| 4 | Static permission cache shared by sibling pages and widgets | Fixed by #759 before the review | Already fixed | (SharedTraitPermissionTest) |
| 5 | A panel reached roles of guards it does not manage (found after 4.4.0, scan of `8c65c58`) | On a panel managing `web` only: a `staff` role was listed, opened, renamed and deleted in bulk, and an own `api` role renamed to `super_admin` passed the gate on `api` | Fixed after 4.4.0: the role resource's query is limited to `Utils::getGuards()`. A forged guard on save was already refused by the select's own validation | review-5 |

## Found by running the demo app with guards and tenants

A copy of the playground (`v5-playground-scenarios`, own database) was set up with Shield's own commands: `shield:setup --tenant`, `shield:install` on both panels, `shield:generate --relationships`, `shield:super-admin` with and without `--tenant` and with `--guard`. Three things broke. One is fixed with a test; the other two are limits of the starter trait and are documented.

| Finding | Evidence in the app | Outcome |
|---|---|---|
| `shield:setup --no-interaction` crashed at the panel question | `NonInteractiveValidationException: Required` after the setup itself had finished | Fixed: without interaction the setup ends after the migrations and asks nothing |
| Registering a user threw with teams on and the stock pivot | `NOT NULL constraint failed: model_has_roles.team_id` from the panel user assignment | Not the trait's job: `HasPanelShield` is a starting point without teams. Said in the trait and under "Panel Access" in the README |
| Nobody with tenant roles could sign in when the user model uses `HasPanelShield` | "These credentials do not match our records" on the tenant panel: Filament asks `canAccessPanel()` before a tenant is known | Same: a project with tenancy writes its own `canAccessPanel()`. A first fix that looked across the user's teams was withdrawn, since no single rule fits every project |

Checked in the browser after the fixes: tenant sign-in, roles listed per tenant, another tenant's role 404, another tenant's address 403, role created in a tenant filed under it, central panel with a global super admin (team and guard selects, roles of every team), guard switch on the form, a narrow role seeing one resource only, an `api`-only super admin refused on the `web` panel, and every command on real data.

Also found and fixed on the way: `shield:install` wrote invalid PHP when `->middleware([...])` was the last call of the provider chain; the workbench build did not seed its data.
