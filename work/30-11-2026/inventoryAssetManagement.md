# Inventory and Asset Management

## Menus

- Assets: Computers, Projectors, Furniture and Laboratory Equipment.
- Inventory: Purchase, Stock Entry, Consumption and Asset Tracking.

## Existing project context

There are no existing inventory or asset tables. Employees, departments and
classrooms/labs can be used as assignment locations or custodians when they
belong to the same owner. Room setup is being introduced separately as part of
Timetable Management; inventory must not depend on unfinished timetable menus.

Follow `work/instruction.md` and `design.md`: tenant ownership and composite
foreign keys, Laravel's default cache with invalidation, neutral styling,
accessible inline validation and owner-scoped actions. Give long database
indexes and foreign keys explicit short names for MySQL.

## Proposed workflow

1. Define asset/item records in the four asset categories.
2. Record purchases and receive stock with quantities and supporting details.
3. Record consumption/issues and keep a traceable stock movement history.
4. Track asset assignments, location and status over time.

Validate quantities, dates and tenant-scoped relationships on the server.
Editing or deleting a transaction changes its historical record as requested;
this is not an immutable audit log. Add focused tests for tenant isolation,
stock balances and corrections.

## Confirmed decisions

- Implement both Assets and all four Inventory submenus.
- Saving a purchase immediately increases stock; Stock Entry records separate
  receipts without duplicating purchases. Correct entries by editing or
  deleting the relevant transaction.
- Warn before consumption exceeds stock but allow a negative balance.
- Track assets by quantity, not individually assigned asset IDs.
- Assign quantities to existing departments or employees owned by the account.
- Warn and allow assignments exceeding the stock balance.
- Saved transactions can be edited or deleted; their stock effects must be
  reversed and reapplied atomically, retaining accurate balances.
- Quantities are whole units.

## Data structure

- `inventory_items`: tenant-owned item code, name, category, unit and active
  status. The four asset menus filter the same catalog by category.
- `inventory_movements`: item, type (purchase, stock entry or consumption),
  whole-unit quantity, date, optional purchase supplier/cost and notes. A
  purchase and a stock entry add to stock; consumption subtracts from it.
  Compute balances from these rows instead of keeping a second mutable total.
- `inventory_assignments`: item, quantity, optional department or employee
  (exactly one), assigned date and notes. Assignments describe where stock is;
  they do not themselves create or consume stock.
- Record writes use tenant-scoped parent validation and database transactions.
  Warn and require confirmation when a consumption or a transaction
  correction would make a balance negative.

## Implementation and verification

The eight requested menus use the shared item catalog, stock transactions and
quantity assignments. Other inventory items can be maintained from the Stock
Entry page. Inactive items cannot be selected for new transactions or
assignments; existing records remain editable. Assignments record where
quantities are held, rather than reducing stock. An item unit cannot be changed
while transactions or assignments exist, so historical quantities retain their
meaning.

The migration and `InventoryManagementTest` must be run by the project owner.
PHP language-server diagnostics are not a substitute for migration, automated
test or browser verification.
