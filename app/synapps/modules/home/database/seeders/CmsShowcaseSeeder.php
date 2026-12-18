<?php

declare(strict_types=1);

namespace SynDB\Modules\Home\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use VmEngine\Cms\Enums\CmsVisibility;
use VmEngine\Cms\Models\CmsArticle;
use VmEngine\Cms\Models\CmsDownload;
use VmEngine\Cms\Models\CmsDownloadFile;
use VmEngine\Cms\Models\CmsMediaGallery;
use VmEngine\Cms\Models\CmsMediaGalleryImage;
use VmEngine\Cms\Models\CmsMenu;
use VmEngine\Cms\Models\CmsMenuItem;
use VmEngine\Cms\Models\CmsPage;
use VmEngine\Cms\Models\CmsSection;
use VmEngine\Cms\Seeders\CmsDemoSeeder;
use VmEngine\Fm\Models\FmFile;

/**
 * Host-only showcase content for testing the CMS frontend in this project:
 * the CMS demo content plus header/footer menus, downloads, media galleries
 * and Indonesian translations. Idempotent.
 *
 * Run: php artisan db:seed --class="SynDB\Modules\Home\Seeders\CmsShowcaseSeeder"
 */
class CmsShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedImages();
        $this->call(CmsDemoSeeder::class);

        $this->seedDownloads();
        $this->seedHeaderMenu();
        $this->seedFooterMenu();
        $this->seedMediaGalleries();
        $this->seedIndonesianContent();
    }

    private function seedDownloads(): void
    {
        $brochures = CmsDownload::query()->firstOrCreate(['slug' => 'brochures'], [
            'title' => 'Brochures',
            'description' => 'Company profile and service brochures.',
            'status' => 'active',
            'visibility' => CmsVisibility::Public,
            'sort_order' => 1,
        ]);
        $this->attachFile($brochures, 'company-profile', 'Company Profile', 0);
        $this->attachFile($brochures, 'service-catalogue', 'Service Catalogue', 1);

        $internal = CmsDownload::query()->firstOrCreate(['slug' => 'internal-documents'], [
            'title' => 'Internal Documents',
            'description' => 'Members-only documents.',
            'status' => 'active',
            'visibility' => CmsVisibility::Protected,
            'sort_order' => 2,
        ]);
        $this->attachFile($internal, 'employee-handbook', 'Employee Handbook', 0);
    }

    /**
     * Store the shipped dummy images (hero slides, gallery, projects) before
     * CmsDemoSeeder runs; it reuses existing FmFile rows instead of drawing
     * its own with GD.
     */
    private function seedImages(): void
    {
        foreach (glob(__DIR__.'/images/*.jpg') ?: [] as $path) {
            $this->storeFile(basename($path), (string) file_get_contents($path), 'image/jpeg');
        }
    }

    private function storeFile(string $filename, string $contents, string $mimeType): FmFile
    {
        $relativePath = "dummy/{$filename}";

        Storage::disk('public')->put("fm/public/{$relativePath}", $contents);

        return FmFile::query()->firstOrCreate(
            ['folder_path' => 'fm/public', 'relative_path' => $relativePath],
            [
                'disk' => 'public',
                'filename' => $filename,
                'original_name' => $filename,
                'extension' => pathinfo($filename, PATHINFO_EXTENSION),
                'mime_type' => $mimeType,
                'size' => strlen($contents),
                'has_thumbnail' => false,
                'is_trashed' => false,
            ]
        );
    }

    private function attachFile(CmsDownload $download, string $name, string $title, int $sortOrder): void
    {
        $file = $this->storeFile("{$name}.txt", $title, 'text/plain');

        CmsDownloadFile::query()->firstOrCreate(
            ['download_id' => $download->id, 'file_id' => $file->id],
            ['title' => $title, 'sort_order' => $sortOrder]
        );
    }

    /**
     * Slider + grid galleries on the UI/UX Design page, using the shipped
     * dummy gallery images. Galleries render only when the root
     * page (Services) has media_gallery enabled.
     */
    private function seedMediaGalleries(): void
    {
        $services = CmsPage::query()->where('slug', 'services')->first();
        $page = CmsPage::query()->where('slug', 'ui-ux-design')->first();

        if ($services === null || $page === null) {
            return;
        }

        $services->update(['config' => ['media_gallery' => true] + (array) $services->config]);

        $studio = $this->gallery($page, 'studio-shots', 'Studio Shots', 'slider', 1);
        $this->galleryImage($studio, 'gallery-0', 1, 'Our studio');
        $this->galleryImage($studio, 'gallery-1', 2);

        $process = $this->gallery($page, 'process-grid', 'Process Grid', 'grid', 2);
        $this->galleryImage($process, 'gallery-2', 1);

        $tags = '<p>[gallery:studio-shots]</p><p>Some text between galleries.</p><p>[gallery:process-grid]</p>';

        if (! str_contains((string) $page->body, '[gallery:')) {
            $page->update(['body' => $page->body.$tags]);
        }
    }

    private function gallery(CmsPage $page, string $key, string $title, string $layout, int $sortOrder): CmsMediaGallery
    {
        return $page->mediaGalleries()->firstOrCreate(
            ['key' => $key],
            ['title' => $title, 'layout' => $layout, 'sort_order' => $sortOrder]
        );
    }

    private function galleryImage(CmsMediaGallery $gallery, string $name, int $sortOrder, ?string $caption = null): void
    {
        $fileId = FmFile::query()
            ->where('folder_path', 'fm/public')
            ->where('relative_path', "dummy/{$name}.jpg")
            ->value('id');

        if ($fileId === null) {
            return;
        }

        CmsMediaGalleryImage::query()->firstOrCreate(
            ['gallery_id' => $gallery->id, 'file_id' => $fileId],
            ['caption' => $caption, 'sort_order' => $sortOrder]
        );
    }

    private function seedHeaderMenu(): void
    {
        $menu = CmsMenu::query()->firstOrCreate(['position' => 'header'], ['name' => 'Header', 'is_active' => true]);

        $this->item($menu, 'Home', 'url', null, '/', 0);

        $about = $this->item($menu, 'About Us', 'page', $this->pageId('about-us'), null, 1);
        $this->item($menu, 'Our Team', 'page', $this->pageId('our-team'), null, 0, $about);
        $this->item($menu, 'Our History', 'page', $this->pageId('our-history'), null, 1, $about);

        $this->item($menu, 'Services', 'page', $this->pageId('services'), null, 2);
        $this->item($menu, 'News', 'section', $this->sectionId('news'), null, 3);
        $this->item($menu, 'Blog', 'section', $this->sectionId('blog'), null, 4);
        $this->item($menu, 'Gallery', 'album_list', null, null, 5);
        $this->item($menu, 'Downloads', 'download_list', null, null, 6);
    }

    private function seedFooterMenu(): void
    {
        $menu = CmsMenu::query()->firstOrCreate(['position' => 'footer'], ['name' => 'Footer', 'is_active' => true]);

        $this->item($menu, 'About Us', 'page', $this->pageId('about-us'), null, 0);
        $this->item($menu, 'Services', 'page', $this->pageId('services'), null, 1);
        $this->item($menu, 'Contact', 'page', $this->pageId('contact'), null, 2);
    }

    private function item(
        CmsMenu $menu,
        string $label,
        string $targetType,
        ?int $targetId,
        ?string $targetUrl,
        int $sortOrder,
        ?CmsMenuItem $parent = null,
    ): CmsMenuItem {
        return CmsMenuItem::query()->firstOrCreate(
            ['menu_id' => $menu->id, 'parent_id' => $parent?->id, 'label' => $label],
            [
                'target_type' => $targetType,
                'target_id' => $targetId,
                'target_url' => $targetUrl,
                'sort_order' => $sortOrder,
                'is_active' => true,
            ]
        );
    }

    private function seedIndonesianContent(): void
    {
        $menuLabels = [
            'Home' => 'Beranda',
            'About Us' => 'Tentang Kami',
            'Our Team' => 'Tim Kami',
            'Our History' => 'Sejarah Kami',
            'Services' => 'Layanan',
            'News' => 'Berita',
            'Blog' => 'Blog',
            'Gallery' => 'Galeri',
            'Downloads' => 'Unduhan',
            'Contact' => 'Kontak',
        ];

        CmsMenuItem::query()->each(function (CmsMenuItem $item) use ($menuLabels): void {
            if (isset($menuLabels[$item->label])) {
                $item->setTranslations(['id' => ['label' => $menuLabels[$item->label]]]);
            }
        });

        $pages = [
            'about-us' => ['Tentang Kami', 'Kenali siapa kami, misi kami, dan tim di balik karya kami.'],
            'services' => ['Layanan', 'Kami menyediakan berbagai layanan digital untuk membantu bisnis Anda tumbuh.'],
            'contact' => ['Kontak', 'Hubungi kami untuk mendiskusikan proyek Anda.'],
        ];

        foreach ($pages as $slug => [$title, $excerpt]) {
            CmsPage::query()->where('slug', $slug)->first()?->setTranslations(['id' => [
                'title' => $title,
                'excerpt' => $excerpt,
                'body' => "<h2>{$title}</h2>\n<p>{$excerpt}</p>",
            ]]);
        }

        CmsMediaGalleryImage::query()->where('caption', 'Our studio')->first()
            ?->setTranslations(['id' => ['caption' => 'Studio kami']]);

        foreach (['news' => 'Berita', 'blog' => 'Blog'] as $slug => $title) {
            CmsSection::query()->where('slug', $slug)->first()?->setTranslations(['id' => ['title' => $title]]);
        }

        CmsArticle::query()->published()->latest('published_at')->take(3)->get()
            ->each(fn (CmsArticle $article) => $article->setTranslations(['id' => [
                'title' => "{$article->title} (Bahasa Indonesia)",
                'excerpt' => 'Ringkasan artikel dalam Bahasa Indonesia.',
                'body' => '<p>Isi artikel ini ditampilkan dalam Bahasa Indonesia untuk menguji pengalih bahasa.</p>',
            ]]));
    }

    private function pageId(string $slug): ?int
    {
        return CmsPage::query()->where('slug', $slug)->value('id');
    }

    private function sectionId(string $slug): ?int
    {
        return CmsSection::query()->where('slug', $slug)->value('id');
    }
}
