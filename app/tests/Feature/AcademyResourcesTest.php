<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SynApps\Modules\Academy\Models\AcademyResource;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\DeliveryInput;
use SynApps\Modules\Academy\Models\LiveSessionRegistration;
use SynApps\Modules\Academy\Models\SupportTicket;
use SynApps\Modules\Commerce\Models\Order;
use SynApps\Modules\Commerce\Models\Voucher;
use SynApps\Modules\Commerce\Services\CheckoutCatalog;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
});

function resourcesUser(string $role = 'user'): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

    return $user->refresh();
}

it('withholds draft e-books and only downloads a published private e-book with course access', function (): void {
    Storage::fake('local');
    $course = Course::factory()->create(['status' => 'published']);
    CourseVersion::factory()->create(['course_id' => $course->id, 'published_at' => now(), 'workflow_status' => 'published']);
    $admin = resourcesUser('admin');
    $learner = resourcesUser();
    $slug = 'panduan-arus-kas';

    $this->actingAs($admin)->get(route('backend.academy.resources.index'))->assertOk()->assertSeeText('Resource Catalog');
    $data = ['slug' => $slug, 'kind' => 'ebook', 'title' => 'Panduan Arus Kas', 'status' => 'draft',
        'content' => 'Materi privat PDF.', 'access_course_id' => $course->id];
    $this->post(route('backend.academy.resources.store'), $data)->assertSessionHasNoErrors()->assertRedirect();

    $detail = route('academy.resources.show', $slug);
    $download = route('academy.resources.download', $slug);
    $edit = route('backend.academy.resources.update', $slug);
    $reader = route('academy.resources.read', $slug);
    $position = route('academy.resources.position', $slug);
    $this->get($detail)->assertNotFound();
    $this->get($reader)->assertNotFound();
    $this->put($edit, array_replace($data, ['status' => 'published']))->assertSessionHasErrors('attachment');
    $this->put($edit, array_replace($data, [
        'status' => 'published', 'attachment' => UploadedFile::fake()->createWithContent('guide.pdf', '%PDF-1.7'),
    ]))->assertSessionHasNoErrors()->assertRedirect();
    Storage::disk('local')->assertExists(AcademyResource::sole()->attachment_path);

    $this->actingAs($learner)->get(route('academy.resources.index'))->assertOk()->assertSeeText('Panduan Arus Kas');
    $this->get($detail)->assertOk()->assertDontSeeText('Materi privat PDF.');
    $resource = AcademyResource::sole();
    $document = route('academy.resources.document', [$slug, $resource->ebookEdition()]);
    $this->get($download)->assertForbidden();
    $this->get($reader)->assertForbidden();
    $this->get($document)->assertForbidden();
    $this->post($position, ['page' => 2, 'edition' => $resource->ebookEdition()])->assertForbidden();
    CourseEntitlement::factory()->create(['user_id' => $learner->id, 'course_id' => $course->id, 'starts_at' => now()]);
    $this->get($detail)->assertOk()->assertSeeText('Materi privat PDF.')->assertSeeText('Read e-book');
    $this->get($download)->assertDownload($slug.'.pdf');
    $this->get($reader)->assertOk()->assertSee($document.'#page=1');
    $this->get($document, ['Range' => 'bytes=0-5'])->assertStatus(206)->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Content-Disposition', 'inline; filename='.$slug.'.pdf');
    $this->post($position, ['page' => 2, 'edition' => $resource->ebookEdition()])->assertRedirect($reader);

    CourseEntitlement::where('user_id', $learner->id)->update(['revoked_at' => now()]);
    $this->get($document)->assertForbidden();
    $this->get($reader)->assertForbidden();
    $this->post($position, ['page' => 3, 'edition' => $resource->ebookEdition()])->assertForbidden();
    $this->assertDatabaseHas('academy_ebook_positions', ['user_id' => $learner->id, 'page' => 2]);
});

