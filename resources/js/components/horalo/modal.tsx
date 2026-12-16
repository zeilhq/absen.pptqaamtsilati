import { X } from 'lucide-react';
import { useEffect } from 'react';
import type { ReactNode } from 'react';

type ModalProps = {
    open: boolean;
    onClose: () => void;
    title: string;
    description?: string;
    children: ReactNode;
    footer?: ReactNode;
    maxWidth?: number;
};

export function Modal({
    open,
    onClose,
    title,
    description,
    children,
    footer,
    maxWidth,
}: ModalProps) {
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
            className="h-overlay"
            role="presentation"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <div
                className="h-modal"
                role="dialog"
                aria-modal="true"
                aria-label={title}
                style={maxWidth ? { maxWidth } : undefined}
            >
                <div className="h-modal__head">
                    <div>
                        <h2>{title}</h2>
                        {description && <p>{description}</p>}
                    </div>
                    <button
                        type="button"
                        className="h-icon-btn"
                        onClick={onClose}
                        aria-label="Close dialog"
                    >
                        <X />
                    </button>
                </div>
                <div className="h-modal__body">{children}</div>
                {footer && <div className="h-modal__foot">{footer}</div>}
            </div>
        </div>
    );
}
