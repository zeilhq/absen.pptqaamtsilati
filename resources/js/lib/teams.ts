const teamHues: Record<string, string> = {
    Design: 'peach',
    Engineering: 'sky',
    Product: 'teal',
    Marketing: 'sand',
    Operations: 'slate',
};

export function teamHue(team?: string | null): string {
    return teamHues[team ?? ''] ?? 'slate';
}
