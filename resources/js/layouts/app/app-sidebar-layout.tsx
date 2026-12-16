import { useEffect, useState } from 'react';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({ children }: AppLayoutProps) {
    const [open, setOpen] = useState(false);
    const [mini, setMini] = useState(false);

    useEffect(() => {
        setMini(localStorage.getItem('horalo:sidebar') === 'mini');
    }, []);

    const toggleMini = () => {
        setMini((previous) => {
            localStorage.setItem('horalo:sidebar', previous ? 'full' : 'mini');

            return !previous;
        });
    };

    return (
        <div className="h-app">
            <div className={`h-frame${mini ? ' is-mini' : ''}`}>
                <AppSidebar
                    open={open}
                    onClose={() => setOpen(false)}
                    mini={mini}
                    onToggleMini={toggleMini}
                />

                <div
                    className={`h-backdrop${open ? ' is-open' : ''}`}
                    onClick={() => setOpen(false)}
                    aria-hidden="true"
                />

                <div className="h-main">
                    <AppSidebarHeader onMenu={() => setOpen(true)} />
                    <main className="h-page">{children}</main>
                </div>
            </div>
        </div>
    );
}
