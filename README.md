# Sample Tasks UI

Install `vnrlabs/sample-tasks-ui` in the Laravel host with Sample Tasks and the host's authenticated web guard. Publish defaults with `php artisan vendor:publish --tag=sample-tasks-ui-config`.

## View overrides and task slots

Set `sample-tasks-ui.views.list`, `create`, `edit` or `show` to a trusted installed Blade view. The default package view is used if the configured view is unavailable. Native overrides under `resources/views/vendor/sample-tasks-ui` also work. A child view can extend `sample-tasks-ui::tasks.show` and use `@parent` in `task_detail_actions`.

The list receives the authorized paginator, validated filters, configured columns and action visibility by task ID. Create receives the actor display value and account-search visibility. Edit and show receive authorized `TaskData`. Show also receives allowed actions and account-search visibility.

Use `sample-tasks-ui.task.form.fields` for integrated form inputs named `extensions[vendor.namespace][field]`. The slot receives `operation` and a string `taskId` or null. Render fields inside the existing task form. The owning contributor validates and authorizes the input and persists it through the core transactional hook. Display validation errors under `extensions.vendor.namespace.field`. To opt in to flashing a small non-sensitive text input after rejection, add `safeOldInput => ['vendor.namespace' => ['field']]` to the authorized section's data and render that field with Blade escaping.

Use `sample-tasks-ui.task.details.before`, `sample-tasks-ui.task.details.actions` or `sample-tasks-ui.task.details.after` for independent sections. These receive an authorized task ID string. Use independently protected routes and CSRF for separate forms.

## Listing extensions

Register a filter on `sample-tasks-ui.task.list.columns`. Its hook arguments are the authorized current page's task IDs. Return an ordered list of `TaskListingColumn` descriptors with unique namespaced keys, translation keys and namespaced Blade cell views. Check contributor authorization before loading data. Informational descriptors use scalar values keyed by page ID. For a core query projection, provide its `namespace` and `field` and leave `values` empty. Set `sortable` only when the core hook handles that descriptor's sort key. Cell views receive the scalar `value` and the authorized `taskId`. Escape text with Blade's ordinary interpolation.

Use the `sample-tasks-ui.task.list.filters` slot for authorized extension controls. It receives the current extension filters, sort and direction. Submit fields as `extensions[vendor.namespace][field]`. The UI forwards validated input to Sample Tasks, which runs its single native query hook before list/count execution. The query contributor owns validation, data visibility and supported sorts. Page-only information affects neither selection nor counts.

## Routes and host settings

The default prefix is `tasks`. Named routes use `sample-tasks-ui.tasks.`.

| Name | Method and default path |
| --- | --- |
| `index` | GET /tasks |
| `create` | GET /tasks/create |
| `store` | POST /tasks |
| `user-options` | GET /tasks/user-options |
| `show` | GET /tasks/{task} |
| `edit` | GET /tasks/{task}/edit |
| `update` | PATCH /tasks/{task} |
| `assignment` | PATCH /tasks/{task}/assignment |
| `status` | PATCH /tasks/{task}/status |
| `destroy` | DELETE /tasks/{task} |

Set `route_prefix`, `middleware`, `listing.per_page`, `listing.page_sizes`, `listing.columns`, `navigation.enabled` and `dashboard.enabled` in the published configuration. Additional middleware extends the mandatory authenticated web group. Keep CSRF enabled. Publish and run the account and Sample Tasks migrations in the host. Include the package Blade paths in the host Tailwind scan.

Grant operations through native Gate. The adapter delegates scoped reads, writes and account selection to the protected domain services. Labels and messages use package translations. The Workspace menu is visible with task read permission. When an optional hook dispatcher is installed, the dashboard subscribes to `ui-shell.admin.dashboard.sections` and links each authorized count to its task filter.

## Optional audit history

In a host with Audit UI, register a filter for `sample-tasks-ui.task.details.actions`. Read the trusted `taskId` from `HookArguments` and call Audit UI's `HistoryLink::url()` with these explicit filters:

```php
[
    'package_name' => 'vnrlabs/sample-tasks',
    'subject_type' => 'task',
    'subject_id' => $arguments->get('taskId'),
]
```

Append a host Blade `UiSection` only when the audit link service supplies a URL. Render it with Blade escaping. Audit UI checks permission and publisher/resource scope when creating the link and checks access again on the history request. Extension-owned history links use the extension's own publisher and subject conventions.

## Verification

From this package directory, run:

```sh
composer validate --strict --no-check-lock
composer --working-dir=tests/ci test
```

The package tests install a clean Laravel host with the required packages and use contract fixtures for optional hooks, Audit UI links and listing contributions. [BRD-14] tracks actual host composition with optional implementations.

## Standalone CI

Run `composer --working-dir=tests/ci test` with PHP 8.5, Git and Composer. The test fixture fetches the pinned standalone dependencies into a temporary directory. Development aliases exist only in the clean consumer fixture. See [migration provenance](MIGRATION_PROVENANCE.md) for the original source revision.
