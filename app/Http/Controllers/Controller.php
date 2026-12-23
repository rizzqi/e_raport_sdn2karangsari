<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\KelasSiswa;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;

    protected function ensureKelasSiswaInKelas(Kelas $kelas, KelasSiswa $kelasSiswa): void
    {
        abort_unless((int) $kelasSiswa->kelas_id === (int) $kelas->id, 404);
    }
}