it('saves a personal reading position and applies the download setting and PDF edition', function (): void {
    Storage::fake('local');
    $admin = resourcesUser('admin');
    $reader = resourcesUser();
    $other = resourcesUser();
    $slug = 'catatan-keuangan';
    $detail = route('academy.resources.show', $slug);
    $reading = route('academy.resources.read', $slug);
    $position = route('academy.resources.position', $slug);
    $download = route('academy.resources.download', $slug);
    $edit = route('backend.academy.resources.update', $slug);
    $data = ['slug' => $slug, 'title' => 'Catatan Keuangan', 'kind' => 'ebook', 'status' => 'published',
        'ebook_page_count' => 18, 'download_enabled' => 0];

    $this->actingAs($admin)->post(route('backend.academy.resources.store'), [
        ...$data, 'attachment' => UploadedFile::fake()->create('catatan.pdf', 5, 'application/pdf'),
    ])->assertSessionHasNoErrors()->assertRedirect();
    $resource = AcademyResource::sole();
    $edition = $resource->ebookEdition();
    $document = route('academy.resources.document', [$slug, $edition]);

    $this->actingAs($reader)->get($detail)->assertOk()->assertSeeText('Read e-book')->assertDontSeeText('Download PDF');
    $this->get($download)->assertForbidden();
    $this->get($reading)->assertOk()->assertSeeText('Save page')->assertSeeText('of 18')->assertSee($document.'#page=1');
    $this->from($reading)->post($position, ['page' => 19, 'edition' => $edition])->assertSessionHasErrors('page');
    $this->post($position, ['page' => 9, 'edition' => $edition, 'user_id' => $other->id])->assertRedirect($reading);
    $this->get($reading)->assertOk()->assertSeeText('Reading position saved.')->assertSee($document.'#page=9');
    $this->get($detail)->assertOk()->assertSeeText('Resume reading · Page 9');
    $this->post($position, ['page' => 3, 'edition' => $edition])->assertRedirect($reading);
    $this->get($reading)->assertOk()->assertSee($document.'#page=3');
    $this->actingAs($other)->get($reading)->assertOk()->assertSee($document.'#page=1');
    $this->assertDatabaseCount('academy_ebook_positions', 1);

    $this->actingAs($admin)->put($edit, [
        ...$data, 'ebook_page_count' => 10, 'download_enabled' => 1,
        'attachment' => UploadedFile::fake()->create('revised.pdf', 5, 'application/pdf'),
    ])->assertSessionHasNoErrors()->assertRedirect();
    $newEdition = $resource->refresh()->ebookEdition();
    expect($newEdition)->not->toBe($edition);
    $this->actingAs($reader)->get($detail)->assertOk()->assertSeeText('Read e-book')->assertSeeText('Download PDF');
    $this->get($reading)->assertOk()->assertSee(route('academy.resources.document', [$slug, $newEdition]).'#page=1');
    $this->get($document)->assertNotFound();
    $this->from($reading)->post($position, ['page' => 4, 'edition' => $edition])->assertSessionHasErrors('page');
    $this->post($position, ['page' => 4, 'edition' => $newEdition])->assertRedirect($reading);
    $this->assertDatabaseHas('academy_ebook_positions', ['user_id' => $reader->id, 'edition' => $newEdition, 'page' => 4]);
    $this->get($download)->assertDownload($slug.'.pdf');
});

it('lets guests read a public e-book and sign in to save a page', function (): void {
    Storage::fake('local')->put('academy-resources/guest.pdf', '%PDF-1.7');
    $resource = AcademyResource::create([
        'slug' => 'guest-ebook', 'kind' => 'ebook', 'title' => 'Panduan Terbuka',
        'status' => 'published', 'attachment_path' => 'academy-resources/guest.pdf',
    ]);

    $this->get(route('academy.resources.read', $resource->slug))->assertOk()
        ->assertSeeText('Sign in to save your page')->assertDontSeeText('Save page');
    $this->get(route('academy.resources.document', [$resource->slug, $resource->ebookEdition()]))->assertOk();
    $this->post(route('academy.resources.position', $resource->slug), ['page' => 2])->assertRedirect(route('auth.login'));
});

