import { useState, useEffect, type ReactNode } from 'react';
import { ApiError, jsonRequest, sendWithCsrf } from '../api';
import {
    asDraft,
    batchBody,
    dayOffset,
    validateDay,
    type Inventory,
    type Rate,
    type Draft,
} from '../calendar';

type Choice = { name: string; status: string; slug: string; timezone?: string };
type Plan = { id: number; name: string; status: string };
type Page<T> = { data: T[]; meta?: { last_page: number } };
type Day = Rate | Inventory;
const field =
    'mt-1 block w-full min-w-0 rounded-lg border border-slate-400 bg-white px-3 py-2.5 text-base font-normal focus:outline-2 focus:outline-teal-700';
const action =
    'min-h-11 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:border-teal-800 disabled:opacity-50';

function failure(error: unknown) {
    if (error instanceof ApiError) {
        if (error.status === 401) return 'Sign in to access the manager calendar.';
        if (error.status === 403 || error.status === 404)
            return 'You do not have access to this calendar.';
        if (error.status === 409) return 'This room or plan is archived. Select another one.';
        if (error.status === 419) return 'Your session expired. Sign in again before saving.';
        if (error.status === 429) return 'Too many requests. Please wait a minute and retry.';
        if (error.status === 422)
            return Object.values(error.errors).flat().join(' ') || 'Check the submitted values.';
    }
    return 'Request failed. Check your connection and retry.';
}

function Load<T>({
    url,
    children,
    paginated = false,
}: {
    url: string;
    children: (items: T[]) => ReactNode;
    paginated?: boolean;
}) {
    const [items, setItems] = useState<T[]>();
    const [error, setError] = useState('');
    const [attempt, setAttempt] = useState(0);
    useEffect(() => {
        const controller = new AbortController();
        async function read() {
            const all: T[] = [];
            let page = 1;
            while (!controller.signal.aborted) {
                const result = await jsonRequest<Page<T>>(paginated ? url + '?page=' + page : url, {
                    signal: controller.signal,
                });
                all.push(...result.data);
                if (!paginated || page >= (result.meta?.last_page ?? 1)) break;
                page++;
            }
            if (!controller.signal.aborted) setItems(all);
        }
        void read().catch((reason: unknown) => {
            if (!controller.signal.aborted) setError(failure(reason));
        });
        return () => controller.abort();
    }, [url, attempt, paginated]);

    if (error)
        return (
            <div className="space-y-3 rounded-xl border border-red-200 bg-red-50 p-4">
                <p role="alert">{error}</p>
                <button
                    className={action}
                    onClick={() => {
                        setError('');
                        setAttempt(attempt + 1);
                    }}
                >
                    Retry
                </button>{' '}
                <a className="underline" href="/account">
                    Account
                </a>
            </div>
        );
    if (!items) return <p role="status">Loading calendar data…</p>;
    return children(items);
}

function SelectRecord({
    items,
    label,
    locked,
    children,
}: {
    items: (Choice | Plan)[];
    label: string;
    locked: boolean;
    children: (key: string, item: Choice | Plan) => ReactNode;
}) {
    const [selection, setSelection] = useState('');
    const keyOf = (item: Choice | Plan) => ('slug' in item ? item.slug : String(item.id));
    const selected =
        items.find((item) => keyOf(item) === selection) ??
        items.find((item) => item.status !== 'archived') ??
        items[0];
    if (!selected) return <p role="status">No {label.toLowerCase()} records available.</p>;
    const key = keyOf(selected);
    return (
        <>
            <label className="block min-w-0 text-sm font-semibold">
                {label}
                <select
                    className={field}
                    disabled={locked}
                    value={key}
                    onChange={(event) => setSelection(event.target.value)}
                >
                    {items.map((item) => (
                        <option key={keyOf(item)} value={keyOf(item)}>
                            {item.name} · {item.status}
                        </option>
                    ))}
                </select>
            </label>
            {selected.status === 'archived' ? (
                <p role="status">This {label.toLowerCase()} is archived.</p>
            ) : (
                children(encodeURIComponent(key), selected)
            )}
        </>
    );
}

function localDate(timezone: string) {
    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: timezone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).formatToParts(new Date());
    const value = (type: string) => parts.find((part) => part.type === type)?.value;
    return [value('year'), value('month'), value('day')].join('-');
}

