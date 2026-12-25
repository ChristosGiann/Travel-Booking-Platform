import { useEffect, useState, type FormEvent } from 'react';
import { ApiError, jsonRequest, postWithCsrf } from '../api';

type User = { can_manage?: boolean; id: number; name: string; email: string };
type Session = { state: 'loading' | 'guest' | 'error' } | { state: 'signed-in'; user: User };

const button =
    'rounded-xl bg-teal-800 px-5 py-3 font-semibold text-white hover:bg-teal-900 disabled:opacity-60';
const input =
    'mt-1 w-full rounded-lg border border-slate-400 bg-white px-3 py-2 focus:outline-2 focus:outline-teal-800';

function errorMessage(error: unknown) {
    if (error instanceof ApiError) {
        if (error.status === 419) return 'Your security cookie expired. Please try again.';
        if (error.status === 429) return 'Too many attempts. Please wait a minute and try again.';
        if (error.status === 401) return 'Your session expired. Please sign in again.';
    }
    return 'We could not complete the request. Please try again.';
}

export default function AuthPanel() {
    const [session, setSession] = useState<Session>({ state: 'loading' });
    const [attempt, setAttempt] = useState(0);
    const [register, setRegister] = useState(false);
    const [busy, setBusy] = useState(false);
    const [message, setMessage] = useState('');
    const [errors, setErrors] = useState<Record<string, string[]>>({});

    useEffect(() => {
        const controller = new AbortController();
        jsonRequest<{ data: User }>('/api/me', { signal: controller.signal })
            .then(({ data }) => setSession({ state: 'signed-in', user: data }))
            .catch((error: unknown) => {
                if (controller.signal.aborted) return;
                setSession({
                    state: error instanceof ApiError && error.status === 401 ? 'guest' : 'error',
                });
            });
        return () => controller.abort();
    }, [attempt]);

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = event.currentTarget;
        const payload = Object.fromEntries(
            Array.from(new FormData(form), ([name, value]) => [name, String(value)]),
        );
        setBusy(true);
        setErrors({});
        setMessage('');
        try {
            const { data } = await postWithCsrf<{ data: User }>(
                register ? '/api/register' : '/api/login',
                payload,
            );
            form.reset();
            setSession({ state: 'signed-in', user: data });
        } catch (error) {
            if (error instanceof ApiError && error.status === 422) {
                setErrors(error.errors);
                setMessage('Check the highlighted fields and try again.');
            } else {
                setMessage(errorMessage(error));
            }
        } finally {
            setBusy(false);
        }
    }

    async function logout() {
        setBusy(true);
        setMessage('');
        try {
            await postWithCsrf('/api/logout');
            setSession({ state: 'guest' });
            setRegister(false);
        } catch (error) {
            if (error instanceof ApiError && error.status === 401) {
                setSession({ state: 'guest' });
                setRegister(false);
            }
            setMessage(errorMessage(error));
        } finally {
            setBusy(false);
        }
    }

    const fields = [
        ...(register ? [{ name: 'name', label: 'Name', type: 'text', autoComplete: 'name' }] : []),
        { name: 'email', label: 'Email address', type: 'email', autoComplete: 'email' },
        {
            name: 'password',
            label: 'Password',
            type: 'password',
            autoComplete: register ? 'new-password' : 'current-password',
        },
        ...(register
            ? [
                  {
                      name: 'password_confirmation',
                      label: 'Confirm password',
                      type: 'password',
                      autoComplete: 'new-password',
                  },
              ]
            : []),
    ];

    return (
        <section
            aria-labelledby="account-title"
            className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8"
        >
            <h2 id="account-title" className="text-2xl font-semibold">
                {session.state === 'guest'
                    ? register
                        ? 'Create an account'
                        : 'Sign in'
                    : 'Your account'}
            </h2>
            {session.state === 'loading' && (
                <p role="status" className="mt-4">
                    Checking your session…
                </p>
            )}
            {session.state === 'error' && (
                <div className="mt-4 space-y-3">
                    <p role="alert">Your session could not be checked.</p>
                    <button
                        className={button}
                        onClick={() => {
                            setSession({ state: 'loading' });
                            setAttempt((value) => value + 1);
                        }}
                    >
                        Retry
                    </button>
                </div>
            )}
            {message && (
                <p role="alert" className="mt-3 text-red-800">
                    {message}
                </p>
            )}
            {session.state === 'signed-in' && (
                <div className="mt-4 space-y-4">
                    <p role="status" className="break-words">
                        Signed in as <strong>{session.user.name}</strong> ({session.user.email}).
                    </p>
                    {session.user.can_manage && (
                        <a
                            className="block font-semibold text-teal-900 underline underline-offset-4"
                            href="/manager/calendar"
                        >
                            Manager calendar
                        </a>
                    )}
                    <button className={button} disabled={busy} onClick={() => void logout()}>
                        {busy ? 'Signing out…' : 'Sign out'}
                    </button>
                </div>
            )}
            {session.state === 'guest' && (
                <>
                    <form
                        key={String(register)}
                        onSubmit={(event) => void submit(event)}
                        className="mt-5 space-y-4"
                    >
                        {fields.map((field) => {
                            const fieldErrors = errors[field.name];
                            return (
                                <div key={field.name}>
                                    <label
                                        className="block text-sm font-medium"
                                        htmlFor={field.name}
                                    >
                                        {field.label}
                                    </label>
                                    <input
                                        {...field}
                                        aria-invalid={Boolean(fieldErrors)}
                                        aria-describedby={
                                            fieldErrors ? `${field.name}-error` : undefined
                                        }
                                        className={input}
                                        id={field.name}
                                        minLength={
                                            register && field.type === 'password' ? 12 : undefined
                                        }
                                        required
                                    />
                                    {fieldErrors && (
                                        <p
                                            id={`${field.name}-error`}
                                            className="mt-1 text-sm text-red-800"
                                        >
                                            {fieldErrors.join(' ')}
                                        </p>
                                    )}
                                </div>
                            );
                        })}
                        <button className={button} type="submit" disabled={busy}>
                            {busy ? 'Sending…' : register ? 'Create account' : 'Sign in'}
                        </button>
                    </form>
                    <button
                        className="mt-5 font-medium text-teal-900 underline underline-offset-4 disabled:opacity-60"
                        disabled={busy}
                        onClick={() => {
                            setErrors({});
                            setMessage('');
                            setRegister((value) => !value);
                        }}
                    >
                        {register
                            ? 'Already have an account? Sign in'
                            : 'New here? Create an account'}
                    </button>
                </>
            )}
        </section>
    );
}