it('sells a standalone e-book with a product voucher and revokes purchase access on refund', function (): void {
    config(['finance_payment_hub.enabled' => false]);
    Storage::fake('local');
    $admin = resourcesUser('admin');
    $student = resourcesUser();
    $other = resourcesUser();
    $slug = 'panduan-pembelian';
    $detail = route('academy.resources.show', $slug);
    $reader = route('academy.resources.read', $slug);
    $checkout = route('commerce.checkout.store', ['ebook', $slug]);
    $preview = route('commerce.checkout.preview', ['ebook', $slug, 'voucher' => 'BOOK-10']);

    $this->actingAs($admin)->post(route('backend.academy.resources.store'), [
        'slug' => $slug, 'kind' => 'ebook', 'title' => 'Panduan Pembelian', 'status' => 'published',
        'content' => 'Materi lengkap pembeli.', 'ebook_price' => 35000, 'ebook_sales_open' => 1,
        'attachment' => UploadedFile::fake()->createWithContent('book.pdf', '%PDF-1.7'),
    ])->assertSessionHasNoErrors()->assertRedirect();
    $book = AcademyResource::sole();
    $document = route('academy.resources.document', [$slug, $book->ebookEdition()]);
    $download = route('academy.resources.download', $slug);
    $this->assertDatabaseHas('user_activities', ['user_id' => $admin->id, 'action' => 'commerce.ebook.offer.updated']);
    expect(app(CheckoutCatalog::class)->hasAvailableProduct(true))->toBeTrue();
    $this->get(route('backend.commerce.vouchers.index'))->assertOk()->assertSeeText('E-book · Panduan Pembelian');
    $this->post(route('backend.commerce.vouchers.store'), [
        'code' => 'BOOK-10', 'product' => 'ebook:'.$book->id, 'discount_type' => 'percentage', 'discount_value' => 10, 'valid_days' => 7,
    ])->assertSessionHasNoErrors()->assertRedirect();

    auth()->logout();
    $this->get($detail)->assertOk()->assertSeeText('Sign in to purchase')->assertSeeText('Rp 35.000')->assertDontSeeText('Materi lengkap pembeli.');
    $this->get($reader)->assertForbidden();
    $this->get($document)->assertForbidden();
    $this->get($download)->assertForbidden();
    $this->post($checkout)->assertRedirect(route('auth.login'));

    $this->actingAs($student)->get($preview)->assertOk()->assertSeeText('Rp 31.500');
    $this->from($preview)->post($checkout, ['voucher' => 'BOOK-10', 'expected_amount_minor' => 1])->assertSessionHasErrors('price');
    $this->post($checkout, ['voucher' => 'BOOK-10', 'expected_amount_minor' => 3150000])->assertRedirect();
    $order = Order::sole();
    expect($order->academy_resource_id)->toBe($book->id)->and($order->amount_minor)->toBe(3150000)
        ->and($order->status)->toBe('pending');
    $this->get($reader)->assertForbidden();

    $this->actingAs($admin)->post(route('backend.commerce.orders.confirm', $order->public_id))->assertRedirect();
    $this->actingAs($student)->get($reader)->assertOk();
    $this->get($document)->assertOk();
    $this->get($download)->assertDownload($slug.'.pdf');
    $this->get(route('commerce.orders.show', $order->public_id))->assertOk()->assertSeeText('Read e-book')->assertSee($reader);
    $this->post($checkout)->assertRedirect(route('commerce.orders.show', $order->public_id));
    $this->assertDatabaseCount('commerce_orders', 1);
    $this->actingAs($other)->get($reader)->assertForbidden();

    $this->actingAs($admin)->put(route('backend.academy.resources.update', $slug), [
        'slug' => $slug, 'kind' => 'ebook', 'title' => $book->title, 'status' => 'published',
        'ebook_price' => 36000, 'ebook_sales_open' => 0,
    ])->assertSessionHasNoErrors()->assertRedirect();
    $this->actingAs($other)->get($detail)->assertOk()->assertSeeText('New purchases are currently unavailable.');
    $this->post($checkout)->assertNotFound();
    $this->actingAs($student)->get($reader)->assertOk();

    $this->actingAs($admin)->post(route('backend.commerce.orders.refund', $order->public_id), ['reason' => 'Refund test'])->assertRedirect();
    $this->actingAs($student)->get($reader)->assertForbidden();
    $this->get($download)->assertForbidden();
    $this->get($document)->assertForbidden();
    expect($order->refresh()->status)->toBe('refunded');
    $this->assertDatabaseCount('academy_course_entitlements', 0);
});

