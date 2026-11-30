
# Student Admission (Student Management)

Menu: Student Management → Student Admission

- Online Application
- Admission Enquiry
- Admission Approval
- Student Registration
- Student ID Generation

These five menus are one workflow. Build them in workflow order on shared tables:

```
Enquiry ──(convert)──► Application ──(approve)──► Registration ──► Student ID
   ▲                        ▲
 front desk / phone      public online form or staff entry
```

Follow the project rules in `work/instruction.md` and `design.md`:

- Every record belongs to the signed-in owner (`user_id`). Use composite foreign keys
  `(user_id, x_id)` like `academic_batches`, so another institute's records can't be linked.
- Use the neutral theme, red inline validation errors, and the Laravel default cache.
- Use DataTables for lists, loading only one page at a time (as in Course/Employee).
- Use FilePond for uploads on the private `local` disk, with owner-scoped downloads.
- Use a tabbed form with Prev / Next and a final submit (as in Employee).
- Use a bin (soft delete + restore) for applications and students.

---

## 1. Admission Enquiry

Purpose: record walk-in, phone, and website enquiries before a formal application.

Needs:
- Quick form: name, phone, email, course of interest, source, follow-up date, notes.
- Status flow: `new → contacted → follow_up → converted | closed`.
- Follow-up log (date, mode, remark, next follow-up) with "today's follow-ups" filter.
- A **Convert to application** action that pre-fills the application form and links back.

Table `admission_enquiries`

| Column | Type | Notes |
|---|---|---|
| id | id | |
| user_id | foreignId | owner, cascade delete |
| academic_session_id | foreignId nullable | composite FK to academic_sessions |
| course_id | foreignId nullable | composite FK to courses |
| enquiry_no | string(30) | unique per owner, e.g. `ENQ-2026-0001` |
| student_name | string(150) | |
| guardian_name | string(150) nullable | |
| phone | string(20) | |
| email | string nullable | |
| source | enum | walk_in, phone, website, referral, social_media, advertisement, other |
| enquiry_date | date | default today |
| next_follow_up_on | date nullable | indexed with user_id |
| status | enum | new, contacted, follow_up, converted, closed |
| notes | text nullable | |
| timestamps, softDeletes | | |

Unique `(user_id, enquiry_no)`; index `(user_id, status, next_follow_up_on)`.

Table `admission_enquiry_follow_ups`

| Column | Type | Notes |
|---|---|---|
| id, user_id | | |
| admission_enquiry_id | foreignId | composite FK, cascade delete |
| followed_up_on | date | |
| mode | enum | call, visit, email, sms, whatsapp |
| remark | text | |
| next_follow_up_on | date nullable | also updates the enquiry |
| timestamps | | |

---

## 2. Online Application

Purpose: the full admission form, filled by a student on a public link or by staff.

Needs:
- **Public link per institute**: `/apply/{organisation-slug}` (no login). Show only open
  courses/sessions, use rate limiting, and add a honeypot or captcha to block spam.
- Staff can also create and edit an application from the dashboard.
- Tabbed form: **Personal → Guardian → Academic choice → Previous education → Address →
  Documents & Photo → Review & Submit**.
- After submission, show an application number and a status-check page
  (application no + date of birth).
- Status: `draft → submitted → under_review → approved | rejected | waitlisted`, then
  `registered` after Registration.

Table `admission_applications`

