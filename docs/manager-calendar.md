# Manager calendar

Sign in as an assigned property manager or administrator. Open Account, then
Manager calendar (/manager/calendar). The link follows the property policy.
The manager JSON endpoints enforce authentication and property assignments
on every operation. The SPA shell itself contains no property information.

Choose a property, room type, and either Inventory or Nightly pricing. Pricing
requires a rate plan. Dates are local to the property. The calendar loads a
seven-day window. An unset date has no configured quantity or rate; use Add
to create one. Available shows saved total less held and booked. Closed days
remain closed for sale even when there is a positive remaining count.

Each save submits only the changed dates of the selected calendar in one PUT.
Save or cancel before changing the scope. Errors retain edits and display
validation feedback. A lost response leaves the outcome unconfirmed. Verify
the stored values before retrying if another operator may have edited them.
Each batch is atomic within its own API. Concurrent manager changes use the
existing API's last-write behavior. Inventory allocations remain server-owned.

Enter prices as integer minor units. A digit string from the server becomes a
validated BigInt and an exact JSON integer token on write. Each row also
includes currency, minimum stay and its two closure flags.

## Verification

Run the calendar helper tests in Sail with
`./vendor/bin/sail node --experimental-strip-types --test tests/Frontend/calendar.test.mjs`.

With a disposable manager and a property assigned only to them, open a week
with persisted inventory, held and booked rooms and a rate plan. Confirm the
scope selectors, read-only allocations, closed flags and empty dates. Enter
a total below the allocations, cancel, then save a valid change and reload.
Repeat for a price above 9007199254740991, check restrictions survive and
verify the request contains the exact digits. Test a rejected currency and
a temporary service failure followed by retry. Confirm a guest and customer
cannot load manager data. Check keyboard navigation and a 375px viewport.
Remove the disposable data after verification.
