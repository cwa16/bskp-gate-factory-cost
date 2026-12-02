<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<table border="1">
    <thead>
        <tr>
            <th colspan="15" style="font-weight:bold; font-size: 14px; text-align:center;">
                WAGES SUMMARY
                {{ $area ? '- AREA: ' . strtoupper($area) : '- SEMUA AREA' }}
                {{ $status ? '- STATUS: ' . strtoupper($status) : '' }}
                | {{ \Carbon\Carbon::create(null, $month)->translatedFormat('F Y') }}
            </th>
        </tr>
        <tr style="background-color: #d1ecf1;">
            <th>No</th>
            <th>NIK</th>
            <th>Nama</th>
            <th>Status</th> <!-- Kolom Baru -->
            <th>Area</th>
            <th>HK Aktual</th>
            <th>Cuti Tahunan (CT)</th>
            <th>Cuti Besar (CB)</th>
            <th>Sakit (S)</th>
            <th>Total HK Dibayar</th>
            <th>Original (jam)</th>
            <th>Final (jam)</th>
            <th>Rp (OT)</th>
            <th>Gaji</th>
            <th>Total Gaji + Overtime</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($employees as $i => $emp)
            @php $tot = $employeeTotals[$emp->nik]; @endphp
            <tr>
                <td>{{ $i + 1 }}</td>
                <td style="mso-number-format:'\@';">{{ $emp->nik }}</td>
                <td>{{ $emp->name }}</td>
                <td>{{ $emp->status }}</td> <!-- Data Baru -->
                <td>{{ $tot['area'] }}</td>
                <td style="mso-number-format:'0';">{{ $tot['hk_act'] }}</td>
                <td style="mso-number-format:'0';">{{ $tot['ct'] }}</td>
                <td style="mso-number-format:'0';">{{ $tot['cb'] }}</td>
                <td style="mso-number-format:'0';">{{ $tot['s'] }}</td>
                <td style="mso-number-format:'0';"><b>{{ $tot['total_hk'] }}</b></td>
                <td style="mso-number-format:'0.0';">{{ $tot['total_ot'] }}</td>
                <td style="mso-number-format:'0.0';">{{ $tot['total_ot_final'] }}</td>
                <td style="mso-number-format:'#,##0';">{{ $tot['total_ot_rp'] }}</td>
                <td style="mso-number-format:'#,##0';">{{ $tot['total_hk_rp'] }}</td>
                <td style="mso-number-format:'#,##0';"><b>{{ $tot['total_rp'] }}</b></td>
            </tr>
        @endforeach
    </tbody>
</table>
