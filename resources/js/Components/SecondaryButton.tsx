import { Button } from '@/Components/ui/Button';
import { ButtonHTMLAttributes } from 'react';

/** The secondary button of the design system, for the account pages. */
export default function SecondaryButton({ type = 'button', ...props }: ButtonHTMLAttributes<HTMLButtonElement>) {
    return <Button variant="secondary" type={type} {...props} />;
}
