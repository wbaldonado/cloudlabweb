<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $code;

    public function __construct(string $code)
    {
        $this->code = $code;
    }

    public function build(): self
    {
        return $this->subject('Código de verificación del panel CloudLab Latam')
            ->from(config('mail.from.address'), config('mail.from.name'))
            ->view('emails.admin_otp')
            ->text('emails.admin_otp_plain');
    }
}
