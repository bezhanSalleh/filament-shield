# 4.4.0 release notes (draft)

## New
- **Guards.** The role form has a guard select. A panel manages its own guard; declare more with `FilamentShieldPlugin::make()->guards([...])`, or mark one panel `->centralApp()` to manage every panel's roles from one place. Permissions are generated under the right guard, and there is one super admin per guard.
- **Global roles across teams.** The `HasGlobalRoles` trait lets an assignment with no team count in every team, for a central panel that manages the tenants and its own roles. The migration it needs is in the README.
- `shield:super-admin --guard=` for the super admin of another guard a panel manages.
- `shield:generate` warns when two entities share a permission key; `FilamentShield::getPermissionKeyCollisions()` lists them.
- A `PermissionsGenerated` event after `shield:generate`.
- `FilamentShield::flushCatalogue()` for tests, and closures on the remaining plugin setters.
- A README section on the three Shield traits: what each covers and when to write your own.

## Changed
- The guard field on the role form is a select of the guards the panel manages, and a role only keeps permissions that are reachable under its guard. To create roles for another guard, declare it with `guards()`.
- Role names are unique per guard.
- `HasPanelShield` checks the role on the panel's guard, and the super admin gate (`define_via_gate`) counts per guard.
- `FilamentShield::prohibitDestructiveCommands()` now covers `shield:translation` too, and `shield:seeder` obeys it.
- `shield:setup` and `shield:install` stop when one of their steps fails. `shield:setup --no-interaction` ends after the migrations.
- `shield:install` edits the provider that registers the panel, wherever it lives.
- If you published the role resource, publish it again to get the guard select.

## Fixed
- Sibling pages and widgets that share a parent no longer authorise with each other's permission (#756, #759).
- Select All no longer counts actions (#749) and is worked out once when the form loads; the form re-renders less (#758).
- Editing a role from a panel that cannot see some of its permissions no longer drops them.
- `shield:setup` reads the migrations table name the way Laravel does (replaces #755).
- Labels no longer show as raw keys when Filament boots before Shield.
- `shield:generate --widget` no longer crashes; `shield:install` no longer writes invalid PHP when `middleware()` is the last call of the provider.
- `shield:super-admin` no longer fails on permissions of another guard.
- Faster: fewer config reads and queries on boot, on the role form and during generation.

## Thanks
@MohannadElemary (#759), @Congminh0707 (#749), @EnthuWafi (#758), @agencetwogether (#751), @jinbatsu (#755), @ken-tam (#750), @mohammedelkarsh (#762), @somegooser (#764).
