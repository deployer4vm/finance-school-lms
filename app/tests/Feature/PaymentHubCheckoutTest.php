<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SynApps\Modules\Academy\Models\AcademyResource;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Services\CourseAccess;
use SynApps\Modules\Commerce\Models\Offer;
use SynApps\Modules\Commerce\Models\Order;
use SynApps\Modules\Commerce\Models\Voucher;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
    config(['finance_payment_hub' => [
        'enabled' => true, 'url' => 'https://hub.example.test', 'token' => 'sandbox-api-token',
        'webhook_secret' => 'checkout-test-webhook-secret', 'va_channel' => 'BCA',
    ]]);
    Http::preventStrayRequests();
});

function hubLearner(string $role = 'user'): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

    return $user->refresh();
}

function hubPaidCourse(): Course
{
    $course = Course::factory()->create(['status' => 'published']);
    CourseVersion::factory()->create(['course_id' => $course->id, 'title' => 'Anggaran Keluarga', 'published_at' => now(), 'workflow_status' => 'published']);
    Offer::create(['course_id' => $course->id, 'is_published' => true, 'amount_minor' => 1250000]);

    return $course;
}

function hubPayload(Order $order, string $id, string $status): array
{
    return [
        'id' => $id, 'payment_order_id' => $id, 'client_order_id' => $order->public_id, 'business_reference' => $order->public_id,
        'amount' => ['value' => 12500, 'currency' => 'IDR'], 'status' => $status, 'payment_channel' => 'BCA',
        'attempts' => [['status' => 'PENDING', 'payment_action' => ['type' => 'VIRTUAL_ACCOUNT', 'number' => '1234567890']]],
    ];
}

function signedHubEvent($test, array $data, string $eventId, ?string $secret = null, ?int $timestamp = null, string $type = 'payment.paid')
{
    $body = json_encode(['event_id' => $eventId, 'event_type' => $type, 'data' => $data], JSON_THROW_ON_ERROR);
    $timestamp ??= now()->timestamp;
    $signature = hash_hmac('sha256', $eventId.'.'.$timestamp.'.'.$body, $secret ?? config('finance_payment_hub.webhook_secret'));

    return $test->call('POST', route('api.commerce.payment-hub.events'), [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_PAYMENT_EVENT_ID' => $eventId,
        'HTTP_X_PAYMENT_TIMESTAMP' => (string) $timestamp, 'HTTP_X_PAYMENT_SIGNATURE' => 'v1='.$signature,
    ], $body);
}

