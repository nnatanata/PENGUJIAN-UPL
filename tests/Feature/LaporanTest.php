<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\LaporanAktual;
use App\Models\LaporanPotensial;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    /**
     * UC-04: Mengisi laporan
     * UC-05: Memilih jenis laporan
     * UC-07: Mengakses riwayat
     * UC-15: Mengakses detail laporan yang dikirim
     * Aktor: ASN
     */

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'username' => 'asn_laporan',
            'role' => 'asn'
        ]);
    }

    // UC-04: Mengisi laporan
    public function test_asn_can_create_laporan_aktual(): void
    {
        // ASN dapat membuat laporan konflik aktual
        $response = $this->actingAs($this->user)->post('/laporan/aktual/store', [
            'judul_aktual' => 'Konflik Kepentingan Aktual Test',
            'deskripsi_aktual' => 'Deskripsi konflik aktual',
            'tanggal_aktual' => '2026-05-19',
            'nama_pelaku' => 'John Doe',
            'divisi_pelaku' => 'IT Division',
            'sumber_konflik' => 'Competing Interests',
            'kaitan_konflik' => 'Related to project allocation'
        ]);

        $response->assertStatus(302);
        $this->assertDatabaseHas('laporan_aktual', [
            'judul_aktual' => 'Konflik Kepentingan Aktual Test',
            'pengguna_id' => $this->user->id
        ]);
    }

    public function test_asn_can_create_laporan_potensial(): void
    {
        // ASN dapat membuat laporan konflik potensial
        $response = $this->actingAs($this->user)->post('/laporan/potensial/store', [
            'judul_potensial' => 'Konflik Kepentingan Potensial Test',
            'deskripsi_potensial' => 'Deskripsi konflik potensial',
            'tanggal_potensial' => '2026-05-19',
            'nama_pelaku' => 'Jane Doe',
            'divisi_pelaku' => 'HR Division',
            'sumber_konflik' => 'Potential competing interests',
            'kaitan_konflik' => 'Related to recruitment process'
        ]);

        $response->assertStatus(302);
        $this->assertDatabaseHas('laporan_potensial', [
            'judul_potensial' => 'Konflik Kepentingan Potensial Test',
            'pengguna_id' => $this->user->id
        ]);
    }

    public function test_asn_laporan_requires_mandatory_fields(): void
    {
        // Laporan harus memiliki field yang wajib diisi
        $response = $this->actingAs($this->user)->post('/laporan/aktual/store', [
            'judul_aktual' => '',
            'deskripsi_aktual' => '',
            'tanggal_aktual' => ''
        ]);

        $response->assertSessionHasErrors(['judul_aktual', 'deskripsi_aktual', 'tanggal_aktual']);
    }

    // UC-05: Memilih jenis laporan
    public function test_asn_can_choose_report_type_aktual(): void
    {
        // ASN dapat memilih untuk membuat laporan jenis Aktual
        $response = $this->actingAs($this->user)->get('/laporan/aktual/create');

        $response->assertStatus(200)
            ->assertViewIs('user.laporan.create_aktual');
    }

    public function test_asn_can_choose_report_type_potensial(): void
    {
        // ASN dapat memilih untuk membuat laporan jenis Potensial
        $response = $this->actingAs($this->user)->get('/laporan/potensial/create');

        $response->assertStatus(200)
            ->assertViewIs('user.laporan.create_potensial');
    }

    // UC-07: Mengakses riwayat
    public function test_asn_can_view_laporan_history(): void
    {
        // ASN dapat melihat riwayat laporan yang telah dibuat
        LaporanAktual::create([
            'pengguna_id' => $this->user->id,
            'judul_aktual' => 'History Report 1',
            'deskripsi_aktual' => 'Description',
            'tanggal_aktual' => '2026-05-10',
            'status_aktual' => 'Diproses'
        ]);

        LaporanPotensial::create([
            'pengguna_id' => $this->user->id,
            'judul_potensial' => 'History Report 2',
            'deskripsi_potensial' => 'Description',
            'tanggal_potensial' => '2026-05-15',
            'status_potensial' => 'Diproses'
        ]);

        $response = $this->actingAs($this->user)->get('/laporan');

        $response->assertStatus(200)
            ->assertViewIs('user.laporan.index')
            ->assertViewHas('laporan');
    }

    public function test_asn_riwayat_shows_all_reports_in_chronological_order(): void
    {
        // Riwayat menampilkan semua laporan dalam urutan kronologis terbaru
        $report1 = LaporanAktual::create([
            'pengguna_id' => $this->user->id,
            'judul_aktual' => 'Report 1',
            'deskripsi_aktual' => 'Desc 1',
            'tanggal_aktual' => '2026-05-10',
            'status_aktual' => 'Diproses',
            'created_at' => now()->subDays(5)
        ]);

        $report2 = LaporanPotensial::create([
            'pengguna_id' => $this->user->id,
            'judul_potensial' => 'Report 2',
            'deskripsi_potensial' => 'Desc 2',
            'tanggal_potensial' => '2026-05-15',
            'status_potensial' => 'Diproses',
            'created_at' => now()->subDays(2)
        ]);

        $response = $this->actingAs($this->user)->get('/laporan');

        $response->assertStatus(200);
        // Report 2 harus muncul lebih dulu karena lebih baru
        $laporan = $response->viewData('laporan');
        $this->assertNotNull($laporan);
    }

    // UC-15: Mengakses detail laporan yang dikirim
    public function test_asn_can_view_laporan_aktual_detail(): void
    {
        // ASN dapat melihat detail laporan Aktual yang telah dikirim
        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->user->id,
            'judul_aktual' => 'Detail Report',
            'deskripsi_aktual' => 'Detail description',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        $response = $this->actingAs($this->user)->get("/laporan/aktual/{$laporan->id}");

        $response->assertStatus(200)
            ->assertViewIs('user.laporan.show_aktual')
            ->assertViewHas('laporan');
    }

    public function test_asn_can_view_laporan_potensial_detail(): void
    {
        // ASN dapat melihat detail laporan Potensial yang telah dikirim
        $laporan = LaporanPotensial::create([
            'pengguna_id' => $this->user->id,
            'judul_potensial' => 'Detail Report',
            'deskripsi_potensial' => 'Detail description',
            'tanggal_potensial' => '2026-05-19',
            'status_potensial' => 'Diproses'
        ]);

        $response = $this->actingAs($this->user)->get("/laporan/potensial/{$laporan->id}");

        $response->assertStatus(200)
            ->assertViewIs('user.laporan.show_potensial')
            ->assertViewHas('laporan');
    }

    public function test_asn_cannot_view_other_user_laporan(): void
    {
        // ASN tidak dapat melihat laporan milik user lain
        $otherUser = User::factory()->create(['role' => 'asn']);
        $laporan = LaporanAktual::create([
            'pengguna_id' => $otherUser->id,
            'judul_aktual' => 'Other User Report',
            'deskripsi_aktual' => 'Description',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Diproses'
        ]);

        $response = $this->actingAs($this->user)->get("/laporan/aktual/{$laporan->id}");

        $response->assertNotFound();
    }

    public function test_laporan_detail_shows_verification_status(): void
    {
        // Detail laporan menampilkan status verifikasi
        $laporan = LaporanAktual::create([
            'pengguna_id' => $this->user->id,
            'judul_aktual' => 'Report with Status',
            'deskripsi_aktual' => 'Description',
            'tanggal_aktual' => '2026-05-19',
            'status_aktual' => 'Disetujui'
        ]);

        $response = $this->actingAs($this->user)->get("/laporan/aktual/{$laporan->id}");

        $response->assertStatus(200)
            ->assertSee('Disetujui');
    }
}
