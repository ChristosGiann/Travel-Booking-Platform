# Nightly pricing persistence

Each RatePlan belongs to a single room type. Draft, active and archived are
explicit plan states. The refundable flag is a Stage 2 placeholder for policy
terms. Meal plans and cancellation policy details are deferred.

Each RateDay belongs to one rate plan. Its stay_date is the local calendar date
in the property's timezone, stored as a PostgreSQL DATE. A plan has at most
one rate per date. Missing rows do not imply a zero price. Zero is an explicit
valid amount. Minimum stay is in nights and is at least one. Arrival and
departure flags describe restrictions without executing them.

Prices use a nonnegative PostgreSQL BIGINT in minor units and an explicit ISO
4217 code. For example, EUR 125.00 is 12500, whereas JPY 125 is 125. Write exact
integer minor units. No rounding occurs at this persistence boundary. Any
future decimal input must be parsed without binary floats and explicitly reject
precision beyond the currency's minor unit unless a later business rule defines
rounding. Nothing here converts or adds amounts across currencies.

The migration pins the 2026-09-17 [SIX ISO 4217 List One](https://www.six-group.com/en/products-services/financial-information/market-reference-data/data-standards.html)
entries with defined minor units. Update the database constraint in a new
migration when the supported list changes. This constraint does not describe
payment processor support. Foreign keys restrict removal of owning records
while their rate records exist.

Management uses GET/POST on /api/manager/properties/{property}/room-types/{roomType}/rate-plans
and GET/PATCH with /{ratePlan} appended. Property and room type use slugs; rate
plans use their IDs scoped under the room type. Archive a plan via its status to
disable it while preserving its record. Archived plans remain visible to
authorized managers. Restoring is explicit via the status field.

Append /{ratePlan}/rates to the rate-plan collection path for nightly rates.
GET takes inclusive from/to dates (up to 366 days) and returns saved rows in
date order. PUT accepts up to 366 distinct entries in days, with stay_date,
price_amount_minor, currency, minimum_stay, closed_to_arrival and
closed_to_departure. Submit integer JSON amounts; responses use a decimal digit
string so clients can read the entire BIGINT range without rounding.
Draft and active plans can be maintained. Archived plans return 409.
A PostgreSQL transaction locks the owning plan while writing all days. An
unsupported currency returns a field error and rolls back the full batch.