it('keeps a stable invoice through a provider retry and fulfills a signed capture once', function (): void {
    $course = hubPaidCourse();
    $learner = hubLearner();
    $this->actingAs($learner)->get(route('academy.courses.show', $course->slug))->assertOk()->assertSeeText('Review checkout');
    $this->post(route('commerce.checkout.store', ['course', $course->slug]), ['amount_minor' => 1])->assertRedirect();
    $order = Order::sole();
    $hubId = Str::ulid()->toBase32();
    $ownerRoute = route('commerce.orders.payment', $order->public_id);
    $other = hubLearner();
    $this->actingAs($other)->post($ownerRoute)->assertNotFound();
    $this->actingAs($learner);

    $url = 'https://hub.example.test/api/v1/payment-hub/orders';
    Http::fake([$url => Http::sequence()->push([], 503)->push(['data' => hubPayload($order, $hubId, 'PENDING')], 201)]);
    $this->post($ownerRoute)->assertSessionHasErrors('payment');
    $saved = $order->refresh()->hub_request;
    $learner->update(['name' => 'New Learner Name']);
    $this->post($ownerRoute)->assertSessionHasNoErrors()->assertRedirect();
    expect($saved)->not->toBeNull()->and($order->refresh()->hub_request)->toBe($saved)
        ->and($order->hub_order_id)->toBe($hubId)->and($order->status)->toBe('pending');
    Http::assertSentCount(2);
    Http::assertSent(fn ($request) => $request->url() === $url
        && $request->hasHeader('Authorization', 'Bearer sandbox-api-token')
        && $request->hasHeader('Idempotency-Key', 'finance-school:'.$order->public_id)
        && $request['amount']['value'] === 12500 && array_keys($request['customer']) === ['reference']);
    expect(Http::recorded()[0][0]->data())->toBe(Http::recorded()[1][0]->data());

    $details = $this->get(route('commerce.orders.show', $order->public_id))->assertOk()->assertSeeText('1234567890');
    expect($details->headers->hasCacheControlDirective('no-store'))->toBeTrue()
        ->and($details->headers->hasCacheControlDirective('private'))->toBeTrue();
    expect(app(CourseAccess::class)->allows($learner, $course))->toBeFalse();

    auth()->logout();
    config(['finance_payment_hub.enabled' => false]);
    $paid = hubPayload($order, $hubId, 'PAID');
    signedHubEvent($this, $paid, 'evt-wrong', 'wrong-secret')->assertUnauthorized();
    signedHubEvent($this, $paid, 'evt-stale', timestamp: now()->timestamp - 301)->assertUnauthorized();
    signedHubEvent($this, $paid, 'evt-valid')->assertNoContent();
    signedHubEvent($this, $paid, 'evt-valid')->assertNoContent();
    signedHubEvent($this, $paid, 'evt-second-valid')->assertNoContent();
    $paid['extra'] = 'changed';
    signedHubEvent($this, $paid, 'evt-valid')->assertConflict();
    expect($order->refresh()->status)->toBe('paid')->and($order->hub_instructions)->toBeNull()
        ->and($order->events()->count())->toBe(1)->and(app(CourseAccess::class)->allows($learner, $course))->toBeTrue();
    $this->assertDatabaseCount('academy_course_entitlements', 1);
    $this->assertDatabaseCount('commerce_hub_events', 2);
});

it('sends the voucher-adjusted amount to Payment Hub and preserves the invoice once issued', function (): void {
    $learner = hubLearner();
    $course = hubPaidCourse();
    $voucher = Voucher::create([
        'code' => 'HUB-PILOT', 'discount_type' => 'fixed', 'discount_value' => 2500, 'max_uses' => 1, 'expires_at' => now()->addDay(),
    ]);
    $checkout = route('commerce.checkout.store', ['course', $course->slug]);
    $this->actingAs($learner)->post($checkout, ['voucher' => $voucher->code, 'expected_amount_minor' => 1000000])->assertRedirect();
    $order = Order::sole();
    $hubId = Str::ulid()->toBase32();
    $pending = hubPayload($order, $hubId, 'PENDING');
    $pending['amount']['value'] = 10000;
    Http::fake(['https://hub.example.test/api/v1/payment-hub/orders' => Http::response(['data' => $pending], 201)]);
    $this->post(route('commerce.orders.payment', $order->public_id))->assertRedirect()->assertSessionHasNoErrors();
    Http::assertSent(fn ($request) => $request['amount']['value'] === 10000);
    $this->post(route('commerce.orders.cancel', $order->public_id))->assertConflict();

    $this->post($checkout)->assertRedirect(route('commerce.orders.show', $order->public_id));
    $this->assertDatabaseCount('commerce_orders', 1);
    $paid = hubPayload($order, $hubId, 'PAID');
    signedHubEvent($this, $paid, 'voucher-mismatched')->assertConflict();
    $paid['amount']['value'] = 10000;
    signedHubEvent($this, $paid, 'voucher-paid')->assertNoContent();
    expect($voucher->allocatedOrders()->sole()->status)->toBe('paid')->and($order->refresh()->amount_minor)->toBe(1000000);
});

