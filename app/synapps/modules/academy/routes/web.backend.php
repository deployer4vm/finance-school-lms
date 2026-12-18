<?php

use Illuminate\Support\Facades\Route;
use SynApps\Modules\Academy\Controllers\AssessmentAuthoringController;
use SynApps\Modules\Academy\Controllers\CertificateController;
use SynApps\Modules\Academy\Controllers\CourseAccessCodeController;
use SynApps\Modules\Academy\Controllers\CourseEditorialController;
use SynApps\Modules\Academy\Controllers\CourseManagementController;
use SynApps\Modules\Academy\Controllers\CourseParticipantController;
use SynApps\Modules\Academy\Controllers\CourseQuestionInboxController;
use SynApps\Modules\Academy\Controllers\CourseReviewController;
use SynApps\Modules\Academy\Controllers\DeliverySetupController;
use SynApps\Modules\Academy\Controllers\InstitutionController;
use SynApps\Modules\Academy\Controllers\InstitutionRosterController;
use SynApps\Modules\Academy\Controllers\LearningAchievementsController;
use SynApps\Modules\Academy\Controllers\LearningPathAdminController;
use SynApps\Modules\Academy\Controllers\LessonUploadController;
use SynApps\Modules\Academy\Controllers\LiveSessionRosterController;
use SynApps\Modules\Academy\Controllers\PracticalAssignmentAdminController;
use SynApps\Modules\Academy\Controllers\QuestionBankController;
use SynApps\Modules\Academy\Controllers\ResourceAdminController;
use SynApps\Modules\Academy\Controllers\SponsorshipController;
use SynApps\Modules\Academy\Controllers\SupportController;

Route::get('/institutions', [InstitutionController::class, 'adminIndex'])->name('institutions.index');
Route::post('/institutions', [InstitutionController::class, 'create'])->name('institutions.store');
Route::post('/institutions/{slug}/members', [InstitutionController::class, 'addMember'])->name('institutions.members');
Route::get('/institutions/{slug}/roster', [InstitutionRosterController::class, 'index'])->name('institutions.roster');
Route::get('/institutions/{slug}/roster/template', [InstitutionRosterController::class, 'template'])->name('institutions.roster.template');
Route::post('/institutions/{slug}/roster/preview', [InstitutionRosterController::class, 'preview'])
    ->middleware('throttle:12,1')->name('institutions.roster.preview');
Route::post('/institutions/{slug}/roster/apply', [InstitutionRosterController::class, 'apply'])
    ->middleware('throttle:8,1')->name('institutions.roster.apply');
Route::post('/institutions/{slug}/roster/{invitationId}/revoke', [InstitutionRosterController::class, 'revoke'])
    ->whereUuid('invitationId')->name('institutions.roster.revoke');
Route::post('/institutions/{slug}/packages', [InstitutionController::class, 'savePackage'])->name('institutions.packages');
Route::post('/institutions/{slug}/seats', [InstitutionController::class, 'seat'])->name('institutions.seats');
Route::get('/daily-quizzes', [LearningAchievementsController::class, 'adminIndex'])->name('quizzes.index');
Route::post('/daily-quizzes', [LearningAchievementsController::class, 'save'])->name('quizzes.save');
Route::get('/sponsorship', [SponsorshipController::class, 'adminIndex'])->name('sponsorship.index');
Route::post('/sponsorship', [SponsorshipController::class, 'save'])->name('sponsorship.store');
Route::put('/sponsorship/{publicId}', [SponsorshipController::class, 'save'])->whereUuid('publicId')->name('sponsorship.update');
Route::post('/sponsorship/{publicId}/award', [SponsorshipController::class, 'award'])->whereUuid('publicId')->name('sponsorship.award');
Route::post('/sponsorship/{publicId}/awards/{awardId}/revoke', [SponsorshipController::class, 'revoke'])->whereUuid('publicId')->whereNumber('awardId')->name('sponsorship.revoke');
Route::get('/delivery', [DeliverySetupController::class, 'index'])->name('delivery.index');
Route::put('/delivery/{feature}', [DeliverySetupController::class, 'save'])->name('delivery.save');
Route::get('/report', [DeliverySetupController::class, 'report'])->name('report.index');
Route::get('/report/export', [DeliverySetupController::class, 'export'])->name('report.export');
Route::get('/resources', [ResourceAdminController::class, 'index'])->name('resources.index');
Route::post('/resources', [ResourceAdminController::class, 'save'])->name('resources.store');
Route::put('/resources/{slug}', [ResourceAdminController::class, 'save'])->name('resources.update');
Route::get('/resources/{slug}/roster', [LiveSessionRosterController::class, 'index'])->name('resources.roster');
Route::get('/resources/{slug}/roster/export', [LiveSessionRosterController::class, 'export'])->name('resources.roster.export');
Route::put('/resources/{slug}/roster/{registrationId}', [LiveSessionRosterController::class, 'mark'])
    ->whereNumber('registrationId')->name('resources.roster.mark');
