import { Button } from '@/Components/ui/Button';
import { ButtonHTMLAttributes } from 'react';

/** The destructive button of the design system, for the account pages. */
export default function DangerButton({ type = 'submit', ...props }: ButtonHTMLAttributes<HTMLButtonElement>) {
    return <Button variant="destructive" type={type} {...props} />;
}