it('rejects a mismatched capture and recovers an acknowledged payment after its course becomes available', function (): void {
    $course = hubPaidCourse();
    $learner = hubLearner();
    $this->actingAs($learner)->post(route('commerce.checkout.store', ['course', $course->slug]))->assertRedirect();
    $order = Order::sole();
    $hubId = Str::ulid()->toBase32();
    $base = 'https://hub.example.test/api/v1/payment-hub/orders';
    Http::fake([
        $base => Http::response(['data' => hubPayload($order, $hubId, 'PENDING')], 201),
        $base.'/'.$hubId => Http::response(['data' => hubPayload($order, $hubId, 'PAID')]),
    ]);
    $this->post(route('commerce.orders.payment', $order->public_id))->assertRedirect();

    $paid = hubPayload($order, $hubId, 'PAID');
    $wrong = $paid;
    $wrong['amount']['value'] = 1;
    signedHubEvent($this, $wrong, 'evt-amount')->assertConflict();
    $this->assertDatabaseCount('commerce_hub_events', 0);
    $course->update(['status' => 'archived']);
    signedHubEvent($this, $paid, 'evt-paid-review')->assertNoContent();
    expect($order->refresh()->status)->toBe('payment_review')->and($order->paid_at)->not->toBeNull();
    $this->assertDatabaseCount('academy_course_entitlements', 0);

    $course->update(['status' => 'published']);
    config(['finance_payment_hub.enabled' => false]);
    $this->travel(6)->minutes();
    $this->artisan('academy:payments:reconcile')->assertSuccessful();
    expect($order->refresh()->status)->toBe('paid')
        ->and(app(CourseAccess::class)->allows($learner, $course))->toBeTrue();
    $this->assertDatabaseCount('academy_course_entitlements', 1);
});

it('opens a standalone e-book after a verified Hub capture even if sales pause after invoice creation', function (): void {
    Storage::fake('local')->put('academy-resources/paid.pdf', '%PDF-1.7');
    $book = AcademyResource::create([
        'slug' => 'hub-ebook', 'kind' => 'ebook', 'title' => 'Belajar Anggaran', 'status' => 'published',
        'attachment_path' => 'academy-resources/paid.pdf', 'ebook_price_minor' => 1250000,
    ]);
    $learner = hubLearner();
    $reader = route('academy.resources.read', $book->slug);
    $this->actingAs($learner)->post(route('commerce.checkout.store', ['ebook', $book->slug]))->assertRedirect();
    $order = Order::sole();
    $hubId = Str::ulid()->toBase32();
    $api = 'https://hub.example.test/api/v1/payment-hub/orders';
    Http::fake([$api => Http::response(['data' => hubPayload($order, $hubId, 'PENDING')], 201)]);
    $this->post(route('commerce.orders.payment', $order->public_id))->assertRedirect()->assertSessionHasNoErrors();
    Http::assertSent(fn ($request) => $request['business_type'] === 'finance_school_ebook'
        && $request['amount']['value'] === 12500 && $request['items'][0]['name'] === $book->title);
    $this->get($reader)->assertForbidden();
    $book->update(['ebook_price_minor' => 1400000, 'ebook_sales_open' => false]);
    signedHubEvent($this, hubPayload($order, $hubId, 'PAID'), 'ebook-capture')->assertNoContent();
    signedHubEvent($this, hubPayload($order, $hubId, 'PAID'), 'ebook-capture')->assertNoContent();
    $this->get($reader)->assertOk();
    expect($order->refresh()->status)->toBe('paid')->and($order->amount_minor)->toBe(1250000)
        ->and($order->events()->count())->toBe(1);
});

it('keeps paid checkouts closed when live settings are incomplete', function (): void {
    $course = hubPaidCourse();
    config(['finance_payment_hub.webhook_secret' => '']);
    $this->actingAs(hubLearner())->get(route('academy.courses.show', $course->slug))->assertOk()->assertDontSeeText('Review checkout');
    $this->post(route('commerce.checkout.store', ['course', $course->slug]))->assertNotFound();
    $this->assertDatabaseCount('commerce_orders', 0);
    $this->actingAs(hubLearner('finance'))->get(route('backend.commerce.orders.index'))->assertOk()->assertDontSeeText('Confirm sandbox payment');
    Http::assertNothingSent();
});
