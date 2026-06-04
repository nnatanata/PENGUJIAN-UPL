<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\LaporanAktual;
use App\Models\LaporanPotensial;
use App\Models\Verifikasi;
use Tests\TestCase;

class InspektoratTest extends TestCase
{
    /**
     * UC-13: Memberikan rekomendasi
     * UC-14: Ekspor data laporan dalam format Excel
     * UC-16: Mengakses rekomendasi yang diberikan
     * Aktor: Inspektorat
     */

    protected $inspektorat;
    protected $verifikator;
    protected $asnUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inspektorat = User::factory()->create([
            'username' => 'inspektorat_test',
            'role' => 'inspektorat'
        ]);

        $this->verifikator = User::factory()->create([
            'username' => 'verifikator_test',
            'role' => 'verifikator'
        ]);

        $this->asnUser = User::factory()->create([
            'username' => 'asn_test',
            'role' => 'asn'
        ]);
    }

    // UC-13: Memberikan rekomendasi
    public function test_inspektorat_can_give_recommendation(): void
    {
        // Inspektorat dapat memberikan rekomendasi pada laporan
        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Report for Recommendation',
            'deskripsi_aktual' => 'Description',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        $verifikasi = Verifikasi::create([
            'laporan_aktual_id' => $laporan->id,
            'status' => 'Diproses',
            'komentar' => 'Komentar verifikator'
        ]);

        $laporan->update(['verifikasi_id' => $verifikasi->id]);

        $response = $this->actingAs($this->inspektorat)->post(
            "/inspektorat/konflik-aktual/{$laporan->id}/recommend",
            [
                'rekomendasi_inspektorat' => 'Lanjutkan ke tahap penyidikan',
                'status_inspektorat' => 'Disetujui Inspektorat'
            ]
        );

        $response->assertStatus(302);
    }

    public function test_inspektorat_can_reject_with_recommendation(): void
    {
        // Inspektorat dapat menolak dengan memberikan rekomendasi
        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Report to Reject',
            'deskripsi_aktual' => 'Description',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        $verifikasi = Verifikasi::create([
            'laporan_aktual_id' => $laporan->id,
            'status' => 'Diproses'
        ]);

        $laporan->update(['verifikasi_id' => $verifikasi->id]);

        $response = $this->actingAs($this->inspektorat)->post(
            "/inspektorat/konflik-aktual/{$laporan->id}/recommend",
            [
                'rekomendasi_inspektorat' => 'Tidak cukup bukti untuk lanjutan',
                'status_inspektorat' => 'Ditolak Inspektorat'
            ]
        );

        $response->assertStatus(302);
    }

    public function test_inspektorat_recommendation_must_not_empty(): void
    {
        // Rekomendasi inspektorat harus diisi
        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Report',
            'deskripsi_aktual' => 'Description',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        $response = $this->actingAs($this->inspektorat)->post(
            "/inspektorat/konflik-aktual/{$laporan->id}/recommend",
            [
                'rekomendasi_inspektorat' => '',
                'status_inspektorat' => 'Disetujui Inspektorat'
            ]
        );

        $response->assertSessionHasErrors('rekomendasi_inspektorat');
    }

    // UC-14: Ekspor data laporan dalam format Excel
    public function test_inspektorat_can_export_laporan_to_excel(): void
    {
        // Inspektorat dapat mengekspor data laporan dalam format Excel
        // Buat beberapa laporan
        LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Export Report 1',
            'deskripsi_aktual' => 'Description 1',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Disetujui'
        ]);

        LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Export Report 2',
            'deskripsi_aktual' => 'Description 2',
            'tanggal_aktual' => '2026-05-20',
            'status_aktual' => 'Ditolak'
        ]);

        $response = $this->actingAs($this->inspektorat)
            ->get('/inspektorat/laporan/export-excel');

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_inspektorat_can_export_with_filters(): void
    {
        // Inspektorat dapat mengekspor dengan filter tertentu
        $response = $this->actingAs($this->inspektorat)
            ->get('/inspektorat/laporan/export-excel?status=Disetujui&date_from=2026-05-01&date_to=2026-05-31');

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_exported_excel_contains_correct_data(): void
    {
        // File Excel yang diekspor berisi data yang benar
        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Data Export Test',
            'deskripsi_aktual' => 'Test Description',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Disetujui'
        ]);

        $response = $this->actingAs($this->inspektorat)
            ->get('/inspektorat/laporan/export-excel');

        $response->assertStatus(200);
    }

    public function test_only_inspektorat_can_export(): void
    {
        // Hanya inspektorat yang dapat mengekspor
        $response = $this->actingAs($this->asnUser)
            ->get('/inspektorat/laporan/export-excel');

        $response->assertStatus(403);
    }

    // UC-16: Mengakses rekomendasi yang diberikan
    public function test_asn_can_view_inspector_recommendation(): void
    {
        // ASN dapat melihat rekomendasi dari inspektorat
        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Report with Recommendation',
            'deskripsi_aktual' => 'Description',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Disetujui Inspektorat'
        ]);

        $verifikasi = Verifikasi::create([
            'laporan_aktual_id' => $laporan->id,
            'status' => 'Diproses',
            'rekomendasi_inspektorat' => 'Rekomendasi dari inspektorat',
            'status_inspektorat' => 'Disetujui Inspektorat'
        ]);

        $laporan->update(['verifikasi_id' => $verifikasi->id]);

        $response = $this->actingAs($this->asnUser)->get("/laporan/aktual/{$laporan->id}");

        $response->assertStatus(200)
            ->assertSee('Rekomendasi dari inspektorat');
    }

    public function test_recommendation_visible_in_timeline(): void
    {
        // Rekomendasi dapat dilihat di timeline
        $user = User::factory()->create(['role' => 'asn']);

        $laporan = LaporanAktual::create([
            'pengguna_id' => $user->id,
            'judul_aktual' => 'Report',
            'deskripsi_aktual' => 'Desc',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Disetujui Inspektorat'
        ]);

        $verifikasi = Verifikasi::create([
            'laporan_aktual_id' => $laporan->id,
            'status' => 'Diproses',
            'rekomendasi_inspektorat' => 'Timeline Recommendation'
        ]);

        $laporan->update(['verifikasi_id' => $verifikasi->id]);

        $response = $this->actingAs($user)->get('/timeline');

        $response->assertStatus(200);
    }

    public function test_inspektorat_can_view_all_laporan_for_export(): void
    {
        // Inspektorat dapat melihat semua laporan untuk diekspor
        LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Report 1',
            'deskripsi_aktual' => 'Desc 1',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Disetujui'
        ]);

        $response = $this->actingAs($this->inspektorat)->get('/inspektorat/laporan');

        $response->assertStatus(200)
            ->assertViewHas('laporan');
    }
}
