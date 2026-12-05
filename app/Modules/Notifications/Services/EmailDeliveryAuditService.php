<?php

namespace App\Modules\Notifications\Services;

use App\Models\User;
use App\Modules\AuditSecurity\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class EmailDeliveryAuditService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function sendLoginNotification(User $user, ?Request $request = null): void
    {
        if (! $user->email) {
            $this->auditLogger->log(
                action: 'email.skipped',
                auditable: $user,
                newValues: ['email_type' => 'login_alert', 'reason' => 'User has no email address'],
                actor: $user,
                request: $request,
            );

            return;
        }

        $subject = 'New Sign-In to Your FindMyProperties.xyz Account';
        $body = "Hello {$user->name},\n\nYou signed in to FindMyProperties.xyz as ".ucfirst($user->active_persona)." at ".now('Asia/Dhaka')->format('d M Y, h:i A')." (Asia/Dhaka).\n\nIf this wasn't you, please contact info@findmyproperties.xyz or call 01969-101010 immediately.\n\n— FindMyProperties.xyz Security";

        $this->sendAndAudit($user, 'login_alert', $subject, $body, $request);
    }

    public function sendVerificationWelcome(User $user, ?Request $request = null): void
    {
        if (! $user->email) {
            $this->auditLogger->log(
                action: 'email.skipped',
                auditable: $user,
                newValues: ['email_type' => 'welcome_verification', 'reason' => 'User has no email address'],
                actor: $user,
                request: $request,
            );

            return;
        }

        $subject = 'Welcome to FindMyProperties.xyz — Account Verified';
        $body = "Hello {$user->name},\n\nWelcome to FindMyProperties.xyz! Your account has been activated with starting persona: ".ucfirst($user->signup_persona).".\n\nYou can switch between Buyer, Seller, and Agent personas anytime from your workspace.\n\nSupport: info@findmyproperties.xyz | Hotline: 01969-101010\n\n— FindMyProperties.xyz";

        $this->sendAndAudit($user, 'welcome_verification', $subject, $body, $request);
    }

    private function sendAndAudit(User $user, string $emailType, string $subject, string $body, ?Request $request): void
    {
        try {
            Mail::raw($body, function ($message) use ($user, $subject): void {
                $message->to($user->email, $user->name)->subject($subject);
            });

            $this->auditLogger->log(
                action: 'email.sent',
                auditable: $user,
                newValues: [
                    'email_type' => $emailType,
                    'recipient' => $user->email,
                    'subject' => $subject,
                    'status' => 'sent',
                ],
                actor: $user,
                request: $request,
            );
        } catch (\Throwable $e) {
            $this->auditLogger->log(
                action: 'email.failed',
                auditable: $user,
                newValues: [
                    'email_type' => $emailType,
                    'recipient' => $user->email,
                    'subject' => $subject,
                    'status' => 'failed',
                    'error' => mb_substr($e->getMessage(), 0, 250),
                ],
                actor: $user,
                request: $request,
            );
        }
    }
}
