# Changelog

What changed in this round of work on the Santa Rosa City e-Services portal.
Everything below was verified against a running copy (MySQL, `php artisan serve`)
and `php artisan test` was green at the end.

## Features

### Resident QR identity
- Every resident now has a **unique, permanent QR code** (`RES-` + 20 hex
  characters), issued automatically when the account is created or saved, and
  backfilled for accounts that predate the feature. Officials never get one.
- **My QR Code** prints a real scannable code on a plate with the resident's
  name and barangay, sized for a phone screen and for paper.
- QR codes are rendered server-side (`bacon/bacon-qr-code`), so they work with
  JavaScript switched off.

### Admin: Resident lookup
- New page under **City Management → Resident lookup**. Scan (or paste) a
  resident's QR code and go straight to their profile; otherwise search by
  name, email, phone or code.
- The profile shows the QR, contact details, the point captured at
  registration (Google Maps link), per-service counts and the five most recent
  complaints, document requests, appointments, queue tickets, ayuda, event
  registrations and emergency reports.

### Camera QR scanning
- The assistance and events scan pages have **Scan with camera** next to the
  manual field: rear camera, automatic submit on a hit, clear advice on
  browsers without `BarcodeDetector`, and distinct messages for a blocked
  permission, a missing camera and a camera already in use.

### Reports: CSV export
- All five reports (**census, residents, beneficiaries, attendance,
  emergency**) download as CSV, from the report page and from the reports
  index. Files are Excel-safe: UTF-8 with BOM, CRLF line endings, and values
  starting with `= + - @` are escaped against spreadsheet formula injection.

### Registration: location instead of a purok guess
- The **Purok** dropdown is replaced by **Use current location**, which reads
  the coordinates, selects the nearest barangay (< 25 km), stores the point on
  the account, and refuses to guess when you are outside the city.
- Purok is left blank on purpose — without purok boundaries in the data, a GPS
  fix cannot name one honestly. The captured point is shown to the officer at
  verification so it can be filled in by hand.
- Migrations add `users.latitude` / `users.longitude`.

### Everyday conveniences
- **Search as you type** on every list (380 ms debounce), `Esc` clears, `/`
  jumps to the search box, and the caret stays where you left it.
- **Draft autosave** on long forms, with a "Restored your unsaved draft" toast
  and a warning before leaving with unsaved changes. Passwords and uploads are
  never stored.
- **Double-submit guard** on every form: the button greys out with a spinner
  instead of posting twice.
- **Validation summary** on forms that had none, and the page now scrolls to
  the first error and focuses that field (`aria-invalid` set for screen
  readers).
- **Skip to content** link as the first Tab stop; `main` is focusable.

## Bug fixes

- **My QR Code was blank** — the page printed the code as text and never
  assigned one to residents created before the feature.
- **Modals rendered inside table cells overflowed** — inherited `nowrap` and
  right alignment made the manage-account panel run past the card and add a
  horizontal scrollbar.
- **Select chevrons slid in from the left after closing a dropdown** — the
  focus rule used the `background` shorthand, wiping and then animating the
  arrow's position.
- **Terminal theme underlined links even with "Underline links" off** — the
  theme hard-set the same custom property the switch controls.
- **"Bigger tap targets" could not be turned off** — it was a radio button;
  it is a checkbox now, and an old stored value is migrated on load.
- **Long page titles wrapped over the breadcrumb** — titles and crumbs truncate
  with an ellipsis and the scope badge hides below 1180 px.
- **Scanned codes that redirect were injected into the list view** — the AJAX
  list now follows a redirected response as a real navigation.
- **The camera buttons did nothing on the scan pages** — those `code` inputs
  had no `id`; the reader now finds the field by id or by name.
- **Some forms showed no error at all** (event, assistance and census create,
  census edit, text blast, emergency) — they now render the shared summary.

## Back button
- One shared **Back** control in the portal top bar on every screen except the
  dashboards, returning to the previous page on this site when there is one and
  to the dashboard otherwise; the registration page got its own.
