# Design guide

## Concept

The current theme is simple, neutral, and functional. The dashboard and
authentication pages share white backgrounds, gray borders, default application
typography, and small corner radii. Structure and readable content take priority
over decoration.

- Use white and gray rather than additional accent colors.
- Keep the dashboard flush with the viewport, without an outer frame or spacing.
- Do not add a logo to the left navigation.
- Avoid gradients, shadows, illustrations, decorative shapes, oversized rounding,
  or promotional panels.
- Keep navigation, forms, and content visually consistent.
- Exception: the public landing page (`/`) may use a gray-to-transparent hero
  gradient and a dark `bg-gray-900` footer, staying within the gray palette. Its
  hero tagline and primary call to action may use the `border-beam` package
  for a subtle animated border, disabled for reduced motion.
  The shared public footer may use a small `metal-fx` latest-commit chip beside
  Updates; the clone command's copy confirmation may use Torph text morphing.

## Visual foundations

Browser tabs use `Eduno | Page name`. The shared layouts and standard error
pages reference the neutral Eduno favicon.

### Colors

Use the existing Tailwind CSS v4 utilities:

| Purpose | Utilities |
| --- | --- |
| Page and card backgrounds | `bg-white` |
| Group rail, buttons, selected navigation | `bg-gray-100` |
| Group selection, button hover, progress track | `bg-gray-200` |
| Borders and dividers | `border-gray-300`, `divide-gray-300` |
| Main text | `text-gray-900` |
| Supporting text and navigation | `text-gray-600` |
| Muted text and icons | `text-gray-500` |
| Progress fill | `bg-gray-500` |
| Form focus outlines | `focus:outline-gray-500` |
| Checkbox accent | `accent-gray-600` |
| Mobile navigation overlay | `bg-black/25` |

Dashboard focus outlines currently use `#6b7280` in the stylesheet.
Active and hover states stay within the same neutral palette.

### Typography

Use the shared application font without page-specific overrides. The current
`--font-sans` theme uses Instrument Sans with system sans-serif fallbacks.

| Element | Typical utilities |
| --- | --- |
| Page title | `text-4xl font-bold` |
| Section heading | `text-xl font-semibold` |
| Metric value | `text-2xl font-semibold` |
| Card title | `font-semibold` |
| Body text | Default size and weight |
| Labels, navigation, supporting details | `text-sm` |
| Short hints and counts | `text-xs` |

Avoid decorative fonts, forced uppercase headings, and custom letter spacing.

### Spacing and surfaces

- Use `rounded` for cards, inputs, buttons, and navigation items.
- Separate surfaces with a single gray border rather than elevation.
- Use `p-2` for controls, `p-3` for navigation containers, and `p-4` for cards.
- Use `p-4 sm:p-6` for dashboard content.
- Use `gap-4` between cards and `gap-6` between major content sections.
- Keep spacing inside the dashboard; do not add padding around its outer shell.

## Dashboard structure

The dashboard uses three adjacent regions:

1. **Group menu:** a `w-16` vertical icon rail with a gray background and right
   border. The scrollable groups are Dashboard, Organization Management, Student
   Management, Staff & HR Management, Payroll, Course & Academic Management,
   Timetable Management, Fee Management, Reports, and Inventory & Asset
   Management. Help and profile shortcuts stay at the bottom.
2. **Navigation menu:** a `w-56` white sidebar with a right border. It shows the
   selected group title, that group's menus and submenus, and Account shortcuts.
3. **Content:** a flexible, independently scrollable region with a bordered
   header and padded main content.

The outer shell uses `h-dvh`, with no maximum-width wrapper, outer border,
shadow, or rounded frame. The header uses `min-h-16`.

Dashboard, profile, and organisation pages share the dashboard layout. Account
forms appear in the right-hand content region, keeping the group rail, sidebar,
header, profile menu, and mobile navigation controls. Sidebar section links on
account pages return to the corresponding dashboard anchors.
Account pages use a compact header breadcrumb such as **Dashboard / Update
profile**, with Dashboard linking back to the overview. They omit the separate
back link and visible duplicate heading, retaining a screen-reader-only `h1`.

### Navigation behavior

- Selecting a group replaces the contextual navigation and updates its title.
- Menu data lives in `config/navigation.php`; add a named `route` to an item
  when its page is implemented, with an optional dashboard `fragment`.
- The header menu search uses the same available destinations, including their
  group and parent labels. Ctrl+K (or Cmd+K) focuses it; unavailable items are
  excluded.
- Existing dashboard, organisation, and profile destinations remain linked.
- Unimplemented destinations are disabled, show lock icons, and are identified
  as coming soon. They do not point to placeholder or non-existent routes.
