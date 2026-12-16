import { toast } from 'sonner';

export function undoToast(message: string, onUndo: () => void): void {
    toast(message, {
        duration: 6000,
        action: {
            label: 'Undo',
            onClick: onUndo,
        },
    });
}
