<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Support\Str;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Services\CourseAccess;
use SynApps\Modules\Commerce\Models\Offer;
use SynApps\Modules\Commerce\Models\Order;
use SynApps\Modules\Commerce\Models\Voucher;
use SynApps\Modules\Commerce\Services\OrderCheckout;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
    config(['finance_payment_hub.enabled' => false]);
});

function voucherTestUser(string $role = 'user'): User
{
    $user = User::factory()->create()->refresh();
    $user->roles()->attach(Role::where('slug', $role)->sole());

    return $user;
}

function voucherTestCourse(int $rupiah): Course
{
    $course = Course::factory()->create(['status' => 'published']);
    CourseVersion::factory()->create([
        'course_id' => $course->id, 'title' => 'Praktik Anggaran', 'published_at' => now(), 'workflow_status' => 'published',
    ]);
    Offer::create(['course_id' => $course->id, 'is_published' => true, 'amount_minor' => $rupiah * 100]);

    return $course;
}

it('allows explicit staging simulation while keeping it disabled in production and when Payment Hub is enabled', function (): void {
    app()->instance('env', 'staging');
    config(['finance_payment_hub.staging_simulation' => false]);
    expect(app(OrderCheckout::class)->sandboxEnabled())->toBeFalse();
    config(['finance_payment_hub.staging_simulation' => true]);
    expect(app(OrderCheckout::class)->sandboxEnabled())->toBeTrue();
    config(['finance_payment_hub.enabled' => true]);
    expect(app(OrderCheckout::class)->sandboxEnabled())->toBeFalse();
    config(['finance_payment_hub.enabled' => false]);
    app()->instance('env', 'production');
    expect(app(OrderCheckout::class)->sandboxEnabled())->toBeFalse();
});

it('shows a scoped percentage discount before placing an order and retains the server-calculated price', function (): void {
    $course = voucherTestCourse(10001);
    $second = voucherTestCourse(10001);
    $admin = voucherTestUser('admin');
    $learner = voucherTestUser();
    $voucherRoute = route('backend.commerce.vouchers.store');
    $settings = ['code' => 'pilot15', 'product' => 'course:'.$course->id, 'discount_type' => 'percentage', 'discount_value' => 15, 'valid_days' => 7, 'max_uses' => 2];

    $this->actingAs(voucherTestUser('instructor'))->post($voucherRoute, $settings)->assertForbidden();
    $this->actingAs($admin)->post($voucherRoute, $settings)->assertRedirect(route('backend.commerce.vouchers.index'));
    $voucher = Voucher::sole();
    $this->get(route('backend.commerce.vouchers.index'))->assertOk()->assertSeeText('PILOT15');
    $this->assertDatabaseHas('user_activities', ['user_id' => $admin->id, 'action' => 'commerce.voucher.created']);

    $preview = route('commerce.checkout.preview', ['course', $course->slug, 'voucher' => 'pilot15']);
    $orderRoute = route('commerce.checkout.store', ['course', $course->slug]);
    $this->actingAs($learner)->get($preview)->assertOk()->assertSeeText('Rp 10.001')->assertSeeText('Rp 1.500')
        ->assertSeeText('Rp 8.501')->assertSeeText('Place order');
    $this->get(route('commerce.checkout.preview', ['course', $second->slug, 'voucher' => 'PILOT15']))
        ->assertOk()->assertSeeText('This voucher is unavailable');
    $this->assertDatabaseCount('commerce_orders', 0);
    $this->from($preview)->post($orderRoute, ['voucher' => 'PILOT15', 'expected_amount_minor' => 1])->assertSessionHasErrors('price');
    $this->assertDatabaseCount('commerce_orders', 0);
    $this->post($orderRoute, ['voucher' => 'pilot15', 'expected_amount_minor' => 850100, 'discount_minor' => 999999])
        ->assertRedirect();

    $order = Order::sole();
    expect($order->amount_minor)->toBe(850100)->and($order->voucher_id)->toBe($voucher->id)
        ->and($order->product_snapshot['subtotal_minor'])->toBe(1000100)->and($order->product_snapshot['discount_minor'])->toBe(150000);
    $this->get(route('commerce.orders.show', $order->public_id))->assertOk()->assertSeeText('PILOT15')->assertSeeText('Rp 8.501');

    $this->actingAs($admin)->post(route('backend.commerce.vouchers.disable', $voucher->id))->assertRedirect();
    $this->assertDatabaseHas('user_activities', ['user_id' => $admin->id, 'action' => 'commerce.voucher.disabled']);
    $this->actingAs($learner)->post($orderRoute, ['voucher' => 'PILOT15'])->assertRedirect(route('commerce.orders.show', $order->public_id));
    $this->actingAs(voucherTestUser())->from($preview)->post($orderRoute, ['voucher' => 'PILOT15'])->assertSessionHasErrors('voucher');
    $this->assertDatabaseCount('commerce_orders', 1);
});

