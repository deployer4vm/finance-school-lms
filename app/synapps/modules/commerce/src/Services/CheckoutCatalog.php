<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use SynApps\Modules\Academy\Models\AcademyResource;
use SynApps\Modules\Academy\Models\Course;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Commerce\Models\Offer;
use SynApps\Modules\Commerce\Models\Order;
use SynApps\Modules\Commerce\Models\SubscriptionPlan;
use VmEngine\SynAuth\Models\User;

class CheckoutCatalog
{
    public const TYPES = ['course', 'path', 'subscription', 'ebook'];

    public function hasAvailableProduct(bool $paid): bool
    {
        $offers = Offer::where('is_published', true)->where('amount_minor', $paid ? '>' : '=', 0);
        $products = [
            'course' => Course::query()->inCatalog()->whereIn('id', (clone $offers)->select('course_id')),
            'path' => LearningPath::query()->inCatalog()->whereIn('id', (clone $offers)->select('learning_path_id')),
        ];
        if ($paid) {
            $products['subscription'] = SubscriptionPlan::where('status', 'published');
            $products['ebook'] = AcademyResource::query()->ebooksForSale();
        }

        foreach ($products as $type => $candidates) {
            foreach ($candidates->select(['id', 'slug'])->lazyById() as $candidate) {
                try {
                    $product = $this->quote(null, $type, $candidate->slug);
                    $amount = $product['amount_minor'];
                    if ($paid ? ($amount <= 0 || $amount % 100 !== 0) : $amount !== 0) {
                        continue;
                    }

                    if (! $paid && $type === 'course') {
                        $this->admitFreeCourse(null, $product['target_id'], $candidate->slug);
                    }

                    return true;
                } catch (ModelNotFoundException) {
                    continue;
                } catch (HttpException $exception) {
                    if ($exception->getStatusCode() !== 409) {
                        throw $exception;
                    }
                }
            }
        }

        return false;
    }

    /** @return array{title: string, amount_minor: int, currency: string, access_days: ?int, courses: list<int>, target_id: int, path_version_id?: int} */
    public function quote(?User $learner, string $type, string $slug, bool $lock = true): array
    {
        $lock = $learner !== null && $lock;

        return match ($type) {
            'course' => $this->course($slug, $lock),
            'path' => $this->path($learner, $slug, $lock),
            'subscription' => $this->subscription($slug, $lock),
            'ebook' => $this->ebook($slug, $lock),
            default => abort(404),
        };
    }

    public function admitFreeCourse(?User $learner, int $courseId, string $slug): void
    {
        $offer = Offer::where('course_id', $courseId)->when($learner !== null, fn (Builder $query) => $query->lockForUpdate())->firstOrFail();
        $issue = $this->freeCourseEnrollmentIssue($offer, $slug, $learner);
        abort_if($issue !== null, 409, $issue);
    }

    public function freeCourseEnrollmentIssue(Offer $offer, string $slug, ?User $learner = null): ?string
    {
        if ($offer->free_enrollment_closes_at?->lte(now())) {
            return 'Free enrollment is closed.';
        }
        if ($offer->free_enrollment_limit === null) {
            return null;
        }

        $activations = Order::where('product_type', 'course')->where('product_key', $slug)->where('status', 'activated')->whereNull('voucher_id');
        if ($learner !== null && (clone $activations)->where('user_id', $learner->id)->exists()) {
            return null;
        }

        return $activations->distinct()->count('user_id') >= $offer->free_enrollment_limit ? 'Free enrollment is full.' : null;
    }

    private function ebook(string $slug, bool $lock): array
    {
        $resource = AcademyResource::query()->ebooksForSale()->where('slug', $slug)
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())->firstOrFail();
        abort_unless($resource->availablePdfPath() !== null, 409, 'The e-book file is unavailable.');

        return ['title' => $resource->title, 'amount_minor' => $resource->ebook_price_minor, 'currency' => 'IDR',
            'access_days' => null, 'courses' => [], 'target_id' => $resource->id];
    }

    private function course(string $slug, bool $lock): array
    {
        $course = Course::query()->inCatalog()->where('slug', $slug)->when($lock, fn (Builder $query) => $query->lockForUpdate())->firstOrFail();
        $version = $course->publishedVersion()->firstOrFail();
        $offer = Offer::where('course_id', $course->id)->where('is_published', true)->when($lock, fn (Builder $query) => $query->lockForUpdate())->firstOrFail();

        return ['title' => $version->title, 'amount_minor' => $offer->amount_minor, 'currency' => 'IDR',
            'access_days' => $offer->access_days, 'courses' => [$course->id], 'target_id' => $course->id];
    }

    private function path(?User $learner, string $slug, bool $lock): array
    {
        $path = LearningPath::query()->inCatalog()->where('slug', $slug)->when($lock, fn (Builder $query) => $query->lockForUpdate())->firstOrFail();
        $offer = Offer::where('learning_path_id', $path->id)->where('is_published', true)->when($lock, fn (Builder $query) => $query->lockForUpdate())->firstOrFail();
        $enrollment = $learner === null ? null : $path->enrollments()->where('user_id', $learner->id)->with('version')->first();
        $version = $enrollment?->version ?? $path->publishedVersion()->firstOrFail();
        $courseIds = $version->publicCourses()->pluck('academy_course_versions.course_id')->unique()->values()->all();

        abort_if($courseIds === [] || count($courseIds) !== $version->courses()->count(), 409, 'This learning path has unavailable courses.');

        return ['title' => $version->title, 'amount_minor' => $offer->amount_minor, 'currency' => 'IDR',
            'access_days' => $offer->access_days, 'courses' => $courseIds, 'target_id' => $path->id, 'path_version_id' => $version->id];
    }

    private function subscription(string $slug, bool $lock): array
    {
        $plan = SubscriptionPlan::where('status', 'published')->where('slug', $slug)->when($lock, fn (Builder $query) => $query->lockForUpdate())->firstOrFail();
        $courseIds = $plan->courses()->where(fn (Builder $courses) => $courses->inCatalog())->orderBy('academy_courses.id')->pluck('academy_courses.id')->all();
        abort_unless($plan->currency === 'IDR' && $plan->amount_minor > 0 && $plan->period_days > 0 && $courseIds !== []
            && count($courseIds) === $plan->courses()->count(), 409, 'This subscription is unavailable.');

        return ['title' => $plan->name, 'amount_minor' => $plan->amount_minor, 'currency' => $plan->currency,
            'access_days' => $plan->period_days, 'courses' => $courseIds, 'target_id' => $plan->id];
    }
}