| Column | Type | Notes |
|---|---|---|
| id, user_id | | owner |
| admission_enquiry_id | foreignId nullable | composite FK, null on delete |
| application_no | string(30) | unique per owner, e.g. `APP-2026-0001` |
| channel | enum | online, staff |
| academic_session_id | foreignId | composite FK |
| course_id | foreignId | composite FK |
| academic_class_id | foreignId nullable | preferred class (composite FK) |
| **Personal** | | |
| first_name | string(100) | |
| middle_name, last_name | string(100) nullable | |
| gender | enum | male, female, other |
| date_of_birth | date | |
| blood_group | string(5) nullable | |
| category | enum nullable | general, obc, sc, st, ews, other |
| religion, nationality | string nullable | |
| aadhar_number | string(12) nullable | encrypted cast; store last 4 separately if search needed |
| email | string nullable | |
| phone | string(20) | |
| **Guardian** | | |
| father_name, mother_name | string nullable | |
| guardian_name | string | required |
| guardian_relation | string(50) | |
| guardian_phone | string(20) | |
| guardian_email | string nullable | |
| guardian_occupation | string nullable | |
| annual_income | decimal(12,2) nullable | |
| **Address** | | |
| current_address, permanent_address | text | |
| city, district, state, country, pincode | string | |
| **Previous education** | | see child table below for multiple rows |
| **Files** | | |
| photo_path | string nullable | private disk, image ≤ 1 MB |
| **Workflow** | | |
| status | enum | draft, submitted, under_review, approved, rejected, waitlisted, registered |
| submitted_at | timestamp nullable | |
| reviewed_by | foreignId nullable | users.id (staff who decided) |
| reviewed_at | timestamp nullable | |
| review_remarks | text nullable | required on reject |
| timestamps, softDeletes | | |

Unique `(user_id, application_no)`; index `(user_id, status)`, `(user_id, academic_session_id, course_id)`.

Table `admission_application_educations` (previous education, 0..n)

| Column | Type | Notes |
|---|---|---|
| id, user_id | | |
| admission_application_id | foreignId | composite FK, cascade delete |
| qualification | string | e.g. 10th, 12th, Diploma, UG |
| board_or_university | string | |
| institution | string nullable | |
| passing_year | year | |
| roll_number | string nullable | |
| marks_type | enum | percentage, cgpa, grade |
| marks | string(20) | |
| timestamps | | |

Table `admission_application_documents` (0..n)

| Column | Type | Notes |
|---|---|---|
| id, user_id | | |
| admission_application_id | foreignId | composite FK, cascade delete |
| document_type | enum | birth_certificate, marksheet, transfer_certificate, aadhar, caste_certificate, income_certificate, migration_certificate, other |
| file_path | string | private disk; pdf/jpg/png ≤ 2 MB |
| original_name | string | |
| verified | boolean | default false (ticked during approval) |
| timestamps | | |

Delete stored files when a document is replaced, removed, or force-deleted from the bin.

---

## 3. Admission Approval

Purpose: staff review submitted applications and decide.

Needs:
- DataTable of applications filtered by session, course, status, and date range.
- Review screen: read-only application, document preview/download, a "verified" tick per
  document, and remarks.
- Actions: **Approve**, **Reject** (remarks required), **Waitlist**, **Move to review**.
  Each action is transaction-safe, owner-scoped, and checks that the current status allows it.
- Optional seat check: warn when approvals exceed `courses` seat capacity (if seats are added).
- Keep an audit trail of every status change.

Table `admission_status_histories`

| Column | Type | Notes |
|---|---|---|
| id, user_id | | |
| admission_application_id | foreignId | composite FK, cascade delete |
| from_status, to_status | string(20) | |
| remarks | text nullable | |
| changed_by | foreignId nullable | users.id |
| created_at | timestamp | |

---

## 4. Student Registration

Purpose: turn an **approved** application into an enrolled student.

Needs:
- List approved applications that are not yet registered → **Register** opens a pre-filled form.
- Staff assign class placement: session → class → batch → section (dependent selects using the
  existing Class Management tables), admission date, roll number, and optional semester.
- Direct registration without an application (offline admissions) using the same form.
- Copy the application data into `students` and its child tables. Mark the application `registered`.
  Run all of this in one transaction.
- Later, the Student Profile menus (Personal, Guardian, Academic, Previous Education, Medical,
  Documents) edit these student tables, so design them now.

Table `students`

