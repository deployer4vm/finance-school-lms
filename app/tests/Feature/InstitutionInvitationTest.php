<?php

declare(strict_types=1);

use Database\Seeders\AcademyRolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use SynApps\Modules\Academy\Models\Institution;
use SynApps\Modules\Academy\Models\InstitutionInvitation;
use SynApps\Modules\Academy\Notifications\InstitutionInvitationNotification;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

function rosterAccount(string $email, string $role = 'user'): User
{
    $user = User::factory()->create(['email' => $email]);
    $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

    return $user->refresh();
}

beforeEach(function (): void {
    (new AcademyRolesSeeder)->run();
    $this->operator = rosterAccount('operator@example.test', 'admin');
    $this->manager = rosterAccount('manager@example.test');
    $this->institution = Institution::create(['name' => 'Koperasi Contoh', 'slug' => 'koperasi-contoh']);
    $this->institution->members()->attach($this->manager->id, ['role' => 'manager']);
    $this->roster = route('backend.academy.institutions.roster', $this->institution->slug);
    $this->previewUrl = route('backend.academy.institutions.roster.preview', $this->institution->slug);
    $this->applyUrl = route('backend.academy.institutions.roster.apply', $this->institution->slug);
    $this->previewSession = 'academy.roster-previews.'.$this->institution->id;
});

it('previews invalid and duplicate rows without permitting a partial import', function (): void {
    $this->actingAs($this->operator)->get(route('backend.academy.institutions.roster.template', $this->institution->slug))
        ->assertDownload('institution-roster-template.csv');
    $csv = "\xEF\xBB\xBFemail;cohort\r\nSAME@example.test;A\r\nsame@example.test;B\r\nwrong-email;C;extra\r\nok@example.test;\"Batch; B\"\r\n";
    $this->post($this->previewUrl, ['roster_file' => UploadedFile::fake()->createWithContent('roster.csv', $csv)])
        ->assertRedirect($this->roster);
    $this->get($this->roster)->assertOk()->assertSeeText('Duplicate email in file')->assertSeeText('Invalid email')
        ->assertSeeText('Unexpected number of columns')->assertSeeText('Batch; B')->assertDontSeeText('Create invitations');
    $this->from($this->roster)->post($this->applyUrl, [
        'preview_token' => session($this->previewSession.'.token'), 'send_email' => '1',
    ])->assertSessionHasErrors('roster_file');

    $this->assertDatabaseCount('academy_institution_invitations', 0);
    expect($this->institution->members()->count())->toBe(1);
});

