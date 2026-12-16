import { Head, Link } from '@inertiajs/react';
import { Construction } from 'lucide-react';
import { EmptyState } from '@/components/horalo/empty-state';
import { PageHeader } from '@/components/horalo/page-header';

export default function ComingSoon({ title }: { title: string }) {
    return (
        <>
            <Head title={title} />

            <PageHeader
                title={title}
                subtitle="This part of the workspace is still being prepared."
            />

            <section className="h-card">
                <EmptyState
                    icon={Construction}
                    title="Coming soon"
                    description={`The ${title} module is scaffolded and ready to be wired up next.`}
                    action={
                        <Link href="/dashboard" className="h-btn h-btn--primary">
                            Back to dashboard
                        </Link>
                    }
                />
            </section>
        </>
    );
}
