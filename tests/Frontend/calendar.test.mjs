import assert from 'node:assert/strict';
import test from 'node:test';
import { asDraft, batchBody, dayOffset, validateDay } from '../../resources/js/calendar.ts';

test('calendar advances by local date labels across month and leap-day boundaries', () => {
    assert.equal(dayOffset('2028-02-28', 2), '2028-03-01');
    assert.equal(dayOffset('2027-01-01', -1), '2026-12-31');
});

test('nightly price survives the JSON write boundary above Number.MAX_SAFE_INTEGER', () => {
    const draft = asDraft({
        stay_date: '2027-03-28',
        price_amount_minor: '9223372036854775807',
        currency: 'EUR',
        minimum_stay: 3,
        closed_to_arrival: true,
        closed_to_departure: false,
    });
    const body = batchBody([['2027-03-28', draft]], true);
    assert.ok(body.includes('"price_amount_minor":9223372036854775807'));
    assert.ok(body.includes('"closed_to_arrival":true'));
    for (const amount of ['-1', '1e2', '1.25', '', '9223372036854775808']) {
        assert.throws(() => batchBody([['2027-03-28', { ...draft, amount }]], true));
    }
});

test('inventory writes exclude allocations and reject insufficient capacity', () => {
    const row = {
        stay_date: '2027-03-28',
        total_quantity: 7,
        held_quantity: 2,
        booked_quantity: 3,
        available_quantity: 2,
        closed: false,
    };
    const draft = asDraft(row);
    assert.ok(validateDay({ ...draft, amount: '4' }, false, row));
    assert.deepEqual(JSON.parse(batchBody([[row.stay_date, draft]], false)), {
        days: [{ stay_date: row.stay_date, total_quantity: 7, closed: false }],
    });
    assert.ok(validateDay(asDraft(undefined), false));
});
