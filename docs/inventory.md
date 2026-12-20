# Daily inventory

InventoryDay belongs to one RoomType and uses a PostgreSQL DATE for the local
stay calendar date in the property's timezone. It is not a UTC instant. A
room type can have one row per date. Missing rows have no defined daily capacity.

RoomType.total_inventory is a catalogue baseline that a future day-creation
workflow may use to initialize capacity. Once a row exists, its total_quantity
is authoritative for that date. Daily capacity may differ from the baseline.
Changing the catalogue value does not rewrite existing dates or their allocations.

PostgreSQL requires nonnegative total, held and booked values and rejects writes
where held plus booked exceeds that day's total. Remaining quantity is always
total minus held minus booked. A closed day still has a remaining quantity, but
is closed to sale regardless of that number. Redis is not an inventory store.

The room/date uniqueness constraint supports deterministic upserts. Removing a
room type with daily inventory is restricted so inventory is not silently lost.
No holds lifecycle, sellability endpoint, or optimistic-lock field is introduced.