Route::post('/resources/{slug}/room/{action}', [LiveSessionRosterController::class, 'room'])
    ->whereIn('action', ['open', 'close'])->name('resources.room');
Route::get('/support', [SupportController::class, 'inbox'])->name('support.index');
Route::put('/support/{publicId}', [SupportController::class, 'update'])->whereUuid('publicId')->name('support.update');

Route::get('/learning-paths', [LearningPathAdminController::class, 'index'])->name('paths.index');
Route::get('/learning-paths/create', [LearningPathAdminController::class, 'create'])->name('paths.create');
Route::post('/learning-paths', [LearningPathAdminController::class, 'store'])->name('paths.store');
Route::get('/learning-paths/{publicId}/edit', [LearningPathAdminController::class, 'edit'])->whereUuid('publicId')->name('paths.edit');
Route::put('/learning-paths/{publicId}', [LearningPathAdminController::class, 'update'])->whereUuid('publicId')->name('paths.update');
Route::post('/learning-paths/{publicId}/transition', [LearningPathAdminController::class, 'transition'])->whereUuid('publicId')->name('paths.transition');
Route::post('/learning-paths/{publicId}/access', [LearningPathAdminController::class, 'manageAccess'])->whereUuid('publicId')->name('paths.access');

Route::get('/question-bank', [QuestionBankController::class, 'index'])->name('question-bank.index');
Route::get('/question-bank/create', [QuestionBankController::class, 'create'])->name('question-bank.create');
Route::post('/question-bank', [QuestionBankController::class, 'store'])->name('question-bank.store');
Route::get('/question-bank/{questionId}/edit', [QuestionBankController::class, 'edit'])->whereNumber('questionId')->name('question-bank.edit');
Route::put('/question-bank/{questionId}', [QuestionBankController::class, 'update'])->whereNumber('questionId')->name('question-bank.update');

Route::get('/course-qa', [CourseQuestionInboxController::class, 'index'])->name('course-qa.index');
Route::get('/course-qa/{questionId}', [CourseQuestionInboxController::class, 'show'])->whereUuid('questionId')->name('course-qa.show');
Route::post('/course-qa/{questionId}/answers', [CourseQuestionInboxController::class, 'answer'])
    ->whereUuid('questionId')->middleware('throttle:20,1')->name('course-qa.answer');
Route::post('/course-qa/{questionId}/{action}', [CourseQuestionInboxController::class, 'moderate'])
    ->whereUuid('questionId')->whereIn('action', ['share', 'unshare', 'close', 'reopen'])->name('course-qa.moderate');

Route::get('/courses', [CourseManagementController::class, 'index'])->name('courses.index');
Route::get('/review-queue', [CourseManagementController::class, 'reviews'])->name('review.index');
Route::get('/courses/create', [CourseManagementController::class, 'create'])->name('courses.create');
Route::post('/courses', [CourseManagementController::class, 'store'])->name('courses.store');
Route::get('/courses/{publicId}/edit', [CourseManagementController::class, 'edit'])->name('courses.edit');
Route::put('/courses/{publicId}', [CourseManagementController::class, 'update'])->name('courses.update');

