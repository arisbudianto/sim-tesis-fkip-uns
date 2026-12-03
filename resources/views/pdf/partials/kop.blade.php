@php
    // $kopAsset memungkinkan tiap jenis dokumen memakai gambar kop surat
    // sendiri (mis. 'kop-undangan' untuk Undangan, dengan desain resmi UNS
    // lengkap warna kuning-biru) tanpa mengubah kop dokumen lain yang masih
    // memakai kop generik 'kop-fkip-pgv'.
    $namaAsetKop = $kopAsset ?? 'kop-fkip-pgv';
    $kopPath = public_path("assets/{$namaAsetKop}.png");
    if (!file_exists($kopPath)) {
        $kopPath = public_path("assets/{$namaAsetKop}.jpg");
    }
    $kopBase64 = file_exists($kopPath) ? base64_encode(file_get_contents($kopPath)) : null;
@endphp

@if($kopBase64)
    <div style="text-align:center; margin:0 0 6px 0;">
        <img src="data:image/png;base64,{{ $kopBase64 }}" alt="Kop FKIP PGV" style="width:100%; max-width:720px;">
    </div>
@else
    <div class="kop-text" style="text-align:center;">
        <p class="unit-name">Fakultas Keguruan dan Ilmu Pendidikan</p>
        <p class="prodi-name">Program Studi Magister Pendidikan Guru Vokasi</p>
    </div>
@endif
<div class="kop-line"></div>
