import { X } from 'lucide-react';
import { useEffect } from 'react';
import type { ReactNode } from 'react';

type SlideOverProps = {
    open: boolean;
    onClose: () => void;
    title: string;
    subtitle?: string;
    children: ReactNode;
    footer?: ReactNode;
};

export function SlideOver({
    open,
    onClose,
    title,
    subtitle,
    children,
    footer,
}: SlideOverProps) {
    useEffect(() => {
        if (!open) {
            return;
        }

        const onKey = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };

        window.addEventListener('keydown', onKey);
        const previous = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        return () => {
            window.removeEventListener('keydown', onKey);
            document.body.style.overflow = previous;
        };
    }, [open, onClose]);

    if (!open) {
        return null;
    }

    return (
        <div
            className="h-slideover"
            role="presentation"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <aside
                className="h-slideover__panel"
                role="dialog"
                aria-modal="true"
                aria-label={title}
            >
                <div className="h-slideover__head">
                    <div>
                        <h2
                            style={{
                                fontFamily: 'var(--h-font-heading)',
                                fontSize: 20,
                                fontWeight: 700,
                                letterSpacing: '-0.02em',
                            }}
                        >
                            {title}
                        </h2>
                        {subtitle && (
                            <p className="h-muted" style={{ marginTop: 3, fontSize: 12 }}>
                                {subtitle}
                            </p>
                        )}
                    </div>
                    <button
                        type="button"
                        className="h-icon-btn"
                        onClick={onClose}
                        aria-label="Close panel"
                    >
                        <X />
                    </button>
                </div>
                <div className="h-slideover__body">{children}</div>
                {footer && (
                    <div className="h-modal__foot" style={{ padding: '0 20px 20px' }}>
                        {footer}
                    </div>
                )}
            </aside>
        </div>
    );
}