Route::get('/courses/{publicId}/curriculum', [CourseEditorialController::class, 'show'])->name('courses.curriculum');
Route::get('/courses/{publicId}/feedback', [CourseReviewController::class, 'report'])->whereUuid('publicId')->name('courses.feedback');
Route::get('/courses/{publicId}/participants', [CourseParticipantController::class, 'index'])->whereUuid('publicId')->name('courses.participants.index');
Route::get('/courses/{publicId}/access-codes', [CourseAccessCodeController::class, 'index'])->whereUuid('publicId')->name('courses.access-codes.index');
Route::post('/courses/{publicId}/access-codes', [CourseAccessCodeController::class, 'store'])->whereUuid('publicId')->name('courses.access-codes.store');
Route::post('/courses/{publicId}/access-codes/{codeId}/revoke', [CourseAccessCodeController::class, 'revoke'])->whereUuid('publicId')->whereNumber('codeId')->name('courses.access-codes.revoke');
Route::get('/courses/{publicId}/participants/export', [CourseParticipantController::class, 'export'])->whereUuid('publicId')->name('courses.participants.export');
Route::post('/courses/{publicId}/modules', [CourseEditorialController::class, 'moduleSave'])->name('courses.modules.store');
Route::put('/courses/{publicId}/modules/{moduleId}', [CourseEditorialController::class, 'moduleSave'])->name('courses.modules.update');
Route::delete('/courses/{publicId}/modules/{moduleId}', [CourseEditorialController::class, 'moduleDelete'])->name('courses.modules.delete');
Route::post('/courses/{publicId}/modules/{moduleId}/lessons', [CourseEditorialController::class, 'lessonSave'])->name('courses.lessons.store');
Route::put('/courses/{publicId}/modules/{moduleId}/lessons/{lessonId}', [CourseEditorialController::class, 'lessonSave'])->name('courses.lessons.update');
Route::delete('/courses/{publicId}/modules/{moduleId}/lessons/{lessonId}', [CourseEditorialController::class, 'lessonDelete'])->name('courses.lessons.delete');
Route::put('/courses/{publicId}/policy', [CourseEditorialController::class, 'policy'])->name('courses.policy');
Route::put('/courses/{publicId}/assignments', [CourseEditorialController::class, 'assignments'])->name('courses.assignments');
Route::post('/courses/{publicId}/transition', [CourseEditorialController::class, 'transition'])->name('courses.transition');
Route::post('/courses/{publicId}/revision', [CourseEditorialController::class, 'revision'])->name('courses.revision');

Route::post('/courses/{publicId}/modules/{moduleId}/lessons/{lessonId}/upload', [LessonUploadController::class, 'upload'])->name('courses.lessons.upload');
Route::get('/courses/{publicId}/modules/{moduleId}/lessons/{lessonId}/media', [LessonUploadController::class, 'preview'])->name('courses.lessons.media');

Route::get('/courses/{publicId}/practical', [PracticalAssignmentAdminController::class, 'show'])->whereUuid('publicId')->name('practical.show');
Route::put('/courses/{publicId}/practical', [PracticalAssignmentAdminController::class, 'save'])->whereUuid('publicId')->name('practical.save');
Route::post('/courses/{publicId}/practical/{submissionId}/review', [PracticalAssignmentAdminController::class, 'review'])->whereUuid('publicId')->whereNumber('submissionId')->name('practical.review');
Route::get('/courses/{publicId}/practical/{submissionId}/attachment', [PracticalAssignmentAdminController::class, 'download'])->whereUuid('publicId')->whereNumber('submissionId')->name('practical.download');