| Column | Type | Notes |
|---|---|---|
| id, user_id | | owner |
| admission_application_id | foreignId nullable | composite FK, unique (one student per application) |
| student_code | string(30) nullable | filled by ID Generation; unique per owner |
| admission_no | string(30) | unique per owner |
| admission_date | date | |
| academic_session_id | foreignId | composite FK |
| course_id | foreignId | composite FK |
| academic_class_id | foreignId | composite FK |
| academic_batch_id | foreignId nullable | composite FK |
| academic_section_id | foreignId nullable | composite FK |
| course_semester_id | foreignId nullable | composite FK |
| roll_number | string(30) nullable | unique per owner + section |
| first_name, middle_name, last_name | string | |
| gender, date_of_birth, blood_group, category, religion, nationality | | as in application |
| aadhar_number | string nullable | encrypted |
| email, phone | | |
| current_address, permanent_address, city, district, state, country, pincode | | |
| photo_path | string nullable | private disk |
| status | enum | active, inactive, passed_out, transferred, dropped |
| timestamps, softDeletes | | |

Unique `(user_id, admission_no)`, `(user_id, student_code)`; index `(user_id, academic_session_id, academic_class_id)`.

Child tables (filled at registration, edited later in Student Profile):

- `student_guardians`: id, user_id, student_id, relation (father/mother/guardian), name, phone, email,
  occupation, annual_income, is_primary, timestamps.
- `student_educations`: same columns as `admission_application_educations`, with `student_id`.
- `student_documents`: same columns as `admission_application_documents`, with `student_id`.
  Files are **copied** to `students/{owner}/…` so deleting an application never removes a student's files.
- `student_medical_records` (used by Student Profile → Medical Information): allergies,
  conditions, medications, doctor_name, doctor_phone, emergency_contact_name/phone.

---

## 5. Student ID Generation

Purpose: give every registered student a unique student code and a printable ID card.

Needs:
- Settings per institute: prefix, include year/course code, separator, number padding, next number.
  Preview: `EDU-2026-BCA-0001`.
- Generate for **one student** or **in bulk** (filter: session/course/class/section; only students
  without a code). The number is allocated with a row lock so two users never get the same code.
- A code is never re-used, even after the student is deleted.
- ID card: printable/PDF view (photo, name, code, course/class, session, guardian phone,
  institute logo, validity). Bulk print as an A4 sheet. A QR code on the card is optional.
- Option to regenerate a single code (with confirmation) and record it in history.

Table `student_id_settings` (one row per owner)

| Column | Type | Notes |
|---|---|---|
| id, user_id | | unique user_id |
| prefix | string(10) | e.g. `EDU` |
| include_year | boolean | default true |
| include_course_code | boolean | default false |
| separator | string(1) | `-` or `/` |
| padding | unsignedTinyInteger | default 4 |
| next_number | unsignedInteger | default 1, locked for update when generating |
| card_valid_months | unsignedSmallInteger nullable | |
| timestamps | | |

Table `student_id_histories` (optional audit)

| Column | Type | Notes |
|---|---|---|
| id, user_id, student_id | | composite FK |
| old_code, new_code | string(30) | |
| generated_by | foreignId nullable | users.id |
| created_at | timestamp | |

The same per-owner, locked-counter approach generates `enquiry_no`, `application_no`, and
`admission_no`. A small `document_sequences` table (user_id, type, year, next_number) can do this for all of them.

---

## Build order (dependencies)

1. Migrations + models + relations on `User` (owner) for all tables above, plus the sequence helper.
2. Admission Enquiry (CRUD, follow-ups, convert).
3. Online Application (staff form first; then the public `/apply/{slug}` page and status check).
4. Admission Approval (review, document verification, status actions + history).
5. Student Registration (from approved application + direct entry, class placement).
6. Student ID Generation (settings, single/bulk generation, ID card print).
7. Unlock the five menu items in `config/navigation.php` and add routes and sidebar active states.
8. Feature tests for each step: owner isolation, status transitions, duplicate numbers,
   file privacy, bin restore/force-delete cleanup.

## Open questions

- Should the organisation have a public slug for `/apply/{slug}`? This needs a column on `organisations`.
- Is an application fee charged online now, or later by the Fee module ("Admission Fee (Course wise)")?
- Should applicants get email/SMS notifications on submit and approval, or none for now?
- Should student login accounts (`users`) be created at registration, or later?
- Should courses have seat capacity limits enforced during approval?
