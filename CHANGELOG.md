# Changelog

## [Unreleased]

## [2.3.0] - 2026-12-28

### Added
- Central **Tenant files** page (`fm.tenants`, permission `fm.tenant`): see a tenant's usage and files and delete them permanently.
- Per-tenant storage limit from the CRM feature `STORAGE_MB` (needs `synmod-crm-tenancy` with sum quotas).
- With `synapps-tenancy`, each tenant has its own files: rows in the tenant database, on a disk rooted at `tenants/{id}`. Run `php artisan migrate` and `php artisan tenancy:migrate`.
- Database-per-tenant tenancy only; shared tables are not supported.

## [2.2.2] - 2026-12-26

### Changed
- `vm-engine/synapps-auth` 4 is accepted, so the package installs next to Synapse 4 apps that use it.

## [2.2.1] - 2026-12-04

### Changed
- `module.json` declares `"contract": 2` and drops the builder-computed `is_package` (synapse 4 module contract); `vm-engine/synapse` now accepts `^3.10 || ^4.0`.

## [2.2.0] - 2026-11-13

### Changed
- Requires vm-engine/synapse ^3.10: backend pages render `<x-synapse-breadcrumbs>` instead of including the deprecated `layouts.partials.breadcrumbs`.
- Icons use Phosphor (`ph ph-*`) instead of Font Awesome, including the `module.json` menu icons; spinners are `ph ph-spinner syn-spin`. Synapse 3.10 deprecates Font Awesome.

## [2.1.0] - 2026-10-21

### Security
- Trash and permanent delete (purge) no longer send raw file ids: each file item carries its `FmFile` delete token (`token` in the item payload, `data-token` on tiles/rows/details drawer) and `trash()` / `purge()` take that token; a raw id is refused.
- File selection no longer takes raw file ids: `selectOnly()` / `toggleSelect()` (files) and `showDetails()` take the file's delete token (`fm.js` sends `item.token`; folders still use their path), and `$selected` is `#[Locked]`, so bulk trash/purge only ever act on files selected through a valid token. Requires `vm-engine/synapse` ^3.6.

## [2.0.0] - 2026-10-06

**Breaking:**
- Requires `vm-engine/synapse` ^3.0. Stay on 1.x (`v1` branch) for Synapse 2.x.
- Move/Copy modal removed (replaced by clipboard copy/cut/paste); published/overridden `file-manager`/`file-picker` views must be re-published — the markup, Alpine components and CSS (`resources/dist/fm.css` + `fm.js` via `fm.assets`) were rewritten, and FontAwesome icons are now Phosphor.
- `mod-fm:setup` is deprecated in favour of `fm:setup` (alias still works).

### Added
- Right-click / ⋯ context menu, clipboard copy/cut/paste (replaces the Move/Copy modal), details drawer, keyboard shortcuts (Space, F2, Del, Ctrl+C/X/V/A, Esc, arrows).
- Remembers the last folder across visits (expands only the current folder and its ancestors).
- **Full-screen viewer** for images, videos and PDFs in the file manager and picker (Space / double-click / Preview; picker: Space or the Preview button): PDFs show all pages rendered lazily with page counter and zoom (50–300%, fit-width capped at ~printed-page size), ←/→ steps through the previewable files of the listing, Esc closes. Replaces the synapse lightbox; `FmFile::previewKind()` now returns `pdf`; the details drawer shows a PDF's stored thumbnail.
- **PDF and video thumbnails without server software**: the browser renders PDF page 1 (vendored pdf.js 6.3.289, legacy build, loaded on demand) or a video frame on first view and stores it via `storeThumbnail()` as `{filename}_thumb.jpg` (e.g. `report.pdf_thumb.jpg`, so same-named files of different types never share a thumbnail) (validated with core `getimagesizefromstring`; JPEG only, ≤300 KB, ≤2× thumbnail size; never overwrites an existing file at the thumbnail path). Permanently deleting a file removes its thumbnail too. Adds `FmFile::canHaveClientThumbnail()`, `ThumbnailService::storeClientThumbnail()`, `FmItem` `thumbKind`.
- **Compress to .zip**: zips the selected files and folders (recursively, active files only; entry paths relative to the current folder) into `{name}.zip` for a single item or `archive.zip` for several, saved in the current folder with the usual `_1` collision suffix. Available from the context menu (files and folders) and the selection pill; requires the Upload permission. Adds `FileManagerService::compress()`.
- `FmPath`, `FileTypeStyle`, `FmItem` support classes; `FmFile::formatBytes()`, `dimensions()`, `previewKind()`; `FileManagerService::listTrash()`.
- Livewire component tests for `file-manager` and `file-picker` (modal open/close events, picker event contract).

