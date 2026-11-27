<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

final class EmailAuthenticationCode extends Mailable
{
    public function __construct(
        private readonly string $code,
        private readonly string $purpose,
        private readonly int $minutes,
    ) {}

    public function build(): static
    {
        return $this->subject($this->purpose === 'register'
            ? 'Verify your email for QUBYX RemoteQA'
            : 'Your QUBYX RemoteQA sign-in code')
            ->view('mail.email-authentication-code', [
                'code' => $this->code,
                'purpose' => $this->purpose,
                'minutes' => $this->minutes,
                'host' => parse_url(config('app.url'), PHP_URL_HOST),
            ])->text('mail.email-authentication-code-text', [
                'code' => $this->code,
                'purpose' => $this->purpose,
                'minutes' => $this->minutes,
                'host' => parse_url(config('app.url'), PHP_URL_HOST),
            ]);
    }
}