it('keeps e-book pricing permission separate from resource editing and activates a fully covered purchase', function (): void {
    config(['finance_payment_hub.enabled' => false]);
    Storage::fake('local')->put('academy-resources/discounted.pdf', '%PDF-1.7');
    $book = AcademyResource::create([
        'slug' => 'voucher-ebook', 'kind' => 'ebook', 'title' => 'E-book Voucher', 'status' => 'published',
        'attachment_path' => 'academy-resources/discounted.pdf', 'ebook_price_minor' => 1250000,
    ]);
    $editor = resourcesUser('instructor');
    RolePermission::create([
        'role_id' => $editor->roles()->firstOrFail()->id, 'module_slug' => 'academy', 'feature_slug' => 'operations',
        'can_read' => true, 'can_update' => true,
    ]);
    $edit = route('backend.academy.resources.update', $book->slug);
    $resourceFields = ['slug' => $book->slug, 'title' => 'E-book Revisi', 'kind' => 'ebook', 'status' => 'published'];
    $this->actingAs($editor)->put($edit, [...$resourceFields, 'ebook_price' => null])->assertForbidden();
    $this->put($edit, [...$resourceFields, 'kind' => 'guide'])->assertSessionHasErrors('kind');
    $this->put($edit, $resourceFields)->assertSessionHasNoErrors()->assertRedirect();
    expect($book->refresh()->ebook_price_minor)->toBe(1250000);

    $student = resourcesUser();
    $voucher = Voucher::create([
        'code' => 'BOOK-FULL', 'product_type' => 'ebook', 'target_id' => $book->id,
        'discount_type' => 'percentage', 'discount_value' => 100, 'expires_at' => now()->addDay(),
    ]);
    $checkout = route('commerce.checkout.store', ['ebook', $book->slug]);
    $this->actingAs($student)->post($checkout, ['voucher' => $voucher->code, 'expected_amount_minor' => 0])->assertRedirect();
    $order = Order::sole();
    expect($order->status)->toBe('activated')->and($order->access_ends_at)->toBeNull();
    $this->get(route('academy.resources.read', $book->slug))->assertOk();
    $this->post($checkout, ['voucher' => $voucher->code])->assertRedirect(route('commerce.orders.show', $order->public_id));
    $this->assertDatabaseCount('commerce_orders', 1);
});