export default function ManagerCalendar() {
    const [dirty, setDirty] = useState(false);
    const properties = '/api/manager/properties';
    useEffect(() => {
        if (!dirty) return;
        function warn(event: BeforeUnloadEvent) {
            event.preventDefault();
            event.returnValue = true;
        }
        window.addEventListener('beforeunload', warn);
        return () => window.removeEventListener('beforeunload', warn);
    }, [dirty]);

    return (
        <section className="manager space-y-6">
            <header className="space-y-2">
                <p className="text-sm font-bold uppercase tracking-widest text-teal-800">
                    Property management
                </p>
                <h1 className="text-3xl font-semibold tracking-tight sm:text-4xl">
                    Manager calendar
                </h1>
                <p className="text-slate-600">
                    View seven local dates at a time. Remaining rooms reflect saved inventory and do
                    not guarantee a reservation.
                </p>
            </header>
            <Load<Choice> url={properties} paginated>
                {(items) => (
                    <SelectRecord items={items} label="Property" locked={dirty}>
                        {(property, record) => {
                            const rooms = properties + '/' + property + '/room-types';
                            const timezone =
                                'timezone' in record ? (record.timezone ?? 'UTC') : 'UTC';
                            return (
                                <Load<Choice> key={rooms} url={rooms} paginated>
                                    {(roomList) => (
                                        <SelectRecord
                                            items={roomList}
                                            label="Room type"
                                            locked={dirty}
                                        >
                                            {(room) => {
                                                const base = rooms + '/' + room;
                                                return (
                                                    <RoomCalendar
                                                        key={base}
                                                        base={base}
                                                        timezone={timezone}
                                                        dirty={dirty}
                                                        setDirty={setDirty}
                                                    />
                                                );
                                            }}
                                        </SelectRecord>
                                    )}
                                </Load>
                            );
                        }}
                    </SelectRecord>
                )}
            </Load>
        </section>
    );
}

function RoomCalendar({
    base,
    timezone,
    dirty,
    setDirty,
}: {
    base: string;
    timezone: string;
    dirty: boolean;
    setDirty: (value: boolean) => void;
}) {
    const [pricing, setPricing] = useState(false);
    const [from, setFrom] = useState(() => localDate(timezone));
    const start = from;
    function week(path: string, start: string) {
        if (!/^[1-9]\d{3}-\d\d-\d\d$/.test(start) || start > '9999-12-25')
            return <p role="alert">Choose a valid start date between 1000-01-01 and 9999-12-25.</p>;
        const dates = Array.from({ length: 7 }, (_, i) => dayOffset(start, i));
        const url = path + '?from=' + start + '&to=' + dates[6];
        return (
            <Load<Day> key={url} url={url}>
                {(rows) => (
                    <Editor
                        days={dates}
                        rows={rows}
                        path={path}
                        pricing={pricing}
                        onDirty={setDirty}
                    />
                )}
            </Load>
        );
    }

    const plans = base + '/rate-plans';
    return (
        <>
            <div className="grid gap-4 sm:grid-cols-2">
                <label className="min-w-0 text-sm font-semibold">
                    Calendar
                    <select
                        className={field}
                        disabled={dirty}
                        value={pricing ? 'rates' : 'inventory'}
                        onChange={(event) => setPricing(event.target.value === 'rates')}
                    >
                        <option value="inventory">Inventory</option>
                        <option value="rates">Nightly pricing</option>
                    </select>
                </label>
                <label className="min-w-0 text-sm font-semibold">
                    Week starting ({timezone})
                    <input
                        className={field}
                        type="date"
                        min="1000-01-01"
                        max="9999-12-25"
                        value={start}
                        disabled={dirty}
                        onChange={(event) => setFrom(event.target.value)}
                    />
                </label>
            </div>
            <div className="flex flex-wrap gap-2">
                <button
                    className={action}
                    disabled={dirty || !start || start < '1000-01-08'}
                    onClick={() => setFrom(dayOffset(start, -7))}
                >
                    Previous week
                </button>
                <button
                    className={action}
                    disabled={dirty || !start || start > '9999-12-18'}
                    onClick={() => setFrom(dayOffset(start, 7))}
                >
                    Next week
                </button>
            </div>
            {pricing ? (
                <Load<Plan> key={plans} url={plans} paginated>
                    {(plansList) => (
                        <SelectRecord label="Rate plan" items={plansList} locked={dirty}>
                            {(id) => week(plans + '/' + id + '/rates', start)}
                        </SelectRecord>
                    )}
                </Load>
            ) : (
                week(base + '/inventory', start)
            )}
        </>
    );
}