- Items with children use native `details` and `summary` elements.
- Submenus are indented with a left border; their chevrons rotate when expanded.
- Selected group buttons use `bg-gray-200`.
- Selected links use `bg-gray-100 font-medium text-gray-900`.
- Organisation links initially select the organisation group. The Course &
  Academic Management links for courses, sessions, semesters, batches, and
  sections select the academic group. Employee and designation pages select
  Staff & HR Management.
- Mobile group selection focuses an available link or submenu summary. Groups
  containing only unavailable items focus their navigation panel.

### Dashboard content

The dashboard greeting uses JavaScript and the browser's local time: morning
(05:00-11:59), afternoon (12:00-16:59), evening (17:00-20:59), and night
(21:00-04:59), with a matching emoji. Without JavaScript, it shows "Welcome back".

Keep content blocks straightforward:

- Summary metrics for registered students, staff, fees collected, and pending
  admissions in bordered cards.
- Management cards for student admissions, academic setup, staff and HR,
  payroll, fee setup, and inventory, using labeled values and short summaries.
- Pending work for admission approvals, student registration and due enquiry
  follow-ups, plus an academic calendar event list.
- Timetable, payroll, fee collection and fee report panels clearly state that
  those features are not available yet instead of showing invented figures.

Module search filters the management cards by title, category, or summary.
Show the empty-state message when nothing matches. Dashboard counts and events
come from the signed-in owner's records. Students, employees, courses and
applications in the bin are excluded; received applications exclude drafts.
Pending approvals include submitted and under-review applications, and pending
registrations include approved applications. The calendar lists up to five
ongoing or upcoming events and holidays. Inventory shows item types and
assignment records, not quantities in incompatible units; if its migration is
pending, show that explicitly.

The overview uses the default cache for five minutes with tenant- and
date-specific keys containing only plain data. Changes to the relevant models
invalidate the owner's cache version after commit. Organisation completion
gating still applies.

## Authentication pages

Login, registration, OTP verification, and password recovery use the same shell:

```html
<div class="grid min-h-dvh place-items-center bg-white p-4 text-gray-900">
    <div class="w-full max-w-sm rounded border border-gray-300 p-6">
        <!-- Page-specific form -->
    </div>
</div>
```

The outer padding is a small-screen gutter, not a decorative dashboard frame.
Use minimum viewport height so longer forms can extend and scroll.

Registration widens to `md:max-w-2xl` with `md:p-8` on tablets and desktops.
Its form uses two columns from `md`: name and email share a row, phone spans
both columns, and password and confirmation share a row. The heading and
actions span both columns. On mobile, all fields remain in a single column.

### Form conventions

- Place a page title and a short gray explanation above the fields.
- Keep labels visible above their inputs.
- Inputs use `w-full rounded border border-gray-300 p-2`.
- Provide visible gray focus outlines with a two-pixel offset.
- Use full-width submit buttons with `bg-gray-100`, a gray border, and
  `hover:bg-gray-200`; avoid colored or gradient buttons.
- Use underlined `text-gray-900` links with `underline-offset-4` and
  `hover:text-gray-600`.
- Keep validation requirements and helper text close to the relevant field.
- For mandatory fields, show validation errors with a red input outline and a
  small red message below the field instead of a browser validation popup.
  Associate errors with their inputs and retain server-side validation.
- Use the same inherited font as the dashboard.

OTP verification keeps six evenly spaced numeric digit fields, with automatic
focus movement, backspace navigation, and support for pasting a code.

Registration sends a six-digit email verification code, expires it after ten
minutes, and keeps pending registration details in the session until verification.
Configure a real mail transport to deliver the code; the default log transport
does not deliver email. Login authenticates active, email-verified accounts with
optional remember-me and redirects to the intended protected page or dashboard.
The dashboard and logout routes are in the `auth` middleware group; add future
protected application routes to that group. Guest authentication pages redirect
signed-in users to the dashboard. The dashboard displays the signed-in user's
name and initials, and its profile menu includes a POST logout action.
Password reset and Google authentication remain presentation templates.

### Profile updates

The authenticated profile page fills the available content width and uses
bordered fieldsets and two-column fields from `md` upwards, with a single column
on mobile. Users can update their name
and optionally change their password by providing their current password and
confirming a new password of at least eight characters. Email and phone are
read-only, and the server ignores attempts to change them or other account
attributes. Password changes rotate the remember-me token; successful updates
regenerate the session and show a confirmation message.

### Organisation completion

