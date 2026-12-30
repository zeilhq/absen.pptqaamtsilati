<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $meta['type_label'] }}</title>
    <style>
        @page { margin: 26px 30px 38px 30px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; color: #0f172a; line-height: 1.45; }
        .muted { color: #64748b; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .header-table td { vertical-align: top; }
        .brand { font-size: 16px; font-weight: bold; color: #4338ca; letter-spacing: 0.3px; }
        .doc-title { font-size: 12px; font-weight: bold; margin-top: 2px; }
        .period-box { text-align: right; }
        .period-label { display: inline-block; padding: 4px 10px; background: #eef2ff; color: #3730a3; border-radius: 10px; font-weight: bold; font-size: 10px; }
        .section-title { font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; color: #4338ca; margin: 14px 0 6px 0; border-bottom: 1.5px solid #e2e8f0; padding-bottom: 4px; }
        .summary { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 6px -8px 0 -8px; }
        .summary td { width: 25%; padding: 9px 8px; border-radius: 10px; text-align: center; vertical-align: middle; }
        .summary .num { font-size: 19px; font-weight: bold; line-height: 1.1; }
        .summary .cap { font-size: 8.5px; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px; }
        .hadir { background: #dcfce7; color: #166534; }
        .alfa { background: #fee2e2; color: #991b1b; }
        .izin { background: #dbeafe; color: #1e40af; }
        .total { background: #f1f5f9; color: #0f172a; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.data th { background: #f1f5f9; color: #334155; font-size: 8.5px; text-transform: uppercase; letter-spacing: 0.4px; text-align: left; padding: 6px; border-bottom: 1px solid #cbd5e1; }
        table.data td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        .right { text-align: right; }
        .center { text-align: center; }
        .badge { display: inline-block; padding: 2px 7px; border-radius: 8px; font-weight: bold; font-size: 8px; text-transform: uppercase; }
        .badge-pass { background: #dcfce7; color: #166534; }
        .badge-fail { background: #fee2e2; color: #991b1b; }
        .badge-her { background: #fef3c7; color: #92400e; }
        .empty { padding: 12px; text-align: center; color: #64748b; background: #f8fafc; border-radius: 8px; }
        .footer { position: fixed; bottom: -22px; left: 0; right: 0; font-size: 8px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 4px; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="brand">ABSENSI PPTQA</div>
                <div class="doc-title">{{ $meta['type_label'] }}</div>
                <div class="muted" style="font-size: 8.5px;">Sistem Absensi Santri &amp; Pengajar</div>
            </td>
            <td class="period-box">
                <div class="period-label">Periode: {{ $meta['range_label'] }}</div>
                <div class="muted" style="margin-top: 5px; font-size: 8px;">Dicetak {{ $meta['generated_at'] }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Ringkasan Kehadiran</div>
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

    @if (! empty($holidays ?? []))
        <div class="section-title">Keterangan Libur KBM ({{ $summary['libur'] ?? count($holidays) }} hari)</div>
        <table class="data">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Akademik</th>
                    <th>Sesi</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($holidays as $h)
                    <tr>
                        <td>{{ $h['date'] }}</td>
                        <td>{{ $h['academic'] }}</td>
                        <td>{{ $h['kbm_label'] }} @if($h['time']) ({{ $h['time'] }} WIB) @endif</td>
                        <td>{{ $h['text'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($meta['type'] === 'alfa')
        <div class="section-title">Santri Sering Alfa (minimal 3x)</div>
        @if (count($alfa_students) === 0)
            <div class="empty">Tidak ada santri dengan alfa minimal 3 kali pada periode ini.</div>
        @else
            <table class="data">
                <thead><tr><th>Nama Santri</th><th>NIS</th><th class="center">Jumlah Alfa</th></tr></thead>
                <tbody>
                    @foreach ($alfa_students as $row)
                        <tr><td>{{ $row['name'] }}</td><td>{{ $row['nis'] }}</td><td class="center">{{ $row['total'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="section-title">Pengajar Sering Alfa (minimal 3x)</div>
        @if (count($alfa_teachers) === 0)
            <div class="empty">Tidak ada pengajar dengan alfa minimal 3 kali pada periode ini.</div>
        @else
            <table class="data">
                <thead><tr><th>Nama Pengajar</th><th>Username</th><th class="center">Jumlah Alfa</th></tr></thead>
                <tbody>
                    @foreach ($alfa_teachers as $row)
                        <tr><td>{{ $row['name'] }}</td><td>{{ $row['username'] }}</td><td class="center">{{ $row['total'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @else
        <div class="section-title">Rincian {{ $meta['type_label'] }}</div>
        @if (count($rows) === 0)
            <div class="empty">Tidak ada data pada periode ini.</div>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Keterangan</th>
                        <th class="center">Hadir</th>
                        <th class="center">Alfa</th>
                        <th class="center">Izin</th>
                        <th class="center">Total</th>
                        <th class="center">% Hadir</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td><strong>{{ $row['label'] }}</strong></td>
                            <td>{{ $row['sub'] ?? '-' }}</td>
                            <td class="center" style="color:#166534;">{{ $row['hadir'] }}</td>
                            <td class="center" style="color:#991b1b;">{{ $row['alfa'] }}</td>
                            <td class="center" style="color:#1e40af;">{{ $row['izin'] }}</td>
                            <td class="center">{{ $row['total'] }}</td>
                            <td class="center">{{ number_format($row['hadir_percentage'], 1, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    @if ($meta['type'] === 'pengajar' && ! empty($meta['options']['include_absence_notes']))
        <div class="section-title">Keterangan Absen Pengajar</div>
        @if (count($teacher_absence_notes ?? []) === 0)
            <div class="empty">Tidak ada keterangan absen pengajar pada periode ini.</div>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Pengajar</th>
                        <th>Sesi</th>
                        <th>Status</th>
                        <th>Keterangan Kondisi Kelas / Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($teacher_absence_notes as $row)
                        <tr>
                            <td>{{ $row['date'] }}</td>
                            <td>{{ $row['teacher'] }}</td>
                            <td>{{ $row['time'] ? $row['time'].' WIB' : '-' }}</td>
                            <td>{{ $row['status_label'] }}</td>
                            <td>
                                @if (! empty($row['class_notes']))
                                    <div>{{ $row['class_notes'] }}</div>
                                @endif
                                @if (! empty($row['reason']))
                                    <div class="muted" style="font-size: 8.5px;">Alasan: {{ $row['reason'] }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    @if ($meta['type'] === 'pengajar' && ! empty($meta['options']['include_leave_notes']))
        <div class="section-title">Keterangan Izin Pengajar</div>
        @if (count($teacher_leave_notes ?? []) === 0)
            <div class="empty">Tidak ada keterangan izin pengajar pada periode ini.</div>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Pengajar</th>
                        <th>Sesi</th>
                        <th>Alasan Izin</th>
                        <th>Catatan ACC</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($teacher_leave_notes as $row)
                        <tr>
                            <td>{{ $row['date'] }}</td>
                            <td>{{ $row['teacher'] }}</td>
                            <td>{{ $row['time'] ? $row['time'].' WIB' : '-' }}</td>
                            <td>{{ $row['reason'] ?: '-' }}</td>
                            <td>{{ $row['approval_notes'] ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    @if (count($notes) > 0)
        <div class="section-title">Catatan Absensi &amp; Setoran</div>
        <table class="data">
            <thead><tr><th>Tanggal</th><th>Santri</th><th>Kelompok</th><th>Status</th><th>Catatan</th><th>Setoran</th></tr></thead>
            <tbody>
                @foreach ($notes as $row)
                    <tr>
                        <td>{{ $row['date'] }}</td>
                        <td>{{ $row['student'] }}</td>
                        <td>{{ $row['group'] }}</td>
                        <td>{{ ucfirst($row['status']) }}</td>
                        <td>{{ $row['notes'] }}</td>
                        <td>{{ $row['setoran'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (count($tests) > 0)
        <div class="section-title">Riwayat Hasil Tes</div>
        <table class="data">
            <thead><tr><th>Tanggal</th><th>Santri</th><th>Akademik</th><th>Tes</th><th>Ke</th><th>Nilai</th><th>Hasil</th></tr></thead>
            <tbody>
                @foreach ($tests as $row)
                    <tr>
                        <td>{{ $row['date'] }}</td>
                        <td>{{ $row['student'] }}</td>
                        <td>{{ $row['academic_group'] }}</td>
                        <td>{{ $row['test_name'] }}</td>
                        <td>{{ $row['attempt_number'] }}</td>
                        <td>{{ $row['score'] ?? '-' }}</td>
                        <td>{{ $row['result_label'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (count($promotions) > 0)
        <div class="section-title">Riwayat Kenaikan Tingkat</div>
        <table class="data">
            <thead><tr><th>Tanggal</th><th>Santri</th><th>Dari</th><th>Ke</th></tr></thead>
            <tbody>
                @foreach ($promotions as $row)
                    <tr>
                        <td>{{ $row['date'] }}</td>
                        <td>{{ $row['student'] }}</td>
                        <td>{{ $row['from'] }}</td>
                        <td>{{ $row['to'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        Absensi PPTQA · {{ $meta['type_label'] }} · {{ $meta['range_label'] }} · Dicetak otomatis oleh sistem
    </div>
</body>
</html>
