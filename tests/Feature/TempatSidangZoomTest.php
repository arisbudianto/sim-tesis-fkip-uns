<?php

namespace Tests\Feature;

use App\Domain\Sidang\Models\AktivitasSidang;
use Tests\TestCase;

/** "TBA" hanya placeholder: begitu Link Zoom diisi, Tempat pada dokumen = Zoom. */
class TempatSidangZoomTest extends TestCase
{
    private function sidang(?string $ruangan, ?string $zoom): AktivitasSidang
    {
        return new AktivitasSidang(['ruangan' => $ruangan, 'link_zoom' => $zoom]);
    }

    public function test_tba_dengan_link_zoom_tampil_sebagai_zoom(): void
    {
        $s = $this->sidang('TBA', 'https://zoom.us/j/123?pwd=abc');

        $this->assertNull($s->ruanganResmi());
        $this->assertSame('Zoom Meeting: https://zoom.us/j/123?pwd=abc', $s->tempatLabel());
    }

    public function test_tanpa_ruangan_dan_zoom_tetap_tba(): void
    {
        $this->assertSame('TBA', $this->sidang('TBA', null)->tempatLabel());
        $this->assertSame('TBA', $this->sidang(null, '')->tempatLabel());
        $this->assertSame('TBA', $this->sidang('tba', null)->tempatLabel());
    }

    public function test_ruangan_saja_dan_ruangan_plus_zoom(): void
    {
        $this->assertSame('Ruang Sidang FKIP', $this->sidang('Ruang Sidang FKIP', null)->tempatLabel());
        $this->assertSame('Ruang A (Zoom: https://zoom.us/j/9)', $this->sidang('Ruang A', 'https://zoom.us/j/9')->tempatLabel());
    }
}
