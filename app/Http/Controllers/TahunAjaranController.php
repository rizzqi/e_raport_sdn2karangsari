<?php

namespace App\Http\Controllers;

use App\Models\KelasSiswa;
use App\Models\TahunAjaran;
use App\Services\DataTerkaitService;
use App\Services\SalinRombelSemesterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TahunAjaranController extends Controller
{
    public function index(): View
    {
        $tahunAjaranList = TahunAjaran::withCount('kelas')
            ->orderBy('tahun', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $sumberRombelList = $tahunAjaranList
            ->filter(fn (TahunAjaran $ta): bool => $ta->kelas_count > 0)
            ->values();

        return view('tahun_ajaran.index', compact('tahunAjaranList', 'sumberRombelList'));
    }

    public function store(Request $request, SalinRombelSemesterService $salinService): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => 'required|string|max:20', // e.g. 2026/2027
            'semester' => 'required|in:ganjil,genap',
            'aktif' => 'nullable|boolean',
            'salin_dari_tahun_ajaran_id' => 'nullable|integer|exists:tahun_ajaran,id',
            'salin_siswa' => 'nullable|boolean',
        ]);

        $aktif = $request->boolean('aktif');

        if ($aktif) {
            TahunAjaran::query()->update(['aktif' => false]);
        }

        $tahunAjaranBaru = TahunAjaran::create([
            'tahun' => $validated['tahun'],
            'semester' => $validated['semester'],
            'aktif' => $aktif,
        ]);

        $sumberId = $validated['salin_dari_tahun_ajaran_id'] ?? null;
        if ($sumberId) {
            $sumber = TahunAjaran::find($sumberId);
            if ($sumber && $sumber->kelas()->exists()) {
                $summary = $salinService->salinDariPeriode(
                    $sumber,
                    $tahunAjaranBaru,
                    $request->boolean('salin_siswa', true)
                );

                return redirect()->route('tahun-ajaran.index')->with(
                    'success',
                    "Tahun ajaran {$tahunAjaranBaru->nama_lengkap} berhasil ditambahkan beserta {$summary['kelas_dibuat']} rombel dan {$summary['siswa_disalin']} penempatan siswa dari {$sumber->nama_lengkap}."
                );
            }
        }

        return redirect()->route('tahun-ajaran.index')->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function setAktif(TahunAjaran $tahunAjaran): RedirectResponse
    {
        TahunAjaran::query()->update(['aktif' => false]);
        $tahunAjaran->update(['aktif' => true]);

        return redirect()->route('tahun-ajaran.index')->with('success', "Tahun ajaran {$tahunAjaran->nama_lengkap} diaktifkan.");
    }

    public function salinRombel(
        Request $request,
        TahunAjaran $tahunAjaran,
        SalinRombelSemesterService $salinService
    ): RedirectResponse {
        $validated = $request->validate([
            'sumber_tahun_ajaran_id' => [
                'required',
                'integer',
                'exists:tahun_ajaran,id',
                Rule::notIn([$tahunAjaran->id]),
            ],
            'salin_siswa' => 'nullable|boolean',
        ], [
            'sumber_tahun_ajaran_id.required' => 'Pilih periode sumber yang akan disalin rombelnya.',
            'sumber_tahun_ajaran_id.not_in' => 'Periode sumber harus berbeda dengan periode tujuan.',
        ]);

        $sumber = TahunAjaran::findOrFail($validated['sumber_tahun_ajaran_id']);

        if (! $sumber->kelas()->exists()) {
            return redirect()->back()->with(
                'error',
                "Periode sumber {$sumber->nama_lengkap} belum memiliki rombongan belajar untuk disalin."
            );
        }

        $salinSiswa = $request->has('salin_siswa') ? $request->boolean('salin_siswa') : true;
        $summary = $salinService->salinDariPeriode($sumber, $tahunAjaran, $salinSiswa);

        $bagian = [];
        if ($summary['kelas_dibuat'] > 0) {
            $bagian[] = "{$summary['kelas_dibuat']} rombel baru";
        }
        if ($summary['siswa_disalin'] > 0) {
            $bagian[] = "{$summary['siswa_disalin']} penempatan siswa";
        }
        if ($summary['guru_disalin'] > 0) {
            $bagian[] = "{$summary['guru_disalin']} guru pengampu";
        }
        if ($summary['kkm_disalin'] > 0) {
            $bagian[] = "{$summary['kkm_disalin']} KKM mapel";
        }

        if ($bagian === []) {
            return redirect()->back()->with(
                'success',
                "Seluruh rombel dari {$sumber->nama_lengkap} sudah tersedia di {$tahunAjaran->nama_lengkap} (tidak ada data duplikat yang dibuat)."
            );
        }

        $detail = implode(', ', $bagian);

        return redirect()->back()->with(
            'success',
            "Berhasil menyalin {$detail} dari {$sumber->nama_lengkap} ke {$tahunAjaran->nama_lengkap}. Arsip semester lama tetap aman dan nilai semester baru dimulai bersih."
        );
    }

    public function destroy(TahunAjaran $tahunAjaran, DataTerkaitService $dataTerkait): RedirectResponse
    {
        if ($tahunAjaran->aktif) {
            return back()->with('error', 'Tidak dapat menghapus tahun ajaran yang sedang aktif.');
        }

        $kelasSiswaIds = KelasSiswa::whereIn('kelas_id', $tahunAjaran->kelas()->select('id'))->pluck('id');
        $blocking = $dataTerkait->getBlockingLabelsForKelasSiswa($kelasSiswaIds);
        if ($blocking !== []) {
            $detail = implode(', ', $blocking);

            return back()->with('error', "Tahun ajaran {$tahunAjaran->nama_lengkap} tidak dapat dihapus karena masih memiliki data akademik siswa ({$detail}).");
        }

        $tahunAjaran->delete();

        return redirect()->route('tahun-ajaran.index')->with('success', 'Tahun ajaran berhasil dihapus.');
    }
}
