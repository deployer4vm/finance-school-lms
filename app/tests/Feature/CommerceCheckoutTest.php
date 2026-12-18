<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Dom\HTMLDocument;
use Symfony\Component\HttpKernel\Exception\HttpException;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\CourseEntitlement;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Academy\Models\LearningPathVersion;
use SynApps\Modules\Academy\Services\CourseAccess;
use SynApps\Modules\Commerce\Models\Order;
use SynApps\Modules\Commerce\Models\Subscription;
use SynApps\Modules\Commerce\Models\SubscriptionPlan;
use SynApps\Modules\Commerce\Services\OrderCheckout;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
});

function commerceUser(string $role = 'user'): User
{
    $user = User::factory()->create();
    $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

    return $user->refresh();
}

function commerceCourse(): CourseVersion
{
    $course = Course::factory()->create(['status' => 'published']);

    return CourseVersion::factory()->create([
        'course_id' => $course->id, 'published_at' => now(), 'workflow_status' => 'published',
    ]);
}

it('activates published free courses without a payment and returns the same active order on retry', function (): void {
    $admin = commerceUser('admin');
    $learner = commerceUser();
    $course = commerceCourse()->course;

    $this->actingAs($admin)->get(route('backend.commerce.offers.index'))->assertOk()->assertSeeText('Offers and Plans');
    $this->post(route('backend.commerce.offers.store'), [
        'kind' => 'course', 'target' => $course->id, 'published' => 1, 'price' => 0,
    ])->assertSessionHasNoErrors()->assertRedirect();
    $this->actingAs($learner)->get(route('academy.courses.show', $course->slug))->assertOk()->assertSeeText('Get free access');
    $checkout = route('commerce.checkout.store', ['course', $course->slug]);
    $this->post($checkout, ['price' => 1])->assertRedirect();

    $order = Order::sole();
    $this->post($checkout)->assertRedirect(route('commerce.orders.show', $order->public_id));
    $this->assertDatabaseCount('commerce_orders', 1);
    expect($order->status)->toBe('activated')->and($order->amount_minor)->toBe(0)
        ->and(app(CourseAccess::class)->allows($learner, $course))->toBeTrue();
    $this->get(route('commerce.orders.show', $order->public_id))->assertOk()->assertSeeText('Activated');
});

it('reopens the submitted offer and keeps its values out of the plan editor', function (): void {
    $course = commerceCourse()->course;
    $catalog = route('backend.commerce.offers.index');
    $offerUrl = route('backend.commerce.offers.store');
    $offerId = 'course-'.$course->id;
    $offer = ['kind' => 'course', 'target' => $course->id, 'published' => '1', 'price' => '54321', 'access_days' => '5000'];

    $response = $this->actingAs(commerceUser('admin'))->from($catalog)->post($offerUrl, $offer)
        ->assertRedirect($catalog)->assertSessionHasErrors('access_days')->assertSessionHasInput('price', '54321');
    $cookie = config('session.cookie');
    $this->withCookie($cookie, $response->getCookie($cookie)->getValue());
    $document = HTMLDocument::createFromString($this->get($catalog)->assertOk()->getContent(), LIBXML_NOERROR);
    expect($document->getElementById('offer-'.$offerId)->hasAttribute('open'))->toBeTrue()
        ->and($document->getElementById($offerId.'-price')->getAttribute('value'))->toBe('54321')
        ->and($document->getElementById($offerId.'-access')->getAttribute('aria-invalid'))->toBe('true')
        ->and($document->getElementById('plan-price')->getAttribute('value'))->toBe('');
    $this->assertDatabaseCount('commerce_offers', 0);

    $offer['access_days'] = '30';
    $this->post($offerUrl, $offer)->assertRedirect($catalog)->assertSessionHas('saved_offer', $offerId);
    $document = HTMLDocument::createFromString($this->get($catalog)->assertOk()->getContent(), LIBXML_NOERROR);
    expect($document->getElementById('offer-'.$offerId)->hasAttribute('open'))->toBeTrue();
    $this->assertDatabaseHas('commerce_offers', ['course_id' => $course->id, 'access_days' => 30]);
});

