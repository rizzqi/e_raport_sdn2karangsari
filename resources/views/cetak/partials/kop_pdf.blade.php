@php
    $logoKiriPath = $sekolah->logo ? public_path('storage/' . $sekolah->logo) : null;
    if (!$logoKiriPath || !file_exists($logoKiriPath)) {
        $logoKiriPath = $sekolah->logo ? storage_path('app/public/' . $sekolah->logo) : null;
    }
    $logoKananPath = $sekolah->logo_kanan ? public_path('storage/' . $sekolah->logo_kanan) : null;
    if (!$logoKananPath || !file_exists($logoKananPath)) {
        $logoKananPath = $sekolah->logo_kanan ? storage_path('app/public/' . $sekolah->logo_kanan) : null;
    }
    $ttdPath = $sekolah->ttd ? public_path('storage/' . $sekolah->ttd) : null;
    if (!$ttdPath || !file_exists($ttdPath)) {
        $ttdPath = $sekolah->ttd ? storage_path('app/public/' . $sekolah->ttd) : null;
    }
@endphp
<table style="width: 100%; border-collapse: collapse; border-bottom: 3px double #000; padding-bottom: 6px; margin-bottom: 10px;">
    <tr>
        <td style="width: 13%; text-align: left; vertical-align: middle;">
            @if($logoKiriPath && file_exists($logoKiriPath))
                <img src="{{ $logoKiriPath }}" style="max-height: 82px; max-width: 82px;" alt="Logo Pemda">
            @endif
        </td>
        <td style="width: 74%; text-align: center; vertical-align: middle;">
            <div style="font-size: 12pt; line-height: 1.2; font-weight: bold; text-transform: uppercase;">{{ $sekolah->pemda ?? 'PEMERINTAH KABUPATEN BANYUWANGI' }}</div>
            <div style="font-size: 12pt; line-height: 1.2; font-weight: bold; text-transform: uppercase;">{{ $sekolah->dinas ?? 'DINAS PENDIDIKAN' }}</div>
            <div style="font-size: 15.5pt; line-height: 1.15; font-weight: bold; text-transform: uppercase; margin: 2px 0;">{{ $sekolah->nama ?? 'SD NEGERI 2 KARANGSARI' }}</div>
            <div style="font-size: 9pt; line-height: 1.25; font-style: italic; color: #333;">{{ $sekolah->alamat ?? 'Jl. Karangsari No. 12, Sempu, Banyuwangi' }}</div>
            @if($sekolah->kontak)
                <div style="font-size: 8.5pt; color: #444;">{{ $sekolah->kontak }}</div>
            @endif
        </td>
        <td style="width: 13%; text-align: right; vertical-align: middle;">
            @if($logoKananPath && file_exists($logoKananPath))
                <img src="{{ $logoKananPath }}" style="max-height: 82px; max-width: 82px;" alt="Logo Sekolah">
            @endif
        </td>
    </tr>
</table>

