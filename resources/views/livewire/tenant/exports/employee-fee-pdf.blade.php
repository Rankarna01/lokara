<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Fee Pegawai - {{ $tenantName }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10px; color: #1e293b; margin: 0; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        h2 { font-size: 12px; margin: 16px 0 6px; color: #9A3412; text-transform: uppercase; letter-spacing: .04em; }
        .meta { color: #64748b; font-size: 11px; margin-bottom: 10px; line-height: 1.5; }
        .cards { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px; }
        .card { background: #FFF7ED; border: 1px solid #FDBA74; border-radius: 6px; padding: 8px 10px; }
        .card .label { font-size: 9px; color: #9A3412; text-transform: uppercase; font-weight: bold; }
        .card .value { font-size: 14px; font-weight: bold; color: #1e293b; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #F97316; color: #FFFFFF; font-weight: bold; text-align: left; padding: 6px 5px; font-size: 10px; }
        td { border-bottom: 1px solid #E2E8F0; padding: 5px; vertical-align: top; }
        tr:nth-child(even) td { background: #FFF7ED; }
        .right { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .fee { font-weight: bold; color: #B45309; }
        .empty { text-align: center; padding: 14px; color: #94a3b8; }
        .avoid-break { page-break-inside: avoid; }
    </style>
</head>
<body>
<h1>{{ $tenantName }} - Rekap Fee Pegawai &amp; Jasa</h1>
<div class="meta">
    Periode: {{ $periodLabel }}<br>
    Filter pegawai: {{ $employeeFilterLabel }} &nbsp;|&nbsp; Filter jasa: {{ $serviceFilterLabel }}<br>
    Diekspor: {{ $generatedAt }}
</div>

<table class="cards avoid-break">
    <tr>
        <td class="card" style="width: 25%;">
            <div class="label">Total Fee Pegawai</div>
            <div class="value fee">Rp {{ number_format($summary['total_fee'], 0, ',', '.') }}</div>
        </td>
        <td class="card" style="width: 25%;">
            <div class="label">Total Sesi Jasa</div>
            <div class="value">{{ number_format($summary['total_sessions'], 0, ',', '.') }} sesi</div>
        </td>
        <td class="card" style="width: 25%;">
            <div class="label">Pegawai Aktif</div>
            <div class="value">{{ $summary['active_employees_count'] }} orang</div>
        </td>
        <td class="card" style="width: 25%;">
            <div class="label">Belum Pilih Pegawai</div>
            <div class="value">Rp {{ number_format($summary['unassigned_fee'], 0, ',', '.') }}</div>
        </td>
    </tr>
</table>

<h2>Total Fee per Pegawai</h2>
<table>
    <thead>
        <tr>
            <th>Nama Pegawai</th>
            <th>Jabatan</th>
            <th class="center">Jumlah Minggu</th>
            <th class="center">Sesi Jasa</th>
            <th class="right">Omset Jasa</th>
            <th class="right">Total Fee</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($employeeTotals as $row)
            <tr>
                <td><strong>{{ $row['employee_name'] }}</strong></td>
                <td>{{ $row['role_title'] }}</td>
                <td class="center">{{ $row['weeks_count'] }} minggu</td>
                <td class="center">{{ number_format($row['sessions_count'], 0, ',', '.') }}</td>
                <td class="right">Rp {{ number_format($row['total_sales'], 0, ',', '.') }}</td>
                <td class="right fee">Rp {{ number_format($row['total_fee'], 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">Belum ada transaksi jasa pada periode ini.</td></tr>
        @endforelse
    </tbody>
</table>

<h2>Rekap Fee Mingguan (Senin - Minggu)</h2>
<table>
    <thead>
        <tr>
            <th>Periode Minggu</th>
            <th>Nama Pegawai</th>
            <th class="center">Sesi Jasa</th>
            <th class="right">Omset Jasa</th>
            <th class="right">Total Fee Mingguan</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($weeklyRows as $wrow)
            <tr>
                <td>{{ $wrow['week_label'] }}</td>
                <td><strong>{{ $wrow['employee_name'] }}</strong><br><span style="color:#94a3b8;">{{ $wrow['role_title'] }}</span></td>
                <td class="center">{{ number_format($wrow['sessions_count'], 0, ',', '.') }}</td>
                <td class="right">Rp {{ number_format($wrow['total_sales'], 0, ',', '.') }}</td>
                <td class="right fee">Rp {{ number_format($wrow['total_fee'], 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="empty">Belum ada catatan fee mingguan pada periode ini.</td></tr>
        @endforelse
    </tbody>
</table>

<script>
    window.addEventListener('load', () => window.print());
</script>
</body>
</html>