it('serves only the public excerpt before purchase and clears previews when the full PDF changes', function (): void {
    config(['finance_payment_hub.enabled' => false]);
    $disk = Storage::fake('local');
    $admin = resourcesUser('admin');
    $slug = 'sample-edition';
    $detail = route('academy.resources.show', $slug);
    $reader = route('academy.resources.read', $slug);
    $preview = route('academy.resources.preview', $slug);
    $sampleFile = route('academy.resources.preview-pdf', $slug);
    $download = route('academy.resources.download', $slug);
    $store = route('backend.academy.resources.store');
    $edit = route('backend.academy.resources.update', $slug);
    $pdf = static fn (string $body) => UploadedFile::fake()->createWithContent('resource.pdf', "%PDF-1.7\n".$body);
    $data = ['slug' => $slug, 'kind' => 'ebook', 'title' => 'Contoh Buku', 'status' => 'published', 'ebook_price' => 29000];

    $this->actingAs($admin)->post($store, [...$data, 'attachment' => $pdf('full-pages'), 'ebook_preview' => $pdf('full-pages')])
        ->assertSessionHasErrors('ebook_preview');
    expect($disk->allFiles())->toBe([]);
    $this->post($store, [...$data, 'attachment' => $pdf('full-pages'), 'ebook_preview' => $pdf('sample-only')])
        ->assertSessionHasNoErrors()->assertRedirect();
    $book = AcademyResource::sole();
    $oldPreview = $book->ebook_preview_path;
    $disk->assertExists($oldPreview);

    auth()->logout();
    $this->get($detail)->assertOk()->assertSeeText('Read preview');
    $this->get($preview)->assertOk()->assertSeeText('E-book preview')->assertSee($sampleFile)
        ->assertDontSeeText('Save page')->assertDontSeeText('Download PDF');
    $response = $this->get($sampleFile)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('Content-Disposition', 'inline; filename='.$slug.'-preview.pdf');
    expect(file_get_contents($response->baseResponse->getFile()->getPathname()))->toBe("%PDF-1.7\nsample-only");
    $this->get($reader)->assertForbidden();
    $this->get($download)->assertForbidden();

    $this->actingAs($admin)->put($edit, [...$data, 'ebook_sales_open' => 0])->assertSessionHasNoErrors()->assertRedirect();
    $disk->assertExists($oldPreview);
    $this->put($edit, [...$data, 'attachment' => $pdf('next-full')])->assertSessionHasNoErrors()->assertRedirect();
    $disk->assertMissing($oldPreview);
    expect($book->refresh()->ebook_preview_path)->toBeNull();
    $this->get($sampleFile)->assertNotFound();
    $this->put($edit, [...$data, 'ebook_preview' => $pdf('new-sample')])->assertSessionHasNoErrors()->assertRedirect();
    $newPreview = $book->refresh()->ebook_preview_path;
    $disk->assertExists($newPreview);
    $this->put($edit, [...$data, 'status' => 'archived'])->assertSessionHasNoErrors()->assertRedirect();
    $this->get($sampleFile)->assertNotFound();
    $this->put($edit, [...$data, 'remove_ebook_preview' => 1])->assertSessionHasNoErrors()->assertRedirect();
    $disk->assertMissing($newPreview);
    $this->get($preview)->assertNotFound();
});

