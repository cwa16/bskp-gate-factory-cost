<?php
namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessAttendanceSync implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $month;
    protected $year;

    public function __construct($month = null, $year = null)
    {
        $this->month = $month ?? (int) date('n');
        $this->year  = $year ?? (int) date('Y');
    }

    public function handle()
    {
        Log::info("Queue Job Sync Absensi dimulai untuk bulan {$this->month}-{$this->year}");

        $holidays = DB::table('holidays')->whereMonth('date', $this->month)->whereYear('date', $this->year)->pluck('date')->toArray();

        $startDate = \Carbon\Carbon::create($this->year, $this->month, 1)->subDays(2)->format('Y-m-d');
        $endDate   = \Carbon\Carbon::create($this->year, $this->month, 1)->endOfMonth()->addDays(2)->format('Y-m-d');

        // TAMBAHKAN: users.status pada select
        $validAttendance = DB::table('test_absen_regs')
            ->join('users', 'test_absen_regs.user_id', '=', 'users.nik')
            ->select('users.nik', 'users.status', 'test_absen_regs.date', 'test_absen_regs.overtime_hour', 'test_absen_regs.overtime_minute', 'test_absen_regs.desc', 'test_absen_regs.start_work', 'test_absen_regs.end_work')
            ->whereBetween('test_absen_regs.date', [$startDate, $endDate])
            ->get();

        foreach ($validAttendance as $row) {
            try {
                $startStr = trim((string) $row->start_work);
                $endStr   = trim((string) $row->end_work);

                $isValidStart = ! empty($startStr) && $startStr !== '-' && strtotime($startStr) !== false;
                $isValidEnd   = ! empty($endStr) && $endStr !== '-' && strtotime($endStr) !== false;

                $workDate = $row->date;

                if ($isValidStart) {
                    $startHour = (int) date('H', strtotime($startStr));
                    if ($startHour >= 20) {
                        if (strlen($startStr) > 10) {
                            $workDate = \Carbon\Carbon::parse($startStr)->format('Y-m-d');
                        } else {
                            $workDate = \Carbon\Carbon::parse($row->date)->subDay()->format('Y-m-d');
                        }
                    }
                }

                $carbonDate = \Carbon\Carbon::parse($workDate);
                if ($carbonDate->month != $this->month) {continue;}

                $isSunday  = $carbonDate->isSunday();
                $isFriday  = $carbonDate->isFriday();
                $isHoliday = in_array($workDate, $holidays);

                $jamUtama = (int) ($row->overtime_hour ?? 0);
                $menit    = (int) ($row->overtime_minute ?? 0);

                if ($menit < 20) {$tambahan = 0;} elseif ($menit <= 45) {$tambahan = 0.5;} else { $tambahan = 1;}

                $roundedJam = $jamUtama + $tambahan;

                if ($isFriday && $isValidStart && $isValidEnd) {
                    $start = \Carbon\Carbon::parse($startStr);
                    $end   = \Carbon\Carbon::parse($endStr);

                    $totalMinutes = $start->diffInMinutes($end);

                    if ($totalMinutes > 360) {
                        $otMinutes = $totalMinutes - 360;
                        $calcJam   = floor($otMinutes / 60);
                        $calcMenit = $otMinutes % 60;

                        if ($calcMenit < 20) {$calcTambahan = 0;} elseif ($calcMenit <= 45) {$calcTambahan = 0.5;} else { $calcTambahan = 1;}

                        $roundedJam = max($roundedJam, $calcJam + $calcTambahan);
                    }
                }

                $isAbsent = ! in_array(strtoupper(trim((string) $row->desc)), ['H', 'TA', 'L']);
                $hkValue  = ($isSunday || $isHoliday || $isAbsent) ? 0 : 1;

                // ======================================================================
                // LOGIKA KHUSUS KARYAWAN CONTRACT FL (TIDAK MENCAPAI JAM KERJA MINIMAL)
                // ======================================================================
                if (strtolower(trim($row->status)) === 'contract fl' && $isValidStart && $isValidEnd && $hkValue == 1) {
                    $start = \Carbon\Carbon::parse($startStr);
                    $end   = \Carbon\Carbon::parse($endStr);

                    $totalMinutes = $start->diffInMinutes($end);

                    if ($isFriday) {
                        $netMinutes    = $totalMinutes;
                        $targetMinutes = 300; // 5 Jam x 60 menit (Tanpa istirahat)
                    } else {
                        $netMinutes    = $totalMinutes - 60;
                        $targetMinutes = 420; // 7 Jam x 60 menit (Dipotong istirahat 1 jam)
                    }

                    if ($netMinutes >= 0 && $netMinutes < $targetMinutes) {
                        // Batalkan HK karena jam kerja tidak cukup
                        $hkValue = 0;

                        // Konversi jam kerja aktual menjadi OT
                        $calcJam   = floor($netMinutes / 60);
                        $calcMenit = $netMinutes % 60;

                        if ($calcMenit < 20) {
                            $calcTambahan = 0;
                        } elseif ($calcMenit <= 45) {
                            $calcTambahan = 0.5;
                        } else {
                            $calcTambahan = 1;
                        }

                        $roundedJam = $calcJam + $calcTambahan;
                    } elseif ($netMinutes < 0) {
                        $hkValue    = 0;
                        $roundedJam = 0;
                    }
                }
                // ======================================================================

                DB::table('user_sub_jobs')->updateOrInsert(
                    ['nik' => $row->nik, 'work_date' => $workDate],
                    [
                        'hk'         => $hkValue,
                        'ot'         => $roundedJam,
                        'desc'       => strtoupper(trim((string) $row->desc)),
                        'updated_at' => now(),
                        'start_work' => $isValidStart ? $startStr : null,
                        'end_work'   => $isValidEnd ? $endStr : null,
                    ]
                );

            } catch (\Exception $e) {
                continue;
            }
        }

        Log::info("Queue Job Sync Absensi Selesai.");
    }
}
