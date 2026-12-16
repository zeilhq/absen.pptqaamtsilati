import type { AvatarTone } from '@/types';

type AvatarProps = {
    name: string;
    tone?: AvatarTone;
    size?: 'sm' | 'md' | 'lg' | 'xl';
    className?: string;
};

function initialsOf(name: string): string {
    return name
        .split(' ')
        .map((part) => part.charAt(0))
        .slice(0, 2)
        .join('')
        .toUpperCase();
}

export function Avatar({ name, tone = 'slate', size = 'md', className = '' }: AvatarProps) {
    const sizeClass = size === 'md' ? '' : ` h-av--${size}`;

    return (
        <span
            className={`h-av h-av--${tone}${sizeClass} ${className}`.trim()}
            title={name}
            aria-hidden="true"
        >
            {initialsOf(name)}
        </span>
    );
}
