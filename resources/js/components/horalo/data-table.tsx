import type { ReactNode } from 'react';

export type Column<T> = {
    key: string;
    header: string;
    render: (row: T) => ReactNode;
    align?: 'left' | 'right' | 'center';
};

type DataTableProps<T> = {
    columns: Column<T>[];
    rows: T[];
    rowKey: (row: T) => string | number;
    empty?: ReactNode;
    onRowClick?: (row: T) => void;
    compact?: boolean;
};

export function DataTable<T>({
    columns,
    rows,
    rowKey,
    empty,
    onRowClick,
    compact = false,
}: DataTableProps<T>) {
    if (rows.length === 0 && empty) {
        return <>{empty}</>;
    }

    return (
        <div className="h-table-wrap">
            <table className={`h-table${compact ? ' h-table--compact' : ''}`}>
                <thead>
                    <tr>
                        {columns.map((column) => (
                            <th
                                key={column.key}
                                style={{ textAlign: column.align ?? 'left' }}
                            >
                                {column.header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr
                            key={rowKey(row)}
                            onClick={onRowClick ? () => onRowClick(row) : undefined}
                            style={onRowClick ? { cursor: 'pointer' } : undefined}
                        >
                            {columns.map((column) => (
                                <td
                                    key={column.key}
                                    style={{ textAlign: column.align ?? 'left' }}
                                >
                                    {column.render(row)}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