### Changed
- **Command renamed**: `mod-fm:setup` → `fm:setup`. The old name still works as a deprecated alias.
- `declare(strict_types=1)` added to the remaining routes, lang and test files — every PHP file in the package is now strict.
- Allows `vm-engine/synapps-auth` ^3.0.
- **UI/UX redesign** of file manager and file picker: sidebar folder tree (lazy expand, Trash pinned), storage switcher as first path segment, separate search row, tinted file-type tiles (folders same size as files), floating selection pill (name · size · dimensions / count · total size), icon-only actions, list view restyle.
- FM now owns its styling/behaviour: `resources/dist/fm.css` + `fm.js`, served via `fm.assets` and loaded with Livewire `@assets`; FontAwesome → Phosphor icons.
- Sidebar Trash lists all trashed files of the storage root (with original location).
- File picker: click to pick, double-click or **Choose** to select; remembers last folder per locked folder; inline "New folder" popover in the toolbar.
- **Search covers subfolders**: file manager and picker search the current folder and everything below it (files and folder names), showing each result's location; capped at 100 results with a "refine your search" hint. Adds `FmFile::underPath()` and `FileManagerService::SEARCH_LIMIT`; `listDirectory()` now also returns `truncated`.
- **PHPStan config trimmed to zero ignores** — the blanket `ignoreErrors` patterns and empty baseline are gone; `src/` passes level 7 without them under current Larastan.
- **Semantic CSS migration** of `file-manager` and `file-picker` (same tier-0/1/2 method as synapps-auth/synmod-queue/synmod-cms). The three file-manager modals (rename, new folder, move/copy) and the picker modal now use `<x-synapse-modal>`, so Escape closes them. The image preview uses the new `<x-synapse-lightbox>`. Search inputs use `<x-synapse-search-box>`, the list view is marked with `datatable-col-checkbox`/`datatable-col-actions`, and the remaining chrome uses new shared `.syn-*` classes in synapse's `synapse-components.css`. Internal modal events renamed: `fm-open-rename`/`fm-close-rename`/`fm-close-new-folder`/`fm-close-move` → `open-modal-fm-rename`/`close-modal-fm-*`. The picker's public events (`fm-picker-open`, `fm-picker-open-{key}`, `fm:open-picker`, `fm-picker-close`, `fm:file-selected`) are unchanged.
- **Requires `vm-engine/synapse` ^3.0** (was `^2.1|^3.0`) for `<x-synapse-lightbox>` and the new classes.
- **Added a `phpstan.neon` gate and fixed the remaining type issues** — a package-level PHPStan config (level 7 + Larastan + scoped ignores + empty baseline) mirroring `synapps-auth`/`synapps-fallback` now keeps `src/` at zero reported errors. Fixes: typed generics on `FmFile` scopes (`Builder<FmFile>`, plus a strong-typed `creator()` relation to `App\Models\User`); `array<string, mixed>`-typed config cache with a `file_get_contents()` guard in `FmConfig`; an explicit is_string guard on the disk-selection wizard in `FmSetup`; narrowed `Collection<int, FmFile>` return for `FileManagerService::listDirectory()` and `int|string|null` handling (with `(int)` coercion) in its `log()` helper; and GD image guards in `ThumbnailService` for zero-dimension and color-allocation failures.

