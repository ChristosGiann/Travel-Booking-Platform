# Catalogue foundations

Catalog domain models live in app/Modules/Catalog/Domain; migrations and factories
use Laravel's normal database directories. No repository interfaces or additional
module container are needed.

Property and RoomType have internal bigint IDs. Property slugs are globally unique;
room-type slugs are unique within a property and must be resolved through that
property's relationship. Slugs contain lowercase letters, digits and hyphens.
Both models use explicit draft, active and archived statuses (draft by default).
No publication or booking workflow is implied by these values.

A property's address, city and two-letter uppercase country code are required.
Coordinates are optional as a pair, with latitude/longitude range checks.
Timezone is an IANA name (UTC default); future write APIs must validate it.
Optional check-in/out times are local wall-clock times in that timezone, not dates.

Room types have positive base occupancy and a maximum at least as large as base.
total_inventory is a nonnegative catalogue count, not per-date availability.
PostgreSQL constraints enforce these quantities, statuses, slugs and relationships.
Deleting a property with room types is restricted to prevent accidental data loss;
archiving is available. This introduces no rate, booking or daily inventory tables.

For disposable development data, run:
`./vendor/bin/sail artisan db:seed --class=CatalogSeeder`.
This optional seeder creates a draft property with two room types; repeated runs
add new examples. It does not create user accounts or grant access.

Amenities are an operator-maintained shared vocabulary with unique category/name
pairs. Managers can discover IDs at GET /api/manager/amenities and replace an
assigned property's or room type's links using PUT on its /amenities path with
amenity_ids. An empty list clears links.

PUT on a property's /images path replaces its ordered display metadata. Send
images with reference and alt_text fields. The array order determines position.
References are lowercase raster filenames and resolve only under /catalogue-images.
An operator may supply approved static assets in public/catalogue-images; the API
does not upload or move files. Public serializers expose display URLs, alternative
text and order. The first entry is the cover image.

Guests can fetch GET /api/properties?page=1 (12 per page, sorted by name and ID)
and GET /api/properties/{slug}. Active is the only public status for properties
and room types. Missing, draft and archived property slugs return 404. The
public API returns city/country and descriptive data. Street address, coordinates,
internal IDs, manager associations and inventory counts are management data.

The React catalogue is at / and pages through this API. Each card links to
/properties/{slug}; paste that URL into a new tab to check a direct visit.
Test with active and draft fixtures, confirm the draft is absent from the list,
and confirm both its direct link and an unknown slug show the not-found view.
Use the browser back button and a narrow viewport to check navigation and layout.
