<a href="https://github.com/bezhansalleh/filament-shield" class="filament-hidden">
<img style="width: 100%; max-width: 100%;" alt="filament-shield-art" src="https://repository-images.githubusercontent.com/443775406/08a6c1ef-c8cc-4085-afb3-fb916ce6d3c6" >
</a>

<p align="center" class="flex items-center justify-center">
    <a href="https://filamentphp.com/docs/4.x/panels/installation">
        <img alt="FILAMENT 4.x" src="https://img.shields.io/badge/FILAMENT-4.x-EBB304?style=for-the-badge">
    </a>
    <a href="https://filamentphp.com/docs/5.x/panels/installation">
        <img alt="FILAMENT 5.x" src="https://img.shields.io/badge/FILAMENT-5.x-EBB304?style=for-the-badge">
    </a>
    <a href="https://packagist.org/packages/bezhansalleh/filament-shield">
        <img alt="Packagist" src="https://img.shields.io/packagist/v/bezhansalleh/filament-shield.svg?style=for-the-badge&logo=packagist">
    </a>
    <a href="https://github.com/bezhansalleh/filament-shield/actions?query=workflow%3Arun-tests+branch%3Amain" class="filament-hidden">
        <img alt="Tests Passing" src="https://img.shields.io/github/actions/workflow/status/bezhansalleh/filament-shield/run-tests.yml?style=for-the-badge&logo=github&label=tests">
    </a>
    <a href="https://github.com/bezhansalleh/filament-shield/actions/workflows/laravel-pint.yml?query=branch%3Amain" class="filament-hidden">
        <img alt="Code Style Passing" src="https://img.shields.io/github/actions/workflow/status/bezhansalleh/filament-shield/laravel-pint.yml?style=for-the-badge&logo=github&label=code%20style">
    </a>

<a href="https://packagist.org/packages/bezhansalleh/filament-shield">
    <img alt="Downloads" src="https://img.shields.io/packagist/dt/bezhansalleh/filament-shield.svg?style=for-the-badge" >
    </a>
</p>

<h1 style="font-size:2em; font-weight:bold; display:block; margin:0.67em 0;">Shield</h1>

Shield adds access management to your Filament panels. It discovers your resources, pages and widgets, generates permissions and policies for them, and gives you a role resource to grant those permissions from inside the panel.

