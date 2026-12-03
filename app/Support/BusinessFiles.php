<?php

namespace App\Support;

use App\Models\BusinessProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

/**
 * Business (customer) logo files.
 *
 * NEW logos are stored in the application folder itself — NOT inside Laravel's "public" folder:
 *
 *     public_html/apollo_review/<business-slug>/logo/logo-<date>-<random>.png
 *     → https://<domain>/apollo_review/<business-slug>/logo/logo-<date>-<random>.png
 *
 * The root is base_path() (the folder that contains app/, routes/, public/ …). Override it with
 * config('apollo.business_files_root') if the files must live elsewhere.
 *
 * The URL is url('<slug>/logo/<file>'). The web server serves the file directly when it exists there; on hosts where
 * every request is rewritten into public/, the request reaches Laravel and the "business.logo" route
 * (BusinessLogoController) streams the file. Only <slug>/logo/<image> files can be served — nothing else in the folder.
 *
 * Older logos keep working and are never moved or deleted:
 *   - public/<slug>/logo/<file>          (previous version)
 *   - storage/app/public/logos/<file>    (first version, via the storage symlink)
 *
 * logo_path in the database stays relative ("<slug>/logo/<file>" or "logos/<file>").
 */
class BusinessFiles
{
    /** Laravel folders that a business folder must never be written into. */
    public const PROTECTED_FOLDERS = ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'storage', 'tests', 'vendor', 'node_modules', 'docs'];

    public const IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    /** Where new logos are written: public_html/apollo_review (the application folder). */
    public static function root(): string
    {
        $root = config('apollo.business_files_root');

        return rtrim(is_string($root) && $root !== '' ? $root : base_path(), '/\\');
    }

    /** Folders where older versions stored logos (read-only fallbacks, in this order). */
    public static function legacyRoots(): array
    {
        return array_values(array_unique(array_filter([
            rtrim(public_path(), '/\\'),                // previous version: public/<slug>/logo/
            rtrim(storage_path('app/public'), '/\\'),   // first version: storage/app/public/logos/
        ], fn ($r) => $r !== self::root())));
    }

    /** Folder name of a business: its slug, except names of Laravel's own folders. */
    public static function folder(string $slug): string
    {
        return in_array($slug, self::PROTECTED_FOLDERS, true) ? $slug.'-business' : $slug;
    }

    /** Relative folder of a business's logo, e.g. "prime-auto-care/logo". */
    public static function logoDir(string $slug): string
    {
        return self::folder($slug).'/logo';
    }

    /**
     * Save an uploaded logo to <root>/<slug>/logo/ and point the profile at it. Older logos of the profile in that
     * folder are removed; logos in the old locations are left untouched.
     * The file name is generated (never the uploaded name), unique, and carries a timestamp for cache-busting.
     */
    public static function storeLogo(BusinessProfile $profile, UploadedFile $file): string
    {
        $slug = $profile->ensureSlug();
        $dir = self::root().'/'.self::logoDir($slug);
        self::ensureDir(self::root().'/'.self::folder($slug));
        self::ensureDir($dir);

        $ext = strtolower($file->extension() ?: 'png');
        $ext = in_array($ext, self::IMAGE_EXTENSIONS, true) ? $ext : 'png';
        $name = self::uniqueName($dir, $ext);
        $file->move($dir, $name);
        @chmod($dir.'/'.$name, 0644);

        // Keep only the current logo in the new folder.
        foreach (File::files($dir) as $old) {
            if ($old->getFilename() !== $name && $old->getFilename() !== 'index.html') {
                @unlink($old->getPathname());
            }
        }
        $relative = self::logoDir($slug).'/'.$name;
        $profile->forceFill(['logo_path' => $relative])->saveQuietly();

        return $relative;
    }

    /** Apply the logo fields of a form: "remove_logo" (checkbox) removes the current logo, "logo" (file) uploads a new one. */
    public static function storeLogoFromRequest(BusinessProfile $profile, \Illuminate\Http\Request $request, string $field = 'logo'): void
    {
        if ($request->boolean('remove_logo') && ! $request->hasFile($field)) {
            self::deleteLogo($profile);
        }
        if ($request->hasFile($field) && $request->file($field)->isValid()) {
            self::storeLogo($profile, $request->file($field));
        }
    }

    /**
     * The business slug changed: rename its folder in the new location so the logo keeps working.
     * A logo still in an old location keeps its old path (it is not moved) and keeps displaying.
     */
    public static function renameSlugFolder(BusinessProfile $profile, string $oldSlug, string $newSlug): void
    {
        if ($oldSlug === $newSlug || $oldSlug === '' || $newSlug === '') {
            return;
        }
        $oldFolder = self::folder($oldSlug);
        $newFolder = self::folder($newSlug);
        $from = self::root().'/'.$oldFolder;
        $to = self::root().'/'.$newFolder;
        if (is_dir($from) && ! file_exists($to)) {
            @rename($from, $to);
        }
        $path = (string) $profile->logo_path;
        if (str_starts_with($path, $oldFolder.'/logo/')) {
            $moved = $newFolder.substr($path, strlen($oldFolder));
            if (is_file(self::root().'/'.$moved)) {
                $profile->forceFill(['logo_path' => $moved])->saveQuietly();
            }
        }
    }

    /** Absolute path of a stored logo: new location first, then the old locations. Null when missing. */
    public static function logoFile(?string $path): ?string
    {
        if (! self::safePath($path)) {
            return null;
        }
        $path = ltrim((string) $path, '/');
        foreach (array_merge([self::root()], self::legacyRoots()) as $root) {
            if (is_file($root.'/'.$path)) {
                return $root.'/'.$path;
            }
        }

        return null;
    }

    /**
     * Public URL of a stored logo, or null when the file is missing (so no broken image is shown).
     *   new location / previous public location → https://<domain>/apollo_review/<slug>/logo/<file>
     *   first version (storage)                  → https://<domain>/apollo_review/storage/logos/<file>
     */
    public static function logoUrl(?string $path): ?string
    {
        if (! self::safePath($path)) {
            return null;
        }
        $path = ltrim((string) $path, '/');
        if (is_file(self::root().'/'.$path) || is_file(public_path($path))) {
            return url($path);
        }

        return is_file(storage_path('app/public/'.$path)) ? asset('storage/'.$path) : null;
    }

    /**
     * The file behind https://<domain>/<folder>/logo/<file> (used by BusinessLogoController when the web server
     * passes the request to Laravel). Only image files inside a "<folder>/logo/" directory are ever returned.
     */
    public static function servableLogo(string $folder, string $file): ?string
    {
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $folder) || in_array($folder, self::PROTECTED_FOLDERS, true)
            || ! preg_match('/^[A-Za-z0-9._-]+\.(png|jpe?g|webp)$/i', $file) || str_contains($file, '..')) {
            return null;
        }
        foreach ([self::root(), rtrim(public_path(), '/\\')] as $root) {
            $candidate = $root.'/'.$folder.'/logo/'.$file;
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /** Base64 data URI — used in PDFs (dompdf cannot always read files outside the Laravel public folder). */
    public static function logoDataUri(?string $path): ?string
    {
        $file = self::logoFile($path);
        if (! $file) {
            return null;
        }
        $mime = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif', default => 'image/png',
        };

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($file));
    }

    /**
     * Copies logos saved by the first version (storage/app/public/logos/...) to <root>/<slug>/logo/.
     * Copy only — the original files are never moved or deleted. Logos in public/<slug>/logo/ are left as they are.
     *
     * @return int number of logos copied
     */
    public static function migrateLegacyLogos(): int
    {
        $copied = 0;
        BusinessProfile::withTrashed()->whereNotNull('logo_path')->where('logo_path', '!=', '')->each(function (BusinessProfile $p) use (&$copied) {
            if (! self::safePath($p->logo_path) || str_contains($p->logo_path, '/logo/')) {
                return; // new-style path (new or previous location): nothing to do
            }
            $old = storage_path('app/public/'.ltrim($p->logo_path, '/'));
            if (! is_file($old)) {
                return;
            }
            $slug = $p->ensureSlug();
            $dir = self::root().'/'.self::logoDir($slug);
            self::ensureDir(self::root().'/'.self::folder($slug));
            self::ensureDir($dir);
            $name = self::uniqueName($dir, strtolower(pathinfo($old, PATHINFO_EXTENSION)) ?: 'png');
            if (@copy($old, $dir.'/'.$name)) {
                @chmod($dir.'/'.$name, 0644);
                $p->forceFill(['logo_path' => self::logoDir($slug).'/'.$name])->saveQuietly();
                $copied++;
            }
        });

        return $copied;
    }

    /**
     * Remove a business's logo: a file in the NEW location (<root>/<slug>/logo/) is deleted and logo_path cleared.
     * Files in the old locations are only unlinked from the profile, never deleted.
     */
    public static function deleteLogo(BusinessProfile $profile): void
    {
        $path = (string) $profile->logo_path;
        if (self::safePath($path) && preg_match('#^[a-z0-9-]+/logo/[^/]+$#', $path)) {
            $file = self::root().'/'.$path;
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $profile->forceFill(['logo_path' => null])->saveQuietly();
    }

    private static function safePath(?string $path): bool
    {
        return is_string($path) && $path !== '' && ! str_contains($path, '..') && ! str_contains($path, "\0");
    }

    /** logo-20261203154501-k3f9qa.png — date for cache-busting plus a random part, never an existing file. */
    private static function uniqueName(string $dir, string $ext): string
    {
        do {
            $name = 'logo-'.now()->format('YmdHis').'-'.strtolower(\Illuminate\Support\Str::random(6)).'.'.$ext;
        } while (file_exists($dir.'/'.$name));

        return $name;
    }

    private static function ensureDir(string $dir): void
    {
        if (! is_dir($dir)) {
            File::makeDirectory($dir, 0755, true, true);
        }
        // Empty index file: no directory listing of the business folder.
        if (! is_file($dir.'/index.html')) {
            @file_put_contents($dir.'/index.html', '');
        }
    }
}
