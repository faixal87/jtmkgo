# Ganti Go: Categorised Replacement Reasons and Step-by-Step Form Modal — Design

Date: 2026-11-30
Status: Approved in conversation; pending written-spec review
Module: `GantiGo`

## Problem

1. The replacement reason is one flat dropdown of six legacy values (`CUTI REHAT`, `URUSAN RASMI`, `KURSUS`, `EL/MC`, `PROGRAM JABATAN`, `LAIN-LAIN`). The department now wants three reason categories, each with its own list of reasons.
2. The create/edit form is one long page section of about 20 fields (`resources/views/ganti-go/replacements/partials/form.blade.php`). The user wants it inside a floating modal and filled in step by step, with at most about five steps.

Both apply to planned and already-implemented replacements.

## Scope

In scope:

- A two-level reason: pick a category, then a reason from that category. Remarks stay required.
- A fixed category/reason list in code (user's choice; no admin UI).
- The create and edit forms become a 5-step wizard inside a modal.
- Display of the reason as "Category — Reason" wherever `reasonLabel()` is used (show page, admin monitoring).
- Feature tests.

Out of scope:

- Schema changes or migrations. The existing `reason` column (text) stores the reason key, and the category is derived from it in code.
- Changing the 53 existing records (14 planned, 39 already implemented).
- Admin management of categories, and analytics charts by category.
- Any change to dates, methods, evidence, status workflow or verification.

## Reason catalogue

Labels are in Bahasa Melayu exactly as supplied by the user. They are official department terms, and the legacy reasons were already in BM. All other form labels stay in English (project rule).

Keys are lowercase with underscores, because `ClassReplacement::normalizeReasonValue()` runs in `prepareForValidation()` and would rewrite any other form.

| Category key | Category label | Description |
|---|---|---|
| `rasmi` | URUSAN RASMI | Tugasan rasmi berkaitan jabatan, institusi atau organisasi luar. |
| `cuti` | CUTI | Ketidakhadiran disebabkan cuti yang diluluskan atau direkodkan. |
| `lain` | URUSAN LAIN | Keadaan khas yang menyebabkan pensyarah tidak dapat menjalankan kelas. |

Reasons by category:

- **`rasmi`**
  - `rasmi_mesyuarat` Mesyuarat Rasmi
  - `rasmi_luar_kawasan` Urusan Rasmi di Luar Kawasan
  - `rasmi_dalam_institusi` Urusan Rasmi di Dalam Institusi
  - `rasmi_kursus` Menghadiri Kursus / Latihan / Bengkel
  - `rasmi_seminar` Menghadiri Seminar / Persidangan
  - `rasmi_pembentangan` Pembentangan / Penilaian / Pertandingan
  - `rasmi_penceramah` Penceramah / Fasilitator Jemputan
  - `rasmi_agensi_industri` Tugas Rasmi di Agensi / Industri
  - `rasmi_peperiksaan` Tugas Peperiksaan
  - `rasmi_audit` Audit / Akreditasi / Pemantauan
  - `rasmi_mengiringi_pelajar` Mengiringi Pelajar ke Program / Pertandingan
  - `rasmi_panel_juri` Panel Penilai / Juri
  - `rasmi_program_rasmi` Program Rasmi POLIMAS / JPPKK
- **`cuti`**
  - `cuti_rehat` Cuti Rehat
  - `cuti_sakit` Cuti Sakit (MC)
  - `cuti_kelompok` Cuti Kelompok
  - `cuti_kecemasan` Cuti Kecemasan
  - `cuti_tanpa_rekod` Cuti Tanpa Rekod
  - `cuti_lain_diluluskan` Cuti Lain yang Diluluskan
- **`lain`**
  - `lain_keluarga` Urusan Keluarga
  - `lain_peribadi` Urusan Peribadi
  - `lain_kecemasan` Kecemasan / Kemalangan
  - `lain_lain` Lain-lain Alasan

`cuti_rehat` and `lain_lain` deliberately reuse legacy keys with the same meaning, so existing records with those values land in the right category with no data change.

### Legacy values

The remaining legacy keys are display-only and not selectable:

| Legacy key | Legacy label | Category |
|---|---|---|
| `urusan_rasmi` | URUSAN RASMI | `rasmi` |
| `kursus` | KURSUS | `rasmi` |
| `program_jabatan` | PROGRAM JABATAN | `rasmi` |
| `el_mc` | EL/MC | `cuti` |

Any other unknown value (for example the single `cuti` record) keeps today's fallback, which is the uppercased raw value with no category.

### Display

`reasonLabel()` returns:

- `"<Category label> — <Reason label>"`
- only the category label when the two are equal ignoring case (for example legacy `urusan_rasmi`)
- the raw fallback for unknown values

The empty-reason text "No reason provided." is unchanged.

## Validation (Store and Update requests)

- New input `reason_category`: `required`, in `['rasmi', 'cuti', 'lain']`. It is not stored.
- `reason`: `required`, in the selectable reason keys (legacy keys are rejected).
- After-validation: `reason` must belong to `reason_category`, otherwise the error is on `reason`: "The selected reason does not belong to the selected category."
- Editing a record that has a legacy reason requires choosing a new reason. The wizard shows the old one as "Previous reason: …".

## Wizard modal

**Create page.** The two workflow cards stay. Clicking a card opens the modal for that workflow and no longer reveals the inline form. The modal header shows the workflow title and a "Change Type" button, which closes the modal back to the cards.

**Edit page.** It shows a short summary card (course and status) with an "Edit Details" button. The modal opens automatically on load. Edit keeps today's "Replacement already implemented" checkbox in step 3.

**Layout:**

- Fixed overlay with backdrop. The panel is full-screen on mobile and `sm:max-w-3xl` with `max-h-[90vh]` on larger screens.
- The header holds the progress indicator. The body scrolls. A sticky footer holds Back / Next, and Submit on the last step.
- Body scroll is locked while the modal is open. Escape and the backdrop do **not** close it, to avoid losing input; only the explicit Close / Change Type buttons do.

**Steps** ("Step N of 5"; completed steps are clickable):

1. **Subject & Classes**: semester (read-only), course search + select, class groups (multi-select).
2. **Original Class**: date, venue, start/end time, duration.
3. **Replacement**: workflow mode info (create) or already-implemented checkbox (edit), replacement date, method, start/end time, duration and mismatch warning, venue when the method needs it, evidence upload.
4. **Reason**: three category cards (label + description) set `reason_category`. Then a reason `<select>` limited to that category; changing category clears the reason. Then remarks.
5. **Review**: read-only summary of every value, plus the submit button. Its text is "Create Planned Replacement", "Submit for Verification" or "Save Changes", as today.

**Validation in the browser:**

- Next runs `checkValidity()` on the current step's inputs and calls `reportValidity()` on the first invalid one.
- Conditional `required` attributes are bound with Alpine: venue when the method needs it, evidence when already implemented, the setting requires it, and (on edit) no evidence is stored yet.
- The form has `novalidate`, so the browser never blocks submit on inputs inside hidden steps. Submit validates steps 1 to 4 in order and jumps to the first invalid step.

**Server errors.** The page passes `initialStep`, the lowest step containing an error key, using a fixed field-to-step map. The modal opens on that step, and field errors render under each input as today.

All existing behaviour is preserved: offering search, class groups filtered by offering, duration and mismatch, `min`/`max` on the replacement date by workflow, method-dependent venue, and evidence helper text.

## Components

| Unit | Change |
|---|---|
| `GantiGo\Models\ClassReplacement` | Add `REASON_CATEGORIES` (key → label, description, reasons) and `LEGACY_REASON_CATEGORIES`. Add `reasonCategoryOptions()`, `selectableReasonKeys()`, `reasonCategoryFor(?string)` and `reasonBelongsToCategory()`. `reasonLabelFor()` gets the new display rules. `REPLACEMENT_REASONS` and `replacementReasonOptions()` keep returning the legacy map for other callers. |
| `StoreClassReplacementRequest`, `UpdateClassReplacementRequest` | Add the `reason_category` rule, a `reason` rule against the selectable keys, and a category-membership check in `after()`. |
| `ClassReplacementController` (`create`/`edit`) | Pass `reasonCategories` and `initialStep`. |
| `resources/views/ganti-go/replacements/partials/wizard.blade.php` | New. Alpine state, modal shell, progress, footer, step routing. |
| `.../partials/wizard/step-{subject,original,replacement,reason,review}.blade.php` | New. One per step. |
| `.../partials/form.blade.php` | Deleted (replaced by the wizard). |
| `create.blade.php`, `edit.blade.php` | Use the wizard. |

## Testing

Feature tests in `tests/Feature/GantiGo/ReplacementReasonTest.php`:

- Store succeeds with a valid category + reason and saves the reason key.
- A reason from another category gives an error on `reason`.
- A legacy key (`kursus`) is rejected.
- A missing `reason_category` gives an error.
- `reasonLabelFor()` covers a new key, the shared key `cuti_rehat`, legacy `kursus`, legacy `urusan_rasmi` (category only) and an unknown value.
- The create page renders the wizard step titles and the category labels.

Manual: walk both workflows on local through all five steps. Trigger a server-side error and confirm the modal reopens on the right step. Then edit an existing legacy record.

## Deployment

Commit, push, then the pull-only deploy plus `npm run build` on production (new Tailwind classes) and `optimize:clear` / `view:cache`. No migration. Ask the user before deploying.
