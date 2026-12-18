<?php

declare(strict_types=1);

namespace SynApps\Modules\Academy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use SynApps\Modules\Academy\Models\LearningPath;
use SynApps\Modules\Academy\Models\LearningPathEnrollment;
use SynApps\Modules\Academy\Services\CatalogDetails;
use SynApps\Modules\Academy\Services\LearningAccess;
use SynApps\Modules\Academy\Services\LearningPathAccess;
use SynApps\Modules\Academy\Services\LearningPathProgress;
use SynApps\Modules\Commerce\Models\Offer;
use SynApps\Modules\Commerce\Services\OrderCheckout;
use VmEngine\SynAuth\Models\User;

class LearningPathController extends Controller
{
    public function __construct(private LearningAccess $learning, private LearningPathAccess $access, private LearningPathProgress $progress) {}

    public function index(Request $request): View
    {
        $filters = array_filter($request->validate(CatalogDetails::filterRules()), filled(...));
        $search = $filters['q'] ?? '';
        $paths = CatalogDetails::filter(LearningPath::query()->where('status', 'published'), $filters)
            ->with('publishedVersion.publicCourses.course')->orderBy('slug')->paginate(12)->withQueryString();

        return view('academy::catalog.paths', compact('paths', 'search', 'filters'));
    }

    public function show(Request $request, string $slug): Response
    {
        $path = LearningPath::query()->inCatalog()->with('publishedVersion.publicCourses.course')->where('slug', $slug)->firstOrFail();
        $version = $path->publishedVersion;
        $user = $request->user();
        $enrolled = $user instanceof User && $user->isActive() && $user->canAccessFrontend()
            && $path->enrollments()->where('user_id', $user->id)->exists();
        $canEnroll = ! $enrolled && $user instanceof User && $this->access->canEnroll($user, $version);

        $priceMinor = Offer::where('learning_path_id', $path->id)->where('is_published', true)
            ->when(! app(OrderCheckout::class)->paidCheckoutEnabled(), fn (Builder $query) => $query->where('amount_minor', 0))
            ->value('amount_minor');

        return response()->view('academy::catalog.path', [
            'path' => $path, 'version' => $version, 'courses' => $version->publicCourses, 'priceMinor' => $priceMinor,
            'canEnroll' => $canEnroll, 'enrolled' => $enrolled, 'progress' => null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function enroll(Request $request, string $slug): RedirectResponse
    {
        $user = $this->learning->actor($request);
        $path = LearningPath::query()->inCatalog()->where('slug', $slug)->firstOrFail();
        $this->access->enroll($user, $path);

        return redirect()->route('academy.paths.track', $path->public_id);
    }

    public function mine(Request $request): Response
    {
        $user = $this->learning->actor($request);
        $enrollments = LearningPathEnrollment::query()->where('user_id', $user->id)
            ->with('path')->latest('id')->paginate(12);
        $progress = $this->progress->forEnrollments($user, $enrollments->getCollection());

        return response()->view('academy::learning.paths', compact('enrollments', 'progress'))->header('Cache-Control', 'private, no-store');
    }

    public function track(Request $request, string $publicId): Response
    {
        $user = $this->learning->actor($request);
        $enrollment = $this->ownedEnrollment($user, $publicId);
        $progress = $this->progress->forEnrollments($user, new Collection([$enrollment]))[$enrollment->id];

        return response()->view('academy::catalog.path', [
            'path' => $enrollment->path, 'version' => $enrollment->version, 'courses' => $enrollment->version->courses,
            'canEnroll' => false, 'enrolled' => true, 'progress' => $progress,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function open(Request $request, string $publicId, int $versionId): RedirectResponse
    {
        $user = $this->learning->actor($request);
        $enrollment = $this->ownedEnrollment($user, $publicId);
        $version = $enrollment->version->publicCourses()->with('course')->findOrFail($versionId);
        if ($enrollment->version->ordered_progress) {
            $summary = $this->progress->forEnrollments($user, new Collection([$enrollment]))[$enrollment->id];
            abort_unless($summary['courses'][$versionId]['available'], 403, 'Complete the earlier required courses to open this step.');
        }
        $courseEnrollment = $this->learning->start($user, $version->course, $version);

        return redirect()->route('academy.learning.player', ['enrollmentId' => $courseEnrollment->id, 'path' => $publicId]);
    }

    private function ownedEnrollment(User $user, string $publicId): LearningPathEnrollment
    {
        return LearningPathEnrollment::query()->where('user_id', $user->id)
            ->whereHas('path', fn (Builder $paths) => $paths->where('public_id', $publicId))
            ->with(['path', 'version'])->firstOrFail();
    }
}