> [!IMPORTANT]
> Version 4 is a complete rewrite and does not stay compatible with 3.x or the 4.x betas. Follow the [Upgrade](#upgrade) section when you move an existing installation.

## Features

- 🛡️ **Complete Authorization Management**
  - 📦 Resource Permissions
  - 📄 Page Permissions
  - 🧩 Widget Permissions
- 🛠️ **Custom (ad-hoc) permissions**, each under its own guard when you need it
- 🔐 **Guard-aware role form**: offers the guards your user model can carry and shows the entities reachable under each
- 🤖 **Automatic Policy Generation**
  - 📜 Default Policy methods for Filament Resources
  - 🏷️ Per Resource Policy definition
  - 🔗 Third-party resource policy & permission generation
- 👑 **Super admin role or gate interception**
- 👤 **Optional baseline panel user role**
- 🔄 **Multi-tenancy Support**
- 🔍 **Entity discovery** (across all panels if enabled)
- 🌐 **Localized permission & entity labels**
- 🌱 **Seeder generation** (roles + direct permissions)
- 🎨 **Intuitive UI**
    - 🖌️ Publish & customize the built-in resource
- ⚡ **Fine-grained CLI tooling** with safe prohibiting

<div class="filament-hidden">
<b>Table of Contents</b>

- [Installation](#installation)
  - [1. Install Package](#1-install-package)
  - [2. Configure Auth Provider](#2-configure-auth-provider)
  - [3. Setup Shield](#3-setup-shield)
- [Usage & Configuration](#usage--configuration)
  - [Permissions](#permissions)
    - [Configuration](#configuration)
    - [Case](#case)
    - [Customize permission key composition](#customize-permission-key-composition)
  - [Policies](#policies)
    - [Configuration](#configuration-1)
    - [Policy Placement](#policy-placement)
    - [Skipping Provided Policies](#skipping-provided-policies)
    - [Methods](#methods)
    - [Merge](#merge)
    - [Single Parameter Methods](#single-parameter-methods)
    - [Policy Enforcement](#policy-enforcement)
  - [Resources](#resources)
    - [Configuration](#configuration-2)
    - [Subject](#subject)
    - [Manage](#manage)
    - [Exclude](#exclude)
  - [Pages & Widgets](#pages--widgets)
    - [Configuration](#configuration-3)
    - [Options](#options)
    - [Permission Enforcement](#permission-enforcement)
  - [Custom Permissions](#custom-permissions)
    - [Formatting](#formatting)
    - [Externally Managed Permissions](#externally-managed-permissions)
  - [Guards](#guards)
    - [One panel, one guard](#one-panel-one-guard)
    - [Several guards on one model](#several-guards-on-one-model)
    - [Multiple panels](#multiple-panels)
    - [Which entities each guard sees](#which-entities-each-guard-sees)
    - [Generation and the super admin](#generation-and-the-super-admin)
    - [Policy checks follow the request guard](#policy-checks-follow-the-request-guard)
  - [Retrieving the Permission Catalogue](#retrieving-the-permission-catalogue)
  - [Users (Assigning Roles to Users)](#users-assigning-roles-to-users)
  - [Shield Traits](#shield-traits)
    - [HasPanelShield](#haspanelshield)
    - [HasPageShield](#haspageshield)
    - [HasWidgetShield](#haswidgetshield)
  - [Shield Plugin & Resource](#shield-plugin--resource)
    - [Navigation](#navigation)
    - [Labels](#labels)
    - [Global Search](#global-search)
    - [Parent Resource](#parent-resource)
    - [Tenancy](#tenancy)
    - [Global roles across teams](#global-roles-across-teams)
    - [Layout Customization](#layout-customization)
  - [Commands](#commands)
    - [Prohibited Commands](#prohibited-commands)
    - [Core Commands](#core-commands)
    - [Generate Command Options (recap)](#generate-command-options-recap)
    - [Seeder Command Options (recap)](#seeder-command-options-recap)
    - [Custom Super Admin Creation](#custom-super-admin-creation)
  - [Localization](#localization)
    - [Configuration](#configuration-4)
    - [How It Works](#how-it-works)
    - [Generating Translation Files](#generating-translation-files)
    - [Translation Keys](#translation-keys)
    - [Default Package Translations](#default-package-translations)
- [Upgrade](#upgrade)
- [Translations](#translations)
- [Testing](#testing)
- [Version Support](#version-support)
- [Changelog](#changelog)
- [Contributing](#contributing)
- [Security Vulnerabilities](#security-vulnerabilities)
- [Credits](#credits)
- [License](#license)
</div>

## Installation

### 1. Install Package
```bash
composer require bezhansalleh/filament-shield
```

### 2. Configure Auth Provider
1. Publish the config and set your auth provider model.
   ```bash
   php artisan vendor:publish --tag="filament-shield-config"
   ```
   ```php
   // config/filament-shield.php
   return [
       // ...
       'auth_provider_model' => 'App\\Models\\User',
       // ...
   ];
   ```
2. Add the `HasRoles` trait to your auth provider model:
   ```php
   use Spatie\Permission\Traits\HasRoles;

   class User extends Authenticatable
   {
       use HasRoles;
   }
   ```

### 3. Setup Shield
Run the interactive setup command. It detects your panels and tenancy and walks you through the rest:
```bash
php artisan shield:setup
```

## Usage & Configuration
The default configuration suits most applications. The sections below explain each option so you can adjust it to your needs.

### Permissions
Shield builds permission names from your resources, pages and widgets using the `permissions` settings in `config/filament-shield.php`. Change them to match your naming conventions.

#### Configuration
```php
'permissions' => [
    'separator' => ':',
    'case' => 'pascal',
    'generate' => true,
    'format_custom_permission_keys' => true,
],
```

> **Separator & case compatibility:** The separator must not conflict with the case format's own delimiter. Using `_` with `snake`/`lower_snake`/`upper_snake`, or `-` with `kebab`, throws an `InvalidArgumentException`, because Shield could no longer tell the affix from the subject in the resulting key.

#### Case
Shield formats permission keys in the case you choose:
- `camel`
- `kebab`
- `snake`
- `pascal` (default)
- `upper_snake`

#### Customize permission key composition
Pass your own callback to `buildPermissionKeyUsing` in the `boot()` method of your `AppServiceProvider` to decide how Shield composes keys. The callback receives:
- `string $entity`: The FQCN of the entity for resources/pages/widgets, or `'custom'` for custom permissions.
- `?string $affix`: The action or method name (e.g., 'viewAny', 'create'). `null` for custom permissions.
- `string $subject`: The subject or resource name (e.g., 'Post', 'Dashboard'). For custom permissions, this is the raw permission key as defined in config.
- `string $case`: The case format specified in the config (e.g., 'pascal').
- `string $separator`: The separator specified in the config (e.g., ':').

Return a `string` to use it as the permission key, or `null` to fall back to the default builder. That lets you override specific entity types and leave the rest alone.

* Take two resources that share a name but manage different models. The Filament [Demo](https://github.com/filamentphp/demo) has exactly that:
  - `App\Filament\Resources\Blog\Categories\CategoryResource` manages `App\Models\Blog\Category`
  - `App\Filament\Resources\Shop\Categories\CategoryResource` manages `App\Models\Shop\Category`

  By default Shield generates the same permission keys for both, which collide. `shield:generate` warns when that happens. Prefix the subject with the resource's navigation group to keep them apart:
  ```php
  use BezhanSalleh\FilamentShield\Facades\FilamentShield;
  use Filament\Resources\Resource;

  FilamentShield::buildPermissionKeyUsing(
      function (string $entity, ?string $affix, string $subject, string $case, string $separator) {
        if (is_subclass_of($entity, Resource::class) && in_array(
              needle: $entity, 
              haystack: [
                  'App\Filament\Resources\Blog\Categories\CategoryResource',
                  'App\Filament\Resources\Shop\Categories\CategoryResource'
              ],
              strict: true
        )) {
            $subject = str($subject)
                ->prepend($entity::getNavigationGroup())
                ->trim()
                ->toString();
  
            return FilamentShield::defaultPermissionKeyBuilder(
                affix: $affix, 
                separator: $separator, 
                subject: $subject, 
                case: $case
            );
        }

        return null;
    }
  );
  ```
  `shield:generate` now produces distinct keys for each `CategoryResource`:
  - The `Blog` `CategoryResource`, whose navigation group is `Blog`:
    - `ViewAny:BlogCategories`
    - `View:BlogCategories`
    - `Create:BlogCategories`
    - `Update:BlogCategories`
    - `Delete:BlogCategories`
  - The `Shop` `CategoryResource` lives in a cluster and has no navigation group, so it keeps the subject from `filament-shield.resources.subject`, which is `model` by default:
    - `ViewAny:Categories`
    - `View:Categories`
    - `Create:Categories`
    - `Update:Categories`
    - `Delete:Categories`

  Each resource now owns a unique set of keys. Extract the logic into a class or function once it grows.

* **Returning `null` for the default:** return `null` to hand specific entity types back to the default builder. This keeps custom permissions from an external source, say Keycloak, exactly as given while everything else uses the standard formatting:

  ```php
  use BezhanSalleh\FilamentShield\Facades\FilamentShield;

  FilamentShield::buildPermissionKeyUsing(
      function (string $entity, ?string $affix, string $subject, string $case, string $separator) {
          // Custom permissions from external source — use as-is
          if ($entity === 'custom') {
              return $subject;
          }

          // Everything else uses the default builder
          return null;
      }
  );
  ```

### Policies
Shield generates a policy for each model your resources manage.

#### Configuration
```php
'policies' => [
    'path' => app_path('Policies'),
    'merge' => true,
    'generate' => true,
    'methods' => [
        'viewAny', 'view', 'create', 'update', 'delete', 'deleteAny', 'restore',
        'forceDelete', 'forceDeleteAny', 'restoreAny', 'replicate', 'reorder',
    ],
    'single_parameter_methods' => [
        'viewAny',
        'create',
        'deleteAny',
        'forceDeleteAny',
        'restoreAny',
        'reorder',
    ],
],
```

#### Policy Placement
Shield writes each policy next to the model that owns it and leaves runtime resolution to you. It applies the rule per model:

1. **Models under `app/Models`**: the policy goes into `policies.path` and keeps any nesting (`app/Models/Blog/Post.php` → `app/Policies/Blog/PostPolicy.php`).
2. **Vendor models**: the policy goes flat into `policies.path`. Shield never writes inside `vendor/`, because Composer wipes it.
3. **Models in any other `Models` directory** (modules, plugins, DDD domains, panel-organized trees): the policy goes into a sibling `Policies` directory beside the model, exactly where Laravel's policy discovery looks.
4. **Models outside any `Models` directory** (legacy `app/User.php` layouts): the policy goes flat into `policies.path`.

| Model location | Generated policy | Found by Laravel's discovery? | Action needed |
|---|---|---|---|
| `app/Models/Post.php` (default `policies.path`) | `App\Policies\PostPolicy` | Yes | none |
| `app/Models/Blog/Post.php` | `App\Policies\Blog\PostPolicy` | No | `enforcePolicies()` or register |
| `app/Models/Post.php` (custom `policies.path`) | e.g. `App\Filament\Policies\PostPolicy` | No | `enforcePolicies()` or register |
| `app/Filament/Admin/Models/Post.php` | `App\Filament\Admin\Policies\PostPolicy` | Yes | none |
| `modules/Blog/src/Models/Post.php` | `Modules\Blog\Policies\PostPolicy` | Yes | none |
| `app/Domain/Users/Models/Post.php` | `App\Domain\Users\Policies\PostPolicy` | Yes | none |
| vendor model, no bundled policy | `App\Policies\PostPolicy` | No | `enforcePolicies()` or register (`register_role_policy` already covers Shield's `Role`) |
| `app/User.php` (no `Models` directory) | `App\Policies\UserPolicy` | Yes | none |

Because the rule works per model, mixed layouts need no configuration: a default `app/Models` tree, an `app-modules/` directory and vendor models coexist in one app. Grouping models **inside** `app/Models` (e.g. `app/Models/Shared`, `app/Models/Admin`) mirrors the grouping into your policy tree under `policies.path`; grouping them **outside** it (e.g. `app/Filament/Admin/Models`) yields sibling placement that Laravel discovers on its own. The directory you choose selects the trade-off.

#### Skipping Provided Policies
When a model's policy already resolves to something other than the one Shield would generate, say a policy bundled with a plugin or one you registered yourself, `shield:generate` skips that model and reports which policy provides it. It still generates the permissions.

Ownership follows structure, with two symmetric recipes and no flags:

- **Opting a model out**: put your policy anywhere, register it with `Gate::policy()`, and delete the file Shield generated. Shield treats it like a plugin-provided policy and leaves that model alone from then on, while still generating its permissions.
- **Taking over a provided policy**: create a policy class at Shield's conventional location for the model (see the placement table above), for example with `php artisan make:policy`. From the next `shield:generate` on, Shield fills and maintains it. Register it with `Gate::policy()` so it wins over the plugin's, since explicit registrations beat discovered ones.

The `--ignore-existing-policies` flag works on a different axis: it stops Shield from rewriting any policy file that already exists, which protects manual edits. The skip rule decides whether a model is Shield's to generate for; the flag decides whether an existing file may be rewritten.

One caveat: the check runs in the console, so registrations that only happen conditionally at runtime may stay invisible while generating. The worst case is an extra generated file that never resolves. Shield itself never registers anything without being asked.

#### Methods
Each policy includes the methods listed in `policies.methods`. Adjust the list to your application. Filament resources use a standard set, so the defaults cover most cases. Keep only the methods your resources share in this list and define resource-specific ones under `resources.manage`, which keeps every policy relevant to its model.

#### Merge
With `policies.merge` set to `true`, Shield combines the global `policies.methods` with the resource-specific methods you define in `resources.manage`, so each policy contains both.

#### Single Parameter Methods
Some policy methods only take the user (e.g., `viewAny`, `create`). List them in `policies.single_parameter_methods` and Shield generates them with that signature. When you add methods that also only take the user, add them here too.

#### Policy Enforcement
Laravel's policy discovery finds sibling-placed policies and the default flat `App\Policies` on its own. The placements marked "No" in the table above (nested under `policies.path`, a custom `policies.path`, and centralized vendor-model policies) stay invisible to it and need registration. The simplest way is Shield's opt-in enforcement hook, in a service provider's `boot()` method:

```php
use BezhanSalleh\FilamentShield\Facades\FilamentShield;

FilamentShield::enforcePolicies();
```

At `Filament::serving` time this registers the Shield-generated policy for each of your resources' models through `Gate::policy()`. It follows strict rules:

- Shield evaluates the condition lazily on each request, so a closure can gate enforcement per panel or per tenant: `FilamentShield::enforcePolicies(fn (): bool => Filament::getCurrentPanel()?->getId() === 'admin')`.
- Shield leaves models listed in `$except` alone: `FilamentShield::enforcePolicies(except: [Post::class])`.
- Existing explicit `Gate::policy()` registrations, yours or a plugin's, always win, regardless of boot order.
- Shield registers only generated policy classes that exist; it never touches your custom-located policies and never unregisters or overrides anything.

For full manual control, register policies yourself:

```php
Gate::policy(Awcodes\Curator\Models\Media::class, App\Policies\MediaPolicy::class);
```

**Tip** You can also teach Laravel's discovery your convention with `Gate::guessPolicyNamesUsing()`. With a custom `policies.path`, adapt the callback to your configured namespace, since discovery never looks inside a custom path on its own:

```php
use Illuminate\Support\Facades\Gate;

Gate::guessPolicyNamesUsing(function (string $modelClass) {
    return str_replace('Models', 'Policies', $modelClass) . 'Policy';
});
```

One boundary to keep in mind: resolving *different* policies per panel for the same model is conditional resolution and belongs in your own registration logic. A conditioned `enforcePolicies()` closure only gates whether Shield enforces its policies; it does not swap policies per panel.

### Resources
Shield derives resource permission keys from the configured policy methods. Filament authorizes resources through policies, so the generated permissions line up with the policy methods.

#### Configuration
```php
'resources' => [
    'subject' => 'model',
    'manage' => [
        \BezhanSalleh\FilamentShield\Resources\Roles\RoleResource::class => [
            'viewAny',
            'view',
            'create',
            'update',
            'delete',
        ],
    ],
    'exclude' => [
        //
    ],
],
```
#### Subject
Set `resources.subject` to `class` or `model` (the default) to choose what Shield uses as the subject of resource permissions.

#### Manage
Define resource-specific policy methods under `resources.manage` to tailor permissions for individual resources, in-app or third-party. With `policies.merge` enabled, Shield generates permissions for these methods on top of the global `policies.methods`, so each resource gets both the standard and its own actions.

#### Exclude
List resources under `resources.exclude` to skip them. Use it for resources that stay accessible to everyone or need no permission checks; Shield generates neither permissions nor a policy for them.

### Pages & Widgets

Pages and widgets share one permission model: each needs a **view** permission by default. Configure their subject, prefix, exclusions and enforcement traits below.

#### Configuration

**Pages**
```php
'pages' => [
    'subject' => 'class',
    'prefix' => 'view',
    'exclude' => [
        \Filament\Pages\Dashboard::class,
    ],
],
```

**Widgets**
```php
'widgets' => [
    'subject' => 'class',
    'prefix' => 'view',
    'exclude' => [
        \Filament\Widgets\AccountWidget::class,
        \Filament\Widgets\FilamentInfoWidget::class,
    ],
],
```

#### Options

| Option     | Description |
|------------|-------------|
| **Subject** | Determines how the permission subject is generated. <br>• `class` → Uses the class name (default). <br>• `model` → Uses the model name (if the entity has a `static getModel()` method). |
| **Prefix**  | Prepended to permission keys for distinction. <br>• Example for Pages: `Page:IconLibrary` <br>• Example for Widgets: `Widget:IncomeWidget`. |
| **Exclude** | Entities listed here will be skipped during permission generation. <br>Useful for always-accessible entities like dashboards, account widgets, or system info. |


#### Permission Enforcement

Add the matching **Shield trait** to enforce permissions automatically. The traits:
- **hide** navigation or rendering when the user lacks the permission, and
- **restrict** access to the page or widget.

**Pages**
```php
<?php

namespace App\Filament\Pages;

use ...;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;

class MyPage extends Page
{
    use HasPageShield;
    ...
}
```

**Widgets**
```php
<?php

namespace App\Filament\Widgets;

use ...;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;

class IncomeWidget extends LineChartWidget
{
    use HasWidgetShield;
    ...
}
```

Both traits are starting points: each checks one permission. `HasPageShield` is for standalone pages only, not for resource pages. Read [Shield Traits](#shield-traits) for what each trait covers and when to write your own check.

### Custom Permissions
Some permissions fit none of the `Resource`, `Page` or `Widget` categories, or deserve no policy method. Define them under `custom_permissions` in the config:
```php
'custom_permissions' => [
    'Impersonate:User' => 'Impersonate User',
    'Export:Order' => 'Export Orders',
],
```
They appear in the **Custom Permissions** tab of the role resource once you enable it by setting `shield_resource.tabs.custom_permissions` to `true`.

Shield creates a custom permission under the panel's auth guard. To give one a different guard, use the array form:
```php
'custom_permissions' => [
    'Impersonate:User' => 'Impersonate User',
    'Api:SpecialCall' => ['label' => 'Special API call', 'guard' => 'api'],
],
```
The role form shows a custom permission only for roles of its guard. See [Guards](#guards).

#### Formatting
Shield formats custom permission keys in the configured `case`. When a key contains the configured `separator`, it formats each segment on its own. With `case => 'snake'` and `separator => ':'`:
- `'view system log'` → `view_system_log`
- `'View:SystemLog'` → `view:system_log`

The formatter tolerates any input style (snake_case, kebab-case, camelCase, PascalCase, UPPER_SNAKE_CASE); it normalizes the value before converting it to the target case.

#### Externally Managed Permissions
When custom permissions come from **Terraform**, **Keycloak** or another identity provider and must keep their exact names, set `format_custom_permission_keys` to `false`:
```php
'permissions' => [
    'separator' => ':',
    'case' => 'pascal',
    'generate' => true,
    'format_custom_permission_keys' => false,
],
```
Shield then stores custom permission keys exactly as defined. Resource, page and widget permissions keep their formatting.

For finer control use the `buildPermissionKeyUsing` closure; see [Customize permission key composition](#customize-permission-key-composition).

### Guards
spatie/laravel-permission scopes every role and permission to an auth guard, and Laravel resolves the guard of a request from its authentication. Shield keeps both facts apart: a panel authenticates through one guard, and Shield decides which guards that panel **manages** roles for. The defaults cover the usual setups; two switches cover the rest.

#### One panel, one guard
By default a panel manages its own auth guard and nothing else. Every entity it sees carries that guard, the role form's guard select has one option, and `shield:generate --panel` creates the panel's permissions under it. With `discover_all_*` on, entities from every other panel join the catalogue under the **current** panel's guard. The flags answer one question: what can this panel's own users be granted? They suit several panels that share the same users and guard. They do not manage the roles of a panel on another guard; the [central app](#multiple-panels) does that.

#### Several guards on one model
Users of one panel may also hold a second guard on the same model, an `api` guard for an API console for instance. Declare the guards the panel manages on the plugin, with optional labels:
```php
FilamentShieldPlugin::make()
    ->guards([
        'web' => 'Admin Panel',
        'api' => 'API console',
    ]);
```
The panel's own guard is always managed and listed first. Each managed guard must be carried by the panel's authenticatable model, meaning an `auth.guards` entry whose provider points at that model, or a `$guard_name` the model declares; Shield refuses any other with an exception, since spatie would reject every assignment under it. Every entity of the panel then exists under each managed guard, the role form offers them, and a user may hold a `web` role and an `api` role side by side.

Map guards to labels in the config as well; a plugin label wins over the config, and guards without either show their name:
```php
'guards' => [
    'web' => 'Web Application',
    'admin' => 'Admin Portal',
],
```

#### Multiple panels
With several panels on different guards, each panel with Shield installed manages its own guard. A panel lists, edits and deletes only the roles of the guards it manages; a role of another guard is not found there. Roles created from a panel can only reach that panel's entities, and editing a role from a panel that cannot see some of its permissions leaves those untouched.

To manage every panel's roles from one place, mark that panel as the **central app**:
```php
FilamentShieldPlugin::make()
    ->centralApp();
```
The central app's catalogue spans all panels without the discovery flags, each entity carries the guards of the panels that register it, and the guard select lists every panel's guard, resolved through each panel's own authenticatable, the central panel's own first. A back office on an `admin` guard with its own model can therefore grant roles for an app panel on `web` whose users it never authenticates. `shield:generate --panel <central>` creates every panel's permissions under their guards. The same switch drives the team select for [tenancy](#tenancy).

For a guard mapping that follows neither panels nor the plugin declaration, override the resolver in a service provider's `boot()` method:
```php
use BezhanSalleh\FilamentShield\Facades\FilamentShield;

FilamentShield::resolveEntityGuardsUsing(
    fn (string $entityType, string $entity, array $guards): array => $entity === OrderResource::class ? [...$guards, 'api'] : $guards
);
```

#### Which entities each guard sees
The select only lists guards that at least one catalogue permission is reachable under, plus the panel's own guard, so a role never lands on a guard it cannot be granted anything for. Custom permissions carry the panel guard unless the array form names another.

Switching the guard on the role form filters everything below it: the resource sections, the page, widget and custom permission options, the tab counts and the select-all toggle. On save, Shield keeps only the permissions whose entities are reachable under the chosen guard, so a stray key from another guard never gets stored. Permissions a role already holds for entities outside the current catalogue stay untouched when you edit it. Role names stay unique per guard, and per team when tenancy is on.

#### Generation and the super admin
`shield:generate` creates each permission under every guard of its entity, and each custom permission under its own guard. Generation keeps one super admin role per managed guard, and `shield:super-admin` assigns the one of the chosen panel's guard; pass `--guard=api` for another guard the panel manages. Each only receives permissions of its own guard, since spatie refuses any other.

A super admin counts only under the guard a request is checked under: the super admin of `api` is not one on `web`. The same holds when you intercept the gate with `super_admin.define_via_gate`.

#### Policy checks follow the request guard
Policies call `$user->can('ViewAny:Post')` without naming a guard. spatie resolves the guard from the model, preferring `auth.defaults.guard` when the model carries it, and Laravel's and Filament's authenticate middleware set that default to the guard that authenticated the request. Inside the panel the check reads the `web` rows, on an `auth:api` route the same user's `api` rows, with no `$guard_name` on the model. Outside an authenticated request, in a queued job or a console command, the configured default applies; name the guard there, `$user->hasPermissionTo('Api:Export', 'api')`, or declare `$guard_name` on the model. Sanctum's guard registers without a provider, so token requests resolve to `web`.

### Retrieving the Permission Catalogue

Shield can list every permission key it manages for a panel without touching the database. `getEntitiesPermissions()` returns a flat, de-duplicated array of the keys for all four entity types, formatted per your [Permission Builder](#customize-permission-key-composition) settings:

- resource permissions, respecting `policies.methods`, `merge`, and your `resources.manage` / `exclude` configuration
- page and widget permissions, respecting their `prefix` and `exclude` settings
- [custom permissions](#custom-permissions)

```php
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Facades\Filament;

Filament::setCurrentPanel('admin');

FilamentShield::getEntitiesPermissions();
// ['ViewAny:User', 'View:User', 'Create:User', ..., 'View:Settings', 'View:IncomeWidget', 'Impersonate:User']
```

Shield resolves the catalogue for the **current panel**. Inside a panel request that is already set; in artisan commands, jobs or tests, set it first as shown above. Results stay memoized for the lifetime of the request. To narrow the catalogue to one guard, call `getEntitiesPermissionsFor('api')`.

The method only *reads*; it never creates permission rows. Use it to power your own synchronization, for example a deploy-time seeder that guarantees every permission exists:

```php
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Spatie\Permission\Models\Permission;

foreach (FilamentShield::getEntitiesPermissions() as $key) {
    Permission::firstOrCreate(['name' => $key, 'guard_name' => 'web']);
}
```

or the reverse: audit drift by diffing the catalogue against your database or an [externally managed store](#externally-managed-permissions).

When you need more than keys, such as labels or the entity-to-permission grouping, use the granular getters: `FilamentShield::getResources()`, `getPages()`, `getWidgets()` and `getCustomPermissions()` each return their entities keyed by class, with a `permissions` array of `key => label` pairs and a `guards` array.

`FilamentShield::getPermissionKeyCollisions()` returns the keys that more than one entity resolves to under the same guard, each with the entities behind it. Resources on the same model share their keys by design and are not listed.

> **Note:** before v4.3.1 this method returned page and widget *class names* in place of their permission keys. If you rely on it, require at least that version.

### Users (Assigning Roles to Users)
Shield ships no user interface for assigning roles to users. Add a `Select` or `CheckboxList` to your user resource's form instead:
1. **Without Tenancy**
```php
// Using Select Component
Forms\Components\Select::make('roles')
    ->relationship('roles', 'name')
    ->multiple()
    ->preload()
    ->searchable(),
                    
// Using CheckboxList Component
Forms\Components\CheckboxList::make('roles')
    ->relationship('roles', 'name')
    ->searchable(),
```
2. **With Tenancy**
```php
// Using Select Component
Forms\Components\Select::make('roles')
      ->relationship('roles', 'name')
      ->saveRelationshipsUsing(function (Model $record, $state) {
           $record->roles()->syncWithPivotValues($state, [config('permission.column_names.team_foreign_key') => getPermissionsTeamId()]);
      })
     ->multiple()
     ->preload()
     ->searchable(),

// Using CheckboxList Component
Forms\Components\CheckboxList::make('roles')
      ->relationship(name: 'roles', titleAttribute: 'name')
      ->saveRelationshipsUsing(function (Model $record, $state) {
           $record->roles()->syncWithPivotValues($state, [config('permission.column_names.team_foreign_key') => getPermissionsTeamId()]);
      })
     ->searchable(),
```
The [Filament Docs](https://filamentphp.com/docs/4.x/forms/overview) describe both components:

- [Select](https://filamentphp.com/docs/4.x/forms/select)
- [CheckboxList](https://filamentphp.com/docs/4.x/forms/checkbox-list)

### Shield Traits
Shield ships three small traits. Each one is a **starting point** for the common case, so you can get going fast. None of them tries to fit every project. Read what a trait covers before you rely on it.

| Trait | Put it on | What it checks | What it does not cover |
|---|---|---|---|
| `HasPanelShield` | your user model | the super admin or panel user role, on the panel's guard | teams and tenancy; access rules of your own |
| `HasPageShield` | a standalone page | the page's permission | resource pages; a page with more than one rule |
| `HasWidgetShield` | a widget | the widget's permission | a widget with more than one rule |

When your project needs something a trait does not cover, leave the trait out and write the method yourself. That is the intended path, not a workaround.

#### HasPanelShield
Filament asks your user model's `canAccessPanel()` whether a user may enter a panel. Add the trait to answer it with roles:
```php
use BezhanSalleh\FilamentShield\Traits\HasPanelShield;
use Filament\Models\Contracts\FilamentUser;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasPanelShield;
    use HasRoles;
}
```
How it works:
- It lets a user into a panel when they hold the super admin role or the panel user role **on that panel's guard**. A role on one guard does not open a panel on another.
- It creates the panel user role and gives it to every user created outside the console.
- It takes the panel user role away when the user is deleted.

Rename the role or switch it off in the config:
```php
'panel_user' => [
    'enabled' => true,
    'name' => 'panel_user',
],
```

Where it stops: the trait knows nothing about teams. Filament calls `canAccessPanel()` at sign-in, before `SyncShieldTenant` has set the team. At that moment spatie only sees roles assigned with no team, and the panel user role has no team to be saved under. So with tenancy, or with rules of your own, write the method yourself:
```php
use Filament\Panel;

public function canAccessPanel(Panel $panel): bool
{
    return $panel->hasTenancy()
        ? $this->teams()->exists()
        : $this->hasRole('super_admin', $panel->getAuthGuard());
}
```
spatie's documentation covers a super admin who spans every team; [Global roles across teams](#global-roles-across-teams) shows how Shield supports it.

#### HasPageShield
Add it to a **standalone page**, one that extends `Filament\Pages\Page`:
```php
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;

class Reports extends Page
{
    use HasPageShield;
}
```
How it works:
- It allows the page when the signed-in user holds the page's permission, `View:Reports` here.
- It hides the page from the navigation when the user does not.
- When the page has no permission in the catalogue, or nobody is signed in, Filament's own check decides.

Where it stops:
- **Do not put it on resource pages** (list, create, edit, view, or your own pages of a resource). Filament gives their `canAccess()` a parameter that the trait's method does not take, so PHP rejects the class. The resource's policy already decides who reaches those pages.
- It checks one permission and nothing else. A page that everyone may open with only parts of it restricted, or a page with a second condition, needs its own method:
```php
public static function canAccess(): bool
{
    $user = Filament::auth()->user();

    return $user->can('View:Reports') && $user->department === 'finance';
}
```

#### HasWidgetShield
Add it to a widget:
```php
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    use HasWidgetShield;
}
```
How it works:
- It renders the widget when the signed-in user holds the widget's permission, `View:RevenueChart` here.
- When the widget has no permission in the catalogue, or nobody is signed in, Filament's own check decides.

Where it stops: it checks one permission and nothing else. A widget with a rule of its own writes its own `canView()`:
```php
public static function canView(): bool
{
    return Filament::auth()->user()->can('View:RevenueChart') && now()->isWeekday();
}
```

### Shield Plugin & Resource
The plugin exposes methods to customize the role resource without publishing it.

#### Navigation
Customize the navigation of the `RoleResource` with:

```php
FilamentShieldPlugin::make()
    ->navigationLabel('Label')                  // string|Closure|null
    ->navigationIcon('heroicon-o-home')         // string|Closure|null  
    ->activeNavigationIcon('heroicon-s-home')   // string|Closure|null
    ->navigationGroup('Group')                  // string|Closure|null
    ->navigationSort(10)                        // int|Closure|null
    ->navigationBadge('5')                      // string|Closure|null
    ->navigationBadgeColor('success')           // string|array|Closure|null
    ->navigationParentItem('parent.item')       // string|Closure|null
    ->registerNavigation();                     // bool|Closure
```

#### Labels
Customize the labels of the `RoleResource` with:

```php
FilamentShieldPlugin::make()
    ->modelLabel('Model')                       // string|Closure|null
    ->pluralModelLabel('Models')                // string|Closure|null
    ->recordTitleAttribute('name')              // string|Closure|null
    ->titleCaseModelLabel(false);               // bool|Closure

```

#### Global Search
Customize the global search of the `RoleResource` with:

```php
FilamentShieldPlugin::make()
    ->globallySearchable(true)                  // bool|Closure
    ->globalSearchResultsLimit(50)              // int|Closure
    ->forceGlobalSearchCaseInsensitive(true)    // bool|Closure|null
    ->splitGlobalSearchTerms(false);            // bool|Closure
```

#### Parent Resource
Set a parent resource for the `RoleResource` with:

```php
FilamentShieldPlugin::make()
    ->parentResource(ParentResource::class);    // string|Closure|null
```

#### Tenancy
Shield follows spatie's teams. Set it up with your tenant model:
```bash
php artisan shield:setup --tenant='App\Models\Team'
php artisan shield:install app --tenant
php artisan shield:generate --all --panel=app --relationships
```
- `shield:setup --tenant` turns spatie's teams on, stores the tenant model in the config and publishes a `Role` and a `Permission` model to your app.
- `shield:install {panel} --tenant` registers the plugin on the panel and adds the `SyncShieldTenant` middleware to the panel's tenant middleware.
- `--relationships` adds the tenant relationships Filament needs to the models of the panel's resources, the role model included.

On each tenant request `SyncShieldTenant` sets spatie's team to the current tenant, so roles and permissions are read for that tenant. Inside a tenant panel the role resource lists and edits that tenant's roles only, and a role created there belongs to that tenant.

For who may enter a panel when tenancy is on, see [HasPanelShield](#haspanelshield).

Customize the tenancy behaviour of the `RoleResource` with:

```php
FilamentShieldPlugin::make()
    ->scopeToTenant(true)                       // bool|Closure
    ->tenantRelationshipName('organization')    // string|Closure|null
    ->tenantOwnershipRelationshipName('owner'); // string|Closure|null
```

#### Global roles across teams
spatie scopes **assignments** to a team: `model_has_roles` and `model_has_permissions` carry the team key, it is `NOT NULL` and part of the primary key, and `assignRole()` writes the current team into it. A role with no team is global and can be assigned in any team, but it is still assigned per team. A super admin who spans every team, and a [central app](#multiple-panels) that has no team of its own, need assignments with **no** team.

A central panel that manages the tenants and its own roles therefore needs two things: the migration below and the `HasGlobalRoles` trait. Shield does not ship the migration; add it to your app.

Allow that with a migration of your own. It makes the pivot team keys nullable and replaces the primary keys they were part of with unique indexes, and it leaves existing rows as they are:
```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $teamKey = config('permission.column_names.team_foreign_key');
        $tables = config('permission.table_names');

        Schema::table($tables['model_has_roles'], function (Blueprint $table) use ($teamKey): void {
            $table->dropPrimary('model_has_roles_role_model_type_primary');
            $table->unsignedBigInteger($teamKey)->nullable()->change();
            $table->unique([$teamKey, config('permission.column_names.role_pivot_key') ?? 'role_id', config('permission.column_names.model_morph_key'), 'model_type'], 'model_has_roles_team_role_model_unique');
        });

        Schema::table($tables['model_has_permissions'], function (Blueprint $table) use ($teamKey): void {
            $table->dropPrimary('model_has_permissions_permission_model_type_primary');
            $table->unsignedBigInteger($teamKey)->nullable()->change();
            $table->unique([$teamKey, config('permission.column_names.permission_pivot_key') ?? 'permission_id', config('permission.column_names.model_morph_key'), 'model_type'], 'model_has_permissions_team_permission_model_unique');
        });
    }
};
```
Two things to know: SQLite cannot change a primary key in place, so Laravel rebuilds the table there; and unique indexes treat nulls as distinct on every engine, so the index alone does not stop a duplicate null-team row, which spatie's `assignRole()` prevents by diffing against the current roles first.

Then replace `HasRoles` with Shield's `HasGlobalRoles` on the user model. It widens `roles()` and `permissions()` so that an assignment with no team counts in every team next to the current team's own, and it keeps removing, revoking and syncing scoped to the current team, so a global assignment can only be taken away from the global context and work inside one team never touches another:
```php
use BezhanSalleh\FilamentShield\Traits\HasGlobalRoles;

class User extends Authenticatable
{
    use HasGlobalRoles;
}
```
With `HasGlobalRoles` a Filament `relationship('roles')` field on your user resource saves with the current team on its own, so the `saveRelationshipsUsing` closure shown under [Users](#users-assigning-roles-to-users) is no longer needed.

`shield:super-admin` then works without `--tenant` and assigns the super admin globally. While the column is still `NOT NULL` it stops and points here instead of failing inside spatie. The central app's role form offers "global" as a team; a tenant panel never does. Apps that keep the stock migration assign the super admin per team instead, when a team is created.

#### Layout Customization
1. Set the `columns()` and `columnSpan()` of the `Grid`, `Section` and `CheckboxList` components without publishing the resource:
   ```php
   FilamentShieldPlugin::make()
       ->gridColumns([
           'default' => 1,
           'sm' => 2,
           'lg' => 3
       ])
       ->sectionColumnSpan(1)
       ->checkboxListColumns([
           'default' => 1,
           'sm' => 2,
           'lg' => 4,
       ])
       ->resourceCheckboxListColumns([
           'default' => 1,
           'sm' => 2,
       ]),
   ```
   <img width="1161" alt="Screenshot 2023-09-24 at 10 34 31 PM" src="https://github.com/bezhanSalleh/filament-shield/assets/10007504/be42bab2-72d1-4db0-8de4-8b8fba2d4e68">

2. Give the resource tab the same simple view as the other tabs:

   ```php
      FilamentShieldPlugin::make()
          ->simpleResourcePermissionView()
    ```

3. With localization set up, let the permission labels follow the application's locale:

   ```php
   FilamentShieldPlugin::make()
       ->localizePermissionLabels()
   ```

### Commands

#### Prohibited Commands

Almost every Shield command is destructive and can lose data. Prohibit them by calling each command's `prohibit` method in a service provider's `boot()` method:
```php
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Commands;
    public function boot(): void
    {
        // individually prohibit commands
        Commands\GenerateCommand::prohibit($this->app->isProduction());
        Commands\InstallCommand::prohibit($this->app->isProduction());
        Commands\PublishCommand::prohibit($this->app->isProduction());
        Commands\SetupCommand::prohibit($this->app->isProduction());
        Commands\SeederCommand::prohibit($this->app->isProduction());
        Commands\SuperAdminCommand::prohibit($this->app->isProduction());
        Commands\TranslationCommand::prohibit($this->app->isProduction());
        // or prohibit the above commands all at once
        FilamentShield::prohibitDestructiveCommands($this->app->isProduction());
    }
```

#### Core Commands

```bash
shield:setup [--fresh] [--tenant=] [--force] [--starred]

shield:install {panel} [--tenant]

shield:generate [--all] [--option=] [--resource=] [--page=] [--widget=] [--exclude] [--ignore-existing-policies] [--panel=] [--relationships]

shield:super-admin [--user=] [--panel=] [--guard=] [--tenant=]

shield:seeder [--generate] [--option=permissions_via_roles|direct_permissions] [--with-users] [--all] [--include-passwords] [--generate-passwords=] [--force]

shield:publish --panel={panel} [--cluster=] [--nested] [--force]

shield:translation {locale} [--panel=] [--path=]
```

- `shield:setup --no-interaction` stops after the migrations. Run `shield:install`, `shield:generate` and `shield:super-admin` yourself.
- `shield:install` edits the provider that registers the panel, wherever it lives in your app.
- `shield:generate` dispatches a `PermissionsGenerated` event when it finishes, with the panel, the option and the counts.

#### Generate Command Options (recap)

```bash
--all  Generate for all discovered entities
--option=policies_and_permissions|policies|permissions Override generator mode
--resource=FooResource,BarResource  Target resources (class basenames)
--page=Dashboard,Settings           Target pages (basenames)
--widget=StatsOverview,SalesChart   Target widgets (basenames)
--exclude                           Treat provided entities as exclusions
--ignore-existing-policies          Skip policies whose file already exists, preserving manual edits
--panel=admin                       Panel ID (required when not interactive)
--relationships                     Generate tenancy relationships (panel must have tenancy)
```

#### Seeder Command Options (recap)

```bash
--generate    Generate seeder file
--option=permissions_via_roles|direct_permissions   Choose seeder type
--with-users    Export users based on their roles/permissions
--all   Export all tenants/users regardless of role assignments
--include-passwords Include existing hashed passwords from database
--generate-passwords=   Generate passwords (random, prompt, or custom value)
--force   Overwrite existing seeder file
```

#### Custom Super Admin Creation

When no user exists yet, `shield:super-admin` prompts for a name, email and password. If your `User` model needs more, register a closure with `SuperAdminCommand::createSuperAdminUsing()` in a service provider's `boot()` method and the command calls it instead:

```php
use BezhanSalleh\FilamentShield\Commands\SuperAdminCommand;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

public function boot(): void
{
    SuperAdminCommand::createSuperAdminUsing(function (): ?Authenticatable {
        return \App\Models\User::create([
            'name' => text(label: 'First Name', required: true),
            'last_name' => text(label: 'Last Name', required: true),
            'email' => text(
                label: 'Email address',
                required: true,
                validate: fn (string $email): ?string => match (true) {
                    ! filter_var($email, FILTER_VALIDATE_EMAIL) => 'The email address must be valid.',
                    \App\Models\User::where('email', $email)->exists() => 'A user with this email address already exists.',
                    default => null,
                },
            ),
            'password' => Hash::make(password(
                label: 'Password',
                required: true,
                validate: fn (string $value): ?string => match (true) {
                    strlen($value) < 8 => 'The password must be at least 8 characters.',
                    default => null,
                },
            )),
        ]);
    });

    SuperAdminCommand::prohibit($this->app->isProduction());
}
```

The container resolves the closure, which must return an `Authenticatable` instance. Return `null` to fall back to the built-in prompts, so the closure can hand control back whenever it decides not to create the user itself.

The closure replaces Shield's built-in email and password validation entirely, so validate whatever you collect and never hardcode credentials. Use this hook to bootstrap development and staging environments only; in production, create the super admin through a seeder or a deliberate one-time run, and pair the hook with `SuperAdminCommand::prohibit($this->app->isProduction())` in the same `boot()` as shown above.

### Localization
Shield supports multiple languages out of the box. Once enabled, you provide translated labels for permissions and give your users a localized experience.

#### Configuration
```php
'localization' => [
     'enabled' => false,
     'key' => 'shield-permissions', // could be any name you want
 ],
```

#### How It Works

Shield resolves permission labels through a **fallback chain**:

1. **Your translation file** (when `localization.enabled = true`)
   - Checks `lang/{locale}/{key}.php` where `{key}` is your configured localization key
2. **The package's default translations**
   - Falls back to `resource_permission_prefixes_labels` for standard affixes (view, create, update, etc.)
3. **Headline fallback**
   - Converts the key to a readable format (e.g., `force_delete_any` → "Force Delete Any")

#### Generating Translation Files

Create a translation file with the `shield:translation` command:

```bash
php artisan shield:translation en --panel=admin
```

It writes `lang/en/shield-permissions.php` with every permission label:

```php
<?php

/**
 * Shield Permission Labels
 *
 * Translate the values below to localize permission labels in your application.
 */

return [
    // Resource affixes
    'create' => 'Create',
    'delete' => 'Delete',
    'delete_any' => 'Delete Any',
    'force_delete' => 'Force Delete',
    'force_delete_any' => 'Force Delete Any',
    'replicate' => 'Replicate',
    'reorder' => 'Reorder',
    'restore' => 'Restore',
    'restore_any' => 'Restore Any',
    'update' => 'Update',
    'view' => 'View',
    'view_any' => 'View Any',

    // Pages (permission key in snake_case)
    'view_dashboard' => 'Dashboard',

    // Widgets (permission key in snake_case)
    'view_stats_overview' => 'Stats Overview',

    // Custom permissions
    'approve_posts' => 'Approve Posts',
];
```

#### Translation Keys

All translation keys use **snake_case**:

| Permission Type | Original Key | Translation Key |
|-----------------|--------------|-----------------|
| Resource affix | `viewAny` | `view_any` |
| Resource affix | `forceDeleteAny` | `force_delete_any` |
| Page permission | `view:Dashboard` | `view_dashboard` |
| Widget permission | `view:StatsOverview` | `view_stats_overview` |
| Custom permission | `Approve:Posts` | `approve_posts` |

#### Default Package Translations

Shield ships translations for the standard resource affixes in 32 languages. With `localization.enabled = false`, it uses them for affixes such as `view`, `create`, `update` and `delete`.

For entity labels (resources, pages, widgets), Shield uses Filament's own methods (`getModelLabel()`, `getTitle()`, `getHeading()`, etc.).

## Upgrade
Upgrading from `3.x|4.0.0-Beta*` to 4.x needs care, because the package's architecture and behaviour changed substantially. Follow these steps:
1. **Back up your data**: take a complete backup of your database and application files before you change anything, so you can revert if needed.
2. **Remove the config and resource**: delete the existing `filament-shield.php` config file and the published `RoleResource` if you published it, to avoid conflicts with the new configuration and resource structure.
3. **Update Composer**: run `composer require bezhansalleh/filament-shield` to update the package.
4. **Publish the new config and resource**:
   ```bash
   php artisan vendor:publish --tag="filament-shield-config"
   php artisan shield:publish --panel=admin # you can ignore this if you didn't published the resource previously
   ```
5. **Adjust the configuration**: review the new `filament-shield.php` and match it to your application. Pay attention to new options and defaults that differ from the previous version.
6. **`HasShieldPermissions` is deprecated**: if your resources implement it, read the [Policies](#policies) and [Resources](#resources) sections to migrate. Shield ignores the contract if you leave it in place.
7. **Clean slate or preserve**: decide whether to start fresh or keep your existing roles and permissions.
    1. **Clean slate**: run the following command and follow along to set the package up from scratch.
         ```bash
         php artisan shield:setup --fresh
         ```
    2. **Preserve existing data**: to keep your roles and permissions intact:
        1. Add the following to the `boot()` method of your `AppServiceProvider` to keep the permission pattern of the previous versions (3.x|4.x-Beta*):
            ```php
            use BezhanSalleh\FilamentShield\Facades\FilamentShield;
            use Filament\Pages\BasePage as Page;
            use Filament\Resources\Resource;
            use Filament\Widgets\Widget;
            use Illuminate\Support\Str;

            //...
            public function boot(): void
            {
                FilamentShield::buildPermissionKeyUsing(
                        function (string $entity, string $affix, string $subject, string $case, string $separator) {
                            return match(true) {
                                # if `configurePermissionIdentifierUsing()` was used previously, then this needs to be adjusted accordingly
                                is_subclass_of($entity, Resource::class) => Str::of($affix)
                                    ->snake()
                                    ->append('_')
                                    ->append(
                                        Str::of($entity)
                                            ->afterLast('\\')
                                            ->beforeLast('Resource')
                                            ->replace('\\', '')
                                            ->snake()
                                            ->replace('_', '::')
                                    )
                                    ->toString(),
                                is_subclass_of($entity, Page::class) => Str::of('page_')
                                    ->append(class_basename($entity))
                                    ->toString(),
                                is_subclass_of($entity, Widget::class) => Str::of('widget_')
                                    ->append(class_basename($entity))
                                    ->toString()
                                };
                        });
            }
            ```
        2. If you customized the key composition with `configurePermissionIdentifierUsing()`, adapt the resource branch above to that logic.
        3. Run `shield:generate`:
           - If you altered or customized your policies, generate per resource or per set of resources to avoid side effects, then review and adjust the customized policies by hand:
               ```bash
               php artisan shield:generate --resource=FooResource,BarResource --option=policies
               ```
            - If you never customized your policies, bring them all up to date at once:
               ```bash
               php artisan shield:generate --all --option=policies
               ```
           - With tenancy enabled in your panels, add the `--relationships` flag to generate the tenancy relationships.
        4. Review the generated policies and permissions.

8. **Test thoroughly**: exercise every role, permission and access-control path after the upgrade, especially custom implementations.

## Translations

Publish the translations with:

```bash
php artisan vendor:publish --tag="filament-shield-translations"
```

## Testing

```bash
composer test
```

The repository ships a Testbench workbench with two panels on two guards. Run it in the browser to try the role resource against real panels:

```bash
composer serve
```

It opens at `/admin`; sign in with `admin@example.com` and `password`.

### Testing your app
Shield's catalogue is memoised per request. A test that switches panels or changes `filament-shield.*` config after the first read should call `FilamentShield::flushCatalogue()` before reading again. A super admin for a test is one command away:

```php
use BezhanSalleh\FilamentShield\Facades\FilamentShield;

$this->artisan('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions']);
$this->artisan('shield:super-admin', ['--user' => $user->id, '--panel' => 'admin']);

FilamentShield::flushCatalogue();
```

## Version Support

Only the latest major plugin line receives active development. Older lines stay installable for legacy projects but get no new features; they only receive security fixes while their Filament target is still supported upstream.

| Plugin | Filament | Status |
|---|---|---|
| **[`4.x`](https://github.com/bezhansalleh/filament-shield/tree/main)** | [v4](https://filamentphp.com/docs/4.x/panels/installation) & [v5](https://filamentphp.com/docs/5.x/panels/installation) | **Active** — new features + bug fixes (lives on `main`) |
| [`3.x`](https://github.com/bezhansalleh/filament-shield/tree/3.x) | [v3](https://filamentphp.com/docs/3.x/panels/installation) | End of life — follows Filament v3 EOL |
| [`2.x`](https://github.com/bezhansalleh/filament-shield/tree/2.x) | [v2](https://filamentphp.com/docs/2.x/admin/installation) | End of life |

See [CHANGELOG](CHANGELOG.md) for migration notes between majors.

## Changelog

See [CHANGELOG](CHANGELOG.md).

## Contributing

See [CONTRIBUTING](.github/CONTRIBUTING.md) for details.

## Security Vulnerabilities

Review [our security policy](../../security/policy) to learn how to report security vulnerabilities.

## Credits

- [Bezhan Salleh](https://github.com/bezhanSalleh)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). See the [License File](LICENSE.md) for more information.