it('lists only e-books the signed-in learner bought or saved and can still read', function (): void {
    config(['finance_payment_hub.enabled' => false]);
    $disk = Storage::fake('local');
    $learner = resourcesUser();
    $other = resourcesUser();
    $admin = resourcesUser('admin');
    $course = Course::factory()->create(['status' => 'published']);
    CourseVersion::factory()->create(['course_id' => $course->id, 'published_at' => now(), 'workflow_status' => 'published']);
    $grant = CourseEntitlement::factory()->create(['user_id' => $learner->id, 'course_id' => $course->id, 'starts_at' => now()]);
    $ebook = static function (string $slug, string $title, array $fields = []) use ($disk): AcademyResource {
        $path = 'academy-resources/'.$slug.'.pdf';
        $disk->put($path, '%PDF-1.7');

        return AcademyResource::create([
            'slug' => $slug, 'kind' => 'ebook', 'title' => $title, 'status' => 'published', 'attachment_path' => $path, ...$fields,
        ]);
    };
    $unstarted = $ebook('no-saved-page', 'Ada di katalog saja');
    $public = $ebook('saved-public', 'Bacaan tersimpan', ['ebook_page_count' => 5]);
    $included = $ebook('course-ebook', 'Bacaan dalam kelas', ['access_course_id' => $course->id]);
    $paid = $ebook('bought', 'Buku sudah dibeli', ['ebook_price_minor' => 1000000]);
    $otherBook = $ebook('other-book', 'Bacaan akun lain');

    $shelf = route('academy.resources.my-ebooks');
    $this->get($shelf)->assertRedirect(route('auth.login'));
    $this->actingAs($other)->post(route('academy.resources.position', $otherBook->slug), ['page' => 2, 'edition' => $otherBook->ebookEdition()])->assertRedirect();
    $this->actingAs($learner);
    foreach ([$public, $included] as $book) {
        $this->post(route('academy.resources.position', $book->slug), ['page' => 3, 'edition' => $book->ebookEdition()])->assertRedirect();
    }
    $this->post(route('commerce.checkout.store', ['ebook', $paid->slug]))->assertRedirect();
    $order = Order::sole();
    $this->get($shelf)->assertOk()->assertSeeText($public->title)->assertSeeText($included->title)
        ->assertSeeText('Saved page 3 of 5')->assertDontSeeText($otherBook->title)->assertDontSeeText($unstarted->title)
        ->assertDontSeeText($paid->title);
    $this->actingAs($admin)->post(route('backend.commerce.orders.confirm', $order->public_id))->assertRedirect();
    $response = $this->actingAs($learner)->get($shelf)->assertOk()->assertSeeText($paid->title)->assertSeeText('Access activated');
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue()
        ->and($response->headers->hasCacheControlDirective('private'))->toBeTrue();

    $public->update(['attachment_path' => 'academy-resources/'.Str::uuid().'.pdf']);
    $disk->put($public->attachment_path, '%PDF-1.7');
    $grant->update(['revoked_at' => now()]);
    $this->get($shelf)->assertOk()->assertSeeText($public->title)->assertDontSeeText('Saved page 3 of 5')->assertDontSeeText($included->title);
    $this->actingAs($admin)->post(route('backend.commerce.orders.refund', $order->public_id), ['reason' => 'Shelf refund test'])->assertRedirect();
    $this->actingAs($learner)->get($shelf)->assertOk()->assertDontSeeText($paid->title);
});

it('keeps the live join destination behind registration and the session window', function (): void {
    $admin = resourcesUser('admin');
    $learner = resourcesUser();
    $slug = 'kelas-live-anggaran';
    $externalUrl = 'https://example.test/session-room';

    $this->actingAs($admin)->post(route('backend.academy.resources.store'), [
        'slug' => $slug, 'kind' => 'live', 'title' => 'Kelas Live Anggaran', 'status' => 'published',
        'join_url' => $externalUrl, 'starts_at' => now()->addHour()->format('Y-m-d H:i:s'),
        'ends_at' => now()->addHours(2)->format('Y-m-d H:i:s'),
    ])->assertSessionHasNoErrors()->assertRedirect();
    $detail = route('academy.resources.show', $slug);
    $join = route('academy.resources.join', $slug);
    $registration = route('academy.resources.register', $slug);

    $this->actingAs($learner)->get($detail)->assertOk()->assertDontSee($externalUrl);
    $this->get($join)->assertForbidden();
    $this->post($registration)->assertRedirect($detail);
    $this->post($registration)->assertRedirect($detail);
    $this->assertDatabaseCount('academy_resource_registrations', 1);
    $this->get($join)->assertConflict();
    $this->travel(90)->minutes();
    $this->get($join)->assertRedirect($externalUrl);
    $this->travel(35)->minutes();
    $this->get($join)->assertConflict();
});

