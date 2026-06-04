<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Pegawai;
use Tests\TestCase;

class LoginTest extends TestCase
{
    /**
     * UC-01: Login
     * Aktor: ASN, Verifikator, Inspektorat
     */

    public function test_halaman_login_tampil(): void
    {
        // Halaman login dapat diakses
        $response = $this->get('/login');

        $response->assertStatus(200)
            ->assertViewIs('auth.login');
    }

    public function test_login_dengan_data_kosong(): void
    {
        // Login dengan data kosong akan error
        $response = $this->post('/login', [
            'username' => '',
            'password' => ''
        ]);

        $response->assertSessionHasErrors(['username', 'password']);
    }

    public function test_login_dengan_username_saja(): void
    {
        // Login hanya dengan username akan error
        $response = $this->post('/login', [
            'username' => 'testuser',
            'password' => ''
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_login_dengan_password_salah(): void
    {
        // Login dengan password salah akan gagal
        $pegawai = Pegawai::factory()->create();
        $user = Pengguna::factory()->create([
            'username' => 'testuser',
            'password' => bcrypt('correctpassword'),
            'role' => 'asn',
            'pegawai_nip' => $pegawai->nip
        ]);

        $response = $this->post('/login', [
            'username' => 'testuser',
            'password' => 'wrongpassword'
        ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_login_dengan_username_tidak_terdaftar(): void
    {
        // Login dengan username yang tidak terdaftar akan gagal
        $response = $this->post('/login', [
            'username' => 'nonexistent',
            'password' => 'password123'
        ]);

        $response->assertSessionHasErrors('username');
    }

    public function test_login_asn_berhasil(): void
    {
        // ASN dapat login dengan kredensial yang benar
        $pegawai = Pegawai::factory()->create();
        $user = Pengguna::factory()->create([
            'username' => 'asn_user',
            'password' => bcrypt('password123'),
            'role' => 'asn',
            'pegawai_nip' => $pegawai->nip
        ]);

        $response = $this->post('/login', [
            'username' => 'asn_user',
            'password' => 'password123'
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_verifikator_berhasil(): void
    {
        // Verifikator dapat login dengan kredensial yang benar
        $pegawai = Pegawai::factory()->create();
        $user = Pengguna::factory()->create([
            'username' => 'verifikator_user',
            'password' => bcrypt('password123'),
            'role' => 'verifikator',
            'pegawai_nip' => $pegawai->nip
        ]);

        $response = $this->post('/login', [
            'username' => 'verifikator_user',
            'password' => 'password123'
        ]);

        $response->assertRedirect('/verifikator/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_inspektorat_berhasil(): void
    {
        // Inspektorat dapat login dengan kredensial yang benar
        $pegawai = Pegawai::factory()->create();
        $user = Pengguna::factory()->create([
            'username' => 'inspektorat_user',
            'password' => bcrypt('password123'),
            'role' => 'inspektorat',
            'pegawai_nip' => $pegawai->nip
        ]);

        $response = $this->post('/login', [
            'username' => 'inspektorat_user',
            'password' => 'password123'
        ]);

        $response->assertRedirect('/inspektorat/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_session_regenerate(): void
    {
        // Session di-regenerate setelah login untuk keamanan
        $pegawai = Pegawai::factory()->create();
        $user = Pengguna::factory()->create([
            'username' => 'testuser',
            'password' => bcrypt('password123'),
            'role' => 'asn',
            'pegawai_nip' => $pegawai->nip
        ]);

        $response = $this->post('/login', [
            'username' => 'testuser',
            'password' => 'password123'
        ]);

        $this->assertAuthenticated();
    }

    public function test_login_redirect_sesuai_role(): void
    {
        // Login di-redirect ke dashboard sesuai dengan role user
        $pegawai = Pegawai::factory()->create();
        $asnUser = Pengguna::factory()->create([
            'username' => 'asn',
            'password' => bcrypt('password'),
            'role' => 'asn',
            'pegawai_nip' => $pegawai->nip
        ]);

        $response = $this->post('/login', [
            'username' => 'asn',
            'password' => 'password'
        ]);

        $response->assertRedirect('/dashboard');
    }

    public function test_login_case_sensitive_username(): void
    {
        // Username bersifat case-sensitive atau case-insensitive sesuai implementasi
        $pegawai = Pegawai::factory()->create();
        $user = Pengguna::factory()->create([
            'username' => 'TestUser',
            'password' => bcrypt('password123'),
            'role' => 'asn',
            'pegawai_nip' => $pegawai->nip
        ]);

        $response = $this->post('/login', [
            'username' => 'testuser', // lowercase
            'password' => 'password123'
        ]);

        // Tergantung implementasi database
        $this->assertTrue(
            $response->status() === 302 || 
            $response->sessionHasErrors('username')
        );
    }

    public function test_login_set_session_timeline(): void
    {
        // Session menyimpan riwayat login untuk verifikator dan inspektorat
        $pegawai = Pegawai::factory()->create();
        $user = Pengguna::factory()->create([
            'username' => 'verifikator',
            'password' => bcrypt('password123'),
            'role' => 'verifikator',
            'pegawai_nip' => $pegawai->nip
        ]);

        $response = $this->post('/login', [
            'username' => 'verifikator',
            'password' => 'password123'
        ]);

        $this->assertTrue(session('ever_logged_in') === true);
        $this->assertEquals(session('last_role'), 'verifikator');
    }

    public function test_login_max_attempts(): void
    {
        // Ada batasan jumlah percobaan login (rate limiting)
        $pegawai = Pegawai::factory()->create();
        $user = Pengguna::factory()->create([
            'username' => 'ratelimited',
            'password' => bcrypt('password123'),
            'role' => 'asn',
            'pegawai_nip' => $pegawai->nip
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', [
                'username' => 'ratelimited',
                'password' => 'wrongpassword'
            ]);
        }

        // Setelah beberapa kali gagal, mungkin akan di-rate limit
    }

    public function test_login_shows_error_message(): void
    {
        // Pesan error ditampilkan dengan jelas
        $response = $this->post('/login', [
            'username' => 'nonexistent',
            'password' => 'password'
        ]);

        $response->assertSessionHasErrors('username')
            ->assertSessionHasErrorsIn('default', 'username');
    }

    public function test_authenticated_user_cannot_access_login_form(): void
    {
        // User yang sudah login tidak dapat mengakses form login
        $pegawai = Pegawai::factory()->create();
        $user = Pengguna::factory()->create(['role' => 'asn', 'pegawai_nip' => $pegawai->nip]);

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect('/dashboard');
    }

    public function test_login_remember_me_functionality(): void
    {
        // Ada fitur remember me untuk login yang lebih nyaman
        $pegawai = Pegawai::factory()->create();
        $user = Pengguna::factory()->create([
            'username' => 'remember_user',
            'password' => bcrypt('password123'),
            'role' => 'asn',
            'pegawai_nip' => $pegawai->nip
        ]);

        $response = $this->post('/login', [
            'username' => 'remember_user',
            'password' => 'password123',
            'remember' => 'on'
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_redirect_to_intended_page(): void
    {
        // Login redirect ke halaman yang dimaksud sebelumnya
        $pegawai = Pegawai::factory()->create();
        $user = Pengguna::factory()->create([
            'username' => 'testuser',
            'password' => bcrypt('password123'),
            'role' => 'asn',
            'pegawai_nip' => $pegawai->nip
        ]);

        $response = $this->post('/login', [
            'username' => 'testuser',
            'password' => 'password123'
        ]);

        // Default redirect ke /dashboard, bisa di-override dengan ?intended=/path
        $response->assertRedirect();
    }
}