function Editor({
    days,
    rows,
    path,
    pricing,
    onDirty,
}: {
    days: string[];
    rows: Day[];
    path: string;
    pricing: boolean;
    onDirty: (value: boolean) => void;
}) {
    const [saved, setSaved] = useState(() => new Map(rows.map((row) => [row.stay_date, row])));
    const [drafts, setDrafts] = useState<Record<string, Draft>>({});
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');
    const changes = Object.entries(drafts).sort(([a], [b]) => a.localeCompare(b));
    const dirty = changes.length > 0;
    function edit(date: string, patch: Partial<Draft>) {
        const original = asDraft(saved.get(date));
        const next = { ...drafts, [date]: { ...original, ...drafts[date], ...patch } };
        if (saved.has(date) && JSON.stringify(original) === JSON.stringify(next[date]))
            delete next[date];
        setDrafts(next);
        onDirty(Object.keys(next).length > 0);
        setError('');
        setNotice('');
    }
    function clear() {
        setDrafts({});
        onDirty(false);
        setError('');
        setNotice('');
    }
    async function save() {
        setBusy(true);
        setError('');
        setNotice('');
        try {
            const response = await sendWithCsrf<Page<Day>>(
                path,
                'PUT',
                batchBody(changes, pricing),
            );
            const updated = new Map(saved);
            for (const row of response.data) updated.set(row.stay_date, row);
            setSaved(updated);
            clear();
            setNotice('Saved ' + changes.length + ' ' + (changes.length === 1 ? 'day.' : 'days.'));
        } catch (reason) {
            if (reason instanceof ApiError && reason.status === 422) {
                setError(
                    Object.entries(reason.errors)
                        .map(([field, messages]) => {
                            const index = /^days\.(\d+)/.exec(field);
                            return (
                                (index ? changes[Number(index[1])]?.[0] + ': ' : '') +
                                messages.join(' ')
                            );
                        })
                        .join(' ') || 'Check your entries.',
                );
            } else setError(failure(reason) + ' Save not confirmed. Your edits are still here.');
        } finally {
            setBusy(false);
        }
    }
    const invalid = changes.some(([date, draft]) => validateDay(draft, pricing, saved.get(date)));
    return (
        <div className="space-y-4">
            <h2 className="text-xl font-semibold">
                {pricing ? 'Nightly pricing' : 'Room inventory'}
            </h2>
            {pricing && (
                <p className="text-sm text-slate-700">
                    Enter exact minor units and a currency code. For example, 12500 EUR means
                    €125.00. Each save includes the displayed restrictions.
                </p>
            )}
            {saved.size === 0 && (
                <p role="status">No saved days for this week. Choose a date to add a record.</p>
            )}
            <div className="grid gap-3">
                {days.map((date) => {
                    const record = saved.get(date);
                    const draft = drafts[date] ?? asDraft(record);
                    const issue = drafts[date] ? validateDay(draft, pricing, record) : '';
                    return (
                        <fieldset
                            key={date}
                            disabled={busy}
                            className="min-w-0 rounded-xl border border-slate-200 bg-white p-4"
                        >
                            <legend className="bg-white px-2 font-semibold">
                                {date}
                                {drafts[date] ? ' · Unsaved' : ''}
                            </legend>
                            {!record && !drafts[date] ? (
                                <div className="flex flex-wrap items-center justify-between gap-2 text-slate-600">
                                    <span>{pricing ? 'No rate set' : 'No inventory set'}</span>
                                    <button className={action} onClick={() => edit(date, {})}>
                                        Add {pricing ? 'rate' : 'inventory'} for {date}
                                    </button>
                                </div>
                            ) : (
                                <>
                                    <div className="grid items-center gap-4 sm:grid-cols-3">
                                        <label className="min-w-0 text-sm font-medium">
                                            {pricing ? 'Price (minor units)' : 'Total rooms'}
                                            <input
                                                className={field}
                                                inputMode="numeric"
                                                type="text"
                                                value={draft.amount}
                                                aria-invalid={Boolean(issue)}
                                                aria-describedby={
                                                    issue ? 'error-' + date : undefined
                                                }
                                                onChange={(event) =>
                                                    edit(date, { amount: event.target.value })
                                                }
                                            />
                                        </label>
                                        {pricing ? (
                                            <>
                                                <label className="min-w-0 text-sm font-medium">
                                                    Currency
                                                    <input
                                                        className={field}
                                                        maxLength={3}
                                                        value={draft.currency}
                                                        onChange={(event) =>
                                                            edit(date, {
                                                                currency:
                                                                    event.target.value.toUpperCase(),
                                                            })
                                                        }
                                                    />
                                                </label>
                                                <label className="min-w-0 text-sm font-medium">
                                                    Minimum nights
                                                    <input
                                                        className={field}
                                                        inputMode="numeric"
                                                        value={draft.minimum}
                                                        onChange={(event) =>
                                                            edit(date, {
                                                                minimum: event.target.value,
                                                            })
                                                        }
                                                    />
                                                </label>
                                                <label className="flex min-h-11 items-center gap-2">
                                                    <input
                                                        type="checkbox"
                                                        checked={draft.arrival}
                                                        onChange={(event) =>
                                                            edit(date, {
                                                                arrival: event.target.checked,
                                                            })
                                                        }
                                                    />
                                                    Closed to arrival
                                                </label>
                                                <label className="flex min-h-11 items-center gap-2">
                                                    <input
                                                        type="checkbox"
                                                        checked={draft.departure}
                                                        onChange={(event) =>
                                                            edit(date, {
                                                                departure: event.target.checked,
                                                            })
                                                        }
                                                    />
                                                    Closed to departure
                                                </label>
                                            </>
                                        ) : (
                                            <>
                                                {record && 'held_quantity' in record ? (
                                                    <dl className="flex flex-wrap gap-4">
                                                        {[
                                                            ['Held', record.held_quantity],
                                                            ['Booked', record.booked_quantity],
                                                            [
                                                                'Available',
                                                                record.available_quantity,
                                                            ],
                                                        ].map(([label, value]) => (
                                                            <div key={label}>
                                                                <dt className="text-sm text-slate-600">
                                                                    {label}
                                                                </dt>
                                                                <dd className="font-semibold">
                                                                    {value}
                                                                </dd>
                                                            </div>
                                                        ))}
                                                    </dl>
                                                ) : (
                                                    <p>Allocation counts pending save</p>
                                                )}
                                                <label className="flex min-h-11 items-center gap-2">
                                                    <input
                                                        type="checkbox"
                                                        checked={draft.closed}
                                                        onChange={(event) =>
                                                            edit(date, {
                                                                closed: event.target.checked,
                                                            })
                                                        }
                                                    />
                                                    Closed
                                                </label>
                                            </>
                                        )}
                                    </div>
                                    {issue && (
                                        <p
                                            className="mt-2 text-red-800"
                                            id={'error-' + date}
                                            role="alert"
                                        >
                                            {issue}
                                        </p>
                                    )}
                                </>
                            )}
                        </fieldset>
                    );
                })}
            </div>
            <div className="sticky bottom-0 space-y-2 border-t border-slate-300 bg-slate-50 py-3">
                {error && (
                    <p role="alert" className="break-words text-red-800">
                        {error}
                    </p>
                )}
                <p role="status" className="text-sm">
                    {busy
                        ? 'Saving…'
                        : dirty
                          ? 'Unsaved changes. Save or cancel before switching calendars.'
                          : notice}
                </p>
                <div className="flex flex-wrap gap-3">
                    <button
                        className="rounded-lg bg-teal-800 px-5 py-3 font-semibold text-white disabled:opacity-50"
                        onClick={() => void save()}
                        disabled={busy || !dirty || invalid}
                    >
                        Save {pricing ? 'rates' : 'inventory'}
                    </button>
                    <button className={action} disabled={!dirty || busy} onClick={clear}>
                        Cancel changes
                    </button>
                </div>
            </div>
        </div>
    );
}