### Fixed
- **Id-based actions are scoped to the browsed storage root** — trash/restore/purge (single + bulk), rename, the selection summary and the details drawer now only load files whose `folder_path` is the current root (permissions are checked against that root, and Livewire public properties are client-writable). The picker's `selectFile()`/pick likewise only accept files from the browsed root.
- File picker modal never opened: the modal name contained the mixed-case Livewire id, but HTML lowercases the `@open-modal-*` listener name; it is now lowercased.
- An unconfigured `fm.json` (no folders) no longer lists the storage disk root — a "No storage configured" state points to `php artisan mod-fm:setup`.
- Picker `window` listeners are unbound on Alpine `destroy()` (no stacking on re-init).
- **CSP-safe Alpine.js compatibility.** `file-manager` and `file-picker` migrated off inline `x-data="{ ... }"` object literals with methods and multi-statement `@click`/`x-on:*` expressions to the `Alpine.data()` registry pattern (required by `vm-engine/synapse` ^3.0's new default CSP-safe Alpine build), guarded against the `alpine:init`/`wire:navigate` timing race. Also fixed a pre-existing gap where `file-manager`'s root scope never exposed `pageName`, which the shared breadcrumbs partial expects from an ancestor Alpine scope — previously a silent no-op, but a hard error under the stricter CSP evaluator.

### Removed
- Move/Copy modal and its labels; FM-only `.syn-file-tile*`, `.syn-folder-chip*`, `.syn-drop-overlay*`, `.syn-segmented*`, `.syn-file-thumb-sm`, `.syn-file-icon-sm` from synapse-components.css.

## [1.0.10] - 2026-07-22

### Fixed
- **Mobile-responsive `file-manager` toolbar** — the search input, upload/new-folder/trash-toggle buttons, folder selector, and file grid now stack/reflow properly on small screens instead of overflowing horizontally; file grid drops to a single column below the `sm` breakpoint.

### Added
- `README.md` — package overview, feature list, and usage documentation (previously undocumented).

### Documentation
- `CLAUDE.md` documents `FmFile::isImage()`/`isVideo()`, the activity-logging action list (`fm.file.upload`/`trash`/`restore`/`purge`/`rename`/`move`/`copy`, `fm.folder.create`), and `file-picker` props (`folder`, `accept`, `pickerKey`) plus how to open a picker from Alpine/JS.

## [1.0.9] - 2026-06-30

### Fixed
- `FileManagerService::upload()` now throws a `RuntimeException` when `Storage::putFileAs()` returns `false`, preventing a silent failure where the file record was saved to the database without the file being written to disk
- `FileManagerServiceTest`: pinned `FmConfig` in-memory config to a known-good array in `beforeEach` instead of setting it to `null`, fixing a parallel test race condition where `FmSetupCommandTest` writing `my_disk` to `fm.json` could corrupt the config mid-test

## [1.0.8] - 2026-06-29

### Changed
- Removed hardcoded `"version"` field from `composer.json` so Composer derives the package version from git tags, fixing version detection on production servers

## [1.0.7] - 2026-06-26

### Added
- `FmFile::isVideo()` — checks if `mime_type` starts with `video/`
- `file-picker` component now filters the file list server-side using the `accept` attribute: supports wildcard mime types (`image/*`, `video/*`), extension lists (`.jpg,.png`), and exact mime types (`application/pdf`); replaced the previous blade-only partial filtering
- `fm:open-picker` Alpine event listener on `file-picker` supports `key` scoping and dynamic `accept` override, enabling multiple pickers on the same page
- `module.json` now includes `"is_package": true`

### Changed
- SVGs and images without a generated thumbnail are now displayed as `<img>` in the grid and list views of both `file-manager` and `file-picker`, instead of falling back to the file icon — SVGs render as proper vector previews at any size without a separate thumbnail file
- Video files (`mp4`, `webm`, etc.) show a purple `fa-circle-play` icon placeholder in grid and list views instead of a generic file icon
- `webm` added to the `fileIcon()` helper video extension map

### Fixed
- Move operation thumbnail bug: when moving files with thumbnails, the old thumbnail path was never saved before updating the file model, causing `Storage::disk()->move(newPath, newPath)` — thumbnails are now correctly relocated to the target directory

## [1.0.6] - 2026-04-28

### Added
- Activity logging for every user-initiated `FileManagerService` action via `SynAuth::logActivity` (module = `fm`):
  - `fm.file.upload` — feature `file`
  - `fm.file.trash` — soft delete to trash
  - `fm.file.restore` — restore from trash
  - `fm.file.purge` — permanent deletion
  - `fm.file.rename` — includes old → new name
  - `fm.file.move` — single summary entry per batch with target path and file list
  - `fm.file.copy` — same batch summary
  - `fm.folder.create` — feature `folder`
- Private `FileManagerService::log()` helper centralises the call and silently skips when no user context is available, so unauthenticated API uploads and the scheduled trash-purge command keep working without violating the `user_activities.user_id NOT NULL` constraint.

## [1.0.5] - 2026-04-07

### Added
- Indonesian (`id`) translations for all language files (`menu.php`, `acl.php`, `labels.php`)

### Fixed
- Removed stale `@phpstan-ignore-next-line` comments in `FmConfig` that no longer had matching errors
- Fixed parallel test race condition in `FmConfigTest` — `beforeEach` now removes `fm.json` to isolate default-value assertions from concurrent `FmSetupCommandTest` writes

## [1.0.4] - 2026-04-07

### Changed
- Moved Sort, Refresh, and View Toggle controls from the top toolbar into a dedicated file list header row, split into left (sort) and right (refresh + view toggle) groups for better visual organization
- Improved grid view action overlay: buttons now have a consistent `inline-flex` size (`h-5 w-5`) and the overlay container has a frosted background, rounded corners, and shadow for improved readability

## [1.0.3] - 2026-04-06

### Fixed
- Made `create_fm_files_table` migration idempotent — `up()` now wraps `Schema::create()` in a `Schema::hasTable()` guard so the migration is safe to run multiple times without errors

## [1.0.2] - 2026-04-04

### Added
- `folder` parameter on `file-picker` component to lock the picker to a specific folder
- Validation of the given folder against `fm.json` config on mount — shows an inline error if the folder path is not registered
- When locked to a folder, the folder selector dropdown is hidden and navigation is restricted to that folder only
- `invalid_folder` translation key in `lang/en/labels.php`

## [1.0.1] - 2026-03-16

### Added
- `FmSetup` artisan command (`fm:setup`) for interactive `fm.json` configuration
- Ability to update existing `fm.json` without losing other config keys

## [1.0.0] - 2026-03-16

### Added
- Initial release of the File Manager module
- Backend file manager UI with grid and list views
- Per-folder ACL via `synapps/config/fm.json` with role-based permissions
- Dev user bypass (`$user->isDev()`) for all actions
- `FmAction` enum for type-safe action checks
- Soft-delete trash with configurable auto-purge
- GD-based image thumbnail generation
- Drag-and-drop file upload support
- File download button in grid and list views
- Search files by name
- Sort files by name, size, type, and date (asc/desc)
- Refresh button for manual file list reload
- View toggle between grid and list modes
- Bulk selection with move, copy, and trash actions
- Rename and create folder support
- Image preview modal
- Reusable `file-picker` Livewire component for forms
- TinyMCE integration via `fm-tinymce.js`
- File streaming API endpoint
- Database-backed file metadata (`fm_files` table)
- `FmConfig` helper for reading `fm.json` configuration
- `FileManagerService` for all file operations
- `ThumbnailService` for GD-based thumbnail generation
- Host-agnostic file URLs (path-only, no hardcoded APP_URL)