Route::get('/courses/{publicId}/modules/{moduleId}/quiz', [AssessmentAuthoringController::class, 'show'])->whereNumber('moduleId')->name('courses.module-quiz');
Route::put('/courses/{publicId}/modules/{moduleId}/quiz', [AssessmentAuthoringController::class, 'settings'])->whereNumber('moduleId')->name('courses.module-quiz.settings');
Route::delete('/courses/{publicId}/modules/{moduleId}/quiz', [AssessmentAuthoringController::class, 'remove'])->whereNumber('moduleId')->name('courses.module-quiz.remove');
Route::post('/courses/{publicId}/modules/{moduleId}/quiz/bank-import', [AssessmentAuthoringController::class, 'importQuestion'])->whereNumber('moduleId')->name('courses.module-quiz.bank-import');
Route::post('/courses/{publicId}/modules/{moduleId}/quiz/questions/{questionId}/bank-copy', [AssessmentAuthoringController::class, 'saveQuestionToBank'])->whereNumber(['moduleId', 'questionId'])->name('courses.module-quiz.questions.bank-copy');
Route::post('/courses/{publicId}/modules/{moduleId}/quiz/questions', [AssessmentAuthoringController::class, 'question'])->whereNumber('moduleId')->name('courses.module-quiz.questions.store');
Route::put('/courses/{publicId}/modules/{moduleId}/quiz/questions/{questionId}', [AssessmentAuthoringController::class, 'question'])->whereNumber(['moduleId', 'questionId'])->name('courses.module-quiz.questions.update');
Route::delete('/courses/{publicId}/modules/{moduleId}/quiz/questions/{questionId}', [AssessmentAuthoringController::class, 'deleteQuestion'])->whereNumber(['moduleId', 'questionId'])->name('courses.module-quiz.questions.delete');
Route::get('/courses/{publicId}/pretest', [AssessmentAuthoringController::class, 'show'])->name('courses.pretest');
Route::put('/courses/{publicId}/pretest', [AssessmentAuthoringController::class, 'settings'])->name('courses.pretest.settings');
Route::delete('/courses/{publicId}/pretest', [AssessmentAuthoringController::class, 'remove'])->name('courses.pretest.remove');
Route::post('/courses/{publicId}/pretest/bank-import', [AssessmentAuthoringController::class, 'importQuestion'])->name('courses.pretest.bank-import');
Route::post('/courses/{publicId}/pretest/questions/{questionId}/bank-copy', [AssessmentAuthoringController::class, 'saveQuestionToBank'])->whereNumber('questionId')->name('courses.pretest.questions.bank-copy');
Route::post('/courses/{publicId}/pretest/questions', [AssessmentAuthoringController::class, 'question'])->name('courses.pretest.questions.store');
Route::put('/courses/{publicId}/pretest/questions/{questionId}', [AssessmentAuthoringController::class, 'question'])->name('courses.pretest.questions.update');
Route::delete('/courses/{publicId}/pretest/questions/{questionId}', [AssessmentAuthoringController::class, 'deleteQuestion'])->name('courses.pretest.questions.delete');
Route::get('/courses/{publicId}/assessment', [AssessmentAuthoringController::class, 'show'])->name('courses.assessment');
Route::put('/courses/{publicId}/assessment', [AssessmentAuthoringController::class, 'settings'])->name('courses.assessment.settings');
Route::delete('/courses/{publicId}/assessment', [AssessmentAuthoringController::class, 'remove'])->name('courses.assessment.remove');
Route::post('/courses/{publicId}/assessment/bank-import', [AssessmentAuthoringController::class, 'importQuestion'])->name('courses.assessment.bank-import');
Route::post('/courses/{publicId}/assessment/questions/{questionId}/bank-copy', [AssessmentAuthoringController::class, 'saveQuestionToBank'])->whereNumber('questionId')->name('courses.questions.bank-copy');
Route::post('/courses/{publicId}/assessment/questions', [AssessmentAuthoringController::class, 'question'])->name('courses.questions.store');
Route::put('/courses/{publicId}/assessment/questions/{questionId}', [AssessmentAuthoringController::class, 'question'])->name('courses.questions.update');
Route::delete('/courses/{publicId}/assessment/questions/{questionId}', [AssessmentAuthoringController::class, 'deleteQuestion'])->name('courses.questions.delete');
Route::get('/courses/{publicId}/graduates', [CertificateController::class, 'graduates'])->name('courses.graduates');
Route::post('/courses/{publicId}/graduates/{enrollmentId}/certificate', [CertificateController::class, 'issue'])->name('courses.certificates.issue');
Route::post('/courses/{publicId}/graduates/{enrollmentId}/certificate/revoke', [CertificateController::class, 'revoke'])->name('courses.certificates.revoke');
