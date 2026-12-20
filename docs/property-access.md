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