After login, accounts without saved organisation information see a locked
dashboard preview and a **Complete Registration** link. The preview uses
non-interactive, blurred placeholders; normal dashboard content is not rendered.
Saving valid organisation information immediately unlocks the dashboard, without
claiming that the organisation has been independently verified.

The organisation form fills the available content width with bordered fieldsets,
visible labels, inline validation, and two-column fields from `md` upwards.
Mobile fields stay single-column. Sections cover organisation details,
registration numbers, contacts, address, social links, and opening hours.
Required fields are marked with an asterisk. The profile menu links back to this
form for updates.

Each user owns one organisation through a unique `user_id` foreign key.
Authenticated routes always resolve ownership from the current user, not request
input. Organisation status and verification flags are not editable in the form.
Reads use Laravel's default cache for five minutes with user-specific keys;
saves and deletes invalidate that user's cached information.
Cache entries contain plain database attributes, not serialized Eloquent models,
so caching works with `cache.serializable_classes` disabled.

Optional logos accept JPG, PNG, or WebP up to 2 MB. They are stored on the private
local disk and served through an authenticated, owner-scoped route, so no public
storage link is required.

## Academic setup and curriculum

Academic calendar entries and holidays use inclusive start/end dates and may be
associated with an academic session. Accreditation, subject catalog, course
subject mappings, syllabi, outcomes, units, lessons, and learning materials are
owned by the signed-in user. Course and curriculum parent records must also
belong to that user. Keep parent deletion blocked while dependent curriculum
records exist.

Academic Calendar uses CalendarJS CE with a mini-calendar and an hourly
Day/Week/Weekdays schedule in the neutral theme. Create and Edit open a native
dialog with inline validation. Existing date-only events and holidays remain
all-day; new events may have start/end times. All-day entries appear in a
separate date-aligned row. Event Edit/Delete controls appear on hover or keyboard
focus (always visible on touch). Drag changes are confirmed by the owner-scoped
server action before refreshing the calendar. Moving a multi-day entry retains
its duration; use Edit to resize its range. Load calendar assets only on this page.

Use the shared neutral form and table styles, accessible inline validation,
search, pagination, and Laravel's default cache for unfiltered first-page lists.
Syllabus, unit, and lesson content currently use plain-text fields; render that
content escaped. Quill is not yet a project dependency, so do not treat these
fields as rich HTML or render user content unescaped. When Quill is provisioned,
sanitize allowed formatting and links server-side before rendering.

Learning-material uploads are limited to 10 MB, stored on the private local
disk, and downloaded only through an authenticated route that resolves the
record through the current user's relationship. External material links must
be validated as HTTP(S) URLs and rendered with `rel="noopener noreferrer"`
when opened in a new tab.

File inputs use FilePond when the browser supports it, with native inputs as a
fallback for normal multipart forms. FilePond integrates with Livewire temporary
uploads; server-side validation remains authoritative.

### Timetable rooms

The Room Allocation menu currently provides classroom and lab setup, including
code, name, optional capacity and an active switch. Rooms are owner-scoped and
the unfiltered first page uses the default Laravel cache. Weekly allocations
and the other timetable workflows are not implemented yet.

### Inventory and assets

The four asset menus share a tenant-scoped item catalog. Purchase and stock
entry add whole-unit quantities; consumption subtracts them. The stock balance
comes from saved transactions, and edits and deletions change that balance.
Require explicit confirmation when a change leaves stock negative. Asset
tracking assigns quantities to departments or employees without reducing stock;
warn before assignments exceed stock. Inactive items cannot be newly used.
The Stock Entry page links to a catalog for other inventory items.

### Academic sessions

The organisation navigation links to a full-width Livewire page for creating,
editing, searching and paginating academic sessions. Each session belongs to the
signed-in user and consists of a start year and a later end year. Overlapping
ranges are allowed, but duplicate pairs for the same user are not. Organisation
information must be completed first. There is no delete action.

The unfiltered first page is cached as plain data for five minutes and invalidated
when a session changes; searches and other pages are queried directly.

### Departments

The organisation navigation links to a full-width Livewire department screen.
Code, name and type are required; type is Academic, Admin or Support, and an
accessible switch controls active status. Codes are normalized to uppercase and
must be unique per user among departments outside the bin. Deleted departments
can be restored or permanently deleted; restoration is refused if the code has
been reused. Search and pagination apply to both the list and the bin.
Organisation completion is required and all records are scoped to the current
user. Unfiltered first pages are cached as plain data for five minutes and
invalidated on changes.

### Courses