it('requires a host to open moderated sessions and tracks only the first explicit join', function (): void {
    $admin = resourcesUser('admin');
    $student = resourcesUser();
    $guestAccount = resourcesUser();
    $slug = 'moderated-budget';
    $url = 'https://example.test/moderated-room';
    $data = [
        'slug' => $slug, 'kind' => 'live', 'title' => 'Live Anggaran', 'status' => 'published', 'host_required' => 1, 'join_url' => $url,
        'starts_at' => now()->addMinutes(30)->format('Y-m-d H:i:s'), 'ends_at' => now()->addHour()->format('Y-m-d H:i:s'),
    ];
    $open = route('backend.academy.resources.room', [$slug, 'open']);
    $close = route('backend.academy.resources.room', [$slug, 'close']);
    $join = route('academy.resources.join', $slug);

    $this->actingAs($admin)->post(route('backend.academy.resources.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
    $this->post($open)->assertConflict();
    $this->actingAs($student)->post(route('academy.resources.register', $slug))->assertRedirect();
    $this->post($join)->assertConflict();

    $this->travel(16)->minutes();
    $this->get(route('academy.resources.show', $slug))->assertOk()->assertSeeText('Waiting for host')->assertDontSee($url);
    $this->post($join)->assertConflict();
    $this->post($open)->assertRedirect(route(config('synapps.auth.routes.after_login_frontend', 'auth.login')));
    $this->actingAs($admin)->post($open)->assertRedirect();
    $this->post($open)->assertRedirect();
    $this->assertDatabaseHas('user_activities', ['action' => 'academy.live.room.open', 'user_id' => $admin->id]);
    expect(DB::table('user_activities')->where('action', 'academy.live.room.open')->count())->toBe(1);
    $this->actingAs($guestAccount)->post($join)->assertForbidden();

    $this->actingAs($student)->get($join)->assertRedirect($url);
    $registration = LiveSessionRegistration::sole();
    expect($registration->first_join_at)->toBeNull();
    $this->post($join)->assertRedirect($url)->assertHeader('Referrer-Policy', 'no-referrer');
    $first = $registration->refresh()->first_join_at;
    expect($first)->not->toBeNull()->and($registration->attendance_status)->toBeNull();
    $this->travel(3)->minutes();
    $this->post($join)->assertRedirect($url);
    expect($registration->refresh()->first_join_at->equalTo($first))->toBeTrue();

    $this->actingAs($admin)->post($close)->assertRedirect();
    $this->actingAs($student)->get(route('academy.resources.show', $slug))->assertOk()->assertSeeText('Room closed')->assertDontSeeText('Join live session');
    $this->post($join)->assertConflict();
    $this->actingAs($admin)->post($open)->assertRedirect();
    $this->put(route('backend.academy.resources.update', $slug), [...$data, 'join_url' => 'https://example.test/new-room'])
        ->assertSessionHasNoErrors()->assertRedirect();
    $this->actingAs($student)->post($join)->assertConflict();
    $this->travel(45)->minutes();
    $this->actingAs($admin)->post($open)->assertConflict();
});

it('lets authorized staff mark and export live attendance without mixing sessions or learner records', function (): void {
    $admin = resourcesUser('admin');
    $reader = resourcesUser('finance');
    $student = resourcesUser();
    $other = resourcesUser();
    $student->update(['name' => '=CSV formula']);
    RolePermission::create([
        'role_id' => $reader->roles()->firstOrFail()->id, 'module_slug' => 'academy', 'feature_slug' => 'operations',
        'can_read' => true, 'can_update' => false,
    ]);
    $session = AcademyResource::create([
        'slug' => 'attendance-class', 'kind' => 'live', 'title' => 'Kelas Pencatatan', 'status' => 'published',
        'starts_at' => now()->addMinutes(10), 'ends_at' => now()->addHour(), 'join_url' => 'https://example.test/attendance',
    ]);
    $elsewhere = AcademyResource::create([
        'slug' => 'another-live', 'kind' => 'live', 'title' => 'Sesi Lain', 'status' => 'published',
        'starts_at' => now()->subHour(), 'ends_at' => now()->addMinutes(10), 'join_url' => 'https://example.test/other',
    ]);
    $foreign = $elsewhere->liveRegistrations()->create(['user_id' => $other->id, 'registered_at' => now()->subHour()]);
    $roster = route('backend.academy.resources.roster', $session->slug);
    $export = route('backend.academy.resources.roster.export', $session->slug);
    $register = route('academy.resources.register', $session->slug);
    $detail = route('academy.resources.show', $session->slug);
    $this->actingAs($student)->post($register)->assertRedirect();
    $registration = $session->liveRegistrations()->sole();
    $mark = route('backend.academy.resources.roster.mark', [$session->slug, $registration->id]);

    $this->get($roster)->assertRedirect(route(config('synapps.auth.routes.after_login_frontend', 'auth.login')));
    $this->actingAs($reader)->get($roster)->assertOk()->assertSeeText($student->name)->assertDontSeeText('Export CSV');
    $this->put($mark, ['attendance' => 'present'])->assertForbidden();
    $this->get($export)->assertForbidden();
    $this->actingAs($admin)->put($mark, ['attendance' => 'present'])->assertConflict();
    $this->travel(11)->minutes();
    $this->put(route('backend.academy.resources.roster.mark', [$session->slug, $foreign->id]), ['attendance' => 'present'])->assertNotFound();
    $this->from($roster)->put($mark, ['attendance' => 'unknown'])->assertSessionHasErrors('attendance');
    $this->put($mark, ['attendance' => 'present'])->assertRedirect($roster);
    $stamp = $registration->refresh()->attendance_marked_at;
    expect($registration->attendance_marked_by)->toBe($admin->id)->and($registration->first_join_at)->toBeNull();
    $this->travel(1)->minutes();
    $this->put($mark, ['attendance' => 'present'])->assertRedirect();
    expect($registration->refresh()->attendance_marked_at->equalTo($stamp))->toBeTrue();

    $this->get($roster.'?attendance=unmarked')->assertOk()->assertDontSeeText($student->name);
    $csv = $this->get($export.'?attendance=present')->assertOk()->assertDownload($session->slug.'-attendance.csv')->streamedContent();
    expect($csv)->toContain("'=CSV formula")->toContain('Present')->not->toContain($other->email);
    $this->actingAs($student)->get($detail)->assertOk()->assertSeeText('Attendance · Present');
    $this->actingAs($other)->get($detail)->assertOk()->assertDontSeeText('Attendance · Present');

    $this->actingAs($admin)->put($mark, ['attendance' => 'unmarked'])->assertRedirect($roster);
    expect($registration->refresh()->attendance_status)->toBeNull()->and($registration->attendance_marked_by)->toBeNull();
    $this->assertDatabaseHas('user_activities', ['action' => 'academy.live.attendance.updated', 'user_id' => $admin->id]);
});

it('keeps support conversations scoped and saves delivery inputs and an admin report', function (): void {
    $learner = resourcesUser();
    $other = resourcesUser();
    $admin = resourcesUser('admin');
    $delivery = route('backend.academy.delivery.index');

    $this->actingAs($learner)->post(route('academy.support.store'), [
        'category' => 'learning', 'subject' => 'Kendala kelas', 'body' => 'Progress belum muncul.',
    ])->assertRedirect();
    $ticket = SupportTicket::sole();
    expect($ticket->user_id)->toBe($learner->id);
    $this->actingAs($other)->get(route('academy.support.index'))->assertOk()->assertDontSeeText($ticket->subject);
    $this->actingAs(resourcesUser('finance'))->get($delivery)->assertForbidden();
    $this->actingAs($admin)->get(route('backend.academy.support.index'))->assertOk()->assertSeeText($ticket->subject);
    $this->put(route('backend.academy.support.update', $ticket->public_id), [
        'status' => 'resolved', 'reply' => 'Progress sekarang tersedia.',
    ])->assertRedirect();
    $this->get($delivery)->assertOk()->assertSeeText('Institutions and seats');

    $this->put(route('backend.academy.delivery.save', 'institutions'), [
        'status' => 'Ready', 'owner' => 'Platform Admin', 'reference' => 'Template paket seat', 'notes' => 'Siapkan data uji.',
    ])->assertRedirect();
    expect(DeliveryInput::findOrFail('institutions')->reference)->toBe('Template paket seat');
    $this->get($delivery)->assertSee('value="Template paket seat"', false);
    $this->get(route('backend.academy.report.index'))->assertOk()->assertSeeText('Completed enrollments');
    $this->get(route('backend.academy.report.export'))->assertDownload('finance-school-summary.csv');
    $this->actingAs($learner)->get(route('academy.support.index'))->assertOk()->assertSeeText('Progress sekarang tersedia.');
});
