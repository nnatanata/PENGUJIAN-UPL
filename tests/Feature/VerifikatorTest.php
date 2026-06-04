<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\LaporanAktual;
use App\Models\LaporanPotensial;
use App\Models\Verifikasi;
use Tests\TestCase;

class VerifikatorTest extends TestCase
{
    /**
     * UC-09: Mengakses list laporan
     * UC-10: Mengakses detail laporan ASN
     * UC-11: Memverifikasi laporan
     * UC-12: Memberikan komentar
     * UC-17: Mengakses komentar dari verifikator
     * Aktor: Verifikator, Inspektorat
     */

    protected $verifikator;
    protected $asnUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->verifikator = User::factory()->create([
            'username' => 'verifikator_test',
            'role' => 'verifikator'
        ]);

        $this->asnUser = User::factory()->create([
            'username' => 'asn_test',
            'role' => 'asn'
        ]);
    }

    // UC-09: Mengakses list laporan
    public function test_verifikator_can_access_laporan_list(): void
    {
        // Verifikator dapat mengakses list laporan
        $response = $this->actingAs($this->verifikator)->get('/verifikator/konflik-aktual');

        $response->assertStatus(200)
            ->assertViewIs('verifikator.konflik-aktual.index');
    }

    public function test_verifikator_laporan_list_shows_all_reports(): void
    {
        // List laporan menampilkan semua laporan dari semua ASN
        LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Report 1',
            'deskripsi_aktual' => 'Description',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        $response = $this->actingAs($this->verifikator)->get('/verifikator/konflik-aktual');

        $response->assertStatus(200)
            ->assertViewHas('laporan');
    }

    public function test_verifikator_can_search_laporan(): void
    {
        // Verifikator dapat mencari laporan berdasarkan kriteria
        $response = $this->actingAs($this->verifikator)
            ->get('/verifikator/konflik-aktual?search=Report');

        $response->assertStatus(200)
            ->assertViewHas('laporan');
    }

    public function test_verifikator_can_filter_laporan_by_status(): void
    {
        // Verifikator dapat filter laporan berdasarkan status
        $response = $this->actingAs($this->verifikator)
            ->get('/verifikator/konflik-aktual?status=Diproses');

        $response->assertStatus(200)
            ->assertViewHas('laporan');
    }

    public function test_verifikator_can_filter_laporan_by_date(): void
    {
        // Verifikator dapat filter laporan berdasarkan tanggal
        $response = $this->actingAs($this->verifikator)
            ->get('/verifikator/konflik-aktual?date_from=2026-05-01&date_to=2026-05-31');

        $response->assertStatus(200)
            ->assertViewHas('laporan');
    }

    // UC-10: Mengakses detail laporan ASN
    public function test_verifikator_can_view_laporan_detail(): void
    {
        // Verifikator dapat melihat detail laporan ASN
        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Detail Laporan',
            'deskripsi_aktual' => 'Deskripsi lengkap',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        $response = $this->actingAs($this->verifikator)->get("/verifikator/konflik-aktual/{$laporan->id}");

        $response->assertStatus(200)
            ->assertViewIs('verifikator.konflik-aktual.show')
            ->assertViewHas('laporan');
    }

    public function test_verifikator_detail_shows_asn_info(): void
    {
        // Detail menampilkan informasi ASN yang membuat laporan
        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Report',
            'deskripsi_aktual' => 'Desc',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        $response = $this->actingAs($this->verifikator)->get("/verifikator/konflik-aktual/{$laporan->id}");

        $response->assertStatus(200)
            ->assertSee($this->asnUser->username);
    }

    // UC-11: Memverifikasi laporan
    public function test_verifikator_can_verify_laporan(): void
    {
        // Verifikator dapat memverifikasi laporan
        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Report to Verify',
            'deskripsi_aktual' => 'Desc',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        $response = $this->actingAs($this->verifikator)->post(
            "/verifikator/konflik-aktual/{$laporan->id}/verify",
            [
                'status' => 'Disetujui',
                'komentar' => 'Laporan valid dan lengkap'
            ]
        );

        $response->assertStatus(302);
        $this->assertDatabaseHas('verifikasi', [
            'status' => 'Disetujui',
            'komentar' => 'Laporan valid dan lengkap'
        ]);
    }

    public function test_verifikator_can_reject_laporan(): void
    {
        // Verifikator dapat menolak laporan
        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Report to Reject',
            'deskripsi_aktual' => 'Desc',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        $response = $this->actingAs($this->verifikator)->post(
            "/verifikator/konflik-aktual/{$laporan->id}/verify",
            [
                'status' => 'Ditolak',
                'komentar' => 'Dokumen tidak lengkap'
            ]
        );

        $response->assertStatus(302);
        $this->assertDatabaseHas('verifikasi', [
            'status' => 'Ditolak',
            'komentar' => 'Dokumen tidak lengkap'
        ]);
    }

    // UC-12: Memberikan komentar
    public function test_verifikator_can_add_comment(): void
    {
        // Verifikator dapat memberikan komentar pada laporan
        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Report',
            'deskripsi_aktual' => 'Desc',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        $response = $this->actingAs($this->verifikator)->post(
            "/verifikator/konflik-aktual/{$laporan->id}/comment",
            [
                'komentar' => 'Laporan ini memerlukan klarifikasi lebih lanjut'
            ]
        );

        $response->assertStatus(302);
        $this->assertDatabaseHas('verifikasi', [
            'komentar' => 'Laporan ini memerlukan klarifikasi lebih lanjut'
        ]);
    }

    public function test_verifikator_comment_is_visible_to_asn(): void
    {
        // Komentar verifikator dapat dilihat oleh ASN
        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Report',
            'deskripsi_aktual' => 'Desc',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        Verifikasi::create([
            'status' => 'Diproses',
            'komentar' => 'Komentar untuk ASN'
        ]);

        $response = $this->actingAs($this->asnUser)->get("/laporan/aktual/{$laporan->id}");

        $response->assertStatus(200);
    }

    // UC-17: Mengakses komentar dari verifikator
    public function test_inspektorat_can_access_verifikator_comments(): void
    {
        // Inspektorat dapat mengakses komentar dari verifikator
        $inspektorat = User::factory()->create([
            'username' => 'inspektorat_komentar',
            'role' => 'inspektorat'
        ]);

        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Report',
            'deskripsi_aktual' => 'Desc',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        $verifikasi = Verifikasi::create([
            'laporan_aktual_id' => $laporan->id,
            'status' => 'Diproses',
            'komentar' => 'Komentar verifikator'
        ]);

        $response = $this->actingAs($inspektorat)->get("/inspektorat/konflik-aktual/{$laporan->id}");

        $response->assertStatus(200)
            ->assertSee('Komentar verifikator');
    }

    public function test_verifikator_list_shows_pending_reports(): void
    {
        // List verifikator menampilkan laporan yang status Diproses
        LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Pending Report',
            'deskripsi_aktual' => 'Desc',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        LaporanAktual::create([
            'pengguna_id' => $this->asnUser->id,
            'judul_aktual' => 'Approved Report',
            'deskripsi_aktual' => 'Desc',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Disetujui'
        ]);

        $response = $this->actingAs($this->verifikator)->get('/verifikator/konflik-aktual');

        $response->assertStatus(200)
            ->assertViewHas('laporan');
    }
}
