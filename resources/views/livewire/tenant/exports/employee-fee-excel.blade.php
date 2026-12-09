<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="UTF-8">
    @verbatim
    <!--[if gte mso 9]>
    <xml>
        <x:ExcelWorkbook>
            <x:ExcelWorksheets>
                <x:ExcelWorksheet>
                    <x:Name>Fee Pegawai</x:Name>
                    <x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions>
                </x:ExcelWorksheet>
            </x:ExcelWorksheets>
        </x:ExcelWorkbook>
    </xml>
    <![endif]-->
    @endverbatim
</head>
<body>
<table border="1">
    <tr>
        <td colspan="6" style="font-size:16pt;font-weight:bold;color:#EA580C;">{{ $tenantName }}</td>
    </tr>
    <tr>
        <td colspan="6" style="font-size:12pt;font-weight:bold;">Rekap Fee Pegawai &amp; Jasa</td>
    </tr>
    <tr>
        <td colspan="6" style="color:#64748B;">Periode: {{ $periodLabel }} | Pegawai: {{ $employeeFilterLabel }} | Jasa: {{ $serviceFilterLabel }}</td>
    </tr>
    <tr>
        <td colspan="6" style="color:#64748B;">Waktu Ekspor: {{ $generatedAt }}</td>
    </tr>
    <tr><td colspan="6"></td></tr>

    <tr>
        <th colspan="6" style="background-color:#FED7AA;color:#9A3412;font-size:11pt;font-weight:bold;text-align:left;">RINGKASAN</th>
    </tr>
    <tr>
        <td colspan="3" style="font-weight:bold;">Total Fee Pegawai</td>
        <td colspan="3" style="font-weight:bold;color:#D97706;mso-number-format:'\#\,\#\#0';">{{ (float) $summary['total_fee'] }}</td>
    </tr>
    <tr>
        <td colspan="3" style="padding-left:15px;color:#64748B;">Total Sesi Jasa</td>
        <td colspan="3" style="mso-number-format:'\#\,\#\#0';">{{ (float) $summary['total_sessions'] }}</td>
    </tr>
    <tr>
        <td colspan="3" style="padding-left:15px;color:#64748B;">Fee Belum Dipilih Pegawai</td>
        <td colspan="3" style="mso-number-format:'\#\,\#\#0';">{{ (float) $summary['unassigned_fee'] }}</td>
    </tr>
    <tr>
        <td colspan="3" style="padding-left:15px;color:#64748B;">Pegawai Aktif</td>
        <td colspan="3" style="mso-number-format:'\#\,\#\#0';">{{ (int) $summary['active_employees_count'] }}</td>
    </tr>
    <tr><td colspan="6"></td></tr>

    <tr>
        <th colspan="6" style="background-color:#FED7AA;color:#9A3412;font-size:11pt;font-weight:bold;text-align:left;">TOTAL FEE PER PEGAWAI</th>
    </tr>
    <tr style="background-color:#F97316;color:#FFFFFF;font-weight:bold;">
        <th>Nama Pegawai</th>
        <th>Jabatan</th>
        <th>Jumlah Minggu</th>
        <th>Total Sesi Jasa</th>
        <th>Total Omset Jasa</th>
        <th>Total Fee Diterima</th>
    </tr>
    @forelse ($employeeTotals as $row)
        <tr>
            <td>{{ $row['employee_name'] }}</td>
            <td>{{ $row['role_title'] }}</td>
            <td style="mso-number-format:'\#\,\#\#0';">{{ (int) $row['weeks_count'] }}</td>
            <td style="mso-number-format:'\#\,\#\#0';">{{ (float) $row['sessions_count'] }}</td>
            <td style="mso-number-format:'\#\,\#\#0';">{{ (float) $row['total_sales'] }}</td>
            <td style="font-weight:bold;color:#D97706;mso-number-format:'\#\,\#\#0';">{{ (float) $row['total_fee'] }}</td>
        </tr>
    @empty
        <tr><td colspan="6" style="color:#94A3B8;">Belum ada transaksi jasa pada periode ini.</td></tr>
    @endforelse
    <tr><td colspan="6"></td></tr>

    <tr>
        <th colspan="6" style="background-color:#FED7AA;color:#9A3412;font-size:11pt;font-weight:bold;text-align:left;">REKAP FEE MINGGUAN (SENIN - MINGGU)</th>
    </tr>
    <tr style="background-color:#F97316;color:#FFFFFF;font-weight:bold;">
        <th>Periode Minggu</th>
        <th>Nama Pegawai</th>
        <th>Jabatan</th>
        <th>Sesi Jasa</th>
        <th>Omset Jasa</th>
        <th>Total Fee Mingguan</th>
    </tr>
    @forelse ($weeklyRows as $wrow)
        <tr>
            <td>{{ $wrow['week_label'] }}</td>
            <td>{{ $wrow['employee_name'] }}</td>
            <td>{{ $wrow['role_title'] }}</td>
            <td style="mso-number-format:'\#\,\#\#0';">{{ (float) $wrow['sessions_count'] }}</td>
            <td style="mso-number-format:'\#\,\#\#0';">{{ (float) $wrow['total_sales'] }}</td>
            <td style="font-weight:bold;color:#D97706;mso-number-format:'\#\,\#\#0';">{{ (float) $wrow['total_fee'] }}</td>
        </tr>
    @empty
        <tr><td colspan="6" style="color:#94A3B8;">Belum ada catatan fee mingguan pada periode ini.</td></tr>
    @endforelse
</table>
</body>
</html>
