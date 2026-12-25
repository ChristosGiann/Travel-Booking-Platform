# Stay checks

Call Inventory Application Availability::evaluate(Stay) for capacity and Pricing
Application Sellability::evaluate(Stay, ratePlanId) for the combined decision.
Both return a StayResult. Check passed() before reading availableQuantity, the
lowest remaining count across all nights before subtracting the requested rooms.
Failures carry a StayFailure code and the failing date when a specific row fails.

Dates are strict YYYY-MM-DD property-local calendar labels. Check-in is included,
checkout excluded. Stays are bounded to 1–366 nights, with at least one room
and one adult per room. Each requested room has the same adult and child counts.
Base occupancy is descriptive. Overall and configured guest maxima are enforced.
Only active properties, rooms and matching active plans are eligible.

For every occupied night require an open inventory row with enough remaining
units and a rate row. PostgreSQL uniqueness and date bounds make row counts
sufficient to detect gaps. Each night's minimum stay applies to the whole stay.
Arrival restrictions apply to the first night and departure restrictions to the
last occupied night. No checkout-date record is needed. A one-night stay checks
both flags. An explicit zero price is valid.

These read-only PostgreSQL checks give an advisory result. Concurrent changes
can occur between reads or after evaluation. A future reservation operation must
recheck capacity under locks. The services return no monetary total or reservation.
