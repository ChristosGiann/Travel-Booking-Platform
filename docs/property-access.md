# Property access

New accounts are customers. Bootstrap the first administrator through a trusted
operator with database access. The admin API can change other users' roles and
assign or revoke property managers. Assignments require the property-manager
role and are removed when that role changes. The API uses the SPA session and
requires CSRF protection for mutations.

Use Property::manageableBy for management queries and authorize the relevant
policy action. Administrators can manage every property. Managers can manage
assigned properties only. A property outside a manager's scope returns 404.

Management properties are listed and created at /api/manager/properties. Fetch
or PATCH one at /api/manager/properties/{slug}. Manager creation assigns the
creator in the same transaction. The index is paginated. To retire a property,
PATCH its status to archived. Coordinates must remain a valid pair, and times
in write requests use HH:mm in the property's timezone.

Room types use GET/POST /api/manager/properties/{propertySlug}/room-types and
GET/PATCH on that path with /{roomTypeSlug}. Slugs are scoped to their property,
so clients always supply the parent slug. The parent policy covers every action.
The API rejects IDs in write payloads. Create requests require base and maximum
occupancy and adult/child limits; existing records can retain two null guest limits
until both are set. No slot or date allocation is attached to total_inventory.

Managers can open the [manager calendar](manager-calendar.md) from Account.
