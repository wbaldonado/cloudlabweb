<?php

namespace App\Services;

use App\Mail\AdminOtpMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdminOtpMailer
{
    public function destination(): string
    {
        return strtolower(trim((string) config('admin.two_factor_email')));
    }

    public function hasValidDestination(): bool
    {
        return (bool) filter_var($this->destination(), FILTER_VALIDATE_EMAIL);
    }

    public function mask(?string $email = null): string
    {
        $email = strtolower(trim((string) ($email ?? $this->destination())));
        if (! str_contains($email, '@')) {
            return '•••@•••';
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, 1);
        $hidden = max(3, mb_strlen($local) - 1);

        return $visible.str_repeat('•', $hidden).'@'.$domain;
    }

    public function send(string $code): void
    {
        $to = $this->destination();
        if (! $this->hasValidDestination()) {
            throw new \RuntimeException('El correo de verificación 2FA no está configurado.');
        }

        Mail::to($to)->send(new AdminOtpMail($code));

        if (app()->environment('local')) {
            Log::info('Admin 2FA code sent to '.$this->mask($to));
        }
    }
}
