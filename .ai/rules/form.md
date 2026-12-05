---
paths:
  - 'app/eraCms/Tools/ValueObject/Form/**'
---

# Form

## Form objects: declared properties are the contract, never redeclare the parent's
`DataFormObject::toArray()` is literally `(array) $this`, so the declared public properties *are* the payload handed to the admin views. Two consequences:

- A subclass must never redeclare a property already on its parent. Delegate to `parent::__construct()` and declare only what is genuinely new (see `MediaDocUploadObject`, which adds just `uploadifive`). Redeclaring works until the parent gains a property or a new default — that then silently fails to reach the child's form, and `data_get()` in `AdminForm` returns `null` without raising anything.
- Uninitialized typed properties are skipped by the `(array)` cast, so a declared-but-never-assigned property (e.g. `placeholder` on `MediaUploadObject`) is simply absent from `toArray()`.

Key order in `toArray()` follows the parent's declaration order first, then the child's own properties.

## `required` does not drive `validation`
The two are independent constructor parameters. `required` is a display flag — it draws the asterisk — while what the admin actually enforces comes from `validation`, whose default is a literal array baked into the signature. Passing `required: false` leaves that array untouched, so the field stays mandatory.

`DateRangeObject` is where this bites hardest, because its default validates *both* ends as `required`:

```php
// Still requires date_start and date_end.
new DateRangeObject(required: false)

// This is how you actually relax one end.
new DateRangeObject(validation: [
    'date_start' => ['required', 'date'],
    'date_end' => ['nullable', 'date', 'after_or_equal:date_start'],
])
```

So swapping two `DatePickerObject` items for a single `DateRangeObject` silently promotes an optional end date to a mandatory one — it did exactly that to `Course`.
