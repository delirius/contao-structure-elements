---
name: contao-paired-structure-elements
description: "Use when designing, reviewing, or debugging Contao start/stop elements that must stay paired during copy, move, delete and visibility toggles, or when wrapping Contao list operation buttons (toggle/eye, edit, copy). Covers oncopy callbacks, visibility sync, save-time HTML validation, Twig templates for Contao 5.3–6 and testing without a browser."
---

# Contao Paired Structure Elements

## Prefer positional pairing when the pair is structural

For elements that represent opening and closing boundaries, consider resolving pairs from their order instead of storing reciprocal IDs and repairing them after backend operations.

- Resolve within the same parent scope (`pid` and, where applicable, `ptable`), ordered by `sorting` (with a stable tie-breaker such as `id`).
- Use stack matching if nested structures are allowed: a start pushes an open boundary; a stop closes the most recently opened compatible start.
- Resolve the matching start when rendering backend labels or frontend output; do not duplicate presentation fields on the stop if they can be read from the start.
- Delete the matching counterpart using the same pairing rules, not a global ID search.
- Validate unmatched starts/stops and invalid nesting; report a backend error or warning instead of silently associating the wrong elements.

This removes pairing-ID synchronization and copy remapping. Copying and moving naturally preserve the relationship only when the resulting order and parent scope preserve the intended nesting.

## When positional pairing is not appropriate

Keep an explicit one-way reference from stop to start when editors must preserve a specific relationship regardless of order, or when elements may be moved independently. Avoid storing the same relationship redundantly on both records unless a concrete query or performance need requires it.

If an explicit reference must be remapped on copy, use Contao's DCA `config.oncopy_callback` for copied records. The callback receives the inserted ID and data-container context; parent/page/article copies may invoke callbacks for copied child records too. Do not use `parseBackendTemplate` for repair writes: it is a rendering hook, may run on unrelated backend requests, and leaves a period with inconsistent data.

## Contao lifecycle checks

Before implementing callbacks, verify the installed Contao version's `DC_Table::copy()` and `copyChildren()` behavior and the DCA callback signature. Test at least:

- Copy one start and one stop independently.
- Copy both records together using multiple selection.
- Copy a parent page or article with child elements.
- Move either boundary and delete either boundary.
- Cover each supported table separately, such as `tl_content` and `tl_form_field`.

Do not infer that an `oncopy_callback` alone handles every operation. It runs per copied record, so a reliable pair remap needs a per-request old-to-new ID mapping, including a strategy for callback order and partners that were not copied.

## Verified facts (Contao 5.3 – 6.0, checked 2026-12)

- `DC_Table::copyChildren()` calls the child table's `oncopy_callback` for every copied child (`$dc` is a bare DC_Table with `id` = old ID). So page/article/form/element-group copies reach the `tl_content`/`tl_form_field` callback; no parent-table callbacks are needed.
- Start and stop are copied in separate `copy()` calls (also in `copyAll`), in any order. Collect old→new IDs per request and relink in a `kernel.response` listener (runs before the redirect is sent; `kernel.terminate` would race with the next request).
- A single `act=copy` creates the record with `tstamp=0`; Contao drops it via `new_records` if the user cancels. A stop that was created for it gets `tstamp=0` and goes into `new_records` too.
- `ondelete_callback($dc, $undoId)` runs after the `tl_undo` row is written: append the partner rows to `tl_undo.data` so undo restores both.
- Bundle Twig templates in subfolders (`content_element/…`) need a `contao/templates/.twig-root` marker, otherwise they are flattened.
- `groups` is a reserved word in MySQL 8: quote column names in raw DBAL inserts and updates (`$platform->quoteSingleIdentifier()`).
- Contao 4.13 also calls `oncopy_callback` for children in `copyChilds()`. 4.13 support fails on other things: `getResponse(Template …)` vs `FragmentTemplate` (incompatible signatures), no `HtmlAttributes`/`attrs()`, no `content_element/…` templates, no `as_editor_view`, no `DataContainerOperation`. Keep 4.13 in a separate 1.x branch instead of version switches.