it('imports new addresses once and grants membership only after verified acceptance', function (): void {
    Notification::fake();
    $learner = rosterAccount('learner@example.test');
    $other = rosterAccount('other@example.test');
    $this->actingAs($this->operator)->post($this->previewUrl, [
        'roster_file' => UploadedFile::fake()->createWithContent('roster.csv', "email,cohort\nMANAGER@example.test,Do not overwrite\nlearner@example.test,Angkatan A\nfuture@example.test,Angkatan B\n"),
    ])->assertRedirect($this->roster);
    $token = session($this->previewSession.'.token');
    $this->get($this->roster)->assertOk()->assertSeeText('Existing member')->assertSeeText('2 ready out of 3 rows');
    $this->post($this->applyUrl, ['preview_token' => $token, 'send_email' => '1'])
        ->assertRedirect($this->roster)->assertSessionHas('success', '2 invitations created. 1 skipped. Invitation email queued.');
    $this->from($this->roster)->post($this->applyUrl, ['preview_token' => $token, 'send_email' => '1'])->assertSessionHasErrors('roster_file');

    $invite = InstitutionInvitation::where('email', $learner->email)->firstOrFail();
    $future = InstitutionInvitation::where('email', 'future@example.test')->firstOrFail();
    Notification::assertSentOnDemandTimes(InstitutionInvitationNotification::class, 2);
    Notification::assertSentOnDemand(InstitutionInvitationNotification::class, function ($notification, $channels, $notifiable) use ($invite): bool {
        return $channels === ['mail'] && $notification->invitationId === $invite->public_id && $notifiable->routes['mail'] === $invite->email;
    });
    $this->assertDatabaseCount('academy_institution_invitations', 2);
    expect($this->institution->members()->count())->toBe(1)
        ->and($this->institution->members()->first()->pivot->cohort)->toBeNull();

    $show = route('academy.institutions.invitation.show', $invite->public_id);
    $accept = route('academy.institutions.invitation.accept', $invite->public_id);
    $report = route('academy.institutions.report', $this->institution->slug);
    $this->actingAs($other)->get($show)->assertNotFound();
    $this->post($accept)->assertNotFound();
    $learner->forceFill(['email_verified_at' => null])->save();
    $this->actingAs($learner)->get($show)->assertRedirect(route('academy.institutions.index'))->assertSessionHas('error');
    $this->post($accept)->assertRedirect(route('academy.institutions.index'))->assertSessionHas('error');
    $learner->markEmailAsVerified();

    $this->actingAs($learner->fresh())->get(route('academy.institutions.index'))->assertOk()
        ->assertSeeText('Pending Invitations')->assertSee($show)->assertDontSee($future->public_id);
    $this->get($show)->assertOk()->assertSeeText('Angkatan A');
    $this->post($accept)->assertRedirect($report);
    $this->post($accept)->assertRedirect($report);
    $this->get($report)->assertOk()->assertSeeText('My Assigned Courses');

    $laterAccount = rosterAccount($future->email);
    $this->actingAs($laterAccount)->post(route('academy.institutions.invitation.accept', $future->public_id))->assertRedirect($report);
    expect($invite->refresh()->accepted_by)->toBe($learner->id)
        ->and($this->institution->members()->whereKey($learner->id)->first()->pivot->role)->toBe('learner')
        ->and($this->institution->members()->whereKey($learner->id)->first()->pivot->cohort)->toBe('Angkatan A');
    $this->assertDatabaseCount('academy_institution_seats', 0);
});

it('skips a pending address and replaces revoked or expired invitation links on a new import', function (): void {
    Notification::fake();
    $learner = rosterAccount('learner@example.test');
    $csv = "email\nlearner@example.test\n";
    $upload = fn () => $this->post($this->previewUrl, [
        'roster_file' => UploadedFile::fake()->createWithContent('roster.csv', $csv),
    ])->assertRedirect($this->roster);
    $create = function () use ($upload): InstitutionInvitation {
        $upload();
        $this->post($this->applyUrl, ['preview_token' => session($this->previewSession.'.token'), 'send_email' => '0'])
            ->assertRedirect($this->roster)->assertSessionHasNoErrors();

        return InstitutionInvitation::sole();
    };

    $this->actingAs($this->operator);
    $original = $create();
    $upload();
    $this->get($this->roster)->assertOk()->assertSeeText('Pending invitation')->assertDontSeeText('Create invitations');
    $this->post($this->applyUrl, ['preview_token' => session($this->previewSession.'.token'), 'send_email' => '0'])
        ->assertSessionHas('success', '0 invitations created. 1 skipped.');
    $other = Institution::create(['name' => 'Koperasi Lain', 'slug' => 'koperasi-lain']);
    $this->post(route('backend.academy.institutions.roster.revoke', [$other->slug, $original->public_id]))->assertNotFound();
    $this->post(route('backend.academy.institutions.roster.revoke', [$this->institution->slug, $original->public_id]))->assertRedirect($this->roster);

    $oldAccept = route('academy.institutions.invitation.accept', $original->public_id);
    $this->actingAs($learner)->post($oldAccept)->assertConflict();
    $this->actingAs($this->operator);
    $renewed = $create();
    expect($renewed->public_id)->not->toBe($original->public_id)
        ->and((new InstitutionInvitationNotification($original->public_id, $this->institution->name))->shouldSend($learner, 'mail'))->toBeFalse();

    $renewed->update(['expires_at' => now()->subMinute()]);
    $expiredAccept = route('academy.institutions.invitation.accept', $renewed->public_id);
    $this->actingAs($learner)->post($oldAccept)->assertNotFound();
    $this->post($expiredAccept)->assertConflict();
    $this->actingAs($this->operator);
    expect($create()->public_id)->not->toBe($renewed->public_id);
    Notification::assertNothingSent();
});
