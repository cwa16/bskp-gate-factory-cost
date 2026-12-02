<?php
namespace App\Http\Controllers;

use App\Jobs\ProcessAttendanceSync;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;

// MENGIMPORT QUEUE JOB

class SubJobController extends Controller
{
    public function index(Request $request)
    {
        // Ambil rentang tanggal (default: awal s/d akhir bulan berjalan)
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate   = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));

        // Pastikan start_date tidak lebih besar dari end_date
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        if ($request->has('btn_filter')) {
            if ($request->input('btn_filter') == '2') {
                // Jika rentang lintas bulan, dispatch Job untuk setiap bulan yang tercakup
                $periodMonths = CarbonPeriod::create(
                    Carbon::parse($startDate)->startOfMonth(),
                    '1 month',
                    Carbon::parse($endDate)->startOfMonth()
                );

                foreach ($periodMonths as $dt) {
                    ProcessAttendanceSync::dispatch($dt->month, $dt->year)->onQueue('factory_cost_queue');
                }

                return Redirect::route('subjob.index', [
                    'start_date' => $startDate,
                    'end_date'   => $endDate,
                ])->with('success', 'Proses Tarik Data sedang berjalan di latar belakang. Silakan refresh halaman beberapa saat lagi.');
            }

            return Redirect::route('subjob.index', [
                'start_date' => $startDate,
                'end_date'   => $endDate,
            ]);
        }

        $startCarbon  = Carbon::parse($startDate);
        $endCarbon    = Carbon::parse($endDate);
        $month        = (int) $endCarbon->month; // Acuan bulan untuk potongan gaji
        $year         = (int) $endCarbon->year;  // Acuan tahun untuk UMR & master cost
        $isCrossMonth = $startCarbon->format('Y-m') !== $endCarbon->format('Y-m');

        $periodLabel = ($startCarbon->isStartOfMonth() && $endCarbon->isEndOfMonth() && ! $isCrossMonth)
            ? $startCarbon->translatedFormat('F Y')
            : $startCarbon->translatedFormat('d M Y') . ' - ' . $endCarbon->translatedFormat('d M Y');

        $costs       = DB::table('master_costs')->where('year', $year)->pluck('cost_per_day', 'status')->toArray();
        $umrByKind   = DB::table('master_umr')->where('year', $year)->pluck('total', 'kind')->toArray();
        $umrFl       = (float) ($umrByKind['FL'] ?? 0);
        $umrPermanen = (float) ($umrByKind['Permanen'] ?? 0);

        $employees = DB::table('users')
            ->select('id', 'nik', 'name', 'jabatan', 'status')
            ->where('active', 'yes')
            ->where('dept', 'Factory')
            ->whereNotIn('jabatan', ['Adm A', 'Adm B', 'Asst Mng', 'HM'])
            ->whereIn('status', ['Regular', 'Contract FL', 'Contract BSKP'])
            ->orderBy('status', 'desc')
            ->orderBy('nik')
            ->get();

        // Filter hari libur berdasarkan rentang tanggal
        $holidaysData = DB::table('holidays')
            ->whereBetween('date', [$startDate, $endDate])
            ->get(['date', 'info']);

        $holidayMap = [];
        foreach ($holidaysData as $h) {
            $holidayMap[$h->date] = $h->info;
        }

        // Bangun daftar tanggal dalam rentang & hitung total hari kerja
        $dateList      = [];
        $totalWorkDays = 0;
        $period        = CarbonPeriod::create($startCarbon, $endCarbon);

        foreach ($period as $dateObj) {
            $dateStr     = $dateObj->format('Y-m-d');
            $isSunday    = $dateObj->isSunday();
            $isFriday    = $dateObj->isFriday();
            $holidayInfo = $holidayMap[$dateStr] ?? null;
            $isHoliday   = $isSunday || ! is_null($holidayInfo);
            $holidayName = $holidayInfo ?? ($isSunday ? 'Minggu' : '');

            if (! $isHoliday) {
                $totalWorkDays++;
            }

            $dateList[] = [
                'date'       => $dateStr,
                'label'      => $isCrossMonth ? $dateObj->format('j/n') : $dateObj->format('j'),
                'is_sunday'  => $isSunday,
                'is_friday'  => $isFriday,
                'is_holiday' => $isHoliday,
                'holiday_nm' => $holidayName,
            ];
        }

        // Filter absensi/sub job berdasarkan rentang tanggal
        $subJobsRaw = DB::table('user_sub_jobs')
            ->join('sub_jobs', 'user_sub_jobs.sub_job', '=', 'sub_jobs.id')
            ->select(
                'user_sub_jobs.nik', 'user_sub_jobs.work_date', 'user_sub_jobs.hk',
                'user_sub_jobs.ot', 'user_sub_jobs.ot_rev', 'user_sub_jobs.desc',
                'user_sub_jobs.qty', 'sub_jobs.payment_system', 'sub_jobs.area'
            )
            ->whereDate('user_sub_jobs.work_date', '>=', $startDate)
            ->whereDate('user_sub_jobs.work_date', '<=', $endDate)
            ->get();

        $dataMap = [];
        foreach ($subJobsRaw as $row) {
            $dateOnly = date('Y-m-d', strtotime($row->work_date));

            if (! isset($dataMap[$row->nik][$dateOnly])) {
                $dataMap[$row->nik][$dateOnly] = [
                    'has_borongan' => false, 'hk' => 0, 'ot' => 0, 'ot_rev' => null, 'desc' => '', 'area' => '',
                ];
            }

            if ($row->payment_system == 'borongan' && (float) $row->qty > 0) {
                $dataMap[$row->nik][$dateOnly]['has_borongan'] = true;
                $dataMap[$row->nik][$dateOnly]['area']         = $row->area;
            } else {
                $specialCodes = ['CT', 'CB', 'CH', 'CLL', 'CL', 'S'];
                $cleanDesc    = strtoupper(trim((string) $row->desc));

                $hkVal = in_array($cleanDesc, $specialCodes)
                    ? 1
                    : (is_numeric($row->hk) ? (float) $row->hk : 0);

                $otVal = (float) $row->ot;

                $dataMap[$row->nik][$dateOnly]['hk'] = max($dataMap[$row->nik][$dateOnly]['hk'], $hkVal);
                $dataMap[$row->nik][$dateOnly]['ot'] = max($dataMap[$row->nik][$dateOnly]['ot'], $otVal);

                if (! is_null($row->ot_rev) && trim((string) $row->ot_rev) !== '') {
                    $dataMap[$row->nik][$dateOnly]['ot_rev'] = max((float) $dataMap[$row->nik][$dateOnly]['ot_rev'], (float) $row->ot_rev);
                }

                if ($row->desc && $dataMap[$row->nik][$dateOnly]['desc'] === '') {
                    $dataMap[$row->nik][$dateOnly]['desc'] = $row->desc;
                }

                $dataMap[$row->nik][$dateOnly]['area'] = $row->area;
            }
        }

        $deductionsRaw = DB::table('deduction_wages')->where('month', $month)->get();
        $deductionsMap = [];
        foreach ($deductionsRaw as $d) {
            $deductionsMap[$d->nik] = $d;
        }

        $tmkMap = DB::table('tunjangan_masa_kerjas')->pluck('nominal', 'nik')->toArray();

        $matrix         = [];
        $employeeTotals = [];

        foreach ($employees as $emp) {
            $empRate           = $costs[$emp->status] ?? 0;
            $empUmr        = strtolower(trim($emp->status)) === 'contract fl' ? $umrFl : $umrPermanen;
            $otRatePerHour = $empUmr > 0 ? ($empUmr / 173) : 0;
            $empTotalHk        = 0;
            $empTotalOt        = 0;
            $empTotalPayableOt = 0;
            $empTotalRp        = 0;
            $empTotalHkRp      = 0;
            $empTotalOtRp      = 0;

            $weekBlocks   = [];
            $currentBlock = [];

            foreach ($dateList as $dt) {
                $dateStr     = $dt['date'];
                $isSunday    = $dt['is_sunday'];
                $isFriday    = $dt['is_friday'];
                $isHoliday   = $dt['is_holiday'];
                $holidayName = $dt['holiday_nm'];

                $dayRecord = $dataMap[$emp->nik][$dateStr] ?? null;

                $hkVal = 0;
                $otVal = 0;
                $otRev = '';
                $desc  = '';
                $hkRaw = '';

                if ($dayRecord) {
                    if ($dayRecord['has_borongan'] === true) {
                        $desc = 'BORONGAN';
                    } else {
                        $hkVal = $dayRecord['hk'];
                        $otVal = $dayRecord['ot'];
                        $otRev = $dayRecord['ot_rev'];
                        $desc  = $dayRecord['desc'];
                        $hkRaw = $dayRecord['hk'];
                    }
                }

                $finalOt   = ($otRev !== '' && ! is_null($otRev)) ? (float) $otRev : $otVal;
                $payableOt = 0;

                if ($finalOt > 0) {
                    if (strtolower(trim($emp->status)) === 'contract fl') {
                        $payableOt = $finalOt;
                    } else {
                        if ($isHoliday) {
                            if ($isFriday) {
                                if ($finalOt <= 5) {
                                    $payableOt = $finalOt * 2;
                                } elseif ($finalOt <= 6) {
                                    $payableOt = (5 * 2) + (($finalOt - 5) * 3);
                                } else {
                                    $payableOt = (5 * 2) + (1 * 3) + (($finalOt - 6) * 4);
                                }
                            } else {
                                if ($finalOt <= 7) {
                                    $payableOt = $finalOt * 2;
                                } elseif ($finalOt <= 8) {
                                    $payableOt = (7 * 2) + (($finalOt - 7) * 3);
                                } else {
                                    $payableOt = (7 * 2) + (1 * 3) + (($finalOt - 8) * 4);
                                }
                            }
                        } else {
                            $payableOt = ($finalOt * 2) - 0.5;
                        }
                    }
                }

                $descUpper = strtoupper(trim((string) $desc));

                if (stripos($emp->jabatan, 'W SH') !== false) {
                    if (
                        in_array($descUpper, ['H', 'L', 'IP', 'TA', 'MX']) ||
                        ($descUpper === '' && $hkVal > 0) ||
                        $finalOt > 0
                    ) {
                        $payableOt += 1;
                    }
                }

                $empTotalHk += $hkVal;

                $isHadir        = ($descUpper === 'H' || ($descUpper === '' && $hkVal > 0));
                $currentBlock[] = [
                    'isHadir'   => $isHadir,
                    'isSunday'  => $isSunday,
                    'isHoliday' => $isHoliday,
                    'ot'        => $finalOt,
                ];

                if ($isSunday || $dateStr === $endDate) {
                    $weekBlocks[] = $currentBlock;
                    $currentBlock = [];
                }

                $rupiahHk = $hkVal * $empRate;
                $rupiahOt = $payableOt * $otRatePerHour;

                $empTotalOt        += $finalOt;
                $empTotalPayableOt += $payableOt;
                $empTotalHkRp      += $rupiahHk;
                $empTotalOtRp      += $rupiahOt;
                $empTotalRp        += ($rupiahHk + $rupiahOt);

                $matrix[$emp->nik][$dateStr] = [
                    'hk_raw'     => $hkRaw,
                    'hk'         => $hkVal,
                    'ot'         => $otVal,
                    'ot_rev'     => $otRev,
                    'ot_calc'    => $payableOt,
                    'desc'       => $desc,
                    'date'       => $dateStr,
                    'is_holiday' => $isHoliday,
                    'holiday_nm' => $holidayName,
                ];
            }

            $calcPremi = 0;
            // $persentaseHk = $totalWorkDays > 0 ? ($empTotalHk / $totalWorkDays) : 0;

            // if ($persentaseHk > 0.8) {
            //     foreach ($weekBlocks as $block) {
            //         $isPerfect   = true;
            //         $daysInBlock = count($block);

            //         foreach ($block as $b) {
            //             if ($b['isSunday']) {
            //                 if ($b['ot'] <= 0) {
            //                     $isPerfect = false;
            //                 }
            //             } else {
            //                 if (! $b['isHadir'] && ! $b['isHoliday']) {
            //                     $isPerfect = false;
            //                 }
            //             }
            //         }

            //         if ($isPerfect) {
            //             $calcPremi += (50000 / 7) * $daysInBlock;
            //         }
            //     }
            // }

            $tmkVal     = (float) ($tmkMap[$emp->nik] ?? 0);
            $empTotalRp += ($calcPremi + $tmkVal);

            $ded       = $deductionsMap[$emp->nik] ?? null;
            $spsi      = $ded ? (float) $ded->spsi : 0;
            $astek     = $ded ? (float) $ded->astek : 0;
            $listrik   = $ded ? (float) $ded->listrik : 0;
            $kantin    = $ded ? (float) $ded->kantin : 0;
            $spd_motor = $ded ? (float) $ded->spd_motor : 0;
            $bank      = $ded ? (float) $ded->bank : 0;
            $other     = $ded ? (float) $ded->other : 0;

            $totalPotongan = $spsi + $astek + $listrik + $kantin + $spd_motor + $bank + $other;
            $wagesNetto    = $empTotalRp - $totalPotongan;

            $employeeTotals[$emp->nik] = [
                'total_hk'       => $empTotalHk,
                'total_ot'       => $empTotalOt,
                'total_ot_final' => $empTotalPayableOt,
                'total_premi'    => $calcPremi,
                'total_tmk'      => $tmkVal,
                'total_rp'       => $empTotalRp,
                'total_hk_rp'    => $empTotalHkRp,
                'total_ot_rp'    => $empTotalOtRp,
                'spsi'           => $spsi, 'astek'           => $astek, 'listrik'  => $listrik,
                'kantin'         => $kantin, 'spd_motor'     => $spd_motor, 'bank' => $bank,
                'other'          => $other, 'total_potongan' => $totalPotongan,
                'wages_netto'    => $wagesNetto,
            ];
        }

        return view('sub-job.index', compact(
            'employees', 'matrix', 'employeeTotals', 'dateList',
            'startDate', 'endDate', 'periodLabel', 'month', 'year'
        ));
    }

    public function revise(Request $request)
    {
        $nik      = $request->nik;
        $date     = $request->date;
        $ot_value = $request->ot_value;

        if ($ot_value === '' || is_null($ot_value)) {$ot_value = null;}

        DB::table('user_sub_jobs')->where('nik', $nik)->where('work_date', $date)->update(['ot_rev' => $ot_value]);
        return response()->json(['success' => true]);
    }

    public function wagesSummary(Request $request)
    {
        $month  = (int) $request->input('month', date('n'));
        $year   = (int) $request->input('year', date('Y'));
        $area   = $request->input('area');
        $status = $request->input('status');

        $listAreas = DB::table('sub_jobs')
            ->select('area')
            ->whereNotNull('area')
            ->where('area', '!=', '')
            ->distinct()
            ->orderBy('area')
            ->pluck('area');

        $data = $this->getWagesData($month, $year, $area, $status);

        return view('sub-job.wages-summary', array_merge($data, [
            'month'     => $month,
            'year'      => $year,
            'area'      => $area,
            'status'    => $status,
            'listAreas' => $listAreas,
        ]));
    }

    private function getWagesData($month, $year, $areaFilter = null, $statusFilter = null)
    {
        $daysInMonth = Carbon::createFromDate($year, $month)->daysInMonth;

        $costs       = DB::table('master_costs')->where('year', $year)->pluck('cost_per_day', 'status')->toArray();
        $umrByKind   = DB::table('master_umr')->where('year', $year)->pluck('total', 'kind')->toArray();
        $umrFl       = (float) ($umrByKind['FL'] ?? 0);
        $umrPermanen = (float) ($umrByKind['Permanen'] ?? 0);

        $holidaysRaw = DB::table('holidays')->whereMonth('date', $month)->whereYear('date', $year)->pluck('date')->toArray();
        $tmkMap      = DB::table('tunjangan_masa_kerjas')->pluck('nominal', 'nik')->toArray();

        $totalWorkDays = 0;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateObj   = Carbon::createFromDate($year, $month, $d);
            $dateStr   = $dateObj->format('Y-m-d');
            $isHoliday = $dateObj->isSunday() || in_array($dateStr, $holidaysRaw);
            if (! $isHoliday) {
                $totalWorkDays++;
            }
        }

        $employeesQuery = DB::table('users')
            ->where('active', 'yes')->where('dept', 'Factory')
            ->whereNotIn('jabatan', ['Adm A', 'Adm B', 'Asst Mng', 'HM'])
            ->whereIn('status', ['Regular', 'Contract FL', 'Contract BSKP']);

        if (! empty($statusFilter)) {
            $employeesQuery->where('status', $statusFilter);
        }

        $employees = $employeesQuery->get();

        $subJobsRaw = DB::table('user_sub_jobs')
            ->join('sub_jobs', 'user_sub_jobs.sub_job', '=', 'sub_jobs.id')
            ->whereMonth('user_sub_jobs.work_date', $month)
            ->whereYear('user_sub_jobs.work_date', $year)
            ->select(
                'user_sub_jobs.nik', 'user_sub_jobs.work_date', 'user_sub_jobs.hk',
                'user_sub_jobs.ot', 'user_sub_jobs.ot_rev', 'user_sub_jobs.desc',
                'user_sub_jobs.qty', 'sub_jobs.payment_system', 'sub_jobs.area'
            )
            ->get();

        // Mapping absensi harian (100% identik dengan SubJobController::index & CostPerKgController)
        $dataMap = [];
        foreach ($subJobsRaw as $row) {
            $dateOnly = date('Y-m-d', strtotime($row->work_date));

            if (! isset($dataMap[$row->nik][$dateOnly])) {
                $dataMap[$row->nik][$dateOnly] = [
                    'has_borongan' => false, 'hk' => 0, 'ot' => 0, 'ot_rev' => null, 'desc' => '', 'area' => '',
                ];
            }

            if ($row->payment_system == 'borongan' && (float) $row->qty > 0) {
                $dataMap[$row->nik][$dateOnly]['has_borongan'] = true;
                $dataMap[$row->nik][$dateOnly]['area']         = $row->area;
            } else {
                $specialCodes = ['CT', 'CB', 'CH', 'CLL', 'CL', 'S'];
                $cleanDesc    = strtoupper(trim((string) $row->desc));

                $hkVal = in_array($cleanDesc, $specialCodes)
                    ? 1
                    : (is_numeric($row->hk) ? (float) $row->hk : 0);

                $otVal = (float) $row->ot;

                $dataMap[$row->nik][$dateOnly]['hk'] = max($dataMap[$row->nik][$dateOnly]['hk'], $hkVal);
                $dataMap[$row->nik][$dateOnly]['ot'] = max($dataMap[$row->nik][$dateOnly]['ot'], $otVal);

                if (! is_null($row->ot_rev) && trim((string) $row->ot_rev) !== '') {
                    $dataMap[$row->nik][$dateOnly]['ot_rev'] = max((float) $dataMap[$row->nik][$dateOnly]['ot_rev'], (float) $row->ot_rev);
                }

                if ($row->desc && $dataMap[$row->nik][$dateOnly]['desc'] === '') {
                    $dataMap[$row->nik][$dateOnly]['desc'] = $row->desc;
                }

                $dataMap[$row->nik][$dateOnly]['area'] = $row->area;
            }
        }

        $employeeTotals    = [];
        $filteredEmployees = [];

        foreach ($employees as $emp) {
            $empRecords = $subJobsRaw->where('nik', $emp->nik);

            $finalArea = $empRecords->pluck('area')->filter()->unique()->implode(', ');

            if (! empty($areaFilter) && stripos($finalArea, $areaFilter) === false) {
                continue;
            }

            $filteredEmployees[] = $emp;

            $empRate           = $costs[$emp->status] ?? 0;
            $empUmr            = strtolower(trim($emp->status)) === 'contract fl' ? $umrFl : $umrPermanen;
            $otRatePerHour     = $empUmr > 0 ? ($empUmr / 173) : 0;
            $empTotalHk        = 0;
            $empCountCT        = 0;
            $empCountCB        = 0;
            $empCountS         = 0;
            $empTotalOt        = 0;
            $empTotalPayableOt = 0;
            $empTotalHkRp      = 0;
            $empTotalOtRp      = 0;

            $weekBlocks   = [];
            $currentBlock = [];

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dateObj   = Carbon::createFromDate($year, $month, $d);
                $dateStr   = $dateObj->format('Y-m-d');
                $isSunday  = $dateObj->isSunday();
                $isFriday  = $dateObj->isFriday();
                $isHoliday = $isSunday || in_array($dateStr, $holidaysRaw);

                $dayRecord = $dataMap[$emp->nik][$dateStr] ?? null;

                $hkVal = 0;
                $otVal = 0;
                $otRev = '';
                $desc  = '';

                if ($dayRecord) {
                    if ($dayRecord['has_borongan'] === true) {
                        $desc = 'BORONGAN';
                    } else {
                        $hkVal = $dayRecord['hk'];
                        $otVal = $dayRecord['ot'];
                        $otRev = $dayRecord['ot_rev'];
                        $desc  = $dayRecord['desc'];
                    }
                }

                $finalOt   = ($otRev !== '' && ! is_null($otRev)) ? (float) $otRev : $otVal;
                $payableOt = 0;

                if ($finalOt > 0) {
                    if (strtolower(trim($emp->status)) === 'contract fl') {
                        $payableOt = $finalOt;
                    } else {
                        if ($isHoliday) {
                            if ($isFriday) {
                                if ($finalOt <= 5) {$payableOt = $finalOt * 2;} elseif ($finalOt <= 6) {$payableOt = (5 * 2) + (($finalOt - 5) * 3);} else { $payableOt = (5 * 2) + (1 * 3) + (($finalOt - 6) * 4);}
                            } else {
                                if ($finalOt <= 7) {$payableOt = $finalOt * 2;} elseif ($finalOt <= 8) {$payableOt = (7 * 2) + (($finalOt - 7) * 3);} else { $payableOt = (7 * 2) + (1 * 3) + (($finalOt - 8) * 4);}
                            }
                        } else {
                            // LOGIKA BARU UNTUK HARI KERJA NORMAL (REGULAR)
                            $payableOt = ($finalOt * 2) - 0.5;
                        }
                    }
                }

                $descUpper = strtoupper(trim((string) $desc));

                if ($descUpper === 'CT') {
                    $empCountCT += 1;
                } elseif ($descUpper === 'CB') {
                    $empCountCB += 1;
                } elseif ($descUpper === 'S') {
                    $empCountS += 1;
                }

                if (stripos($emp->jabatan, 'W SH') !== false) {
                    if (
                        in_array($descUpper, ['H', 'L', 'IP', 'TA', 'MX']) ||
                        ($descUpper === '' && $hkVal > 0) ||
                        $finalOt > 0
                    ) {
                        $payableOt += 1;
                    }
                }

                $empTotalHk += $hkVal;

                $isHadir        = ($descUpper === 'H' || ($descUpper === '' && $hkVal > 0));
                $currentBlock[] = [
                    'isHadir'   => $isHadir,
                    'isSunday'  => $isSunday,
                    'isHoliday' => $isHoliday,
                    'ot'        => $finalOt,
                ];

                if ($isSunday || $d == $daysInMonth) {
                    $weekBlocks[] = $currentBlock;
                    $currentBlock = [];
                }

                $empTotalOt        += $finalOt;
                $empTotalPayableOt += $payableOt;
                $empTotalHkRp      += ($hkVal * $empRate);
                $empTotalOtRp      += ($payableOt * $otRatePerHour);
            }

            $calcPremi = 0;
            // $persentaseHk = $totalWorkDays > 0 ? ($empTotalHk / $totalWorkDays) : 0;

            // if ($persentaseHk > 0.8) {
            //     foreach ($weekBlocks as $block) {
            //         $isPerfect   = true;
            //         $daysInBlock = count($block);

            //         foreach ($block as $b) {
            //             if ($b['isSunday']) {
            //                 if ($b['ot'] <= 0) {
            //                     $isPerfect = false;
            //                 }
            //             } else {
            //                 if (! $b['isHadir'] && ! $b['isHoliday']) {
            //                     $isPerfect = false;
            //                 }
            //             }
            //         }

            //         if ($isPerfect) {
            //             $calcPremi += (50000 / 7) * $daysInBlock;
            //         }
            //     }
            // }

            $tmkVal   = (float) ($tmkMap[$emp->nik] ?? 0);
            $hkAktual = $empTotalHk - ($empCountCT + $empCountCB + $empCountS);

            $employeeTotals[$emp->nik] = [
                'area'           => $finalArea,
                'hk_act'         => $hkAktual,
                'ct'             => $empCountCT,
                'cb'             => $empCountCB,
                's'              => $empCountS,
                'total_hk'       => $empTotalHk,
                'total_ot'       => $empTotalOt,
                'total_ot_final' => $empTotalPayableOt,
                'total_premi'    => $calcPremi,
                'total_tmk'      => $tmkVal,
                'total_ot_rp'    => $empTotalOtRp,
                'total_hk_rp'    => $empTotalHkRp,
                'total_rp'       => ($empTotalHkRp + $empTotalOtRp + $calcPremi + $tmkVal),
            ];
        }

        $employees = collect($filteredEmployees);

        return compact('employees', 'employeeTotals');
    }

    public function exportSummary(Request $request)
    {
        $month  = (int) $request->input('month', date('n'));
        $year   = (int) $request->input('year', date('Y'));
        $area   = $request->input('area');
        $status = $request->input('status');

        $data           = $this->getWagesData($month, $year, $area, $status);
        $data['month']  = $month;
        $data['year']   = $year;
        $data['area']   = $area;
        $data['status'] = $status;

        $areaName   = $area ? "_" . str_replace(' ', '', $area) : "";
        $statusName = $status ? "_" . str_replace(' ', '', $status) : "";
        $fileName   = "Wages_Summary_" . $year . "_" . $month . $areaName . $statusName . ".xls";

        return response(view('sub-job.export-summary', $data))
            ->header('Content-Type', 'application/vnd.ms-excel')
            ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"');
    }
}
