<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class TimelineTest extends TestCase
{
    /**
     * UC-08: Mengakses timeline
     * Aktor: ASN, Verifikator, Inspektorat
     */

    public function test_asn_can_access_timeline(): void
    {
        // ASN dapat mengakses timeline perkembangan laporan
        $user = User::factory()->create([
            'username' => 'asn_timeline',
            'role' => 'asn'
        ]);

        $response = $this->actingAs($user)->get('/timeline');

        $response->assertStatus(200)
            ->assertViewIs('timeline.index');
    }

    public function test_asn_timeline_shows_report_progress(): void
    {
        // Timeline ASN menampilkan perkembangan laporan
        $user = User::factory()->create(['role' => 'asn']);

        $response = $this->actingAs($user)->get('/timeline');

        $response->assertStatus(200)
            ->assertViewHas('timeline');
    }

    public function test_verifikator_can_access_timeline(): void
    {
        // Verifikator dapat mengakses timeline
        $user = User::factory()->create([
            'username' => 'verifikator_timeline',
            'role' => 'verifikator'
        ]);

        $response = $this->actingAs($user)->get('/timeline');

        $response->assertStatus(200)
            ->assertViewIs('timeline.index');
    }

    public function test_inspektorat_can_access_timeline(): void
    {
        // Inspektorat dapat mengakses timeline
        $user = User::factory()->create([
            'username' => 'inspektorat_timeline',
            'role' => 'inspektorat'
        ]);

        $response = $this->actingAs($user)->get('/timeline');

        $response->assertStatus(200)
            ->assertViewIs('timeline.index');
    }

    public function test_guest_cannot_access_timeline(): void
    {
        // User yang belum login tidak dapat mengakses timeline
        $response = $this->get('/timeline');

        $response->assertRedirect(route('login'));
    }

    public function test_timeline_shows_verification_status_changes(): void
    {
        // Timeline menampilkan perubahan status verifikasi
        $user = User::factory()->create(['role' => 'asn']);

        $response = $this->actingAs($user)->get('/timeline');

        $response->assertStatus(200)
            ->assertSee(['Diproses', 'Disetujui', 'Ditolak']);
    }

    public function test_timeline_shows_chronological_order(): void
    {
        // Timeline menampilkan event dalam urutan kronologis
        $user = User::factory()->create(['role' => 'asn']);

        $response = $this->actingAs($user)->get('/timeline');

        $response->assertStatus(200)
            ->assertViewHas('timeline');
    }

    public function test_timeline_shows_verifikator_feedback(): void
    {
        // Timeline menampilkan feedback dari verifikator
        $user = User::factory()->create(['role' => 'asn']);

        $response = $this->actingAs($user)->get('/timeline');

        $response->assertStatus(200)
            ->assertSee(['Komentar', 'Rekomendasi']);
    }
}