it('retains an empty course selection when a plan edit fails validation', function (): void {
    $course = commerceCourse()->course;
    $plan = SubscriptionPlan::factory()->create(['slug' => 'monthly']);
    $plan->courses()->attach($course->id);
    $editor = route('backend.commerce.offers.index', ['plan' => $plan->slug]);

    $response = $this->actingAs(commerceUser('admin'))->from($editor)->post(route('backend.commerce.plans.store'), [
        'name' => 'Revised plan', 'slug' => $plan->slug, 'edit_slug' => $plan->slug,
        'status' => 'draft', 'price' => '45000', 'period_days' => '30',
    ])->assertRedirect($editor)->assertSessionHasErrors('courses')->assertSessionHasInput('price', '45000');
    $cookie = config('session.cookie');
    $this->withCookie($cookie, $response->getCookie($cookie)->getValue());

    $document = HTMLDocument::createFromString($this->get($editor)->assertOk()->getContent(), LIBXML_NOERROR);
    expect($document->getElementById('plan-name')->getAttribute('value'))->toBe('Revised plan')
        ->and($document->getElementById('plan-price')->getAttribute('value'))->toBe('45000')
        ->and($document->getElementById('course-'.$course->id.'-price')->getAttribute('value'))->toBe('0');
    foreach ($document->getElementsByTagName('input') as $input) {
        if ($input->getAttribute('name') === 'courses[]') {
            expect($input->hasAttribute('checked'))->toBeFalse();
        }
    }
    expect($plan->courses()->pluck('academy_courses.id')->all())->toBe([$course->id]);
});

