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

## Deferred: needs a decision

1. **Super admin gate hook matches the role by name across guards.** `hasRole('super_admin')` without a guard means a `super_admin` on `api` is super admin on `web`. Passing the request guard (`hasRole($name, auth()->getDefaultDriver())`) is the fix; it changes who passes the gate today.
2. **`HasPanelShield`.** `canAccessPanel()` ignores the panel's guard, and `bootHasPanelShield()` runs `firstOrCreate` on the panel user role every time the model boots in a web process. Passing `$panel->getAuthGuard()` and moving role creation to generate are the fixes; both change behaviour for shared-model setups.
3. **`SyncShieldTenant` forgets spatie's cache on every tenant request.** spatie only asks for the team id and the relation reset. Dropping the flush changes invalidation timing.
4. **Select All recomputation on hydration is O(N²)** across the permission lists. A single pass after hydration would do, but it touches the form's reactive wiring.
5. **Super admin grants once per generate run** instead of per entity. A larger refactor of the generate command.
6. **Seeder export surface.** `--include-passwords` writes hashes to a file; `toArray()` exports every non-hidden attribute; the stub's `firstOrCreate(['email'])` drops ids under `$fillable`. Column whitelist and explicit ids are the fix.
7. **Deprecated `HasShieldPermissions` contract** and unused public helpers (`discoverEntities`, `getResourcePolicyActions`, `getResourceAffixLabels`): removal is a breaking change.
8. **`TranslationCommand` is not covered by `prohibitDestructiveCommands()`** although it writes files.
9. **Command flag names.** `--tenant` means a class on `setup`, a flag on `install` and a team id on `super-admin`. Renaming with aliases is a soft break.
10. **`shield:install` assumes the provider path** `app/Providers/Filament/{Studly}PanelProvider.php`; a `--provider=` option would help modular apps.
11. **Programmatic generation** (`FilamentShield::generate()`) and a `makeSuperAdmin()` helper for app tests: additive but new API surface.
12. **Locales.** 28 of 35 language files lack the team keys; English fallback works. Filling them is bulk work.
