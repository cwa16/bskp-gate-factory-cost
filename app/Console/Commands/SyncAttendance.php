<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncAttendance extends Command
{
    /**
     * Nama perintah untuk dijalankan di terminal.
     */
    protected $signature = 'sync:attendance {--month=} {--year=}';

    /**
     * Deskripsi perintah.
     */
    protected $description = 'Menarik dan mensinkronisasi data kehadiran dari mesin absen ke tabel user_sub_jobs';

    public function handle()
    {
        // Secara otomatis mengambil bulan dan tahun saat ini jika tidak ada parameter yang diberikan
        $month = $this->option('month') ? (int) $this->option('month') : (int) date('n');
        $year  = $this->option('year') ? (int) $this->option('year') : (int) date('Y');

        $this->info("Memulai sinkronisasi absensi untuk bulan {$month} tahun {$year}...");

        try {
            $this->syncAttendanceToSubJobs($month, $year);
            $this->info("Sinkronisasi absensi berhasil diselesaikan.");
            Log::info("Auto-sync absensi bulan {$month} tahun {$year} sukses.");
        } catch (\Exception $e) {
            $this->error("Gagal melakukan sinkronisasi: " . $e->getMessage());
            Log::error("Auto-sync absensi gagal: " . $e->getMessage());
        }
    }

    private function syncAttendanceToSubJobs($month, $year)
    {
        $month = (int) $month;
        $year  = (int) $year;

        $holidays = DB::table('holidays')->whereMonth('date', $month)->whereYear('date', $year)->pluck('date')->toArray();

        // DIPERLEBAR: Tarik data dari H-2 hingga H+2 untuk mencakup pergeseran shift malam antar bulan
        $startDate = \Carbon\Carbon::create($year, $month, 1)->subDays(2)->format('Y-m-d');
        $endDate   = \Carbon\Carbon::create($year, $month, 1)->endOfMonth()->addDays(2)->format('Y-m-d');

        $validAttendance = DB::table('test_absen_regs')
            ->join('users', 'test_absen_regs.user_id', '=', 'users.nik')
            ->select('users.nik', 'test_absen_regs.date', 'test_absen_regs.overtime_hour', 'test_absen_regs.overtime_minute', 'test_absen_regs.desc', 'test_absen_regs.start_work', 'test_absen_regs.end_work')
            ->whereBetween('test_absen_regs.date', [$startDate, $endDate])
            ->get();

        foreach ($validAttendance as $row) {
            // PROTEKSI UTAMA: Cegah aplikasi crash jika ada anomali string pada mesin absen
            try {
                $startStr = trim((string) $row->start_work);
                $endStr   = trim((string) $row->end_work);

                // Validasi ketat (Format harus bisa di-parse oleh strtotime dan tidak boleh "-")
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
                if ($carbonDate->month != $month) {continue;}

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
                // Abaikan hanya baris khusus yang datanya rusak, lanjutkan proses sinkronisasi sisanya
                continue;
            }
        }
    }
}
