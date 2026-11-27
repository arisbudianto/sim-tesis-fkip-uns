<?php

namespace App\Domain\Sidang\Models;

use App\Domain\Pembimbing\Models\PengajuanTesis;
use App\Domain\UjianTesis\Models\RevisiDokumen;
use App\Models\User;
use Database\Factories\AktivitasSidangFactory;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AktivitasSidang extends Model
{
    use HasUuids, HasFactory;

    protected static function newFactory()
    {
        return AktivitasSidangFactory::new();
    }

    protected $table = 'aktivitas_sidangs';
    protected $guarded = [];

    protected $casts = [
        'waktu_mulai' => 'datetime',
        'waktu_selesai' => 'datetime',
    ];

    public function pengajuanTesis()
    {
        return $this->belongsTo(PengajuanTesis::class, 'pengajuan_tesis_id');
    }

    public function pengujiSidangs()
    {
        return $this->hasMany(PengujiSidang::class, 'sidang_id');
    }

    public function manajemenNilai()
    {
        return $this->hasOne(ManajemenNilaiSidang::class, 'sidang_id');
    }

    public function revisiDokumen()
    {
        return $this->hasOne(RevisiDokumen::class, 'sidang_id');
    }

    public function komisiTesis()
    {
        return $this->belongsTo(User::class, 'komisi_tesis_id');
    }

    /**
     * Ruangan fisik yang sebenarnya. "TBA" hanyalah placeholder yang diisi
     * sistem bila ruangan dan link Zoom sama-sama kosong, jadi tidak dianggap
     * ruangan: begitu Link Zoom diisi, tempat sidang tampil sebagai Zoom.
     */
    public function ruanganResmi(): ?string
    {
        $r = trim((string) $this->ruangan);

        return ($r === '' || strcasecmp($r, 'TBA') === 0) ? null : $r;
    }

    /** Teks "Tempat" untuk surat/dokumen: ruangan, link Zoom, keduanya, atau TBA. */
    public function tempatLabel(): string
    {
        $ruang = $this->ruanganResmi();
        $zoom = trim((string) $this->link_zoom);

        if ($ruang && $zoom !== '') {
            return $ruang.' (Zoom: '.$zoom.')';
        }
        if ($zoom !== '') {
            return 'Zoom Meeting: '.$zoom;
        }

        return $ruang ?? 'TBA';
    }
}
