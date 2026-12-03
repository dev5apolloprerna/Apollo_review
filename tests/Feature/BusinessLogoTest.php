<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Logos are stored in the web root: <root>/<business-slug>/logo/<file> and shown from https://<domain>/<slug>/logo/<file>. */
class BusinessLogoTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/apollo-web-root-'.uniqid();
        config(['apollo.business_files_root' => $this->root]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    public function test_logo_is_saved_in_the_business_folder_and_shown_on_the_review_page(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $this->actingAs($c['user'])->put(route('profiles.update', $c['profile']), [
            'name' => 'Smile Dental', 'preferred_language' => 'en', 'logo' => UploadedFile::fake()->image('My Logo.png', 200, 200),
        ])->assertSessionHasNoErrors();

        $profile = $c['profile']->fresh();
        $this->assertMatchesRegularExpression('#^smile-dental/logo/logo-\d{14}-[a-z0-9]{6}\.png$#', $profile->logo_path);
        $this->assertFileExists($this->root.'/'.$profile->logo_path);
        $this->assertSame(url($profile->logo_path), $profile->logoUrl());
        $this->get($c['campaign']->fresh()->publicUrl())->assertOk()->assertSee($profile->logoUrl(), false);
    }

    public function test_slug_change_moves_the_folder(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $this->actingAs($c['user'])->put(route('profiles.update', $c['profile']), [
            'name' => 'Smile Dental', 'preferred_language' => 'en', 'logo' => UploadedFile::fake()->image('logo.jpg'),
        ]);
        $this->actingAs($c['user'])->put(route('profiles.update', $c['profile']), [
            'name' => 'Smile Dental', 'slug' => 'smile-dental-clinic', 'preferred_language' => 'en',
        ])->assertSessionHasNoErrors();

        $profile = $c['profile']->fresh();
        $this->assertStringStartsWith('smile-dental-clinic/logo/', $profile->logo_path);
        $this->assertFileExists($this->root.'/'.$profile->logo_path);
        $this->assertDirectoryDoesNotExist($this->root.'/smile-dental');
    }

    public function test_logo_can_be_replaced_and_removed(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $put = fn (array $extra) => $this->actingAs($c['user'])->put(route('profiles.update', $c['profile']), ['name' => 'Smile Dental', 'preferred_language' => 'en'] + $extra);
        $put(['logo' => UploadedFile::fake()->image('a.png')]);
        $first = $c['profile']->fresh()->logo_path;
        $put(['logo' => UploadedFile::fake()->image('b.png')]);
        $second = $c['profile']->fresh()->logo_path;

        $this->assertNotSame($first, $second); // unique file names, never overwritten
        $this->assertFileDoesNotExist($this->root.'/'.$first); // the replaced logo is cleaned up
        $this->assertFileExists($this->root.'/'.$second);

        $put(['remove_logo' => 1])->assertSessionHasNoErrors();
        $this->assertNull($c['profile']->fresh()->logo_path);
        $this->assertFileDoesNotExist($this->root.'/'.$second);
    }

    public function test_logo_url_is_served_from_the_app_folder_when_the_server_passes_it_to_laravel(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $this->actingAs($c['user'])->put(route('profiles.update', $c['profile']), [
            'name' => 'Smile Dental', 'preferred_language' => 'en', 'logo' => UploadedFile::fake()->image('logo.png'),
        ]);
        $path = $c['profile']->fresh()->logo_path;

        $this->get('/'.$path)->assertOk()->assertHeader('Cache-Control');
        // Nothing outside <folder>/logo/ and nothing that is not an image can be fetched.
        $this->get('/smile-dental/logo/index.html')->assertNotFound();
        $this->get('/config/logo/app.png')->assertNotFound();
        $this->get('/smile-dental/logo/missing.png')->assertNotFound();
    }

    public function test_logo_from_the_previous_public_location_still_displays_and_is_not_moved(): void
    {
        $c = $this->customer();
        $dir = public_path('smile-dental-legacy-test/logo');
        File::ensureDirectoryExists($dir);
        File::put($dir.'/logo-old.png', 'png');
        try {
            $c['profile']->forceFill(['logo_path' => 'smile-dental-legacy-test/logo/logo-old.png'])->save();
            $profile = $c['profile']->fresh();
            $this->assertSame(url('smile-dental-legacy-test/logo/logo-old.png'), $profile->logoUrl());
            $this->assertSame($dir.'/logo-old.png', \App\Support\BusinessFiles::logoFile($profile->logo_path));
            \App\Support\BusinessFiles::migrateLegacyLogos();
            $this->assertSame('smile-dental-legacy-test/logo/logo-old.png', $profile->fresh()->logo_path); // untouched
            $this->assertFileExists($dir.'/logo-old.png');
        } finally {
            File::deleteDirectory(public_path('smile-dental-legacy-test'));
        }
    }

    public function test_business_folder_never_uses_a_laravel_folder_name(): void
    {
        $this->assertSame('config-business/logo', \App\Support\BusinessFiles::logoDir('config'));
        $this->assertSame('prime-auto-care/logo', \App\Support\BusinessFiles::logoDir('prime-auto-care'));
    }

    public function test_missing_logo_file_gives_no_broken_image(): void
    {
        $c = $this->customer();
        $c['profile']->forceFill(['logo_path' => 'smile-dental/logo/gone.png'])->save();
        $this->assertNull($c['profile']->fresh()->logoUrl());
    }
}
