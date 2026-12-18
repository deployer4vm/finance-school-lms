<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use SynDB\Modules\Home\Seeders\CmsShowcaseSeeder;
use VmEngine\Cms\Enums\CmsVisibility;
use VmEngine\Cms\Models\CmsArticle;
use VmEngine\Cms\Models\CmsDownload;
use VmEngine\Cms\Models\CmsMediaGallery;
use VmEngine\Cms\Models\CmsMediaGalleryImage;
use VmEngine\Cms\Models\CmsMenu;
use VmEngine\Cms\Models\CmsMenuItem;
use VmEngine\Cms\Models\CmsPage;
use VmEngine\Cms\Support\CmsUrl;
use VmEngine\Fm\Models\FmFile;

use function Pest\Laravel\get;
use function Pest\Laravel\seed;

beforeEach(function () {
    Storage::fake('public');
    seed(CmsShowcaseSeeder::class);
});

it('seeds header and footer menus, public and private downloads, and Indonesian translations', function () {
    expect(CmsMenu::query()->where('position', 'header')->exists())->toBeTrue()
        ->and(CmsMenu::query()->where('position', 'footer')->exists())->toBeTrue()
        ->and(CmsDownload::query()->where('visibility', CmsVisibility::Public->value)->exists())->toBeTrue()
        ->and(CmsDownload::query()->where('visibility', CmsVisibility::Protected->value)->exists())->toBeTrue()
        ->and(CmsPage::query()->where('slug', 'about-us')->firstOrFail()->translate('title', 'id', false))->toBe('Tentang Kami');
});

it('is idempotent', function () {
    $menuItems = CmsMenuItem::query()->count();
    $downloads = CmsDownload::query()->count();
    $galleryImages = CmsMediaGalleryImage::query()->count();
    $body = CmsPage::query()->where('slug', 'ui-ux-design')->value('body');

    seed(CmsShowcaseSeeder::class);

    expect(CmsMenuItem::query()->count())->toBe($menuItems)
        ->and(CmsDownload::query()->count())->toBe($downloads)
        ->and(CmsMediaGallery::query()->count())->toBe(2)
        ->and(CmsMediaGalleryImage::query()->count())->toBe($galleryImages)
        ->and(CmsPage::query()->where('slug', 'ui-ux-design')->value('body'))->toBe($body);
});

it('renders the home page with CMS navigation, hreflang and the latest articles', function () {
    $latest = CmsArticle::query()->published()->latest('published_at')->firstOrFail();

    get('/en')
        ->assertOk()
        ->assertSee('cms-menu--header', false)
        ->assertSee('cms-menu--footer', false)
        ->assertSee('hreflang="id"', false)
        ->assertSee('cms-language-switcher', false)
        ->assertSee('fe-container', false)
        ->assertSee($latest->title);
});

it('renders translated menu labels on the Indonesian home page', function () {
    get('/id')
        ->assertOk()
        ->assertSee('Beranda')
        ->assertSee('Tentang Kami');
});

it('serves the gallery and downloads index pages registered by the menu', function () {
    get('/en/gallery')->assertOk()->assertSee('cms-gallery-index', false);
    get('/en/downloads')->assertOk()->assertSee('cms-download-index', false);
});

it('renders the article meta description in the layout head', function () {
    $article = CmsArticle::query()->published()->latest('published_at')->firstOrFail();
    $article->update(['meta_description' => 'Showcase article meta']);

    get(CmsUrl::to($article))
        ->assertOk()
        ->assertSee('content="Showcase article meta"', false);
});

it('seeds slider and grid media galleries on the UI/UX design page and renders them', function () {
    $page = CmsPage::query()->where('slug', 'ui-ux-design')->firstOrFail();
    $galleries = $page->mediaGalleries()->withCount('images')->get()->keyBy('key');

    expect($galleries->keys()->all())->toBe(['studio-shots', 'process-grid'])
        ->and($galleries['studio-shots']->layout)->toBe('slider')
        ->and($galleries['studio-shots']->images_count)->toBe(2)
        ->and($galleries['process-grid']->layout)->toBe('grid')
        ->and($galleries['process-grid']->images_count)->toBe(1)
        ->and($page->mediaGalleriesEnabled())->toBeTrue()
        ->and($html = $page->renderWithMediaGalleries('body'))
        ->toContain('cms-media-gallery--slider', 'cms-media-gallery--grid', 'Our studio')
        ->and(str_contains($html, '[gallery:'))->toBeFalse();
});

it('stores the shipped dummy images instead of generating them', function () {
    $shipped = dirname(__DIR__, 2).'/database/seeders/images/gallery-0.jpg';
    $file = FmFile::query()->where('relative_path', 'dummy/gallery-0.jpg')->sole();

    expect(Storage::disk('public')->get('fm/public/dummy/gallery-0.jpg'))->toBe(file_get_contents($shipped))
        ->and($file->size)->toBe(filesize($shipped))
        ->and(FmFile::query()->where('relative_path', 'like', 'dummy/%.jpg')->count())->toBe(14);
});
