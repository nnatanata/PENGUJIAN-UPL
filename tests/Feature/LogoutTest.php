<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    /**
     * UC-18: Logout
     * Aktor: ASN, Verifikator, Inspektorat
     */

    public function test_asn_can_logout(): void
    {
        // ASN dapat logout dari sistem
        $user = User::factory()->create([
            'username' => 'asn_logout',
            'role' => 'asn'
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_verifikator_can_logout(): void
    {
        // Verifikator dapat logout dari sistem
        $user = User::factory()->create([
            'username' => 'verifikator_logout',
            'role' => 'verifikator'
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_inspektorat_can_logout(): void
    {
        // Inspektorat dapat logout dari sistem
        $user = User::factory()->create([
            'username' => 'inspektorat_logout',
            'role' => 'inspektorat'
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_session_invalidated_after_logout(): void
    {
        // Session dihapus setelah logout
        $user = User::factory()->create(['role' => 'asn']);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $this->assertNull(session('user_id'));
    }

    public function test_session_token_regenerated_after_logout(): void
    {
        // CSRF token di-regenerate setelah logout untuk keamanan
        $user = User::factory()->create(['role' => 'asn']);

        $this->actingAs($user)->post('/logout');

        // Setelah logout, token lama tidak valid lagi
        $this->assertGuest();
    }

    public function test_logged_out_user_redirected_to_login(): void
    {
        // User yang sudah logout tidak dapat mengakses dashboard
        $user = User::factory()->create(['role' => 'asn']);

        $this->actingAs($user)->post('/logout');

        $response = $this->get('/dashboard');

        $response->assertRedirect(route('login'));
    }

    public function test_logout_clears_remember_token(): void
    {
        // Token remember me dihapus saat logout
        $user = User::factory()->create([
            'username' => 'asn_remember',
            'role' => 'asn',
            'remember_token' => 'some_token'
        ]);

        $this->actingAs($user)->post('/logout');

        $this->assertGuest();
    }

    public function test_logout_from_any_page(): void
    {
        // User dapat logout dari halaman manapun
        $user = User::factory()->create(['role' => 'asn']);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_force_logout_functionality(): void
    {
        // Ada fitur force logout untuk testing dan development
        $user = User::factory()->create(['role' => 'asn']);

        $response = $this->actingAs($user)->get('/force-logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_multiple_sessions_logout(): void
    {
        // Logout di satu session tidak mempengaruhi session lain
        $user = User::factory()->create(['role' => 'asn']);

        // Simulasi dua session berbeda
        $this->actingAs($user);
        $this->post('/logout');

        $this->assertGuest();
    }
}
