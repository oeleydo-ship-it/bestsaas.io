import { label } from '@/Components/domain/FilterSidebar';
import { Badge } from '@/Components/ui/Badge';

/** Listed price or pricing model. An unknown price is said out loud, never left blank. */
export function PricingBadge({ model, startingPrice }: { model: string | null; startingPrice?: string | null }) {
    const known = startingPrice || (model && model !== 'unknown' ? label(model) : null);
    return <Badge variant={known ? 'default' : 'outline'}>{known ?? 'Pricing not known'}</Badge>;
}
