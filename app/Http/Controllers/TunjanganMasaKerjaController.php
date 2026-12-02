<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TunjanganMasaKerjaController extends Controller
{
    public function index()
    {
        $employees = DB::table('users')
            ->leftJoin('tunjangan_masa_kerjas', 'users.nik', '=', 'tunjangan_masa_kerjas.nik')
            ->select(
                'users.id',
                'users.nik',
                'users.name',
                'users.jabatan',
                'users.status',
                DB::raw('COALESCE(tunjangan_masa_kerjas.nominal, 0) as nominal'),
                'tunjangan_masa_kerjas.keterangan',
                'tunjangan_masa_kerjas.updated_at'
            )
            ->where('users.active', 'yes')
            ->where('users.dept', 'Factory')
            ->whereNotIn('users.jabatan', ['Adm A', 'Adm B', 'Asst Mng', 'HM'])
            ->whereIn('users.status', ['Regular', 'Contract FL'])
            ->orderBy('users.status', 'desc')
            ->orderBy('users.nik')
            ->get();

        return view('tunjangan-masa-kerja.index', compact('employees'));
    }

    // Simpan otomatis per baris via AJAX
    public function saveInline(Request $request)
    {
        $validated = $request->validate([
            'nik'        => 'required|string',
            'nominal'    => 'nullable|numeric|min:0',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $nominal = $validated['nominal'] ?? 0;

        DB::table('tunjangan_masa_kerjas')->updateOrInsert(
            ['nik' => $validated['nik']],
            [
                'nominal'    => $nominal,
                'keterangan' => $validated['keterangan'] ?? null,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'nominal' => (float) $nominal,
        ]);
    }

    // Simpan massal semua input sekaligus
    public function saveAll(Request $request)
    {
        $nominals    = $request->input('nominal', []);
        $keterangans = $request->input('keterangan', []);

        DB::transaction(function () use ($nominals, $keterangans) {
            foreach ($nominals as $nik => $val) {
                $cleanNominal = is_numeric($val) ? max(0, (float) $val) : 0;

                DB::table('tunjangan_masa_kerjas')->updateOrInsert(
                    ['nik' => $nik],
                    [
                        'nominal'    => $cleanNominal,
                        'keterangan' => $keterangans[$nik] ?? null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        });

        return redirect()->route('tunjangan-masa-kerja.index')
            ->with('success', 'Data Tunjangan Masa Kerja berhasil disimpan.');
    }
}
