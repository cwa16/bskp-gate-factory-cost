@extends('layouts.app')

@section('title', 'Sub Job')
@section('page-title', 'Sub Job')

<style>
    .save-success {
        animation: flashGreen 1.5s;
    }

    @keyframes flashGreen {
        0% {
            background-color: #dcfce7;
            color: #16a34a;
        }

        100% {
            background-color: transparent;
            color: #0284c7;
        }
    }

    .filter-box {
        background: #fff;
        padding: 12px 15px;
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        margin-bottom: 15px;
    }

    .table-responsive-freeze {
        max-width: 100%;
        height: 75vh;
        overflow: auto;
        position: relative;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
    }

    .ts-table {
        font-size: 10px;
        text-align: center;
        border-collapse: separate;
        border-spacing: 0;
        min-width: 100%;
        color: #333;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }

    .ts-table th,
    .ts-table td {
        border-right: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
        padding: 4px 6px;
        vertical-align: middle;
        box-sizing: border-box;
        background-color: #fff;
    }

    .ts-table tr th:first-child,
    .ts-table tr td:first-child {
        border-left: none;
    }

    .ts-table thead tr:first-child th {
        border-top: none;
    }

    .bg-header {
        background-color: #f8fafc !important;
        color: #0f172a;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-size: 9px;
    }

    .sortable {
        cursor: pointer;
        transition: 0.2s;
    }

    .sortable:hover {
        background-color: #e2e8f0 !important;
        color: #0284c7 !important;
    }

    .bg-libur {
        background-color: #fff2f2 !important;
        color: #dc2626 !important;
        font-weight: 600;
    }

    .text-red {
        color: #dc2626 !important;
        font-weight: bold;
    }

    .rev-input {
        width: 100%;
        border: none;
        text-align: center;
        background: transparent;
        font-weight: 700;
        color: #0284c7;
        font-size: 10px;
        padding: 0;
        margin: 0;
        -moz-appearance: textfield;
        cursor: pointer;
        transition: opacity 0.2s;
    }

    .rev-input::-webkit-outer-spin-button,
    .rev-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .rev-input:focus {
        outline: none;
        border-bottom: 1px solid #0284c7;
    }

    .rev-input::placeholder {
        color: #cbd5e1;
        font-weight: normal;
    }

    .bg-wages-brutto {
        background-color: #c55a5a !important;
        color: #ffffff !important;
        font-weight: bold;
        font-size: 11px;
    }

    .bg-wages-netto {
        background-color: #ffffff !important;
        font-weight: bold;
        color: #0f172a;
        font-size: 11px;
    }

    .sticky-left {
        position: sticky;
        z-index: 10;
        background-color: #fff;
    }

    .sticky-top-th {
        position: sticky;
        z-index: 20;
    }

    .super-sticky {
        position: sticky;
        top: 0;
        z-index: 30 !important;
        background-color: #f8fafc !important;
    }

    .col-type {
        box-shadow: 2px 0 5px -2px rgba(0, 0, 0, 0.15);
        border-right: 2px solid #cbd5e1 !important;
    }

    .h-row-2 th {
        border-bottom: none !important;
        box-shadow: 0 2px 4px -3px rgba(0, 0, 0, 0.15);
    }

    .super-sticky.col-type {
        box-shadow: 2px 2px 5px -2px rgba(0, 0, 0, 0.15) !important;
    }

    .sticky-bottom-tf td {
        position: sticky;
        bottom: 0;
        z-index: 25;
        background-color: #f1f5f9 !important;
        border-top: 2px solid #94a3b8 !important;
        font-weight: bold;
        color: #0f172a;
    }

    .col-chk {
        left: 0px;
        width: 30px;
        min-width: 30px;
    }

    .col-no {
        left: 30px;
        width: 35px;
        min-width: 35px;
    }

    .col-name {
        left: 65px;
        width: 175px;
        min-width: 175px;
        text-align: left !important;
    }

    .col-type {
        left: 240px;
        width: 45px;
        min-width: 45px;
    }

    .h-row-1 {
        height: 26px;
    }

    .top-1 {
        top: 0px;
    }

    .h-row-2 {
        height: 24px;
    }

    .top-2 {
        top: 26px;
    }

    .row-hk td {
        border-bottom: 1px dashed #e2e8f0;
    }

    .row-ot td {
        border-bottom: 1px dashed #e2e8f0;
        border-top: none;
    }

    .row-ot-rev td {
        border-top: none;
        background-color: #f8fafc;
    }

    .row-ot-calc td {
        border-top: none;
        background-color: #f0fdfa;
    }

    .row-premi td {
        border-top: none;
        background-color: #fffbeb;
    }

    .custom-check {
        transform: scale(1.2);
        cursor: pointer;
    }

    .row-tmk td {
        border-top: none;
        background-color: #f5f3ff;
    }
</style>

@section('content')

    <div class="container-fluid py-3">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="filter-box d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="m-0 fw-bold text-secondary">
                <i class="bi bi-table me-1"></i> Rekap Absensi: <span class="text-primary">{{ $periodLabel }}</span>
            </h5>
            <div class="d-flex gap-2 align-items-center flex-wrap">
                <input type="text" id="searchInput" class="form-control form-control-sm border-secondary shadow-sm"
                    placeholder="🔍 Cari Nama..." style="width: 130px; font-size: 11px;">

                <select id="filterJabatan" class="form-select form-select-sm border-secondary shadow-sm"
                    style="width: 110px; font-size: 11px;">
                    <option value="">Semua Area</option>
                    <option value="w mill">W Mill</option>
                    <option value="w grad">W Grad</option>
                    <option value="w proc">W Proc</option>
                    <option value="w wwtp">W WWTP</option>
                    <option value="w sh">W SH</option>
                </select>

                <select id="filterStatus" class="form-select form-select-sm border-secondary shadow-sm"
                    style="width: 110px; font-size: 11px;">
                    <option value="">Pilih Status...</option>
                    <option value="regular">Regular</option>
                    <option value="contract fl">Contract FL</option>
                    <option value="contract bskp">Contract BSKP</option>
                </select>

                <button type="button" class="btn btn-sm btn-success px-3 fw-bold shadow-sm" onclick="printSelectedSlips()">
                    <i class="bi bi-printer-fill me-1"></i> Cetak Slip
                </button>

                <div class="vr mx-1"></div>

                <form action="{{ route('subjob.index') }}" method="GET" class="d-flex gap-2 align-items-center mb-0">
                    <input type="date" name="start_date" value="{{ $startDate }}"
                        class="form-control form-control-sm border-secondary" style="font-size: 11px; width: 125px;">
                    <span class="text-muted fw-bold" style="font-size: 11px;">s/d</span>
                    <input type="date" name="end_date" value="{{ $endDate }}"
                        class="form-control form-control-sm border-secondary" style="font-size: 11px; width: 125px;">
                    <button type="submit" name="btn_filter" value="1" class="btn btn-sm btn-primary px-3"
                        style="font-size: 11px;">Filter</button>
                    <button type="submit" name="btn_filter" value="2" class="btn btn-sm btn-outline-secondary px-3"
                        style="font-size: 11px;">Tarik Data</button>
                </form>
            </div>
        </div>

        <div class="table-responsive-freeze show-shadow">
            <table class="table ts-table mb-0" id="mainTable">
                <thead>
                    <tr class="h-row-1">
                        <th rowspan="2" class="super-sticky col-chk bg-header" style="top: 0;">
                            <input type="checkbox" class="form-check-input custom-check shadow-none border-secondary"
                                id="checkAll">
                        </th>
                        <th rowspan="2" class="super-sticky col-no bg-header sortable" data-sort="no" style="top: 0;">No
                            <i class="bi bi-arrow-down-up ms-1 text-muted"></i>
                        </th>
                        <th rowspan="2" class="super-sticky col-name bg-header sortable" data-sort="name"
                            style="top: 0;">Name <i class="bi bi-arrow-down-up ms-1 text-muted"></i></th>
                        <th rowspan="2" class="super-sticky col-type bg-header" style="top: 0;">DATA</th>
                        <th colspan="{{ count($dateList) }}" class="sticky-top-th top-1 bg-header">DATE</th>
                        <th colspan="4" class="sticky-top-th top-1 bg-header">TOTAL</th>
                        <th rowspan="2" class="sticky-top-th top-1 bg-header" style="min-width: 110px;">WAGES BRUTTO</th>
                        <th rowspan="2" class="sticky-top-th top-1 bg-header" style="min-width: 110px;">WAGES NETTO</th>
                    </tr>
                    <tr class="h-row-2">
                        @foreach ($dateList as $dt)
                            <th class="sticky-top-th top-2 {{ $dt['is_holiday'] ? 'bg-libur' : 'bg-header' }}"
                                title="{{ $dt['date'] }}{{ $dt['holiday_nm'] ? ' - ' . $dt['holiday_nm'] : '' }}"
                                style="width: 28px;">
                                {{ $dt['label'] }}
                            </th>
                        @endforeach
                        <th class="sticky-top-th top-2 bg-header" style="width: 30px;">HK</th>
                        <th class="sticky-top-th top-2 bg-header" style="width: 30px;">HLY</th>
                        <th class="sticky-top-th top-2 bg-header" style="width: 30px;">OT</th>
                        <th class="sticky-top-th top-2 bg-header" style="width: 80px;">RP</th>
                    </tr>
                </thead>

                @php
                    $printDate = \Carbon\Carbon::now()->translatedFormat('d F Y');
                @endphp

                <tbody>
                    @foreach ($employees as $index => $emp)
                        @php
                            $totals = $employeeTotals[$emp->nik];

                            $cuti = 0;
                            $sakit = 0;
                            $izin = 0;
                            foreach ($dateList as $dt) {
                                $descRaw = strtoupper(trim((string) $matrix[$emp->nik][$dt['date']]['desc']));
                                if (in_array($descRaw, ['CT', 'CB', 'CH', 'CLL', 'CL'])) {
                                    $cuti++;
                                } elseif ($descRaw === 'S') {
                                    $sakit++;
                                } elseif ($descRaw === 'I' || $descRaw === 'IZIN') {
                                    $izin++;
                                }
                            }
                        @endphp

                <tbody class="emp-block" id="tbody-{{ $emp->nik }}" data-nik="{{ $emp->nik }}"
                    data-no="{{ $index + 1 }}" data-name="{{ strtolower($emp->name) }}"
                    data-jabatan="{{ strtolower($emp->jabatan) }}" data-status="{{ strtolower($emp->status) }}"
                    data-ot="{{ $totals['total_ot'] }}" data-rp="{{ $totals['total_rp'] }}"
                    data-brutto="{{ $totals['total_rp'] }}"
                    data-netto="{{ $totals['wages_netto'] ?? $totals['total_rp'] }}">

                    <tr class="row-hk">
                        <td rowspan="5" class="sticky-left col-chk" style="background-color: #f8fafc;">
                            <input type="checkbox" class="form-check-input custom-check slip-check border-secondary"
                                data-nik="{{ $emp->nik }}" data-hk="{{ $totals['total_hk'] }}"
                                data-ot="{{ $totals['total_ot_final'] }}" data-cuti="{{ $cuti }}"
                                data-sakit="{{ $sakit }}" data-izin="{{ $izin }}"
                                data-name="{{ addslashes($emp->name) }}" data-job="{{ $emp->jabatan }}"
                                data-hkrp="{{ $totals['total_hk_rp'] }}" data-otrp="{{ $totals['total_ot_rp'] }}"
                                data-premi="{{ $totals['total_premi'] ?? 0 }}"
                                data-tmk="{{ $totals['total_tmk'] ?? 0 }}" data-brutto="{{ $totals['total_rp'] }}"
                                data-spsi="{{ $totals['spsi'] ?? 0 }}" data-astek="{{ $totals['astek'] ?? 0 }}"
                                data-listrik="{{ $totals['listrik'] ?? 0 }}" data-kantin="{{ $totals['kantin'] ?? 0 }}"
                                data-spdmotor="{{ $totals['spd_motor'] ?? 0 }}" data-bank="{{ $totals['bank'] ?? 0 }}"
                                data-other="{{ $totals['other'] ?? 0 }}"
                                data-totalpotongan="{{ $totals['total_potongan'] ?? 0 }}"
                                data-netto="{{ $totals['wages_netto'] ?? $totals['total_rp'] }}">
                        </td>
                        <td rowspan="5" class="sticky-left col-no row-number">{{ $index + 1 }}</td>
                        <td rowspan="5" class="sticky-left col-name">
                            <div class="fw-bold text-dark" style="font-size: 11px;">
                                <a href="http://192.168.99.202/bskp-gate-kehadiran/public/testing/{{ $emp->nik }}" target="_blank">{{ $emp->name }}</a>
                            </div>
                            <div class="text-muted" style="margin-top: 1px;">{{ $emp->nik }} - {{ $emp->status }}
                            </div>
                            <div class="text-muted fw-bold text-primary" style="margin-top: 1px;">{{ $emp->jabatan }}
                            </div>
                        </td>
                        <td class="sticky-left col-type fw-bold text-secondary">HK</td>

                        @foreach ($dateList as $dt)
                            @php $cell = $matrix[$emp->nik][$dt['date']]; @endphp
                            <td class="{{ $cell['is_holiday'] ? 'bg-libur' : '' }}" title="{{ $cell['holiday_nm'] }}">
                                @if (in_array($cell['desc'], ['H', 'TA', 'L']) || empty($cell['desc']))
                                    {{ $cell['hk_raw'] }}
                                @else
                                    <span class="text-danger fw-bold">{{ $cell['desc'] }}</span>
                                @endif
                            </td>
                        @endforeach

                        <td class="fw-bold">{{ $totals['total_hk'] > 0 ? $totals['total_hk'] : '' }}</td>
                        <td></td>
                        <td></td>
                        <td class="text-end pe-2 text-secondary" title="Total Rp Hari Kerja">Rp
                            {{ number_format($totals['total_hk_rp'], 0, ',', '.') }}</td>
                        <td rowspan="5" class="bg-wages-brutto text-end pe-2">Rp
                            {{ number_format($totals['total_rp'], 0, ',', '.') }}</td>
                        <td rowspan="5" class="bg-wages-netto text-end pe-2">
                            {{ number_format($totals['wages_netto'] ?? $totals['total_rp'], 0, ',', '.') }}</td>
                    </tr>

                    <tr class="row-ot">
                        <td class="sticky-left col-type fw-bold text-secondary">OT</td>
                        @php $sumOriOt = 0; @endphp
                        @foreach ($dateList as $dt)
                            @php
                                $cell = $matrix[$emp->nik][$dt['date']];
                                $sumOriOt += (float) $cell['ot'];
                            @endphp
                            <td class="{{ $cell['is_holiday'] ? 'bg-libur' : '' }} text-secondary">
                                {{ (float) $cell['ot'] > 0 ? $cell['ot'] : '-' }}
                            </td>
                        @endforeach
                        <td></td>
                        <td></td>
                        <td class="fw-bold text-secondary">
                            {{ $sumOriOt > 0 ? number_format($sumOriOt, 2, '.', '') : '' }}
                        </td>
                        <td></td>
                    </tr>

                    <tr class="row-ot-rev">
                        <td class="sticky-left col-type fw-bold text-primary">OT Rev</td>
                        @foreach ($dateList as $dt)
                            @php $cell = $matrix[$emp->nik][$dt['date']]; @endphp
                            <td class="{{ $cell['is_holiday'] ? 'bg-libur' : '' }} p-0" style="vertical-align: middle;">
                                <input type="number" step="0.5"
                                    class="rev-input {{ $cell['is_holiday'] && $cell['ot_rev'] !== '' ? 'text-red' : '' }}"
                                    value="{{ $cell['ot_rev'] }}" placeholder="-" data-date="{{ $cell['date'] }}"
                                    onchange="saveRev(this, '{{ $emp->nik }}', '{{ $cell['date'] }}', this.value)">
                            </td>
                        @endforeach
                        <td></td>
                        <td></td>
                        <td class="fw-bold text-primary">
                            {{ $totals['total_ot'] > 0 ? number_format($totals['total_ot'], 2, '.', '') : '' }}
                        </td>
                        <td></td>
                    </tr>

                    <tr class="row-ot-calc">
                        <td class="sticky-left col-type fw-bold text-success">OT Calc</td>
                        @foreach ($dateList as $dt)
                            @php $cell = $matrix[$emp->nik][$dt['date']]; @endphp
                            <td class="{{ $cell['is_holiday'] ? 'bg-libur' : '' }} text-success fw-bold">
                                {{ (float) $cell['ot_calc'] > 0 ? $cell['ot_calc'] : '-' }}
                            </td>
                        @endforeach
                        <td></td>
                        <td></td>
                        <td class="fw-bold text-success">
                            {{ $totals['total_ot_final'] > 0 ? number_format($totals['total_ot_final'], 2, '.', '') : '' }}
                        </td>
                        <td class="text-end pe-2 fw-bold text-success" title="Total Rp Lembur">
                            {{ $totals['total_ot_rp'] > 0 ? 'Rp ' . number_format($totals['total_ot_rp'], 0, ',', '.') : '' }}
                        </td>
                    </tr>

                    {{-- <tr class="row-premi">
                        <td class="sticky-left col-type fw-bold text-warning" style="color: #d97706 !important;">Premi
                        </td>
                        @foreach ($dateList as $dt)
                            <td class="p-0"></td>
                        @endforeach
                        <td></td>
                        <td></td>
                        <td class="fw-bold" style="color: #d97706;"></td>
                        <td class="text-end pe-2 fw-bold" style="color: #d97706;" title="Total Premi Kehadiran">
                            {{ $totals['total_premi'] > 0 ? 'Rp ' . number_format($totals['total_premi'], 0, ',', '.') : '' }}
                        </td>
                    </tr> --}}

                    <tr class="row-tmk">
                        <td class="sticky-left col-type fw-bold" style="color: #7c3aed !important;">TMK</td>
                        @foreach ($dateList as $dt)
                            <td class="p-0"></td>
                        @endforeach
                        <td></td>
                        <td></td>
                        <td></td>
                        <td class="text-end pe-2 fw-bold" style="color: #7c3aed;" title="Tunjangan Masa Kerja">
                            {{ ($totals['total_tmk'] ?? 0) > 0 ? 'Rp ' . number_format($totals['total_tmk'], 0, ',', '.') : '' }}
                        </td>
                    </tr>

                </tbody>
                @endforeach
                </tbody>

                <tfoot>
                    <tr class="sticky-bottom-tf">
                        <td colspan="4" class="text-start fw-bold text-uppercase px-3"
                            style="font-size: 11px; letter-spacing: 0.5px;">Grand Total</td>
                        <td colspan="{{ count($dateList) }}"></td>
                        <td></td>
                        <td></td>
                        <td id="footerTotalOt" class="text-primary text-center fw-bold">0.00</td>
                        <td id="footerTotalRp" class="text-end pe-2 fw-bold">Rp 0</td>
                        <td id="footerTotalBrutto" class="text-end pe-2 fw-bold"
                            style="background-color: #ffd8d8 !important; color: #000;">Rp 0</td>
                        <td id="footerTotalNetto" class="text-end pe-2 fw-bold"
                            style="background-color: #e2e8f0 !important; color: #000;">Rp 0</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <script>
        let tbodies = [];

        function filterTable() {
            const searchInput = document.getElementById('searchInput');
            const filterStatus = document.getElementById('filterStatus');
            const filterJabatan = document.getElementById('filterJabatan');

            const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
            const statusTerm = filterStatus ? filterStatus.value.toLowerCase() : '';
            const jabatanTerm = filterJabatan ? filterJabatan.value.toLowerCase() : '';

            let visibleCount = 1;
            let grandTotalOt = 0;
            let grandTotalRp = 0;
            let grandTotalBrutto = 0;
            let grandTotalNetto = 0;

            tbodies.forEach(tbody => {
                const name = tbody.dataset.name;
                const jabatan = tbody.dataset.jabatan;
                const status = tbody.dataset.status;

                const matchSearch = name.includes(searchTerm) || jabatan.includes(searchTerm);
                const matchStatus = statusTerm === "" || status.includes(statusTerm);
                const matchJabatan = jabatanTerm === "" || jabatan.includes(jabatanTerm);

                if (matchSearch && matchStatus && matchJabatan) {
                    tbody.style.display = "";
                    const rowNumberEl = tbody.querySelector('.row-number');
                    if (rowNumberEl) rowNumberEl.innerText = visibleCount++;

                    grandTotalOt += parseFloat(tbody.dataset.ot || 0);
                    grandTotalRp += parseFloat(tbody.dataset.rp || 0);
                    grandTotalBrutto += parseFloat(tbody.dataset.brutto || 0);
                    grandTotalNetto += parseFloat(tbody.dataset.netto || 0);
                } else {
                    tbody.style.display = "none";
                }
            });

            const formatCurrency = (num) => 'Rp ' + new Intl.NumberFormat('id-ID').format(num);

            document.getElementById('footerTotalOt').innerText = grandTotalOt > 0 ? grandTotalOt.toFixed(2) : '0.00';
            document.getElementById('footerTotalRp').innerText = grandTotalRp > 0 ? formatCurrency(grandTotalRp) : 'Rp 0';
            document.getElementById('footerTotalBrutto').innerText = grandTotalBrutto > 0 ? formatCurrency(
                grandTotalBrutto) : 'Rp 0';
            document.getElementById('footerTotalNetto').innerText = grandTotalNetto > 0 ? formatCurrency(grandTotalNetto) :
                'Rp 0';
        }

        document.addEventListener("DOMContentLoaded", function() {
            tbodies = Array.from(document.querySelectorAll('.emp-block'));

            const searchInput = document.getElementById('searchInput');
            const filterStatus = document.getElementById('filterStatus');
            const filterJabatan = document.getElementById('filterJabatan');

            if (searchInput && filterStatus && filterJabatan) {
                searchInput.addEventListener('input', filterTable);
                filterStatus.addEventListener('change', filterTable);
                filterJabatan.addEventListener('change', filterTable);
            }

            filterTable();

            const sortableHeaders = document.querySelectorAll('.sortable');
            const table = document.getElementById('mainTable');
            let currentSort = {
                col: 'no',
                dir: 'asc'
            };

            sortableHeaders.forEach(header => {
                header.addEventListener('click', () => {
                    const sortBy = header.dataset.sort;
                    if (currentSort.col === sortBy) {
                        currentSort.dir = currentSort.dir === 'asc' ? 'desc' : 'asc';
                    } else {
                        currentSort.col = sortBy;
                        currentSort.dir = 'asc';
                    }

                    sortableHeaders.forEach(h => {
                        h.querySelector('i').className =
                            'bi bi-arrow-down-up ms-1 text-muted';
                    });
                    header.querySelector('i').className = currentSort.dir === 'asc' ?
                        'bi bi-sort-alpha-down ms-1 text-primary' :
                        'bi bi-sort-alpha-up ms-1 text-primary';

                    tbodies.sort((a, b) => {
                        let valA = a.dataset[sortBy];
                        let valB = b.dataset[sortBy];
                        if (sortBy === 'no') {
                            valA = parseInt(valA);
                            valB = parseInt(valB);
                        }
                        if (valA < valB) return currentSort.dir === 'asc' ? -1 : 1;
                        if (valA > valB) return currentSort.dir === 'asc' ? 1 : -1;
                        return 0;
                    });

                    const tfoot = table.querySelector('tfoot');
                    tbodies.forEach(tbody => table.insertBefore(tbody, tfoot));
                    filterTable();
                });
            });

            document.getElementById('checkAll').addEventListener('change', function() {
                let visibleCheckboxes = document.querySelectorAll(
                    '.emp-block:not([style*="display: none"]) .slip-check');
                visibleCheckboxes.forEach(cb => {
                    cb.checked = this.checked;
                });
            });
        });

        function saveRev(inputElement, nik, date, val) {
            inputElement.style.opacity = '0.5';

            fetch("{{ route('subjob.revise') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify({
                        nik: nik,
                        date: date,
                        ot_value: val
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        fetch(window.location.href)
                            .then(response => response.text())
                            .then(html => {
                                const parser = new DOMParser();
                                const doc = parser.parseFromString(html, 'text/html');

                                const newTbody = doc.getElementById('tbody-' + nik);
                                const oldTbody = document.getElementById('tbody-' + nik);

                                if (newTbody && oldTbody) {
                                    const oldCheckbox = oldTbody.querySelector('.slip-check');
                                    const isChecked = oldCheckbox ? oldCheckbox.checked : false;

                                    oldTbody.innerHTML = newTbody.innerHTML;

                                    if (isChecked) {
                                        const newCheckbox = oldTbody.querySelector('.slip-check');
                                        if (newCheckbox) newCheckbox.checked = true;
                                    }

                                    oldTbody.dataset.ot = newTbody.dataset.ot;
                                    oldTbody.dataset.rp = newTbody.dataset.rp;
                                    oldTbody.dataset.brutto = newTbody.dataset.brutto;
                                    oldTbody.dataset.netto = newTbody.dataset.netto;

                                    const newInput = oldTbody.querySelector(`input[data-date="${date}"]`);
                                    if (newInput) {
                                        newInput.classList.remove('save-success');
                                        void newInput.offsetWidth;
                                        newInput.classList.add('save-success');
                                        newInput.style.opacity = '1';
                                    }

                                    filterTable();
                                }
                            });
                    } else {
                        alert('Gagal menyimpan data!');
                        inputElement.style.opacity = '1';
                    }
                }).catch(err => {
                    console.error(err);
                    alert('Terjadi kesalahan koneksi jaringan!');
                    inputElement.style.opacity = '1';
                });
        }

        // === CETAK MASSAL SLIP GAJI ===
        function printSelectedSlips() {
            const statusFilter = document.getElementById('filterStatus').value.toLowerCase();
            if (statusFilter !== 'regular' && statusFilter !== 'contract fl') {
                alert('Silakan filter "Status" ke Regular atau Contract FL terlebih dahulu sebelum mencetak slip gaji.');
                return;
            }

            const checkboxes = document.querySelectorAll('.slip-check:checked');
            if (checkboxes.length === 0) {
                alert('Pilih minimal satu karyawan (centang kotak paling kiri) untuk dicetak.');
                return;
            }

            const fullMonthYear = '{{ $periodLabel }}';
            const printDate = '{{ $printDate }}';

            const formatRp = (num) => {
                const val = parseFloat(num);
                if (isNaN(val) || val <= 0) return '-';
                return new Intl.NumberFormat('id-ID', {
                    maximumFractionDigits: 0
                }).format(val);
            };

            const formatRpZero = (num) => {
                const val = parseFloat(num);
                if (isNaN(val)) return '0';
                return new Intl.NumberFormat('id-ID', {
                    maximumFractionDigits: 0
                }).format(val);
            };

            let slipsHtml = '';
            checkboxes.forEach((cb, index) => {
                const s = cb.dataset;
                let slip = '';

                if (statusFilter === 'regular') {
                    slip = `
                        <div class="slip-reg-container">
                            <div class="reg-header">
                                <div class="reg-logo">
                                    <span style="color:#e60000; font-size:12px;">&#9650;</span><b style="font-style:italic; font-size: 15px; font-family: 'Arial Black', sans-serif;">BRIDGESTONE</b>
                                </div>
                                <div class="reg-company">PT.BRIDGESTONE KALIMANTAN PLANTATION</div>
                                <div class="reg-title"><u>Slip Gaji ${fullMonthYear}</u></div>
                            </div>
                            
                            <table class="reg-info-table">
                                <tr><td width="45px">ID</td><td width="15px" class="text-center">:</td><td><b>${s.nik}</b></td></tr>
                                <tr><td>Name</td><td class="text-center">:</td><td><b>${s.name}</b></td></tr>
                                <tr><td>Divisi</td><td class="text-center">:</td><td>Factory 1, Hermanto Ismadi</td></tr>
                                <tr><td>Jabatan</td><td class="text-center">:</td><td>${s.job}</td></tr>
                            </table>
                            
                            <div class="reg-absen text-center">
                                Cuti=${s.cuti}, Sakit=${s.sakit}, Izin=${s.izin}
                            </div>

                            <div class="reg-section">
                                <div class="reg-sec-title"><b>Rincian Upah</b></div>
                                <table class="reg-table">
                                    <tr><td width="45%">Gaji</td><td width="15%" class="text-right">${s.hk}</td><td width="10%" class="text-center">:</td><td width="30%" class="text-right">${formatRpZero(s.hkrp)}</td></tr>
                                    <tr><td>Lembur</td><td class="text-right">${s.ot}</td><td class="text-center">:</td><td class="text-right">${formatRpZero(s.otrp)}</td></tr>
                                    <tr><td>Premi Masa Kerja</td><td></td><td class="text-center">:</td><td class="text-right">${formatRp(s.tmk)}</td></tr>
                                    <tr><td>Premi Kehadiran</td><td></td><td class="text-center">:</td><td class="text-right">-</td></tr>
                                    <tr><td>Insentif Produksi</td><td></td><td class="text-center">:</td><td class="text-right">-</td></tr>
                                    <tr><td>Borongan</td><td></td><td class="text-center">:</td><td class="text-right">-</td></tr>
                                    <tr><td><b>Total Gaji Kotor</b></td><td></td><td class="text-center">:</td><td class="text-right"><b>${formatRpZero(s.brutto)}</b></td></tr>
                                </table>
                            </div>

                            <div class="reg-section" style="border-top: 1px solid #000;">
                                <div class="reg-sec-title"><b>Potongan</b></div>
                                <table class="reg-table">
                                    <tr><td width="60%">Absen</td><td width="10%" class="text-center">:</td><td width="30%" class="text-right">-</td></tr>
                                    <tr><td>SPSI</td><td class="text-center">:</td><td class="text-right">${formatRp(s.spsi)}</td></tr>
                                    <tr><td>BPJS Ket.</td><td class="text-center">:</td><td class="text-right">${formatRp(s.astek)}</td></tr>
                                    <tr><td>BPJS Kes.</td><td class="text-center">:</td><td class="text-right">-</td></tr>
                                    <tr><td>Listrik</td><td class="text-center">:</td><td class="text-right">${formatRp(s.listrik)}</td></tr>
                                    <tr><td>Koperasi</td><td class="text-center">:</td><td class="text-right">${formatRp(s.bank)}</td></tr>
                                    <tr><td>Lain-lain</td><td class="text-center">:</td><td class="text-right">${formatRp(s.other)}</td></tr>
                                    <tr><td><b>Total Potongan</b></td><td class="text-center">:</td><td class="text-right"><b>${formatRpZero(s.totalpotongan)}</b></td></tr>
                                </table>
                            </div>

                            <div class="reg-section" style="border-top: 2px solid #000; border-bottom: 2px solid #000; padding: 3px 0; margin-top: 3px;">
                                <table class="reg-table" style="font-size: 10px;">
                                    <tr>
                                        <td width="60%"><b>Total Diterima</b></td>
                                        <td width="10%" class="text-center"><b>:</b></td>
                                        <td width="30%" class="text-right"><b>${formatRpZero(s.netto)}</b></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    `;
                } else {
                    slip = `
                        <div class="slip-container">
                            <div class="bold slip-title">Slip Gaji</div>
                            <table class="w-100">
                                <tr><td width="30%">Bulan</td><td width="5%">:</td><td>${fullMonthYear}</td></tr>
                                <tr><td>Nama</td><td>:</td><td class="bold text-red">${s.name}</td></tr>
                                <tr><td>Divisi</td><td>:</td><td>Factory</td></tr>
                                <tr><td>Pekerjaan</td><td>:</td><td>${s.job}</td></tr>
                            </table>
                            <div class="bold label-section">Komponen Gaji :</div>
                            <table class="w-100">
                                <tr><td>Bagi Hasil Upah</td><td class="val">${formatRp(s.hkrp)}</td></tr>
                                <tr><td>Libur</td><td class="val">-</td></tr>
                                <tr><td>Bagi Hasil Lembur</td><td class="val">${formatRp(s.otrp)}</td></tr>
                                <tr><td>Premi Kehadiran</td><td class="val">-</td></tr>
                            </table>
                            <table class="w-100 mt-10">
                                <tr>
                                    <td class="bold">Total :</td>
                                    <td class="val"><div class="box bold">${formatRp(s.brutto)}</div></td>
                                </tr>
                            </table>
                            <div class="bold label-section">Potongan :</div>
                            <table class="w-100">
                                <tr><td>SPSI</td><td class="val">${formatRp(s.spsi)}</td></tr>
                                <tr><td>Astek</td><td class="val">${formatRp(s.astek)}</td></tr>
                                <tr><td>Listrik</td><td class="val">${formatRp(s.listrik)}</td></tr>
                                <tr><td>Kantin</td><td class="val">${formatRp(s.kantin)}</td></tr>
                                <tr><td>Spd. Motor</td><td class="val">${formatRp(s.spdmotor)}</td></tr>
                                <tr><td>BRI / Bank</td><td class="val">${formatRp(s.bank)}</td></tr>
                                <tr><td>Lain-Lain</td><td class="val">${formatRp(s.other)}</td></tr>
                            </table>
                            <table class="w-100 mt-5">
                                <tr>
                                    <td class="bold">Total Potongan :</td>
                                    <td class="val" style="padding-right: 8px;">${formatRp(s.totalpotongan)}</td>
                                </tr>
                            </table>
                            <table class="w-100 mt-10">
                                <tr>
                                    <td class="bold">Total Upah Bagi Hasil</td>
                                    <td class="val"><div class="box bold">${formatRp(s.netto)}</div></td>
                                </tr>
                            </table>
                            <div class="text-center signature-area">Gn. Batu, ${printDate}</div>
                        </div>
                    `;
                }

                slipsHtml += slip;

                const itemsPerPage = statusFilter === 'regular' ? 6 : 4;
                if ((index + 1) % itemsPerPage === 0 && index !== checkboxes.length - 1) {
                    slipsHtml += '<div class="page-break"></div>';
                }
            });

            const pageOrientation = statusFilter === 'regular' ? 'landscape' : 'portrait';

            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Cetak Slip Gaji</title>
                    <style>
                        @page { size: A4 ${pageOrientation}; margin: 8mm; }
                        body { font-family: Arial, sans-serif; font-size: 11px; margin: 0; padding: 0; color: #000; }
                        
                        /* --- CSS REGULAR BSKP --- */
                        .slip-reg-container { border: 1px solid #000; width: 31.3%; height: 95mm; box-sizing: border-box; padding: 4mm; margin: 1.5mm 1%; float: left; overflow: hidden; page-break-inside: avoid; }
                        .reg-header { text-align: center; margin-bottom: 3px; }
                        .reg-logo { margin-bottom: 0px; line-height: 1; }
                        .reg-company { font-size: 8px; margin-bottom: 2px; }
                        .reg-title { font-size: 11px; font-weight: bold; margin-bottom: 2px; }
                        .reg-info-table { width: 100%; margin-bottom: 3px; font-size: 9px; line-height: 1.1; }
                        .reg-info-table td { padding: 0; }
                        .reg-absen { font-size: 8.5px; margin-bottom: 3px; padding-bottom: 2px; border-bottom: 1px dashed #000; }
                        .reg-section { padding: 1.5px 0; }
                        .reg-sec-title { font-size: 9px; margin-bottom: 1px; }
                        .reg-table { width: 100%; border-collapse: collapse; font-size: 8.5px; line-height: 1.1; }
                        .reg-table td { padding: 0.5px 0; vertical-align: middle; }
                        
                        /* --- CSS CONTRACT FL --- */
                        .slip-container { border: 3px double #000; width: 47.5%; height: 47vh; box-sizing: border-box; padding: 12px 15px; margin: 0.5vh 1%; float: left; page-break-inside: avoid; }
                        
                        /* --- GLOBAL CSS --- */
                        .w-100 { width: 100%; border-collapse: collapse; }
                        td { padding: 1px 0; vertical-align: top; }
                        .val { text-align: right; }
                        .text-right { text-align: right; }
                        .text-center { text-align: center; }
                        .bold { font-weight: bold; }
                        .text-red { color: #dc2626 !important; }
                        .box { border: 1px solid #000; padding: 2px 6px; display: inline-block; min-width: 80px; text-align: right; }
                        .mt-5 { margin-top: 5px; } .mt-10 { margin-top: 10px; }
                        .label-section { margin-top: 10px; margin-bottom: 3px; }
                        .slip-title { font-size: 13px; margin-bottom: 8px; }
                        .signature-area { margin-top: 15px; }
                        .page-break { clear: both; page-break-after: always; width: 100%; height: 0; margin: 0; border: 0; }
                    </style>
                </head>
                <body>
                    ${slipsHtml}
                    <script>window.onload = function() { window.print(); };<\/script>
                </body>
                </html>
            `);
            printWindow.document.close();
        }
    </script>
@endsection
