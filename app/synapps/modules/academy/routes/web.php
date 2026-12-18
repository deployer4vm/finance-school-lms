<?php

use Illuminate\Support\Facades\Route;
use SynApps\Modules\Academy\Controllers\AssessmentPlayerController;
use SynApps\Modules\Academy\Controllers\CertificateController;
use SynApps\Modules\Academy\Controllers\CourseAccessCodeController;
use SynApps\Modules\Academy\Controllers\CourseBookmarkController;
use SynApps\Modules\Academy\Controllers\CourseCatalogController;
use SynApps\Modules\Academy\Controllers\CourseReviewController;
use SynApps\Modules\Academy\Controllers\InstitutionController;
use SynApps\Modules\Academy\Controllers\InstitutionRosterController;
use SynApps\Modules\Academy\Controllers\LearningAchievementsController;
use SynApps\Modules\Academy\Controllers\LearningNotificationController;
use SynApps\Modules\Academy\Controllers\LearningPathController;
use SynApps\Modules\Academy\Controllers\LearningPlayerController;
use SynApps\Modules\Academy\Controllers\LessonQuestionController;
use SynApps\Modules\Academy\Controllers\PracticalAssignmentController;
use SynApps\Modules\Academy\Controllers\ResourceLibraryController;
use SynApps\Modules\Academy\Controllers\SponsorshipController;
use SynApps\Modules\Academy\Controllers\SupportController;

Route::get('/courses', [CourseCatalogController::class, 'index'])->name('courses.index');
Route::get('/courses/{slug}', [CourseCatalogController::class, 'show'])->name('courses.show');
Route::get('/courses/{slug}/preview/{lessonId}', [CourseCatalogController::class, 'preview'])->whereNumber('lessonId')->name('courses.preview');
Route::get('/learning-paths', [LearningPathController::class, 'index'])->name('paths.index');
Route::get('/learning-paths/{slug}', [LearningPathController::class, 'show'])->name('paths.show');
Route::get('/plans', [CourseCatalogController::class, 'plans'])->name('plans.index');
Route::get('/sponsorship', [SponsorshipController::class, 'transparency'])->name('sponsorship.report');
Route::get('/resources', [ResourceLibraryController::class, 'index'])->name('resources.index');
Route::get('/resources/{slug}', [ResourceLibraryController::class, 'show'])->name('resources.show');
Route::get('/resources/{slug}/download', [ResourceLibraryController::class, 'download'])->name('resources.download');
Route::get('/resources/{slug}/read', [ResourceLibraryController::class, 'read'])->name('resources.read');
Route::get('/resources/{slug}/preview', [ResourceLibraryController::class, 'preview'])->name('resources.preview');
Route::get('/resources/{slug}/preview/pdf', [ResourceLibraryController::class, 'previewPdf'])->name('resources.preview-pdf');
Route::get('/resources/{slug}/document/{edition}', [ResourceLibraryController::class, 'document'])->where('edition', '[a-f0-9]{64}')->name('resources.document');

Route::middleware('auth')->group(function (): void {
    Route::get('/achievements', [LearningAchievementsController::class, 'show'])->name('achievements.show');
    Route::post('/achievements/daily-quiz/{quizId}', [LearningAchievementsController::class, 'answer'])->whereNumber('quizId')->middleware('throttle:12,1')->name('achievements.answer');
    Route::get('/sponsored-access', [SponsorshipController::class, 'mine'])->name('sponsorship.mine');
    Route::get('/my-ebooks', [ResourceLibraryController::class, 'myEbooks'])->name('resources.my-ebooks');
    Route::get('/notifications', [LearningNotificationController::class, 'index'])->name('notifications.index');
    Route::put('/notifications/preferences', [LearningNotificationController::class, 'preferences'])->name('notifications.preferences');
    Route::post('/notifications/read-all', [LearningNotificationController::class, 'markAll'])->name('notifications.mark-all');
    Route::post('/notifications/{notificationId}/open', [LearningNotificationController::class, 'open'])->whereUuid('notificationId')->name('notifications.open');
    Route::get('/institutions', [InstitutionController::class, 'index'])->name('institutions.index');
    Route::get('/institutions/invitations/{invitationId}', [InstitutionRosterController::class, 'showInvitation'])
        ->whereUuid('invitationId')->name('institutions.invitation.show');
    Route::post('/institutions/invitations/{invitationId}/accept', [InstitutionRosterController::class, 'accept'])
        ->whereUuid('invitationId')->middleware('throttle:10,1')->name('institutions.invitation.accept');
    Route::get('/institutions/{slug}', [InstitutionController::class, 'report'])->name('institutions.report');
    Route::get('/saved-courses', [CourseBookmarkController::class, 'index'])->name('bookmarks.index');
    Route::post('/courses/{slug}/bookmark', [CourseBookmarkController::class, 'store'])->name('bookmarks.store');
    Route::delete('/courses/{slug}/bookmark', [CourseBookmarkController::class, 'destroy'])->name('bookmarks.destroy');
    Route::get('/support', [SupportController::class, 'learnerIndex'])->name('support.index');
    Route::post('/support', [SupportController::class, 'store'])->middleware('throttle:5,1')->name('support.store');
    Route::post('/resources/{slug}/register', [ResourceLibraryController::class, 'register'])->middleware('throttle:15,1')->name('resources.register');
    Route::get('/resources/{slug}/join', [ResourceLibraryController::class, 'join']);
    Route::post('/resources/{slug}/join', [ResourceLibraryController::class, 'join'])->middleware('throttle:20,1')->name('resources.join');
    Route::post('/resources/{slug}/read', [ResourceLibraryController::class, 'savePosition'])->middleware('throttle:30,1')->name('resources.position');
});

