import { Button } from '@/Components/ui/Button';
import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link } from '@inertiajs/react';

const sections = [
    { title: 'Facts', body: 'A fact such as a price or a supported platform shows its source and the date it was checked. When we have not confirmed something, the page says it is not known.' },
    { title: 'Opinions', body: 'Views from our editors and reviews from users are labelled as such and kept apart from facts.' },
    { title: 'Paid placements', body: 'A paid placement always carries the label “Sponsored” and sits in its own section. It does not change search results or comparisons.' },
    { title: 'Corrections', body: 'Vendors can claim their listing to suggest changes. Anyone can report a mistake through the contact page.' },
];

export default function About() {
    return (
        <PublicLayout>
            <Head title="About BestSaaS: how we list software" />
            <div className="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
                <h1 className="text-3xl font-bold tracking-tight">About BestSaaS</h1>
                <p className="mt-4 text-lg text-muted-foreground">BestSaaS helps businesses discover, compare and choose software.</p>
                {sections.map((s) => (
                    <section key={s.title} className="mt-8">
                        <h2 className="text-xl font-semibold">{s.title}</h2>
                        <p className="mt-2 leading-relaxed">{s.body}</p>
                    </section>
                ))}
                <div className="mt-10 flex flex-wrap gap-3">
                    <Button asChild>
                        <Link href="/software">Browse software</Link>
                    </Button>
                    <Button asChild variant="secondary">
                        <Link href="/contact">Contact us</Link>
                    </Button>
                </div>
            </div>
        </PublicLayout>
    );
}