it('enforces the voucher allocation limit and releases an unissued draft when its owner cancels it', function (): void {
    $course = voucherTestCourse(12000);
    $learner = voucherTestUser();
    $second = voucherTestUser();
    $voucher = Voucher::create([
        'code' => 'ONE-USE', 'discount_type' => 'fixed', 'discount_value' => 2000,
        'max_uses' => 1, 'expires_at' => now()->addDay(),
    ]);
    $place = route('commerce.checkout.store', ['course', $course->slug]);
    $preview = route('commerce.checkout.preview', ['course', $course->slug, 'voucher' => $voucher->code]);

    $this->actingAs($learner)->post($place, ['voucher' => $voucher->code])->assertRedirect();
    $first = Order::sole();
    $this->post($place, ['voucher' => $voucher->code])->assertRedirect(route('commerce.orders.show', $first->public_id));
    $this->actingAs($second)->get($preview)->assertOk()->assertSeeText('This voucher has reached its allocation limit.');
    $this->from($preview)->post($place, ['voucher' => $voucher->code])->assertSessionHasErrors('voucher');
    $this->assertDatabaseCount('commerce_orders', 1);

    $cancel = route('commerce.orders.cancel', $first->public_id);
    $this->post($cancel)->assertNotFound();
    $this->actingAs($learner)->get(route('commerce.orders.show', $first->public_id))->assertOk()->assertSeeText('Cancel draft order');
    $this->post($cancel)->assertRedirect(route('commerce.orders.show', $first->public_id));
    $this->get(route('commerce.orders.show', $first->public_id))->assertOk()->assertSeeText('Draft order cancelled.');
    $this->post($cancel)->assertRedirect(route('commerce.orders.show', $first->public_id));
    expect($first->refresh()->status)->toBe('cancelled');
    $this->actingAs($second)->post($place, ['voucher' => $voucher->code])->assertRedirect();
    expect($voucher->allocatedOrders()->sole()->user_id)->toBe($second->id);
});

it('activates an order fully covered by a voucher and keeps the same activation on retry', function (): void {
    $course = voucherTestCourse(10000);
    $learner = voucherTestUser();
    $voucher = Voucher::create([
        'code' => 'PILOT-FREE', 'discount_type' => 'fixed', 'discount_value' => 15000,
        'max_uses' => 1, 'expires_at' => now()->addDay(),
    ]);
    $place = route('commerce.checkout.store', ['course', $course->slug]);
    $this->actingAs($learner)->post($place, ['voucher' => $voucher->code, 'expected_amount_minor' => 0])->assertRedirect();
    $order = Order::sole();
    expect($order->status)->toBe('activated')->and($order->product_snapshot['discount_minor'])->toBe(1000000)
        ->and(app(CourseAccess::class)->allows($learner, $course))->toBeTrue();
    $this->post($place, ['voucher' => $voucher->code])->assertRedirect(route('commerce.orders.show', $order->public_id));
    $this->assertDatabaseCount('commerce_orders', 1);
    $this->assertDatabaseCount('academy_course_entitlements', 1);
});

it('displays legacy order snapshots without a title on admin and learner order screens', function (): void {
    $admin = voucherTestUser('admin');
    $learner = voucherTestUser();
    $order = Order::create([
        'public_id' => Str::uuid()->toString(), 'user_id' => $learner->id,
        'product_type' => 'course', 'product_key' => 'legacy-workshop', 'status' => 'cancelled',
        'currency' => 'IDR', 'amount_minor' => 5000000, 'product_snapshot' => [],
    ]);

    $this->actingAs($admin)->get(route('backend.commerce.orders.index'))->assertOk()->assertSeeText('Legacy Workshop');
    $this->actingAs($learner)->get(route('commerce.orders.index'))->assertOk()->assertSeeText('Legacy Workshop');
    $this->get(route('commerce.orders.show', $order->public_id))->assertOk()->assertSeeText('Legacy Workshop')->assertSeeText('Rp 50.000');
});
