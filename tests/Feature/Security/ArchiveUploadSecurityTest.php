<?php

namespace Tests\Feature\Security;

use App\Modules\Archive\Models\Document;
use App\Modules\Archive\Models\DocumentCategory;
use App\Modules\Archive\Services\DocumentManager;
use Database\Seeders\ArchiveSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/** Unggah dan unduh arsip: jenis file, ukuran, nama, hak akses, dan header unduhan. */
class ArchiveUploadSecurityTest extends TestCase
{
    use CreatesUsers;

    private int $categoryId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        $this->seed(ArchiveSeeder::class);
        $this->withoutVite();
        Storage::fake((string) config('archive.disk'));
        $this->categoryId = (int) DocumentCategory::where('is_active', true)->value('id');
    }

    private function loginAs(\App\Models\User $user): static
    {
        return $this->actingAs($user)->withSession(['two_factor_verified' => true]);
    }

    private function form(UploadedFile $file, string $scope = 'staff'): array
    {
        return [
            'title' => 'Dokumen uji',
            'category_id' => $this->categoryId,
            'document_date' => now()->toDateString(),
            'access_scope' => $scope,
            'file' => $file,
        ];
    }

    /** File sungguhan di disk sementara (agar jenisnya dibaca dari ISI, bukan dari nama). */
    private function realFile(string $content, string $clientName): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'kw');
        file_put_contents($path, $content);

        return new UploadedFile($path, $clientName, null, null, true);
    }

    private function assertNothingStored(): void
    {
        $this->assertSame(0, Document::count());
        $this->assertSame([], Storage::disk((string) config('archive.disk'))->allFiles());
    }

    public function test_html_yang_menyamar_jadi_pdf_ditolak(): void
    {
        $user = $this->makeUser('admin_operasional');

        $this->loginAs($user)->post('/arsip', $this->form($this->realFile('<html><script>alert(1)</script></html>', 'laporan.pdf')))
            ->assertSessionHasErrors('file');

        $this->assertNothingStored();
    }

    public function test_skrip_php_yang_menyamar_jadi_gambar_ditolak(): void
    {
        $user = $this->makeUser('admin_operasional');

        $this->loginAs($user)->post('/arsip', $this->form($this->realFile("<?php echo 'x';", 'foto.jpg')))
            ->assertSessionHasErrors('file');

        $this->assertNothingStored();
    }

    public function test_svg_dan_ekstensi_berbahaya_ditolak(): void
    {
        $user = $this->makeUser('admin_operasional');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

        $this->loginAs($user)->post('/arsip', $this->form($this->realFile($svg, 'logo.svg')))->assertSessionHasErrors('file');
        $this->loginAs($user)->post('/arsip', $this->form($this->realFile("<?php echo 1;", 'shell.php')))->assertSessionHasErrors('file');
        $this->loginAs($user)->post('/arsip', $this->form($this->realFile('MZ-fake', 'program.exe')))->assertSessionHasErrors('file');

        $this->assertNothingStored();
    }

    public function test_file_lebih_dari_10_mb_ditolak(): void
    {
        $user = $this->makeUser('admin_operasional');

        $this->loginAs($user)->post('/arsip', $this->form(UploadedFile::fake()->create('besar.pdf', 10241, 'application/pdf')))
            ->assertSessionHasErrors('file');

        $this->assertNothingStored();
    }

    public function test_pdf_sah_tersimpan_dengan_nama_acak_bukan_nama_asli(): void
    {
        $user = $this->makeUser('admin_operasional');

        $this->loginAs($user)->post('/arsip', $this->form(UploadedFile::fake()->create('../../rahasia banget.pdf', 20, 'application/pdf')))
            ->assertSessionHasNoErrors();

        $document = Document::firstOrFail();
        $key = $document->currentVersion->storage_key;

        $this->assertMatchesRegularExpression('#^documents/\d{4}/\d{2}/[0-9a-f-]{36}\.pdf$#', $key);
        $this->assertStringNotContainsString('rahasia', $key);
        $this->assertTrue(Storage::disk((string) config('archive.disk'))->exists($key));
    }

    public function test_pengguna_tanpa_izin_unggah_ditolak(): void
    {
        $this->loginAs($this->makeUser('operator_lele'))
            ->post('/arsip', $this->form(UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')))
            ->assertForbidden();

        $this->assertNothingStored();
    }

    private function makeDocument(\App\Models\User $uploader, string $scope, int $kb): Document
    {
        return app(DocumentManager::class)->create($uploader, [
            'title' => 'Dokumen '.$scope, 'category_id' => $this->categoryId,
            'document_date' => now()->toDateString(), 'access_scope' => $scope,
        ], UploadedFile::fake()->create("{$scope}.pdf", $kb, 'application/pdf'));
    }

    public function test_dokumen_terbatas_hanya_untuk_pengunggah_dan_pengelola(): void
    {
        $uploader = $this->makeUser('petugas_kemitraan');
        $other = $this->makeUser('bendahara');
        $manager = $this->makeUser('admin_operasional');
        $restricted = $this->makeDocument($uploader, 'restricted', 11);

        $this->loginAs($other)->get("/arsip/{$restricted->id}/unduh")->assertNotFound();
        $this->assertContains($this->loginAs($other)->get("/arsip/{$restricted->id}")->getStatusCode(), [403, 404]);
        $this->loginAs($uploader)->get("/arsip/{$restricted->id}/unduh")->assertOk();
        $this->loginAs($manager)->get("/arsip/{$restricted->id}/unduh")->assertOk();
    }

    public function test_dokumen_staf_dapat_dibuka_pemegang_izin_lihat_tetapi_tidak_oleh_nasabah(): void
    {
        $uploader = $this->makeUser('petugas_kemitraan');
        $staff = $this->makeUser('bendahara');
        $nasabah = $this->makeUser('nasabah');
        $doc = $this->makeDocument($uploader, 'staff', 12);

        $this->loginAs($staff)->get("/arsip/{$doc->id}/unduh")->assertOk();
        $this->loginAs($nasabah)->get("/arsip/{$doc->id}/unduh")->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->get("/arsip/{$doc->id}/unduh")->assertRedirect(route('login'));
    }

    public function test_unduhan_memakai_header_aman_dan_nama_sistem(): void
    {
        $uploader = $this->makeUser('petugas_kemitraan');
        $doc = $this->makeDocument($uploader, 'staff', 13);

        $res = $this->loginAs($uploader)->get("/arsip/{$doc->id}/unduh")->assertOk();

        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        $this->assertStringContainsString('attachment', (string) $res->headers->get('Content-Disposition'));
        $this->assertStringContainsString($doc->document_code, (string) $res->headers->get('Content-Disposition'));
    }

    public function test_dokumen_yang_diarsipkan_tidak_terlihat_oleh_non_pengelola(): void
    {
        $uploader = $this->makeUser('petugas_kemitraan');
        $doc = $this->makeDocument($uploader, 'staff', 14);
        $doc->forceFill(['archived_at' => now()])->save();

        $this->loginAs($uploader)->get("/arsip/{$doc->id}/unduh")->assertNotFound();
        $this->loginAs($this->makeUser('admin_operasional'))->get("/arsip/{$doc->id}/unduh")->assertOk();
    }

    public function test_pengguna_lain_tidak_bisa_mengubah_dokumen_orang_lain(): void
    {
        $uploader = $this->makeUser('petugas_kemitraan');
        $other = $this->makeUser('petugas_kemitraan');
        $doc = $this->makeDocument($uploader, 'staff', 15);

        $this->loginAs($other)->patch("/arsip/{$doc->id}", [
            'title' => 'Dibajak', 'category_id' => $this->categoryId,
            'document_date' => now()->toDateString(), 'access_scope' => 'staff',
        ])->assertForbidden();

        $this->assertSame('Dokumen staff', $doc->fresh()->title);
    }
}
