import { useEffect, useState, type ReactNode } from 'react';
import { ApiError, jsonRequest } from '../api';
import RouteLink from './RouteLink';

type Image = { url: string; alt_text: string };
type Amenity = { name: string; category: string };
type Summary = {
    slug: string;
    name: string;
    description: string | null;
    city: string;
    country_code: string;
};
type Listing = {
    data: (Summary & { cover_image: Image | null })[];
    meta: { current_page: number; last_page: number };
};
type Detail = Summary & {
    images: Image[];
    amenities: Amenity[];
    room_types: {
        slug: string;
        name: string;
        description: string | null;
        max_occupancy: number;
        amenities: Amenity[];
    }[];
};
type Result<T> = { state: 'loading' | 'missing' | 'error' } | { state: 'ready'; data: T };

const link =
    'font-semibold text-teal-900 underline decoration-teal-600 underline-offset-4 hover:text-teal-700';
const card = 'overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm';

function FetchContent<T>({
    endpoint,
    children,
}: {
    endpoint: string;
    children: (data: T) => ReactNode;
}) {
    const [result, setResult] = useState<Result<T>>({ state: 'loading' });
    const [attempt, setAttempt] = useState(0);
    useEffect(() => {
        const controller = new AbortController();
        jsonRequest<T>(endpoint, { signal: controller.signal })
            .then((data) => {
                if (!controller.signal.aborted) setResult({ state: 'ready', data });
            })
            .catch((error: unknown) => {
                if (!controller.signal.aborted) {
                    setResult({
                        state:
                            error instanceof ApiError && error.status === 404 ? 'missing' : 'error',
                    });
                }
            });
        return () => controller.abort();
    }, [endpoint, attempt]);

    if (result.state === 'loading')
        return (
            <p role="status" className="mt-6">
                Loading properties…
            </p>
        );
    if (result.state === 'missing') return <PropertyNotFound />;
    if (result.state === 'error') {
        return (
            <div className="mt-6 space-y-3">
                <p role="alert">We could not load the catalogue. Please try again.</p>
                <button
                    className={link}
                    onClick={() => {
                        setResult({ state: 'loading' });
                        setAttempt((value) => value + 1);
                    }}
                >
                    Retry
                </button>
            </div>
        );
    }
    return result.state === 'ready' ? children(result.data) : null;
}

function DisplayImage({ image }: { image: Image }) {
    const [failed, setFailed] = useState(false);
    if (failed) return null;
    return (
        <img
            className="aspect-video w-full bg-slate-100 object-cover"
            src={image.url}
            alt={image.alt_text}
            loading="lazy"
            onError={() => setFailed(true)}
        />
    );
}

export function PropertyNotFound() {
    return (
        <section className="mt-6">
            <h1 className="text-3xl font-semibold">Property not found</h1>
            <p className="my-4 text-slate-700">
                This property is unavailable in the public catalogue.
            </p>
            <RouteLink className={link} href="/">
                Back to properties
            </RouteLink>
        </section>
    );
}

export function PropertyList({ page }: { page: string }) {
    return (
        <>
            <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">
                Explore properties
            </h1>
            <FetchContent<Listing> endpoint={`/api/properties?page=${encodeURIComponent(page)}`}>
                {({ data, meta }) => (
                    <>
                        {data.length === 0 ? (
                            <p role="status" className="mt-6 text-slate-700">
                                {meta.current_page === 1
                                    ? 'No properties are published yet.'
                                    : 'There are no properties on this page.'}
                            </p>
                        ) : (
                            <ul className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {data.map((property) => (
                                    <li key={property.slug} className={card}>
                                        {property.cover_image && (
                                            <DisplayImage image={property.cover_image} />
                                        )}
                                        <div className="space-y-2 p-5">
                                            <p className="text-sm font-medium text-slate-600">
                                                {property.city}, {property.country_code}
                                            </p>
                                            <h2 className="text-xl">
                                                <RouteLink
                                                    className={link}
                                                    href={`/properties/${encodeURIComponent(property.slug)}`}
                                                >
                                                    {property.name}
                                                </RouteLink>
                                            </h2>
                                            {property.description && (
                                                <p className="line-clamp-3 text-slate-700">
                                                    {property.description}
                                                </p>
                                            )}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {meta.last_page > 1 || meta.current_page > 1 ? (
                            <nav
                                aria-label="Catalogue pages"
                                className="mt-8 flex flex-wrap items-center gap-4"
                            >
                                {meta.current_page > 1 && (
                                    <RouteLink
                                        className={link}
                                        href={`/?page=${Math.min(meta.current_page - 1, meta.last_page)}`}
                                    >
                                        Previous page
                                    </RouteLink>
                                )}
                                {meta.current_page <= meta.last_page && (
                                    <span>
                                        Page {meta.current_page} of {meta.last_page}
                                    </span>
                                )}
                                {meta.current_page < meta.last_page && (
                                    <RouteLink
                                        className={link}
                                        href={`/?page=${meta.current_page + 1}`}
                                    >
                                        Next page
                                    </RouteLink>
                                )}
                            </nav>
                        ) : null}
                    </>
                )}
            </FetchContent>
        </>
    );
}

function Amenities({ items }: { items: Amenity[] }) {
    return (
        <ul className="flex flex-wrap gap-2">
            {items.map(({ name, category }) => (
                <li
                    className="rounded-full bg-teal-50 px-3 py-1 text-sm text-teal-950"
                    key={JSON.stringify([category, name])}
                >
                    {name}
                </li>
            ))}
        </ul>
    );
}

export function PropertyDetail({ slug }: { slug: string }) {
    return (
        <FetchContent<{ data: Detail }> endpoint={`/api/properties/${slug}`}>
            {({ data }) => (
                <article className="space-y-8">
                    <div className="space-y-3">
                        <RouteLink className={link} href="/">
                            Back to properties
                        </RouteLink>
                        <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">
                            {data.name}
                        </h1>
                        <p className="text-lg text-slate-700">
                            {data.city}, {data.country_code}
                        </p>
                    </div>
                    {data.images.length > 0 && (
                        <ul aria-label="Property photos" className="grid gap-4 sm:grid-cols-2">
                            {data.images.map((image) => (
                                <li key={image.url} className="overflow-hidden rounded-2xl">
                                    <DisplayImage image={image} />
                                </li>
                            ))}
                        </ul>
                    )}
                    {data.description && (
                        <p className="max-w-prose whitespace-pre-line text-slate-700">
                            {data.description}
                        </p>
                    )}
                    {data.amenities.length > 0 && (
                        <section aria-labelledby="amenities-heading" className="space-y-3">
                            <h2 id="amenities-heading" className="text-2xl font-semibold">
                                Amenities
                            </h2>
                            <Amenities items={data.amenities} />
                        </section>
                    )}
                    <section aria-labelledby="rooms-heading" className="space-y-3">
                        <h2 id="rooms-heading" className="text-2xl font-semibold">
                            Room types
                        </h2>
                        {data.room_types.length === 0 ? (
                            <p>No room types are published yet.</p>
                        ) : (
                            <ul className="grid gap-4 sm:grid-cols-2">
                                {data.room_types.map((room) => (
                                    <li key={room.slug} className={`${card} space-y-3 p-5`}>
                                        <h3 className="text-lg font-semibold">{room.name}</h3>
                                        <p>Maximum occupancy: {room.max_occupancy}</p>
                                        {room.description && (
                                            <p className="text-slate-700">{room.description}</p>
                                        )}
                                        <Amenities items={room.amenities} />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </article>
            )}
        </FetchContent>
    );
}
