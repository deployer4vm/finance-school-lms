<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Models\AcademyResource;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use SynApps\Modules\Commerce\Models\Offer;
use SynApps\Modules\Commerce\Models\SubscriptionPlan;
use SynApps\Modules\Commerce\Models\Voucher;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

class VoucherController extends Controller
{
    public function __construct(private CourseEditorialAccess $access) {}

    public function index(Request $request): Response
    {
        $actor = $this->access->actor($request, 'commerce.catalog.read');
        $canEdit = $actor->can('commerce.catalog.update');
        $vouchers = Voucher::withCount('allocatedOrders')->latest('id')->paginate(20);
        $targets = $this->targets();

        return response()->view('commerce::backend.vouchers', compact('vouchers', 'targets', 'canEdit'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        $operator = $this->access->actor($request, 'commerce.catalog.update');
        if (is_string($request->input('code'))) {
            $request->merge(['code' => strtoupper(trim($request->input('code')))]);
        }
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:'.Voucher::CODE_PATTERN, Rule::unique('commerce_vouchers')],
            'product' => ['required', Rule::in(['all', ...array_keys($this->targets())])],
            'discount_type' => ['required', Rule::in(['percentage', 'fixed'])],
            'discount_value' => ['required', 'integer', 'min:1', 'max:'.($request->input('discount_type') === 'percentage' ? 100 : 1000000000)],
            'valid_days' => ['required', 'integer', 'between:1,365'],
            'max_uses' => ['nullable', 'integer', 'between:1,1000000'],
        ]);
        [$type, $target] = $data['product'] === 'all' ? [null, null] : explode(':', $data['product'], 2);

        try {
            DB::transaction(function () use ($operator, $data, $type, $target): void {
                $voucher = Voucher::create([
                    'code' => $data['code'], 'product_type' => $type, 'target_id' => $target,
                    'discount_type' => $data['discount_type'], 'discount_value' => $data['discount_value'],
                    'max_uses' => $data['max_uses'] ?? null, 'expires_at' => now()->addDays((int) $data['valid_days']),
                ]);
                $this->record($operator, $voucher->id, 'created');
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => 'This voucher code already exists.']);
        }

        return redirect()->route('backend.commerce.vouchers.index')->with('status', 'Voucher created.');
    }

    public function disable(Request $request, int $voucherId): RedirectResponse
    {
        $operator = $this->access->actor($request, 'commerce.catalog.update');
        DB::transaction(function () use ($operator, $voucherId): void {
            if (Voucher::whereKey($voucherId)->whereNull('disabled_at')->update(['disabled_at' => now()])) {
                $this->record($operator, $voucherId, 'disabled');
            }
        }, 3);

        return redirect()->route('backend.commerce.vouchers.index')->with('status', 'Voucher disabled.');
    }

    private function record(User $operator, int $voucherId, string $action): void
    {
        UserActivity::create([
            'user_id' => $operator->id, 'action' => 'commerce.voucher.'.$action, 'module' => 'commerce',
            'feature' => 'catalog', 'description' => 'Checkout voucher updated.', 'metadata' => ['voucher_id' => $voucherId],
        ]);
    }

    private function targets(): array
    {
        $paidOffers = Offer::where('is_published', true)->where('amount_minor', '>', 0);
        $courses = Course::query()->inCatalog()->whereIn('id', (clone $paidOffers)->select('course_id'))->with('publishedVersion')->orderBy('slug')->get();
        $paths = LearningPath::query()->inCatalog()->whereIn('id', (clone $paidOffers)->select('learning_path_id'))->with('publishedVersion')->orderBy('slug')->get();
        $plans = SubscriptionPlan::where('status', 'published')->where('amount_minor', '>', 0)->orderBy('name')->get(['id', 'name']);

        $ebooks = AcademyResource::query()->ebooksForSale()->orderBy('title')->get(['id', 'title']);

        return $courses->mapWithKeys(fn (Course $course) => ['course:'.$course->id => 'Course · '.$course->publishedVersion->title])->all()
            + $paths->mapWithKeys(fn (LearningPath $path) => ['path:'.$path->id => 'Learning Path · '.$path->publishedVersion->title])->all()
            + $plans->mapWithKeys(fn (SubscriptionPlan $plan) => ['subscription:'.$plan->id => 'Subscription · '.$plan->name])->all()
            + $ebooks->mapWithKeys(fn (AcademyResource $ebook) => ['ebook:'.$ebook->id => 'E-book · '.$ebook->title])->all();
    }
}
