<?php

declare(strict_types=1);

use Illuminate\Support\HtmlString;
use Livewire\Livewire;
use VmEngine\Cms\Models\CmsMenu;
use VmEngine\Cms\Models\CmsMenuItem;
use VmEngine\Cms\Models\CmsPage;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

it('renders the academy home for visitors', function () {
    $this->followingRedirects()->get(route('home.landing'))->assertOk()->assertSee('Sekolah Keuangan');
});

it('renders the login form for visitors', function () {
    $this->get(route('auth.login'))->assertOk();
});

it('keeps shared UI labels in English on an Indonesian request', function () {
    app()->setLocale('id');
    app()->setFallbackLocale('id');

    expect(__('Close'))->toBe('Close')
        ->and(__('Search pages and content…'))->toBe('Search pages and content…')
        ->and(__('home::menu.be.index'))->toBe('Dashboard')
        ->and(__('auth::menu.be.settings'))->toBe('Settings')
        ->and(__('cms::labels.title'))->toBe('Title')
        ->and(__('synauth::users.name'))->toBe('Name')
        ->and(__('synauth::users.status.active'))->toBe('Active');

    $user = User::factory()->create();
    $user->roles()->attach(Role::factory()->dev()->create());

    $this->actingAs($user)->get(route('backend.auth.users.index'))
        ->assertOk()->assertSeeText('User Management')->assertSeeText('Actions')->assertDontSeeText('Aksi');
});

it('prefers English CMS navigation labels without changing the page locale', function () {
    app()->setLocale('id');
    config([
        'synapps.apps.multi_language' => true,
        'synapps.apps.enabled_languages' => ['id', 'en'],
        'synapps.modules.cms.primary_locale' => 'id',
    ]);

    $menu = CmsMenu::factory()->create(['position' => 'header']);
    $item = CmsMenuItem::factory()->create(['menu_id' => $menu->id, 'label' => 'Pustaka Publik']);
    $item->setTranslations(['en' => ['label' => 'Public Library']]);

    $this->followingRedirects()->get(route('home.landing'))
        ->assertOk()->assertSeeText('Public Library')->assertDontSeeText('Pustaka Publik');

    expect($item->refresh()->label)->toBe('Pustaka Publik');
});

it('returns a reload screen for the old Livewire endpoint even when debugging is enabled', function () {
    config(['app.debug' => true]);
    $currentPage = route('auth.login').'?from=academy';

    $this->withHeaders([
        'X-Livewire' => '1',
        'Content-Type' => 'application/json',
        'Referer' => $currentPage,
    ])->post('/livewire-00000000/update')
        ->assertMethodNotAllowed()
        ->assertHeader('X-Finance-School-Recovery', 'reload')
        ->assertSeeText('Reload required')
        ->assertSeeText('Reload page')
        ->assertSee('href="'.e($currentPage).'"', false)
        ->assertDontSeeText('MethodNotAllowedHttpException');
});

it('falls back to sign in when the old Livewire request refers to another site', function () {
    $this->withHeaders([
        'X-Livewire' => '1',
        'Content-Type' => 'application/json',
        'Referer' => 'https://other.example.test/page',
    ])->post('/livewire-00000000/update')
        ->assertSee('href="'.e(route('auth.login')).'"', false)
        ->assertDontSee('other.example.test');
});

it('keeps JSON error responses for clients that request them', function () {
    $this->postJson('/livewire-00000000/update', [], ['X-Livewire' => '1'])
        ->assertMethodNotAllowed()
        ->assertExactJson(['message' => 'Reload the page to continue.'])
        ->assertHeader('X-Finance-School-Recovery', 'reload');
});

it('leaves non-Livewire errors and failures on the active endpoint on their normal paths', function () {
    $headers = ['Content-Type' => 'application/json'];
    $this->post('/livewire-00000000/update', [], $headers)
        ->assertMethodNotAllowed()->assertHeaderMissing('X-Finance-School-Recovery');

    $headers['X-Livewire'] = '1';
    $this->post('/login', [], $headers)->assertMethodNotAllowed()->assertHeaderMissing('X-Finance-School-Recovery');
    $this->post(app('livewire')->getUpdateUri(), [], $headers)
        ->assertNotFound()->assertHeaderMissing('X-Finance-School-Recovery');
});

it('redirects guests away from management pages', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('auth.login'));
})->with(['backend.cms.page.index', 'backend.fm.index', 'backend.home.dashboard']);

it('redirects participants without backend access to the public home', function (string $routeName) {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route($routeName))->assertRedirect(route('home.landing'));
})->with(['backend.cms.page.index', 'backend.fm.index']);

it('does not expose the archived todos demo', function () {
    $this->get('/todos')->assertNotFound();
});

it('renders the fallback frontend layout after the todos demo is archived', function () {
    expect(view('synapps::components.layouts.layout', ['slot' => new HtmlString('Page preview')])->render())
        ->toContain('Page preview')
        ->not->toContain('Todos');
});

it('shows an empty CMS library and opens the page editor', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::factory()->dev()->create());

    $this->actingAs($user)->get(route('backend.cms.page.index'))
        ->assertOk()->assertSeeText('No pages yet')->assertSeeText('Add page');

    $this->get(route('backend.cms.page.form'))
        ->assertOk()->assertSeeText('Page content')->assertSeeText('Save');
});

it('shows required field errors and then saves a valid CMS draft', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::factory()->dev()->create());

    Livewire::actingAs($user)->test('cms::backend.page-form')
        ->call('save')
        ->assertHasErrors(['form.title' => 'required', 'form.slug' => 'required'])
        ->assertSeeHtml('id="page-title-error"')
        ->set('form.title', 'Editorial draft')
        ->set('form.slug', 'editorial-draft')
        ->call('save')
        ->assertRedirect(route('backend.cms.page.index'));

    $this->assertDatabaseHas('cms_pages', ['slug' => 'editorial-draft', 'status' => 'draft']);
});

it('filters CMS pages by their own status, including nested pages, and clears the filter', function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::factory()->dev()->create());

    $draft = CmsPage::factory()->create(['title' => 'Editorial draft', 'status' => 'draft']);
    CmsPage::factory()->create(['title' => 'Published child page', 'status' => 'published', 'parent_id' => $draft->id]);

    Livewire::actingAs($user)->test('cms::backend.page-list')
        ->set('filterStatus', 'published')
        ->assertSee('Published child page')
        ->assertDontSee('Editorial draft')
        ->call('clearFilters')
        ->assertSet('filterStatus', '')
        ->assertSee('Editorial draft');
});

it('renders foundation management pages for an authorized developer', function (string $routeName) {
    $role = Role::factory()->dev()->create();
    $user = User::factory()->create();
    $user->roles()->attach($role);

    $this->actingAs($user)->get(route($routeName))->assertOk();
})->with(['backend.cms.page.index', 'backend.fm.index']);

it('redirects backend users without the required module permission', function (string $routeName) {
    $role = Role::factory()->admin()->create();
    $user = User::factory()->create();
    $user->roles()->attach($role);

    $this->actingAs($user)->get(route($routeName))->assertRedirect(route('backend.home.dashboard'));
})->with(['backend.cms.page.index', 'backend.fm.index']);
