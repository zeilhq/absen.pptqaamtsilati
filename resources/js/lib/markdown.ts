function escapeHtml(input: string): string {
    return input
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function inline(text: string): string {
    return text
        .replace(/`([^`]+)`/g, '<code>$1</code>')
        .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|\s)\*([^*\s][^*]*)\*/g, '$1<em>$2</em>');
}

/**
 * Perender Markdown sederhana (paragraf, daftar, tebal, kode inline) dengan escape HTML lebih dulu.
 */
export function renderMarkdown(source: string): string {
    const lines = escapeHtml(source ?? '').replace(/\r\n/g, '\n').split('\n');
    const out: string[] = [];
    let listType: 'ul' | 'ol' | null = null;

    const closeList = () => {
        if (listType) {
            out.push(`</${listType}>`);
            listType = null;
        }
    };

    for (const raw of lines) {
        const line = raw.trimEnd();
        const ul = line.match(/^\s*[-*•]\s+(.*)$/);
        const ol = line.match(/^\s*\d+[.)]\s+(.*)$/);

        if (ul) {
            if (listType !== 'ul') {
                closeList();
                out.push('<ul>');
                listType = 'ul';
            }
            out.push(`<li>${inline(ul[1])}</li>`);
            continue;
        }

        if (ol) {
            if (listType !== 'ol') {
                closeList();
                out.push('<ol>');
                listType = 'ol';
            }
            out.push(`<li>${inline(ol[1])}</li>`);
            continue;
        }

        closeList();

        if (line.trim() === '') {
            continue;
        }

        const heading = line.match(/^#{1,4}\s+(.*)$/);
        if (heading) {
            out.push(`<p><strong>${inline(heading[1])}</strong></p>`);
            continue;
        }

        if (/^\s*\|.*\|\s*$/.test(line) && /^\s*\|[\s:|-]+\|\s*$/.test(line)) {
            continue;
        }

        if (/^\s*\|.*\|\s*$/.test(line)) {
            const cells = line
                .trim()
                .replace(/^\|/, '')
                .replace(/\|$/, '')
                .split('|')
                .map((cell) => inline(cell.trim()));
            out.push(`<p>${cells.join(' &nbsp;•&nbsp; ')}</p>`);
            continue;
        }

        out.push(`<p>${inline(line)}</p>`);
    }

    closeList();

    return out.join('');
}
