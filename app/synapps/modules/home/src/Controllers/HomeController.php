<?php

namespace SynApps\Modules\Home\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use SynApps\Modules\Academy\Models\CourseVersion;
use SynApps\Modules\Academy\Services\CourseEditorialAccess;
use VmEngine\SynAuth\Models\User;

class HomeController extends Controller
{
    public function index()
    {

        return view('home::welcome');
    }

    public function dashboard(Request $request, CourseEditorialAccess $access): View
    {
        synav()->setActiveMenu('home');
        $user = $request->user();
        $counts = [];
        $recent = collect();
        $queue = collect();
        $queueTotal = 0;

        if ($user instanceof User && $user->isActive() && $user->canAccessBackend() && $user->can('academy.courses.read')) {
            $scope = $access->scope($user, true);
            $counts = [
                'published' => (clone $scope)->where('status', 'published')->count(),
                'draft' => (clone $scope)->where('status', '!=', 'archived')
                    ->whereHas('latestVersion', fn ($version) => $version->where('workflow_status', 'draft'))->count(),
            ];

            $versions = CourseVersion::query()->whereIn('course_id', (clone $scope)->select('id'))->select('id');
            $recent = DB::table('academy_course_workflow_events as events')
                ->join('academy_course_versions as versions', 'versions.id', '=', 'events.course_version_id')
                ->whereIn('events.course_version_id', $versions)
                ->latest('events.id')->limit(5)
                ->get(['events.action', 'events.created_at', 'versions.title', 'versions.version']);

            if ($user->can('academy.review.read')) {
                $reviews = $access->reviewQueue($user);
                $queueTotal = (clone $reviews)->count();
                $queue = $reviews->with('latestVersion')->latest('updated_at')->latest('id')->limit(4)->get();
            }
        }

        return view('home::dashboard', compact('counts', 'recent', 'queue', 'queueTotal'));
    }
}
