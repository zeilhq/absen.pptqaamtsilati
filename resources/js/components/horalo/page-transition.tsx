import { motion } from 'framer-motion';
import type { ReactNode } from 'react';
import {
    pageOffset,
    pageTransition,
    useMotionEnabled,
} from '@/lib/motion-config';

export function PageTransition({ children }: { children: ReactNode }) {
    const enabled = useMotionEnabled();

    return (
        <motion.div
            initial={enabled ? { opacity: 0, y: pageOffset } : false}
            animate={{ opacity: 1, y: 0 }}
            transition={enabled ? pageTransition : { duration: 0 }}
        >
            {children}
        </motion.div>
    );
}
