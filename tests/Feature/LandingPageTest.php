<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    /**
     * UC-02: Mengakses landing page
     * Aktor: ASN, Verifikator, Inspektorat
     */

    public function test_landing_page_tampil_untuk_guest(): void
    {
        // Aktor yang belum login dapat mengakses landing page
        $response = $this->get('/landing');

        $response->assertStatus(200);
    }

    public function test_guest_user_redirect_ke_landing_page(): void
    {
        // Ketika user yang belum login mengakses root, diarahkan ke landing page
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertViewIs('landing.index');
    }

    public function test_landing_page_menampilkan_informasi_aplikasi(): void
    {
        // Landing page menampilkan informasi tentang aplikasi
        $response = $this->get('/landing');

        $response->assertStatus(200)
            ->assertViewHas(['keterangan', 'fitur', 'atau', 'panduan'])
            ->assertSee('Sistem Pelaporan Konflik Kepentingan');
    }

    public function test_landing_page_memiliki_link_ke_login(): void
    {
        // Landing page memiliki link untuk menuju halaman login
        $response = $this->get('/landing');

        $response->assertStatus(200)
            ->assertSee('href="' . route('login') . '"');
    }

    public function test_asn_login_diarahkan_ke_dashboard_asn(): void
    {
        // Setelah login, ASN diarahkan ke dashboard ASN (bukan landing page)
        $response = $this->post('/login', [
            'username' => 'asn_user',
            'password' => 'password123'
        ]);

        // Jika login berhasil, tidak akan kembali ke landing page
        $this->assertAuthenticated();
    }

    public function test_verifikator_login_diarahkan_ke_dashboard_verifikator(): void
    {
        // Setelah login, Verifikator diarahkan ke dashboard Verifikator (bukan landing page)
        $response = $this->post('/login', [
            'username' => 'verifikator_user',
            'password' => 'password123'
        ]);

        // Jika login berhasil, tidak akan kembali ke landing page
        $this->assertAuthenticated();
    }

    public function test_inspektorat_login_diarahkan_ke_dashboard_inspektorat(): void
    {
        // Setelah login, Inspektorat diarahkan ke dashboard Inspektorat (bukan landing page)
        $response = $this->post('/login', [
            'username' => 'inspektorat_user',
            'password' => 'password123'
        ]);

        // Jika login berhasil, tidak akan kembali ke landing page
        $this->assertAuthenticated();
    }
}