## Visibility (eye / toggle)

- Sync visibility fields from start to stop (`tl_content`: `invisible, start, stop, protected, groups`; `tl_form_field`: `invisible`) instead of checking the start at render time. Contao then hides both itself, and the frontend needs no extra query.
- `DC_Table::toggle()` runs `save()` → `submit()` → `onsubmit_callback`, so the normal onsubmit handler also runs for a toggle click (5.3, 5.7, 6).
- Offer the eye on both start and stop. If the stop is toggled, copy its visibility to the start, then sync start → stops again.
- The core toggle is AJAX (`AjaxRequest.toggleField`) and only updates the clicked icon; links with an identical `href` are the only other ones updated. The `onclick` is added after the button callback, so it cannot be removed there. For feedback on both elements, render the toggle yourself with `DataContainerOperation::setHtml()` as a plain link (`act=toggle&field=…&id=…` via `Backend::addToUrl()`, with request token, `data-turbo-prefetch="false"`, `data-action="contao--scroll-offset#store"`). The page then reloads. Titles: `label[1]` = hide, `label[2]` = unhide.

## Button callbacks

- `DefaultOperationsListener` (`loadDataContainer`, priority 200) creates edit/copy/cut/toggle with their own closures (permission check, toggle state). `#[AsCallback(target: 'list.operations.X.button')]` is applied later (priority −16) and **replaces** them, which silently drops the permission check for every record of the table.
- Instead, wrap them in a `loadDataContainer` hook with a lower priority (e.g. −32): only wrap closures, call the original, then `hide()` or `setHtml()` for your own record types.
- Use the `DataContainerOperation` signature (one parameter). The 13-parameter signature is deprecated since 5.5 and removed in Contao 7.

## Rendering and validation

- Check tags and attributes when saving (`fields.X.save` callback, throw an exception → error message at the field) and only output in the frontend. Escaping stays with `HtmlAttributes`; keep a cheap regex guard for the tag name (data not saved through the backend). Accept the trade-off: restricting the allowed tags or attributes later only affects existing records on their next save.
- Contao saves all fields of a form together (`arrSubmit`), so a save callback still sees the old values of other fields in the record. Read the new value from POST (`Input::post('field')`, in editAll `field_<id>`).
- `new HtmlAttributes($string)` parses several attributes from one string, so one listWizard line may contain several attributes.
- Contao outputs widget error messages raw (`getErrorAsHTML`): escape user input with `StringUtil::specialchars()`, and write markup in the message as entities.
- `content_element/<type>` is the default template when `#[AsContentElement]` has no `template`. `ce_<type>` counts as a legacy template and is rendered through `FrontendTemplate`, which is deprecated for Contao 6.
- Form widgets: legacy-named Twig templates (`form_xyz.html.twig`) replace `.html5`; the context contains `this` plus all non-private properties of the widget (`ContextFactory::fromClass`). `Widget::generate()` is abstract in 5.x and throws in 6, so implement it without rendering a template (an old custom `.html5` template that calls `generate()` would recurse).
- Twig filter `insert_tag_raw` is renamed to `insert_tag_html` in Contao 6 (alias deprecated) and does not exist in 5.7. Avoid it in templates for 5 and 6, because Contao replaces insert tags in the page output anyway.

## Testing without a browser

- Boot the kernel in a PHP script (`ContaoKernel::fromInput`), run DB operations in `$connection->beginTransaction()` … `rollBack()`. Private services: construct them directly instead of `$container->get()`.
- For code that calls `Backend::addToUrl()`: push a backend request with a session onto `request_stack` and initialize the `MemoryTokenStorage` of `contao.csrf.token_manager` (reflection on `storage`).
- Don't run `contao:migrate` on the user's database without asking: core migrations may be pending as well. Use `--dry-run`.

Implementation reference: `delirius/contao-structure-elements` 2.x (`src/Pairing/PairingManager.php`, `src/EventListener/DataContainer/StructureOperationsListener.php`).
