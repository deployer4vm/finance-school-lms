<?php

declare(strict_types=1);

return [
    'badge' => 'Invited',
    'resend' => 'Resend invitation',
    'pending_title' => 'Invitation pending',
    'pending_sent' => 'An invitation was emailed :date.',
    'pending_expires' => 'The link expires :date.',
    'pending_expired' => 'The link expired :date. Resend the invitation to give them a new one.',

    'form' => [
        'invite_by_email' => 'Email an invitation so they choose their own password',
        'invite_by_email_help' => 'The link works once and expires after :hours hours. Untick to type a password now.',
    ],

    'messages' => [
        'created_and_sent' => 'User :name has been created and an invitation was emailed to :email.',
        'send_failed' => "User :name has been created, but the invitation email couldn't be sent. Open the user and use Resend invitation.",
        'resent' => 'A new invitation was emailed to :email. Older links no longer work.',
        'resend_failed' => "The invitation email couldn't be sent. Check the mail settings and try again.",
    ],

    'notify' => [
        'sent_title' => 'Invitation sent',
        'failed_title' => 'Not sent',
    ],

    'accept' => [
        'title' => 'Set your password',
        'subtitle' => 'Welcome, :name. Choose a password to finish setting up your account.',
        'email' => 'Email',
        'password' => 'Password',
        'password_confirmation' => 'Confirm password',
        'submit' => 'Set password',
        'submitting' => 'Saving...',
        'success' => 'Your password is set. Please sign in.',
        'expired_title' => 'This invitation has expired',
        'expired_text' => 'Ask your administrator to send a new invitation.',
        'invalid_title' => 'This invitation link is not valid',
        'invalid_text' => 'It may have been used already or replaced by a newer invitation. Check your email for the latest one, or sign in if you have already set your password.',
        'back_to_login' => 'Back to sign in',
        'reset_password' => 'Reset password',
    ],

    'mail' => [
        'subject' => "You've been invited to :app",
        'greeting' => 'Hello :name,',
        'intro' => ':inviter invited you to :app.',
        'intro_no_inviter' => 'You have been invited to :app.',
        'action' => 'Set your password',
        'expiry' => 'This link works once and expires in :hours hours.',
        'outro' => "If you weren't expecting this invitation, you can ignore this email.",
    ],
];
