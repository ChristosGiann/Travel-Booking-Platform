import { useEffect, useRef, useState } from 'react';
import ManagerCalendar from './ManagerCalendar';
import AuthPanel from './AuthPanel';
import { PropertyDetail, PropertyList, PropertyNotFound } from './Catalogue';
import RouteLink from './RouteLink';

function currentLocation() {
    return window.location.pathname + window.location.search;
}

export default function App() {
    const [location, setLocation] = useState(currentLocation);
    const main = useRef<HTMLElement>(null);

    useEffect(() => {
        function updateLocation() {
            setLocation(currentLocation());
            main.current?.focus();
            window.scrollTo(0, 0);
        }
        window.addEventListener('popstate', updateLocation);
        return () => window.removeEventListener('popstate', updateLocation);
    }, []);

    const url = new URL(location, window.location.origin);
    const match = /^\/properties\/([a-z0-9]+(?:-[a-z0-9]+)*)\/?$/.exec(url.pathname);
    const account = url.pathname === '/account';
    const listing = url.pathname === '/';
    const page = url.searchParams.get('page') ?? '1';

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:absolute focus:bg-white focus:p-3"
            >
                Skip to content
            </a>
            <header className="border-b border-slate-200 bg-white">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-5 sm:px-8">
                    <RouteLink href="/" className="font-semibold">
                        Travel Booking Platform
                    </RouteLink>
                    <nav
                        aria-label="Main navigation"
                        className="flex flex-wrap gap-5 text-sm font-medium"
                    >
                        <RouteLink
                            href="/"
                            aria-current={listing ? 'page' : undefined}
                            className="hover:underline aria-current:underline"
                        >
                            Properties
                        </RouteLink>
                        <RouteLink
                            href="/account"
                            aria-current={account ? 'page' : undefined}
                            className="hover:underline aria-current:underline"
                        >
                            Account
                        </RouteLink>
                    </nav>
                </div>
            </header>
            <main
                id="main"
                ref={main}
                tabIndex={-1}
                className="mx-auto max-w-6xl px-5 py-8 focus:outline-none sm:px-8 sm:py-12"
            >
                {url.pathname === '/manager/calendar' ? (
                    <ManagerCalendar />
                ) : account ? (
                    <>
                        <h1 className="mb-6 text-3xl font-semibold tracking-tight">Account</h1>
                        <AuthPanel />
                    </>
                ) : listing ? (
                    <PropertyList key={page} page={page} />
                ) : match ? (
                    <PropertyDetail key={match[1]} slug={match[1]} />
                ) : (
                    <PropertyNotFound />
                )}
            </main>
        </div>
    );
}
