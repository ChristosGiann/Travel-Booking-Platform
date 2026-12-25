import type { ComponentProps } from 'react';

type Props = Omit<ComponentProps<'a'>, 'onClick'> & { href: string };

export default function RouteLink({ href, ...props }: Props) {
    return (
        <a
            {...props}
            href={href}
            onClick={(event) => {
                if (
                    window.location.pathname === '/manager/calendar' ||
                    event.button !== 0 ||
                    event.metaKey ||
                    event.ctrlKey ||
                    event.shiftKey ||
                    event.altKey ||
                    props.target ||
                    props.download
                )
                    return;
                event.preventDefault();
                if (href === window.location.pathname + window.location.search) return;
                window.history.pushState(null, '', href);
                window.dispatchEvent(new PopStateEvent('popstate'));
            }}
        />
    );
}
