<?php

namespace Tests\Feature;

use App\Domain\Pembimbing\Models\PengajuanTesis;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UbahJudulMahasiswaTest extends TestCase
{
    use RefreshDatabase;

    private function payload(User $mhs, array $extra = []): array
    {
        return array_merge([
            'name' => $mhs->name,
            'identifier' => $mhs->identifier,
            'email' => $mhs->email,
            'nomor_wa' => $mhs->nomor_wa,
        ], $extra);
    }

    /** @dataProvider peranBerwenang */
    public function test_komisi_tesis_dan_admin_prodi_dapat_mengubah_judul_di_semua_tahap(string $role): void
    {
        $mhs = User::factory()->mahasiswa()->create();
        $p = PengajuanTesis::factory()->create(['mahasiswa_id' => $mhs->id, 'judul_tesis' => 'Judul Lama', 'status_tahap' => 'tahap_3_semhas']);

        $aktor = User::factory()->create(['role' => $role]);
        $this->actingAs($aktor)
            ->put(route('pengguna.update', $mhs), $this->payload($mhs, ['judul_tesis' => '  Judul   Baru  yang Diperbaiki ']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Judul Baru yang Diperbaiki', $p->fresh()->judul_tesis);
        $this->assertSame('tahap_3_semhas', $p->fresh()->status_tahap);
        $this->assertTrue(AuditLog::where('action', 'pengajuan.ubahJudul')->exists());
    }

    public static function peranBerwenang(): array
    {
        return ['komisi_tesis' => ['komisi_tesis'], 'admin_prodi' => ['admin_prodi']];
    }

    public function test_kaprodi_tidak_dapat_mengubah_judul_lewat_form_ini(): void
    {
        $mhs = User::factory()->mahasiswa()->create();
        $p = PengajuanTesis::factory()->create(['mahasiswa_id' => $mhs->id, 'judul_tesis' => 'Judul Lama']);

        $this->actingAs(User::factory()->create(['role' => 'kaprodi']))
            ->put(route('pengguna.update', $mhs), $this->payload($mhs, ['judul_tesis' => 'Judul Kaprodi']));

        $this->assertSame('Judul Lama', $p->fresh()->judul_tesis);
    }

    public function test_judul_kosong_ditolak(): void
    {
        $mhs = User::factory()->mahasiswa()->create();
        $p = PengajuanTesis::factory()->create(['mahasiswa_id' => $mhs->id, 'judul_tesis' => 'Judul Lama']);

        $this->actingAs(User::factory()->create(['role' => 'komisi_tesis']))
            ->put(route('pengguna.update', $mhs), $this->payload($mhs, ['judul_tesis' => '']))
            ->assertSessionHasErrors('judul_tesis');
        $this->assertSame('Judul Lama', $p->fresh()->judul_tesis);
    }

    public function test_edit_tanpa_field_judul_tidak_mengubah_judul(): void
    {
        $mhs = User::factory()->mahasiswa()->create();
        $p = PengajuanTesis::factory()->create(['mahasiswa_id' => $mhs->id, 'judul_tesis' => 'Judul Lama']);

        $this->actingAs(User::factory()->create(['role' => 'admin_prodi']))
            ->put(route('pengguna.update', $mhs), $this->payload($mhs, ['name' => 'Nama Baru']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Judul Lama', $p->fresh()->judul_tesis);
        $this->assertSame('Nama Baru', $mhs->fresh()->name);
    }

    public function test_mahasiswa_tanpa_pengajuan_tetap_bisa_disimpan(): void
    {
        $mhs = User::factory()->mahasiswa()->create();

        $this->actingAs(User::factory()->create(['role' => 'komisi_tesis']))
            ->put(route('pengguna.update', $mhs), $this->payload($mhs, ['judul_tesis' => 'Judul Tanpa Pengajuan']))
            ->assertSessionHasNoErrors();

        $this->assertSame(0, PengajuanTesis::where('mahasiswa_id', $mhs->id)->count());
    }
}