Route::middleware('auth')->group(function () {
    Route::get('/learning', [LearningPlayerController::class, 'library'])->name('learning.index');
    Route::get('/learning/{enrollmentId}/lessons/{lessonId}/questions', [LessonQuestionController::class, 'index'])
        ->whereNumber(['enrollmentId', 'lessonId'])->name('lesson-questions.index');
    Route::get('/learning/{enrollmentId}/lessons/{lessonId}/questions/{questionId}', [LessonQuestionController::class, 'show'])
        ->whereNumber(['enrollmentId', 'lessonId'])->whereUuid('questionId')->name('lesson-questions.show');
    Route::post('/learning/{enrollmentId}/lessons/{lessonId}/questions', [LessonQuestionController::class, 'store'])
        ->whereNumber(['enrollmentId', 'lessonId'])->middleware('throttle:10,1')->name('lesson-questions.store');
    Route::post('/learning-paths/{slug}/enroll', [LearningPathController::class, 'enroll'])->name('paths.enroll');
    Route::get('/learning/paths', [LearningPathController::class, 'mine'])->name('paths.mine');
    Route::get('/learning/paths/{publicId}', [LearningPathController::class, 'track'])->whereUuid('publicId')->name('paths.track');
    Route::post('/learning/paths/{publicId}/courses/{versionId}', [LearningPathController::class, 'open'])->whereUuid('publicId')->whereNumber('versionId')->name('paths.open');
    Route::post('/courses/{slug}/learn', [LearningPlayerController::class, 'start'])->name('learning.start');
    Route::post('/courses/{slug}/access-code', [CourseAccessCodeController::class, 'redeem'])->middleware('throttle:8,1')->name('courses.access-codes.redeem');
    Route::get('/learning/{enrollmentId}/lessons/{lessonId?}', [LearningPlayerController::class, 'show'])->name('learning.player');
    Route::get('/learning/{enrollmentId}/lessons/{lessonId}/media', [LearningPlayerController::class, 'media'])->name('learning.media');
    Route::post('/learning/{enrollmentId}/lessons/{lessonId}/progress', [LearningPlayerController::class, 'save'])->name('learning.progress');
});

Route::get('/certificates/verify/{token}', [CertificateController::class, 'verify'])->middleware('throttle:30,1')->name('certificates.verify');
Route::middleware('auth')->group(function () {
    Route::get('/learning/{enrollmentId}/review', [CourseReviewController::class, 'show'])->whereNumber('enrollmentId')->name('course-reviews.show');
    Route::put('/learning/{enrollmentId}/review', [CourseReviewController::class, 'save'])->whereNumber('enrollmentId')->middleware('throttle:10,1')->name('course-reviews.save');
    Route::get('/learning/{enrollmentId}/practical', [PracticalAssignmentController::class, 'show'])->whereNumber('enrollmentId')->name('practical.show');
    Route::post('/learning/{enrollmentId}/practical', [PracticalAssignmentController::class, 'submit'])->whereNumber('enrollmentId')->middleware('throttle:10,1')->name('practical.submit');
    Route::get('/learning/{enrollmentId}/practical/{submissionId}/attachment', [PracticalAssignmentController::class, 'download'])->whereNumber(['enrollmentId', 'submissionId'])->name('practical.download');
    Route::get('/certificates', [CertificateController::class, 'index'])->name('certificates.index');
    Route::get('/certificates/{publicId}', [CertificateController::class, 'show'])->name('certificates.show');
    Route::get('/learning/{enrollmentId}/modules/{moduleId}/quiz', [AssessmentPlayerController::class, 'show'])->whereNumber(['enrollmentId', 'moduleId'])->name('module-quiz.show');
    Route::post('/learning/{enrollmentId}/modules/{moduleId}/quiz/start', [AssessmentPlayerController::class, 'start'])->whereNumber(['enrollmentId', 'moduleId'])->name('module-quiz.start');
    Route::post('/learning/{enrollmentId}/modules/{moduleId}/quiz/{attemptId}/submit', [AssessmentPlayerController::class, 'submit'])->whereNumber(['enrollmentId', 'moduleId', 'attemptId'])->name('module-quiz.submit');
    Route::get('/learning/{enrollmentId}/pretest', [AssessmentPlayerController::class, 'show'])->name('pretest.show');
    Route::post('/learning/{enrollmentId}/pretest/start', [AssessmentPlayerController::class, 'start'])->name('pretest.start');
    Route::post('/learning/{enrollmentId}/pretest/{attemptId}/submit', [AssessmentPlayerController::class, 'submit'])->name('pretest.submit');
    Route::get('/learning/{enrollmentId}/assessment', [AssessmentPlayerController::class, 'show'])->name('assessment.show');
    Route::post('/learning/{enrollmentId}/assessment/start', [AssessmentPlayerController::class, 'start'])->name('assessment.start');
    Route::post('/learning/{enrollmentId}/assessment/{attemptId}/submit', [AssessmentPlayerController::class, 'submit'])->name('assessment.submit');
});
