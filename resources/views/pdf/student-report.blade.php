<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kehadiran {{ $student['name'] }}</title>
    <style>
        @page { margin: 28px 32px 40px 32px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #0f172a; line-height: 1.45; }
        .muted { color: #64748b; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .header-table td { vertical-align: top; }
        .brand { font-size: 16px; font-weight: bold; color: #4338ca; letter-spacing: 0.3px; }
        .doc-title { font-size: 12px; font-weight: bold; margin-top: 2px; }
        .period-box { text-align: right; }
        .period-label { display: inline-block; padding: 4px 10px; background: #eef2ff; color: #3730a3; border-radius: 10px; font-weight: bold; font-size: 10px; }
        .section-title { font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; color: #4338ca; margin: 16px 0 6px 0; border-bottom: 1.5px solid #e2e8f0; padding-bottom: 4px; }
        .identity { width: 100%; border-collapse: collapse; }
        .identity td { padding: 2px 0; vertical-align: top; }
        .identity .label { width: 120px; color: #64748b; }
        .summary { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 6px -8px 0 -8px; }
        .summary td { width: 25%; padding: 10px 8px; border-radius: 10px; text-align: center; vertical-align: middle; }
        .summary .num { font-size: 20px; font-weight: bold; line-height: 1.1; }
        .summary .cap { font-size: 9px; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px; }
        .hadir { background: #dcfce7; color: #166534; }
        .alfa { background: #fee2e2; color: #991b1b; }
        .izin { background: #dbeafe; color: #1e40af; }
        .total { background: #f1f5f9; color: #0f172a; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.data th { background: #f1f5f9; color: #334155; font-size: 9px; text-transform: uppercase; letter-spacing: 0.4px; text-align: left; padding: 6px 6px; border-bottom: 1px solid #cbd5e1; }
        table.data td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 8px; font-weight: bold; font-size: 8.5px; text-transform: uppercase; letter-spacing: 0.3px; }
        .badge-hadir { background: #dcfce7; color: #166534; }
        .badge-alfa { background: #fee2e2; color: #991b1b; }
        .badge-izin { background: #dbeafe; color: #1e40af; }
        .right { text-align: right; }
        .center { text-align: center; }
        .footer { position: fixed; bottom: -22px; left: 0; right: 0; font-size: 8px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 4px; }
        .empty { padding: 14px; text-align: center; color: #64748b; background: #f8fafc; border-radius: 8px; }
    </style>
</head>
<body>
    @php
        $statusLabel = ['hadir' => 'Hadir', 'alfa' => 'Alfa', 'izin' => 'Izin'];
    @endphp

    <table class="header-table">
        <tr>
            <td>
                <div class="brand">ABSENSI PPTQA</div>
                <div class="doc-title">Laporan Kehadiran Santri</div>
                <div class="muted" style="font-size: 9px;">Sistem Absensi Santri &amp; Pengajar</div>
            </td>
            <td class="period-box">
                <div class="period-label">Periode: {{ $period['label'] }}</div>
                <div class="muted" style="margin-top: 5px; font-size: 8.5px;">Dicetak {{ $generated_at }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Identitas Santri</div>
    <table class="identity">
        <tr>
            <td class="label">Nama Santri</td>
            <td><strong>{{ $student['name'] }}</strong></td>
            <td class="label">NIS</td>
            <td>{{ $student['nis'] }}</td>
        </tr>
        <tr>
            <td class="label">Kelompok Pengajar</td>
            <td>{{ $student['primary_group'] }}</td>
            <td class="label">Pengajar</td>
            <td>{{ $student['primary_teacher'] }}</td>
        </tr>
        <tr>
            <td class="label">Kelompok Akademik</td>
            <td>{{ $student['groups'][0]['academic_group'] ?? '-' }}</td>
            <td class="label">Status</td>
            <td>{{ $student['status'] }}</td>
        </tr>
        @if (count($student['groups']) > 1)
            <tr>
                <td class="label">Semua Kelompok</td>
                <td colspan="3">
                    @foreach ($student['groups'] as $group)
                        {{ $group['name'] }} ({{ $group['teacher'] }}){{ $loop->last ? '' : ', ' }}
                    @endforeach
                </td>
            </tr>
        @endif
    </table>

    <div class="section-title">Ringkasan Kehadiran — {{ $period['label'] }}</div>
    <table class="summary">
        <tr>
            <td class="hadir">
                <div class="num">{{ $summary['hadir'] }}</div>
                <div class="cap">Hadir · {{ number_format($summary['hadir_percentage'], 1, ',', '.') }}%</div>
            </td>
            <td class="alfa">
                <div class="num">{{ $summary['alfa'] }}</div>
                <div class="cap">Alfa · {{ number_format($summary['alfa_percentage'], 1, ',', '.') }}%</div>
            </td>
            <td class="izin">
                <div class="num">{{ $summary['izin'] }}</div>
                <div class="cap">Izin · {{ number_format($summary['izin_percentage'], 1, ',', '.') }}%</div>
            </td>
            <td class="total">
                <div class="num">{{ $summary['total'] }}</div>
                <div class="cap">Total Catatan</div>
            </td>
        </tr>
    </table>

    @if ($period['mode'] === 'yearly')
        <div class="section-title">Rekap Bulanan {{ $period['year'] }}</div>
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 18%;">Bulan</th>
                    <th class="center">Hadir</th>
                    <th class="center">Alfa</th>
                    <th class="center">Izin</th>
                    <th class="center">Total</th>
                    <th class="center">% Kehadiran</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($monthly as $month => $row)
                    @php $total = $row['hadir'] + $row['alfa'] + $row['izin']; @endphp
                    <tr>
                        <td><strong>{{ \App\Support\Period::MONTHS[$month] }}</strong></td>
                        <td class="center" style="color:#166534;">{{ $row['hadir'] }}</td>
                        <td class="center" style="color:#991b1b;">{{ $row['alfa'] }}</td>
                        <td class="center" style="color:#1e40af;">{{ $row['izin'] }}</td>
                        <td class="center">{{ $total }}</td>
                        <td class="center">{{ $total > 0 ? number_format($row['hadir'] / $total * 100, 1, ',', '.') : '0,0' }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="section-title">Rincian Absensi Harian</div>
        @if (count($rows_monthly) === 0)
            <div class="empty">Belum ada catatan absensi pada periode ini.</div>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th style="width: 15%;">Tanggal</th>
                        <th style="width: 12%;">Jam</th>
                        <th style="width: 18%;">Kelompok</th>
                        <th style="width: 11%;">Status</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows_monthly as $row)
                        <tr>
                            <td>{{ $row['date_label'] }}<br><span class="muted" style="font-size:8px;">{{ $row['day_label'] }}</span></td>
                            <td>{{ $row['time'] }}</td>
                            <td>{{ $row['group'] }}</td>
                            <td><span class="badge badge-{{ $row['status'] }}">{{ $statusLabel[$row['status']] ?? $row['status'] }}</span></td>
                            <td>{{ $row['notes'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    <div class="section-title">Catatan Absensi{{ $period['mode'] === 'yearly' ? ' (200 terbaru)' : '' }}</div>
    @if (count($notes) === 0)
        <div class="empty">Belum ada catatan pada periode ini.</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 15%;">Tanggal</th>
                    <th style="width: 12%;">Jam</th>
                    <th style="width: 11%;">Status</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($notes as $row)
                    <tr>
                        <td>{{ $row['date_label'] }}</td>
                        <td>{{ $row['time'] }}</td>
                        <td><span class="badge badge-{{ $row['status'] }}">{{ $statusLabel[$row['status']] ?? $row['status'] }}</span></td>
                        <td>{{ $row['notes'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Absensi PPTQA · Laporan dibuat otomatis oleh sistem · {{ $period['label'] }} · {{ $student['nis'] }} — {{ $student['name'] }}
    </div>
</body>
</html>
