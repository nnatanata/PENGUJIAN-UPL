<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    /**
     * UC-03: Mengakses dashboard
     * Aktor: ASN, Verifikator
     */

    public function test_asn_dashboard_accessible_after_login(): void
    {
        // ASN dapat mengakses dashboard setelah login
        $user = User::factory()->create([
            'username' => 'asn_test',
            'password' => bcrypt('password123'),
            'role' => 'asn'
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200)
            ->assertViewIs('user.dashboard');
    }

    public function test_asn_dashboard_shows_report_statistics(): void
    {
        // Dashboard ASN menampilkan statistik laporan
        $user = User::factory()->create([
            'username' => 'asn_stats',
            'role' => 'asn'
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200)
            ->assertViewHas(['diproses', 'diterima', 'ditolak']);
    }

    public function test_verifikator_dashboard_accessible_after_login(): void
    {
        // Verifikator dapat mengakses dashboard setelah login
        $user = User::factory()->create([
            'username' => 'verifikator_test',
            'password' => bcrypt('password123'),
            'role' => 'verifikator'
        ]);

        $response = $this->actingAs($user)->get('/verifikator/dashboard');

        $response->assertStatus(200)
            ->assertViewIs('verifikator.dashboard');
    }

    public function test_verifikator_dashboard_shows_pending_reports(): void
    {
        // Dashboard Verifikator menampilkan laporan yang perlu diverifikasi
        $user = User::factory()->create([
            'username' => 'verifikator_pending',
            'role' => 'verifikator'
        ]);

        $response = $this->actingAs($user)->get('/verifikator/dashboard');

        $response->assertStatus(200)
            ->assertViewHas(['laporan_diproses', 'laporan_ditolak', 'laporan_disetujui']);
    }

    public function test_inspektorat_dashboard_accessible_after_login(): void
    {
        // Inspektorat dapat mengakses dashboard setelah login
        $user = User::factory()->create([
            'username' => 'inspektorat_test',
            'password' => bcrypt('password123'),
            'role' => 'inspektorat'
        ]);

        $response = $this->actingAs($user)->get('/inspektorat/dashboard');

        $response->assertStatus(200)
            ->assertViewIs('inspektorat.dashboard');
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        // User yang belum login tidak dapat mengakses dashboard
        $response = $this->get('/dashboard');

        $response->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_verifikator_dashboard(): void
    {
        // User yang belum login tidak dapat mengakses dashboard verifikator
        $response = $this->get('/verifikator/dashboard');

        $response->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_inspektorat_dashboard(): void
    {
        // User yang belum login tidak dapat mengakses dashboard inspektorat
        $response = $this->get('/inspektorat/dashboard');

        $response->assertRedirect(route('login'));
    }
}