it('enforces a free enrollment deadline and capacity while keeping earlier grants active', function (): void {
    $admin = commerceUser('admin');
    $learner = commerceUser();
    $course = commerceCourse()->course;
    $checkout = route('commerce.checkout.store', ['course', $course->slug]);

    $this->actingAs($admin)->post(route('backend.commerce.offers.store'), [
        'kind' => 'course', 'target' => $course->id, 'published' => 1, 'price' => 0,
        'free_enrollment_limit' => 1, 'free_enrollment_closes_at' => now('Asia/Jakarta')->addHour()->format('Y-m-d\TH:i'),
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->actingAs($learner)->post($checkout)->assertRedirect();
    $detail = route('academy.courses.show', $course->slug);
    $this->actingAs(commerceUser())->get($detail)->assertOk()
        ->assertSeeText('Free enrollment is full.')->assertDontSeeText('Get free access');
    $this->post($checkout)->assertConflict();
    $this->travel(2)->hours();
    $this->get($detail)->assertOk()->assertSeeText('Free enrollment is closed.')->assertDontSeeText('Get free access');
    $this->post($checkout)->assertConflict();
    $this->actingAs($learner)->get($detail)->assertOk()->assertSeeText('Start or resume learning');
    $this->post($checkout)->assertRedirect();
    $this->assertDatabaseCount('commerce_orders', 1);
    expect(app(CourseAccess::class)->allows($learner, $course))->toBeTrue();
});

it('restricts paid orders and fulfillment to their owner and the authorized finance operator', function (): void {
    $admin = commerceUser('admin');
    $finance = commerceUser('finance');
    $learner = commerceUser();
    $course = commerceCourse()->course;

    $this->actingAs($admin)->post(route('backend.commerce.offers.store'), [
        'kind' => 'course', 'target' => $course->id, 'published' => 1, 'price' => 15000, 'access_days' => 30,
    ])->assertRedirect();

    $this->actingAs($learner)->post(route('commerce.checkout.store', ['course', $course->slug]), [
        'amount_minor' => 1, 'status' => 'paid', 'user_id' => $admin->id,
    ])->assertRedirect();

    $order = Order::sole();
    expect($order->amount_minor)->toBe(1500000)->and($order->status)->toBe('pending')
        ->and(app(CourseAccess::class)->allows($learner, $course))->toBeFalse();

    $confirm = route('backend.commerce.orders.confirm', $order->public_id);
    $this->actingAs(commerceUser())->get(route('commerce.orders.show', $order->public_id))->assertNotFound();
    $this->post($confirm)->assertRedirect();
    $this->actingAs(commerceUser('instructor'))->post($confirm)->assertForbidden();
    expect($order->refresh()->status)->toBe('pending');

    $this->actingAs($finance)->get(route('backend.commerce.orders.index'))->assertOk()->assertSeeText('Confirm sandbox payment');
    $this->get(route('backend.commerce.offers.index'))->assertForbidden();
    $this->post($confirm)->assertRedirect();
    $this->post($confirm)->assertRedirect();
    expect($order->refresh()->status)->toBe('paid')
        ->and($order->events()->count())->toBe(1)
        ->and(CourseEntitlement::where('source_key', $order->grantSource())->count())->toBe(1)
        ->and(app(CourseAccess::class)->allows($learner, $course))->toBeTrue();

    $this->actingAs($learner)->get(route('commerce.orders.show', $order->public_id))->assertOk()->assertSeeText('Payment receipt')->assertSeeText('Rp 15.000');
});

it('fulfills the path version snapshot and refunds only grants related to the order', function (): void {
    $admin = commerceUser('admin');
    $learner = commerceUser();
    $first = commerceCourse();
    $second = commerceCourse();
    $path = LearningPath::factory()->create(['status' => 'published']);
    $version = LearningPathVersion::factory()->create(['learning_path_id' => $path->id, 'published_at' => now()]);
    $version->courses()->attach($first->id, ['mandatory' => true, 'position' => 1]);
    $version->courses()->attach($second->id, ['mandatory' => true, 'position' => 2]);

    $this->actingAs($admin)->post(route('backend.commerce.offers.store'), [
        'kind' => 'path', 'target' => $path->id, 'published' => 1, 'price' => 30000,
    ])->assertRedirect();
    $this->actingAs($learner)->get(route('academy.paths.show', $path->slug))->assertOk()->assertSeeText('Review checkout');
    $this->post(route('commerce.checkout.store', ['path', $path->slug]))->assertRedirect();
    $order = Order::sole();

    $next = LearningPathVersion::factory()->create(['learning_path_id' => $path->id, 'version' => $version->version + 1, 'published_at' => now()]);
    $next->courses()->attach($first->id, ['mandatory' => true, 'position' => 1]);
    $this->actingAs($admin)->post(route('backend.commerce.orders.confirm', $order->public_id))->assertRedirect();

    $access = app(CourseAccess::class);
    expect($path->enrollments()->sole()->learning_path_version_id)->toBe($version->id)
        ->and($access->allows($learner, $second->course))->toBeTrue();

    CourseEntitlement::factory()->create([
        'user_id' => $learner->id, 'course_id' => $first->course_id, 'source_kind' => 'manual',
        'starts_at' => now(), 'expires_at' => null,
    ]);
    $refund = route('backend.commerce.orders.refund', $order->public_id);
    $this->post($refund, ['reason' => 'Sandbox verification'])->assertRedirect();
    $this->post($refund, ['reason' => 'Repeated request'])->assertRedirect();
    expect($order->refresh()->status)->toBe('refunded')
        ->and($order->events()->count())->toBe(2)
        ->and($access->allows($learner, $first->course))->toBeTrue()
        ->and($access->allows($learner, $second->course))->toBeFalse();
});

it('limits subscription access to the plan and starts a manually purchased renewal when the first period ends', function (): void {
    $admin = commerceUser('admin');
    $learner = commerceUser();
    $included = commerceCourse()->course;
    $excluded = commerceCourse()->course;

    $this->actingAs($admin)->post(route('backend.commerce.plans.store'), [
        'slug' => 'monthly', 'name' => 'Monthly', 'status' => 'published', 'price' => 50000,
        'period_days' => 30, 'courses' => [$included->id],
    ])->assertSessionHasNoErrors()->assertRedirect();
    $plan = SubscriptionPlan::sole();

    $place = route('commerce.checkout.store', ['subscription', $plan->slug]);
    $this->actingAs($learner)->get(route('academy.plans.index'))->assertOk()->assertSeeText('Rp 50.000');
    $this->post($place)->assertRedirect();
    $order = Order::sole();
    $confirm = fn (Order $order) => route('backend.commerce.orders.confirm', $order->public_id);
    $this->actingAs($admin)->post($confirm($order))->assertRedirect();
    $this->actingAs($learner)->post($place)->assertRedirect();
    $renewal = Order::latest('id')->firstOrFail();
    $this->actingAs($admin)->post($confirm($renewal))->assertRedirect();

    $access = app(CourseAccess::class);
    $periods = Subscription::orderBy('id')->get();
    expect($periods)->toHaveCount(2)
        ->and($periods[1]->starts_at->equalTo($periods[0]->period_end))->toBeTrue()
        ->and($access->allows($learner, $included))->toBeTrue()
        ->and($access->allows($learner, $excluded))->toBeFalse();

    $this->travelTo($periods[0]->period_end);
    expect($access->allows($learner, $included))->toBeTrue();
    $this->travelTo($periods[1]->period_end);
    expect($access->allows($learner, $included))->toBeFalse();
});

it('rejects a mismatched provider amount and leaves the order pending', function (): void {
    $course = commerceCourse()->course;

    $this->actingAs(commerceUser('admin'))->post(route('backend.commerce.offers.store'), [
        'kind' => 'course', 'target' => $course->id, 'published' => 1, 'price' => 15000,
    ])->assertRedirect();
    $this->actingAs(commerceUser())->post(route('commerce.checkout.store', ['course', $course->slug]))->assertRedirect();
    $order = Order::sole();

    expect(fn () => app(OrderCheckout::class)->confirm($order, 'example', 'evt-1', 1, 'IDR'))
        ->toThrow(HttpException::class, 'Payment does not match this order.');
    expect($order->refresh()->status)->toBe('pending')->and($order->events()->count())->toBe(0);
});
