<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;

/**
 * Password reset mail for applicants. Differs from the stock notification only in the link it builds,
 * so applicant resets can never land on the HR reset route.
 */
class ApplicantResetPassword extends ResetPassword
{
    protected function resetUrl($notifiable): string
    {
        return url(route('applicant.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));
    }
}
