# Timetable Management

Menus: Class Routine, Faculty Routine, Lab Routine, Room Allocation, Conflict
Detection, and Auto Timetable Generator.

## Existing data and prerequisites

- Academic sessions, courses, classes, batches, sections, semesters and
  subject-to-semester mappings already exist.
- Faculty are employees. Rooms, timetable periods, teaching assignments and
  recurring timetable entries do not yet have dedicated records.
- All records and referenced parents must belong to the signed-in owner.
  Follow `work/instruction.md` and `design.md`, including accessible inline
  validation and the neutral theme.

## Proposed data

- **Rooms:** owner, name/code, type (classroom or lab), capacity and active
  status. Protect rooms referenced by schedules from deletion.
- **Periods:** owner, name, start and end times, with validation for an
  increasing time range.
- **Teaching requirements:** academic session, section, semester and subject,
  faculty, room type, and required number of periods per week. Validate that
  the section, semester and subject are related to the same course and session.
- **Timetable entries:** academic session, section, semester, subject, faculty,
  room, weekday and start/end times; distinguish theory and lab. Retain the
  source requirement for generated entries where applicable.
- Use tenant-scoped foreign keys and indexes for session, weekday and each
  resource. Explicitly name long MySQL indexes and constraints.

## Menu behavior

1. **Class Routine:** create, edit, delete and view a section's weekly lessons.
2. **Faculty Routine:** view weekly lessons grouped or filtered by faculty.
3. **Lab Routine:** view and manage lessons using lab rooms.
4. **Room Allocation:** maintain rooms and view their weekly usage.
5. **Conflict Detection:** identify overlapping bookings for a section,
   faculty member or room, including partial time overlaps.
6. **Auto Timetable Generator:** use explicit teaching requirements and
   configured days/periods to propose a timetable. Report unassigned
   requirements; never silently overwrite existing schedules.

Validate tenant isolation and parent relationships on every action. Warn
about conflicting manual bookings but allow the user to save them. The generator
must avoid existing and proposed conflicts and show any unassigned requirements.
Use Laravel's default cache where appropriate, with
invalidation after changes. Add focused tests for validation, cross-tenant
access, overlapping times and generation.

## Confirmed decisions

- Routines repeat weekly within an academic session.
- Warn about overlaps, but allow manual saves.
- Preview generated results before saving; allow partial schedules and clearly
  report unassigned lessons. Never overwrite existing entries.

## Implementation progress

- Room setup: classroom/lab code, name, optional capacity and active switch,
  tenant-scoped listing, search and edit. Weekly allocations remain outstanding.
- Not yet implemented: periods, teaching requirements, timetable entries, the
  routine views, conflict detection and the generator.
- Migration and focused tests need to be run by the project owner. Do not treat
  this module as complete until these pass and the remaining menus are built.
