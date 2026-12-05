---
paths:
  - config/eraCms/admin/**
---

# Admin Forms & List Configuration

The `eracms-admin-module` skill scaffolds new modules.

## Forms (DataTypeFactory)

Forms are declared in the model's `getFieldSpec()`. For the full vocabulary in use, read
one: `app/Models/Product.php`.

**Value objects:** `InputObject`, `TextAreaObject`, `EmailObject`, `PasswordObject`,
`NumberObject`, `SelectObject`, `CheckBoxObject`, `DatePickerObject`, `DateRangeObject`,
`FileManagerObject` (`collection: 'images'|'docs'`), `WysiwygObject`, `RelationObject`,
`ColorPickerObject`, `ReadOnlyObject`, `ImageCropperObject`. Legacy uploads:
`MediaUploadObject`, `MediaDocUploadObject`. All accept `hidden: true`.

## List configuration

Location: `config/eraCms/admin/list.php` — read the `products` section for a complete
example including `field_searchable`, `field_exportable`, joins, actions and roles.

### `roles` vs `select_roles`

`roles` gates the section: its menu entry, its list and its records. `select_roles`
lets another form pick a section's records — the Media Library grid and its File
Manager button — without managing them. It defaults to `roles`; an empty list leaves
picking to super users only.

### A column `type` must have a `ListFieldType` case

The `type` of a column under a section's `field` is a closed set: `App\eraCms\Admin\Dictionary\ListFieldType`
names every one, and `App\eraCms\Admin\AdminListCellProjection` turns each into the cell the Vue list
receives. A type with no case raises `UnknownListFieldTypeException` when the list data is built instead
of falling back to the raw value, and `ListFieldTypeComplianceTest` fails on it.

To add a column type, add the case and its branch in `AdminListCellProjection`. Only `custom` and
`readonly` render Blade, through `AdminListViewComponent` and the view `ListFieldType::view()` names.

An action may carry role restrictions instead of a flag: `'delete' => ['roles' => ['su']]`.

## Drive the admin Tools menu from section config
Declare Tools entries under `menu.tool` with `show` and `order`. The menu reuses the section-level `icon` and `roles`; do not hardcode Tools links or duplicate role checks in the Blade navbar.

## Admin list export formats
Admin list export requires an enabled `'export'` action and a non-empty `field_exportable` list. The same configured fields and permission govern both CSV and XLSX exports; do not use the legacy `export_csv` action key.

## Per-section admin settings live in the section of list.php
Whatever varies per Admin Section (which sections offer a feature, its roles, its field lists) is declared inside that section in `config/eraCms/admin/list.php`, next to `roles`, `actions` and `showSeo`; read it through an accessor on `AdminSectionConfig`. A feature's own config file holds only the values shared by every section (sizes, limits, markers). Do not keep a parallel `sections`/`roles` list in a feature file. Examples: `placeholder_content => ['roles' => [...], 'fields' => [...]]`, `seo_suggestion => ['fields' => [...], 'roles' => [...]]` (no `roles`: every role on the section). A feature's role gate is a middleware on its routes (403) plus the same check where the section is resolved (panel hidden).

## Enable sorting by default for eligible new Admin Section columns
When scaffolding a new Admin Section, set `orderable => true` on list columns whose sort is useful and supported by the existing list query, such as stored names, codes, numbers, booleans and dates. A display `type` alone does not make a column sortable: use `order_field` for a formatted value's sortable backing column and qualify ambiguous joined columns. Leave images, files, long text, relation fields and composite accessors without a sortable backing column non-orderable. Verify the new section with `admin_config_check`.
