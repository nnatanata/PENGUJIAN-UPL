<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\DokumenAktual;
use App\Models\DokumenPotensial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DokumenTest extends TestCase
{
    /**
     * UC-06: Mengunggah dokumen
     * Aktor: ASN
     */

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->user = User::factory()->create([
            'username' => 'asn_dokumen',
            'role' => 'asn'
        ]);
    }

    public function test_asn_can_upload_dokumen_aktual(): void
    {
        // ASN dapat mengunggah dokumen untuk laporan Aktual
        $file = UploadedFile::fake()->create('document.pdf', 100);

        $response = $this->actingAs($this->user)->post('/laporan/aktual/1/dokumen', [
            'dokumen' => $file,
            'judul' => 'Supporting Document'
        ]);

        $response->assertStatus(302);
        // Verifikasi file tersimpan
        Storage::disk('public')->assertExists('dokumen/aktual/*');
    }

    public function test_asn_can_upload_dokumen_potensial(): void
    {
        // ASN dapat mengunggah dokumen untuk laporan Potensial
        $file = UploadedFile::fake()->create('evidence.pdf', 100);

        $response = $this->actingAs($this->user)->post('/laporan/potensial/1/dokumen', [
            'dokumen' => $file,
            'judul' => 'Evidence Document'
        ]);

        $response->assertStatus(302);
        // Verifikasi file tersimpan
        Storage::disk('public')->assertExists('dokumen/potensial/*');
    }

    public function test_asn_dokumen_upload_harus_file_valid(): void
    {
        // Unggahan dokumen harus berupa file yang valid
        $invalidFile = UploadedFile::fake()->create('malware.exe', 100);

        $response = $this->actingAs($this->user)->post('/laporan/aktual/1/dokumen', [
            'dokumen' => $invalidFile
        ]);

        $response->assertSessionHasErrors('dokumen');
    }

    public function test_asn_dokumen_upload_max_size(): void
    {
        // Dokumen yang diunggah harus memiliki ukuran maksimal
        $largeFile = UploadedFile::fake()->create('large.pdf', 51200); // 50MB

        $response = $this->actingAs($this->user)->post('/laporan/aktual/1/dokumen', [
            'dokumen' => $largeFile
        ]);

        $response->assertSessionHasErrors('dokumen');
    }

    public function test_asn_can_view_uploaded_documents(): void
    {
        // ASN dapat melihat dokumen yang telah diunggah
        $file = UploadedFile::fake()->create('doc.pdf');
        Storage::disk('public')->put('dokumen/aktual/doc.pdf', $file);

        $response = $this->actingAs($this->user)->get('/laporan/aktual/1/dokumen');

        $response->assertStatus(200)
            ->assertViewHas('dokumen');
    }

    public function test_asn_can_download_document(): void
    {
        // ASN dapat mengunduh dokumen yang telah diunggah
        Storage::disk('public')->put('dokumen/aktual/test.pdf', 'content');

        $response = $this->actingAs($this->user)->get('/dokumen/aktual/download/test.pdf');

        $response->assertStatus(200)
            ->assertHeader('Content-Disposition');
    }

    public function test_asn_can_delete_own_document(): void
    {
        // ASN dapat menghapus dokumen miliknya sendiri
        $dokumen = DokumenAktual::create([
            'pengguna_id' => $this->user->id,
            'nama_dokumen' => 'test.pdf',
            'path_dokumen' => 'dokumen/aktual/test.pdf'
        ]);

        $response = $this->actingAs($this->user)->delete("/dokumen/aktual/{$dokumen->id}");

        $response->assertStatus(302);
        $this->assertDatabaseMissing('dokumen_aktual', ['id' => $dokumen->id]);
    }

    public function test_asn_cannot_delete_other_user_document(): void
    {
        // ASN tidak dapat menghapus dokumen milik user lain
        $otherUser = User::factory()->create(['role' => 'asn']);
        $dokumen = DokumenAktual::create([
            'pengguna_id' => $otherUser->id,
            'nama_dokumen' => 'test.pdf',
            'path_dokumen' => 'dokumen/aktual/test.pdf'
        ]);

        $response = $this->actingAs($this->user)->delete("/dokumen/aktual/{$dokumen->id}");

        $response->assertStatus(403);
    }

    public function test_dokumen_upload_accepts_allowed_extensions(): void
    {
        // Hanya file dengan ekstensi tertentu yang diterima
        $pdfFile = UploadedFile::fake()->create('document.pdf', 100);
        $docFile = UploadedFile::fake()->create('document.docx', 100);
        $excelFile = UploadedFile::fake()->create('data.xlsx', 100);

        foreach ([$pdfFile, $docFile, $excelFile] as $file) {
            $response = $this->actingAs($this->user)->post('/laporan/aktual/1/dokumen', [
                'dokumen' => $file
            ]);

            $response->assertStatus(302);
        }
    }
}
