<?php
namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CostPerKgController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->input('month', date('n'));
        $year  = $request->input('year', date('Y'));
        $type  = $request->input('type', 'gabungan');

        // Panggil fungsi engine agar tidak ada duplikasi kode
        $data           = $this->getDashboardData($month, $year, $type);
        $data['ttdDay'] = ($month == date('n') && $year == date('Y')) ? (int) date('j') : $data['daysInMonth'];

        return view('cost-per-kg.index', $data);
    }

    public function export(Request $request)
    {
        $month = $request->input('month', date('n'));
        $year  = $request->input('year', date('Y'));
        $type  = $request->input('type', 'gabungan');

        $data           = $this->getDashboardData($month, $year, $type);
        $data['ttdDay'] = ($month == date('n') && $year == date('Y')) ? (int) date('j') : $data['daysInMonth'];

        $fileName = "Cost_Per_Kg_{$year}_{$month}_{$type}.xls";

        return response(view('cost-per-kg.export', $data))
            ->header('Content-Type', 'application/vnd.ms-excel')
            ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"');
    }

    // ====================================================================
    // FUNGSI UTAMA: MENYIAPKAN SELURUH DATA COST & PRODUKSI
    // ====================================================================
    private function getDashboardData($month, $year, $type)
    {
        $daysInMonth = Carbon::create($year, $month)->daysInMonth;

        // 1. TARIK DATA AKTUAL PRODUKSI
        $dailyLatex = array_fill(1, $daysInMonth, 0);
        $dailyLump  = array_fill(1, $daysInMonth, 0);
        $dailyRss   = array_fill(1, $daysInMonth, 0);

        $latexLumpData = DB::connection('mysql_factory')->table('table_latex as latex')
            ->leftJoin('table_lump as lump', 'latex.rcp_code', '=', 'lump.rcp_code')
            ->whereMonth('latex.date', $month)->whereYear('latex.date', $year)
            ->select(DB::raw('DAY(latex.date) as day'), DB::raw('SUM(latex.kering_kg) as total_latex'), DB::raw('SUM(lump.cup_lump) as total_lump'))
            ->groupBy(DB::raw('DAY(latex.date)'))->get();

        foreach ($latexLumpData as $row) {
            $dailyLatex[$row->day] = (float) $row->total_latex;
            $dailyLump[$row->day]  = (float) $row->total_lump;
        }

        $rssData = DB::connection('mysql_factory')->table('table_grading as grading')
            ->leftJoin('table_grd_details as detailss', 'grading.grd_code', '=', 'detailss.grd_code')
            ->whereMonth('grading.tgl_produksi', $month)->whereYear('grading.tgl_produksi', $year)
            ->select(DB::raw('DAY(grading.tgl_produksi) as day'), DB::raw('SUM(detailss.total_grd) as total_rss'))
            ->groupBy(DB::raw('DAY(grading.tgl_produksi)'))->get();

        foreach ($rssData as $row) {
            $dailyRss[$row->day] = (float) $row->total_rss;
        }

        // 2. AMBIL MASTER DATA KARYAWAN & RATE COST
        $statuses = [];
        if ($type == 'regular') {
            $statuses = ['Regular'];
        } elseif ($type == 'contract_fl') {
            $statuses = ['Contract FL'];
        } elseif ($type == 'contract_bskp') {
            $statuses = ['Contract BSKP'];
        } else {
            $statuses = ['Regular', 'Contract FL', 'Contract BSKP'];
        }

        $employeesQuery = DB::table('users')
            ->where('active', 'yes')
            ->where('dept', 'Factory')
            ->whereNotIn('jabatan', ['Adm A', 'Adm B', 'Asst Mng', 'HM']);

        if (! empty($statuses)) {
            $employeesQuery->whereIn('status', $statuses);
        }

        $employeesData = $employeesQuery->get(['nik', 'status', 'jabatan']);
        $employeesMap  = [];
        foreach ($employeesData as $emp) {
            $employeesMap[$emp->nik] = [
                'status'  => $emp->status,
                'jabatan' => $emp->jabatan,
            ];
        }

        $costs  = DB::table('master_costs')->where('year', $year)->pluck('cost_per_day', 'status')->toArray();
        $dwRate = $costs['DW'] ?? 0;

        $umrByKind      = DB::table('master_umr')->where('year', $year)->pluck('total', 'kind')->toArray();
        $umrFl          = (float) ($umrByKind['FL'] ?? 0);
        $umrPermanen    = (float) ($umrByKind['Permanen'] ?? 0);
        $otRateFl       = $umrFl > 0 ? ($umrFl / 173) : 0;
        $otRatePermanen = $umrPermanen > 0 ? ($umrPermanen / 173) : 0;

        $tmkMap = DB::table('tunjangan_masa_kerjas')->pluck('nominal', 'nik')->toArray();

        $budgetAreaMap = DB::table('user_sub_job_budgets')
            ->join('sub_jobs', 'user_sub_job_budgets.sub_job', '=', 'sub_jobs.id')
            ->whereMonth('user_sub_job_budgets.work_date', $month)
            ->whereYear('user_sub_job_budgets.work_date', $year)
            ->whereNotNull('sub_jobs.area')
            ->where('sub_jobs.area', '!=', '')
            ->pluck('sub_jobs.area', 'user_sub_job_budgets.nik')
            ->toArray();

        $holidaysRaw = DB::table('holidays')->whereMonth('date', $month)->whereYear('date', $year)->pluck('date')->toArray();

        // Hitung total hari kerja normal (Tanpa Minggu & Libur) untuk validasi > 80% HK
        $totalWorkDays = 0;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateObj   = Carbon::createFromDate($year, $month, $d);
            $dateStr   = $dateObj->format('Y-m-d');
            $isHoliday = $dateObj->isSunday() || in_array($dateStr, $holidaysRaw);
            if (! $isHoliday) {
                $totalWorkDays++;
            }
        }

        // 3. MAPPING DATA ABSENSI (SINKRON 100% DENGAN SUBJOBCONTROLLER)
        $subJobsRaw = DB::table('user_sub_jobs')
            ->join('sub_jobs', 'user_sub_jobs.sub_job', '=', 'sub_jobs.id')
            ->whereMonth('user_sub_jobs.work_date', $month)
            ->whereYear('user_sub_jobs.work_date', $year)
            ->get(['nik', 'work_date', 'hk', 'ot', 'ot_rev', 'qty', 'user_sub_jobs.desc', 'sub_jobs.area', 'sub_jobs.payment_system']);

        $dataMap           = [];
        $activeAreasActual = [];

        foreach ($subJobsRaw as $row) {
            if (! isset($employeesMap[$row->nik])) {continue;}

            $dateOnly = date('Y-m-d', strtotime($row->work_date));

            if (! isset($dataMap[$row->nik][$dateOnly])) {
                $dataMap[$row->nik][$dateOnly] = [
                    'has_borongan' => false, 'hk' => 0, 'ot' => 0, 'ot_rev' => null, 'desc' => '', 'area' => '',
                ];
            }

            if ($row->payment_system == 'borongan' && (float) $row->qty > 0) {
                $dataMap[$row->nik][$dateOnly]['has_borongan'] = true;
                $dataMap[$row->nik][$dateOnly]['area']         = $row->area;
                if (! empty($row->area)) {
                    $activeAreasActual[$row->area] = true;
                }
            } else {
                $specialCodes = ['CT', 'CB', 'CH', 'CLL', 'CL', 'S'];
                $cleanDesc    = strtoupper(trim((string) $row->desc));

                if (in_array($cleanDesc, $specialCodes)) {
                    $hkVal = 1;
                } else {
                    $hkVal = is_numeric($row->hk) ? (float) $row->hk : 0;
                }

                $dataMap[$row->nik][$dateOnly]['hk'] = max($dataMap[$row->nik][$dateOnly]['hk'], $hkVal);
                $dataMap[$row->nik][$dateOnly]['ot'] = max($dataMap[$row->nik][$dateOnly]['ot'], (float) $row->ot);

                if (! is_null($row->ot_rev) && trim((string) $row->ot_rev) !== '') {
                    $dataMap[$row->nik][$dateOnly]['ot_rev'] = max((float) $dataMap[$row->nik][$dateOnly]['ot_rev'], (float) $row->ot_rev);
                }

                if ($row->desc && $dataMap[$row->nik][$dateOnly]['desc'] === '') {
                    $dataMap[$row->nik][$dateOnly]['desc'] = $row->desc;
                }

                $dataMap[$row->nik][$dateOnly]['area'] = $row->area;
                if (! empty($row->area)) {
                    $activeAreasActual[$row->area] = true;
                }
            }
        }

        // 4. KALKULASI COST PER AREA (SINKRON DENGAN PAYROLL)
        $costsPerAreaDay = [];

        foreach ($employeesData as $emp) {
            $status        = $emp->status;
            $jabatan       = $emp->jabatan;
            $empRate       = $costs[$status] ?? 0;
            $empUmr        = strtolower(trim($status)) === 'contract fl' ? $umrFl : $umrPermanen;
            $otRatePerHour = $empUmr > 0 ? ($empUmr / 173) : 0;

            $empTotalHk     = 0;
            $weekBlocks     = [];
            $currentBlock   = [];
            $activeCostDays = [];
            $activeRecDays  = [];

            // Loop statis 1 hingga tanggal terakhir (Tidak bolong-bolong)
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dateObj = Carbon::createFromDate($year, $month, $d);
                $dateStr = $dateObj->format('Y-m-d');

                $isSunday  = $dateObj->isSunday();
                $isFriday  = $dateObj->isFriday();
                $isHoliday = $isSunday || in_array($dateStr, $holidaysRaw);

                $dayRecord = $dataMap[$emp->nik][$dateStr] ?? null;

                $hkVal = 0;
                $otVal = 0;
                $otRev = '';
                $desc  = '';
                $area  = '';

                if ($dayRecord) {
                    if ($dayRecord['has_borongan'] === true) {
                        // Di Payroll, pekerja Regular yg memegang Borongan tidak mendapat Rupiah harian
                        $hkVal = 0;
                        $otVal = 0;
                        $otRev = '';
                        $desc  = 'BORONGAN';
                        $area  = $dayRecord['area'];
                    } else {
                        $hkVal = $dayRecord['hk'];
                        $otVal = $dayRecord['ot'];
                        $otRev = $dayRecord['ot_rev'];
                        $desc  = $dayRecord['desc'];
                        $area  = $dayRecord['area'];
                    }
                }

                $finalOt   = ($otRev !== '' && ! is_null($otRev)) ? (float) $otRev : $otVal;
                $payableOt = 0;

                if ($finalOt > 0) {
                    if (strtolower(trim($status)) === 'contract fl') {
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

                // Bonus W SH (Sinkron dengan SubJobController)
                if (stripos($jabatan, 'W SH') !== false) {
                    if (
                        in_array($descUpper, ['H', 'L', 'IP', 'TA', 'MX']) ||
                        ($descUpper === '' && $hkVal > 0) ||
                        $finalOt > 0
                    ) {
                        $payableOt += 1;
                    }
                }

                $empTotalHk += $hkVal;

                // PREPARASI BLOK MINGGUAN PREMI
                $isHadir        = ($descUpper === 'H' || ($descUpper === '' && $hkVal > 0));
                $currentBlock[] = [
                    'day'       => $d,
                    'isHadir'   => $isHadir,
                    'isSunday'  => $isSunday,
                    'isHoliday' => $isHoliday,
                    'ot'        => $finalOt,
                    'area'      => $area,
                ];

                if ($isSunday || $d == $daysInMonth) {
                    $weekBlocks[] = $currentBlock;
                    $currentBlock = [];
                }

                $targetArea = ! empty($area) ? $area : (! empty($jabatan) ? $jabatan : 'Lainnya');

                if ($dayRecord) {
                    $activeRecDays[] = ['day' => $d, 'area' => $targetArea];
                }

                // Kalkulasi Rupiah (Jika ada HK / OT)
                $dailyCost = ($hkVal * $empRate) + ($payableOt * $otRatePerHour);

                if ($dailyCost > 0) {
                    if (! isset($costsPerAreaDay[$targetArea][$d])) {
                        $costsPerAreaDay[$targetArea][$d] = 0;
                    }
                    $costsPerAreaDay[$targetArea][$d] += $dailyCost;
                    $activeAreasActual[$targetArea]    = true;
                    $activeCostDays[]                  = ['day' => $d, 'area' => $targetArea];
                }
            }

            // ====================================================================
            // PREMI KEHADIRAN (DINONAKTIFKAN - SINKRON DENGAN SUBJOBCONTROLLER)
            // ====================================================================
            // $persentaseHk = $totalWorkDays > 0 ? ($empTotalHk / $totalWorkDays) : 0;
            //
            // if ($persentaseHk > 0.8) {
            //     foreach ($weekBlocks as $block) {
            //         $isPerfect     = true;
            //         $daysInBlock   = count($block);
            //         $lastValidArea = null;
            //
            //         foreach ($block as $b) {
            //             if (! empty($b['area'])) {
            //                 $lastValidArea = $b['area'];
            //             }
            //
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
            //
            //         if ($isPerfect) {
            //             $amt = (50000 / 7) * $daysInBlock;
            //             if ($amt > 0) {
            //                 $lastDay    = end($block)['day'];
            //                 $targetArea = ! empty($lastValidArea) ? $lastValidArea : $jabatan;
            //
            //                 if (! isset($costsPerAreaDay[$targetArea][$lastDay])) {
            //                     $costsPerAreaDay[$targetArea][$lastDay] = 0;
            //                 }
            //                 $costsPerAreaDay[$targetArea][$lastDay] += $amt;
            //                 $activeAreasActual[$targetArea]          = true;
            //             }
            //         }
            //     }
            // }

            // ====================================================================
            // DISTRIBUSIKAN TUNJANGAN MASA KERJA (TMK) RATA PER HARI AKTIF KARYAWAN
            // ====================================================================
            $tmkVal = (float) ($tmkMap[$emp->nik] ?? 0);
            if ($tmkVal > 0) {
                $tmkDays = ! empty($activeCostDays) ? $activeCostDays : $activeRecDays;

                if (! empty($tmkDays)) {
                    $tmkPerDay = $tmkVal / count($tmkDays);
                    foreach ($tmkDays as $item) {
                        $tArea = $item['area'];
                        $tDay  = $item['day'];
                        if (! isset($costsPerAreaDay[$tArea][$tDay])) {
                            $costsPerAreaDay[$tArea][$tDay] = 0;
                        }
                        $costsPerAreaDay[$tArea][$tDay] += $tmkPerDay;
                        $activeAreasActual[$tArea]       = true;
                    }
                } else {
                    $fallbackArea = $budgetAreaMap[$emp->nik] ?? (! empty($jabatan) ? $jabatan : 'Lainnya');
                    $tmkPerDay    = $daysInMonth > 0 ? ($tmkVal / $daysInMonth) : $tmkVal;
                    for ($d = 1; $d <= $daysInMonth; $d++) {
                        if (! isset($costsPerAreaDay[$fallbackArea][$d])) {
                            $costsPerAreaDay[$fallbackArea][$d] = 0;
                        }
                        $costsPerAreaDay[$fallbackArea][$d] += $tmkPerDay;
                    }
                    $activeAreasActual[$fallbackArea] = true;
                }
            }
        }

        // 5. QUERY BUDGET COST (PLAN)
        $planQuery = DB::table('user_sub_job_budgets')
            ->join('sub_jobs', 'user_sub_job_budgets.sub_job', '=', 'sub_jobs.id')
            ->leftJoin('master_costs', function ($join) use ($year) {
                $join->on(DB::raw('user_sub_job_budgets.status COLLATE utf8mb4_unicode_ci'), '=', DB::raw('master_costs.status COLLATE utf8mb4_unicode_ci'))->where('master_costs.year', '=', $year);
            })
            ->select(
                'sub_jobs.area', DB::raw('DAY(user_sub_job_budgets.work_date) as day'),
                DB::raw('SUM(CASE WHEN sub_jobs.payment_system = \'borongan\' THEN (1394 * ' . $dwRate . ') ELSE (COALESCE(user_sub_job_budgets.qty, 0) * COALESCE(master_costs.cost_per_day, 0)) + (COALESCE(user_sub_job_budgets.ot, 0) * CASE WHEN LOWER(TRIM(user_sub_job_budgets.status)) = \'contract fl\' THEN ' . $otRateFl . ' ELSE ' . $otRatePermanen . ' END) END) as plan_cost')
            )->whereMonth('user_sub_job_budgets.work_date', $month)->whereYear('user_sub_job_budgets.work_date', $year);

        if (! empty($statuses)) {$planQuery->whereIn('user_sub_job_budgets.status', $statuses);}
        $rawPlans = $planQuery->groupBy('sub_jobs.area', DB::raw('DAY(user_sub_job_budgets.work_date)'))->get();

        // 6. SUSUN STRUKTUR AREA
        $activeAreas = collect(array_keys($activeAreasActual))->merge(collect($rawPlans)->pluck('area'))->filter()->unique()->toArray();
        usort($activeAreas, function ($a, $b) {
            $getWeight = function ($areaName) {
                if (stripos($areaName, 'Process') !== false) {return 1;}
                if (stripos($areaName, 'Milling') !== false) {return 2;}
                if (stripos($areaName, 'Unloading') !== false || stripos($areaName, 'SH') !== false) {return 3;}
                if (stripos($areaName, 'Grading') !== false) {return 4;}
                return 5;
            };
            $weightA = $getWeight($a); $weightB = $getWeight($b);
            if ($weightA == $weightB) {return strcmp($a, $b);}
            return $weightA <=> $weightB;
        });

        $areas = [];
        foreach ($activeAreas as $area) {
            if (stripos($area, 'Process') !== false) {$areas[$area] = '(Latex + Lump)';} elseif (stripos($area, 'Milling') !== false) {$areas[$area] = '(Latex)';} else { $areas[$area] = '(RSS)';}
        }
        if (empty($areas)) {$areas = ['Process' => '(Latex + Lump)', 'Milling' => '(Latex)', 'SH + Unloading' => '(RSS)'];}

        // 7. TARIK BUDGET PRODUKSI
        $budgetMaster = DB::connection('mysql_factory')->table('budget_master')
            ->whereMonth('month_year', $month)->whereYear('month_year', $year)->get();

        $bProdLatex = 0;
        $bProdLump  = 0;
        $bProdRss   = 0;
        foreach ($budgetMaster as $bm) {
            if ($bm->kind == 'Receiving Latex') {$bProdLatex += $bm->budget;} elseif ($bm->kind == 'Receiving Lump') {$bProdLump += $bm->budget;} elseif (in_array($bm->kind, ['Factory RSS#1', 'Factory RSS#4', 'Factory Local', 'Factory BC'])) {$bProdRss += $bm->budget;}
        }

        $budgetProd     = [];
        $budgetTotalRss = [];

        foreach (array_keys($areas) as $area) {
            $monthlyBudget = 0;
            if (stripos($area, 'Process') !== false) {$monthlyBudget = $bProdLatex + $bProdLump;} elseif (stripos($area, 'Milling') !== false) {$monthlyBudget = $bProdLatex;} else { $monthlyBudget = $bProdRss;}

            $dailyBudget = $daysInMonth > 0 ? $monthlyBudget / $daysInMonth : 0;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $budgetProd[$area][$d] = $dailyBudget;
                $budgetTotalRss[$d]    = $daysInMonth > 0 ? $bProdRss / $daysInMonth : 0;
            }
        }

        // 8. MAPPING DATA
        $budgetCostsPerAreaDay = [];
        $actualProd            = [];
        $actualTotalRss        = [];

        foreach (array_keys($areas) as $area) {
            for ($d = 1; $d <= $daysInMonth; $d++) {
                if (! isset($costsPerAreaDay[$area][$d])) {$costsPerAreaDay[$area][$d] = 0;}
                $budgetCostsPerAreaDay[$area][$d] = 0;

                if (stripos($area, 'Process') !== false) {$actualProd[$area][$d] = $dailyLatex[$d] + $dailyLump[$d];} elseif (stripos($area, 'Milling') !== false) {$actualProd[$area][$d] = $dailyLatex[$d];} else { $actualProd[$area][$d] = $dailyRss[$d];}
                $actualTotalRss[$d] = $dailyRss[$d];
            }
        }
        foreach ($rawPlans as $row) {$budgetCostsPerAreaDay[$row->area][(int) $row->day] = (float) $row->plan_cost;}

        // 9. BUDGET CPK HARIAN
        $rawBudgets    = DB::table('budget_cost_per_kgs')->whereMonth('work_date', $month)->whereYear('work_date', $year)->get();
        $budgetCpkData = [];
        foreach ($rawBudgets as $b) {
            $budgetCpkData[$b->area][(int) Carbon::parse($b->work_date)->format('j')] = (float) $b->budget_cpk;
        }

        return compact(
            'month', 'year', 'daysInMonth', 'areas', 'costsPerAreaDay', 'budgetCostsPerAreaDay',
            'actualProd', 'actualTotalRss', 'budgetProd', 'budgetTotalRss', 'budgetCpkData', 'type'
        );
    }
}
