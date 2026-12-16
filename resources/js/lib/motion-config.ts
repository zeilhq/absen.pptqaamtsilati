import { useReducedMotion } from 'framer-motion';
import { useEffect, useState } from 'react';
import { useHoraloAppearance } from '@/lib/horalo-appearance';

/**
 * Single source of truth for motion. Both mobile and desktop use the same
 * duration, easing and distance; only the OS "reduce motion" preference and
 * the Appearance > Motion setting can turn it off.
 */
export const pageTransition = {
    duration: 0.25,
    ease: [0.22, 1, 0.36, 1] as const,
};

export const pageOffset = 10;

export function useMotionEnabled(): boolean {
    const reduced = useReducedMotion();
    const { settings } = useHoraloAppearance();

    return reduced !== true && settings.motion === 'Full';
}

/**
 * True for the first `duration` ms after mount, so chart entry animations run
 * when a page opens but never again when its data changes in place.
 */
export function useMountAnimation(duration = 800): boolean {
    const [active, setActive] = useState(true);

    useEffect(() => {
        const timer = window.setTimeout(() => setActive(false), duration);

        return () => window.clearTimeout(timer);
    }, [duration]);

    return active;
}

export function useChartAnimation(): boolean {
    const enabled = useMotionEnabled();
    const mount = useMountAnimation();

    return enabled && mount;
}
