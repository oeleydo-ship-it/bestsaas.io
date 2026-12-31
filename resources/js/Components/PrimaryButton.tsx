import { Button } from '@/Components/ui/Button';
import { ButtonHTMLAttributes } from 'react';

/** The primary button of the design system, for the account pages. */
export default function PrimaryButton({ type = 'submit', ...props }: ButtonHTMLAttributes<HTMLButtonElement>) {
    return <Button variant="primary" type={type} {...props} />;
}
