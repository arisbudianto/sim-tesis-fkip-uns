<?php

namespace Tests\Feature;

use App\Domain\Pembimbing\Models\PengajuanTesis;
use App\Domain\StateEngine\Services\LifecycleStateMachine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kaprodi & Komisi Tesis boleh dipilih/ditetapkan sebagai pembimbing tesis. */
class PembimbingKaprodiKomisiTest extends TestCase
{
    use RefreshDatabase;

    public function test_kaprodi_dan_komisi_masuk_daftar_calon_pembimbing_tapi_admin_prodi_tidak(): void
    {
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'kuota_bimbingan_maks' => 0]);
        $komisi = User::factory()->komisiTesis()->create(['kuota_bimbingan_maks' => 0]);
        $dosen = User::factory()->dosen()->create();
        $admin = User::factory()->create(['role' => 'admin_prodi']);
        $adminMerangkapDosen = User::factory()->create(['role' => 'admin_prodi']);
        $adminMerangkapDosen->assignRole('dosen');

        $ids = User::calonPembimbing()->pluck('id')->all();

        $this->assertContains($kaprodi->id, $ids);
        $this->assertContains($komisi->id, $ids);
        $this->assertContains($dosen->id, $ids);
        $this->assertContains($adminMerangkapDosen->id, $ids);
        $this->assertNotContains($admin->id, $ids);
    }

    public function test_kaprodi_dan_komisi_dapat_ditetapkan_sebagai_pembimbing_meski_kuota_akun_nol(): void
    {
        $komisi = User::factory()->komisiTesis()->create(['kuota_bimbingan_maks' => 0]);
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'kuota_bimbingan_maks' => 0]);
        $tesis = PengajuanTesis::factory()->create();

        $this->assertSame(8, $kaprodi->kuotaEfektif());

        LifecycleStateMachine::tetapkanPembimbing($tesis, $kaprodi->id, $komisi->id, 'SK/TEST/010', now()->toDateString(), $komisi);

        $tesis->refresh();
        $this->assertSame($kaprodi->id, $tesis->pembimbing_1_id);
        $this->assertSame($komisi->id, $tesis->pembimbing_2_id);
    }

    public function test_dosen_dengan_kuota_nol_tetap_ditolak(): void
    {
        $komisi = User::factory()->komisiTesis()->create();
        $dosenNol = User::factory()->dosen()->create(['kuota_bimbingan_maks' => 0]);
        $p2 = User::factory()->dosen()->create();
        $tesis = PengajuanTesis::factory()->create();

        $this->assertSame(0, $dosenNol->kuotaEfektif());
        $this->expectExceptionMessage('Pembimbing 1 melebihi kuota bimbingan!');

        LifecycleStateMachine::tetapkanPembimbing($tesis, $dosenNol->id, $p2->id, 'SK/TEST/011', now()->toDateString(), $komisi);
    }

    public function test_kuota_kaprodi_tetap_dihitung_penuh_bila_sudah_membimbing_delapan(): void
    {
        $komisi = User::factory()->komisiTesis()->create();
        $kaprodi = User::factory()->create(['role' => 'kaprodi', 'kuota_bimbingan_maks' => 0]);
        $p2 = User::factory()->dosen()->create();
        PengajuanTesis::factory()->count(8)->create(['pembimbing_1_id' => $kaprodi->id, 'status_tahap' => 'tahap_2_sempro']);
        $tesis = PengajuanTesis::factory()->create();

        $this->expectExceptionMessage('Pembimbing 1 melebihi kuota bimbingan!');

        LifecycleStateMachine::tetapkanPembimbing($tesis, $kaprodi->id, $p2->id, 'SK/TEST/012', now()->toDateString(), $komisi);
    }

    public function test_dashboard_komisi_menampilkan_kaprodi_pada_daftar_kuota(): void
    {
        $komisi = User::factory()->komisiTesis()->create();
        User::factory()->create(['role' => 'kaprodi', 'name' => 'Kaprodi Kuota Test']);

        $this->actingAs($komisi)->get(route('dashboard'))->assertOk()->assertSee('Kaprodi Kuota Test');
    }
}
