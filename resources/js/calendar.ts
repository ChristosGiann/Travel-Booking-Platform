export type Inventory = {
    stay_date: string;
    total_quantity: number;
    held_quantity: number;
    booked_quantity: number;
    available_quantity: number;
    closed: boolean;
};

export type Rate = {
    stay_date: string;
    price_amount_minor: string;
    currency: string;
    minimum_stay: number;
    closed_to_arrival: boolean;
    closed_to_departure: boolean;
};

export type Draft = {
    amount: string;
    closed: boolean;
    currency: string;
    minimum: string;
    arrival: boolean;
    departure: boolean;
};

export function dayOffset(date: string, offset: number) {
    const day = new Date(date + 'T00:00:00Z');
    day.setUTCDate(day.getUTCDate() + offset);
    return day.toISOString().slice(0, 10);
}

export function asDraft(day: Inventory | Rate | undefined): Draft {
    return {
        amount: day
            ? 'total_quantity' in day
                ? String(day.total_quantity)
                : day.price_amount_minor
            : '',
        closed: day && 'closed' in day ? day.closed : false,
        currency: day && 'currency' in day ? day.currency : '',
        minimum: day && 'minimum_stay' in day ? String(day.minimum_stay) : '',
        arrival: day && 'closed_to_arrival' in day ? day.closed_to_arrival : false,
        departure: day && 'closed_to_departure' in day ? day.closed_to_departure : false,
    };
}

export function validateDay(draft: Draft, rates: boolean, existing?: Inventory | Rate) {
    if (!/^[0-9]{1,19}$/.test(draft.amount)) return 'Enter a whole number of zero or more.';
    const quantity = BigInt(draft.amount);
    if (rates) {
        if (quantity > 9223372036854775807n) return 'Price exceeds the largest supported amount.';
        if (!/^[A-Z]{3}$/.test(draft.currency)) return 'Enter a three-letter currency code.';
        if (
            !/^[0-9]{1,5}$/.test(draft.minimum) ||
            BigInt(draft.minimum) < 1n ||
            BigInt(draft.minimum) > 32767n
        )
            return 'Minimum stay must be 1 to 32767 nights.';
    } else {
        if (quantity > 2147483647n) return 'Total exceeds the supported quantity.';
        if (
            existing &&
            'held_quantity' in existing &&
            quantity < BigInt(existing.held_quantity + existing.booked_quantity)
        )
            return 'Total cannot be below held plus booked rooms.';
    }
    return '';
}

// Laravel requires an integer JSON token. Only the validated BigInt is emitted raw.
export function batchBody(changes: [string, Draft][], rates: boolean) {
    const rows = changes.map(([stay_date, draft]) => {
        if (validateDay(draft, rates)) throw new Error('Invalid calendar row.');
        if (!rates)
            return JSON.stringify({
                stay_date,
                total_quantity: Number(draft.amount),
                closed: draft.closed,
            });
        const fields = JSON.stringify({
            stay_date,
            currency: draft.currency,
            minimum_stay: Number(draft.minimum),
            closed_to_arrival: draft.arrival,
            closed_to_departure: draft.departure,
        });
        return (
            fields.slice(0, -1) + ',"price_amount_minor":' + BigInt(draft.amount).toString() + '}'
        );
    });
    return '{"days":[' + rows.join(',') + ']}';
}