Both organisation and academic navigation lead to the same course screen.
Separate list, form and bin sections use Livewire, while DataTables requests
filtered, sorted pages from the server with a maximum of 100 rows per request.
The first default page is cached as plain data and invalidated on changes.
Course codes are unique per user outside the bin; a conflicting course or a
department in the bin prevents restoration. A department with live courses
cannot be binned, and one with any remaining courses cannot be permanently
deleted. Course attachments remain private and owner-scoped.

Images accept JPG, PNG or WebP up to 5 MB and 5000 pixels per side, and are
proportionally reduced to at most 1600 pixels and encoded as WebP at quality 85.
Brochures are PDF files up to 2 MB. Replacing an attachment is optional; a
permanently deleted course removes its files.

### Class management

The academic Session menu reuses the Academic Sessions screen. Classes are
created from the organisation menu, and both Section links use the same
screen. A course owns classes and numbered semesters; each batch references
a class and an academic session, and each section references a batch.

Lists support search and ten rows per page. The default first page uses the
Laravel cache; parent labels are loaded from current records. Forms use inline
validation and show only choices owned by the signed-in user. Semester numbers
must be unique within the course and no higher than its configured total.
Courses with classes or semesters cannot be moved to the bin. Classes with
batches and batches with sections cannot be deleted. Deleting a class,
semester, batch, or section is permanent and requires confirmation.

### Employees and designations

The Staff & HR employee menus open the same user-scoped employee screen filtered
to teaching, non-teaching or contractual staff. The form groups personal,
official, contact and photo details into sections. Category, employee code,
first name, last name, department, designation, joining date, phone and resume
are required. Employment type and employee status have defaults; changing the
category moves the employee to the corresponding menu.
Previous and Next navigate between form sections without validating; Cancel
and the submit button appear in the final Photo & resume section.

Employee and designation codes are unique per user, case-insensitively, and
remain reserved while records are in the bin. Employees and designations can be
restored or permanently deleted. A department or designation with live employees
cannot be binned, and one with any remaining employees cannot be permanently
deleted. Both must be restored before restoring a binned employee.

Employee DataTables use server-side filtering and pages of at most 100 records.
Default first pages and designation list pages are cached as plain data and
invalidated when related records change. Photos use FilePond, accept JPG, PNG
or WebP up to 5 MB and 5000 pixels per side, and are reduced to at most 1600
pixels and encoded as WebP. Photos remain private and owner-scoped; replacing a
photo is optional. Resumes use FilePond and must be PDF or DOCX files up to
2 MB; existing resumes can be kept or replaced. Existing employees without a
resume must upload one when next saved. Resumes are private and owner-scoped,
and permanent employee deletion removes both attachments.

## Responsive layout

- Below `md` (`48rem`), keep the group rail visible and hide the navigation
  sidebar until opened.
- The mobile sidebar overlays content immediately beside the rail. Limit its
  width to the remaining viewport.
- Open it using the header menu button or a group button. Close it through the
  overlay, Escape key, or a sidebar destination link.
- Summary metrics stack by default, use two columns at `sm`, and four at `xl`.
- Management cards stack by default, use two columns at `md`, and three at `xl`.
- Paired content panels become two columns at `xl`.
- Allow controls and action rows to wrap instead of overflowing narrow screens.

## Icons and accessibility

- Reuse the local `x-icon` Blade component for consistent outline SVG icons.
- Icons inherit `currentColor`, use rounded strokes, and default to `size-5`.
- The current icons are inline SVGs; no external icon package is required.
- Label icon-only controls with accessible names and group buttons with titles.
- Preserve semantic headings, navigation landmarks, labels, and native controls.
- Keep the dashboard skip link and visible keyboard focus.
- Maintain `aria-pressed`, `aria-expanded`, and `aria-current` with UI state.
- Provide progress values through progressbar attributes.
- Do not use color alone to communicate meaning.

## Implementation references

- [Dashboard template](resources/views/dashboard.blade.php)
- [Shared dashboard layout](resources/views/includes/dashboard.blade.php)
- [Group rail and navigation](resources/views/includes/navbar.blade.php)
- [Shared stylesheet](resources/css/app.css)
- [Dashboard interactions](resources/js/app.js)
- [SVG icon component](resources/views/components/icon.blade.php)
- [Login](resources/views/login.blade.php)
- [Registration](resources/views/register.blade.php)
- [OTP verification](resources/views/otp.blade.php)
- [Password recovery](resources/views/forgot-password.blade.php)

Use Tailwind utilities in Blade templates. Reuse the existing `.group-button`
and `.nav-link` styles for navigation. Keep new screens aligned with these
conventions and update this guide when the shared theme changes.
