import AuthPanel from './AuthPanel';

export default function App() {
    return (
        <div className="min-h-screen bg-slate-50 text-slate-900">
            <header className="border-b border-slate-200 bg-white">
                <div className="mx-auto max-w-5xl px-6 py-5 font-semibold">
                    Travel Booking Platform
                </div>
            </header>
            <main className="mx-auto max-w-5xl px-6 py-10 sm:py-16">
                <h1 className="mb-6 text-3xl font-semibold tracking-tight">Account</h1>
                <AuthPanel />
            </main>
        </div>
    );
}
