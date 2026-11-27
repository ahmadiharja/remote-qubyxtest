<?php

namespace App\Providers;

use App\Support\IntegrationSafety;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class IntegrationSafetyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (!IntegrationSafety::enabled()) return;
        IntegrationSafety::verifyDatabase();
        // This event runs before every transport, including an explicitly selected SMTP mailer.
        Event::listen(MessageSending::class, function (MessageSending $event) {
            $recipients = array_merge($event->message->getTo(), $event->message->getCc(), $event->message->getBcc());
            $allowedAuth = config('email_otp.enabled')
                && (($event->data['__laravel_mailable'] ?? null) === \App\Mail\EmailAuthenticationCode::class
                    || in_array($event->data['__laravel_notification'] ?? null, [
                        \App\Notifications\RegistrationNotification::class,
                        \App\Notifications\ResetPasswordNotification::class,
                    ], true))
                && count($recipients) === 1
                && \App\Services\EmailAuthentication::permitsEmail($recipients[0]->getAddress());
            if ($allowedAuth) return null;
            $file = storage_path('app/private/integration-mail-sink.jsonl');
            if (!is_dir(dirname($file))) mkdir(dirname($file), 0700, true);
            $record = ['at' => gmdate('c'), 'subject' => $event->message->getSubject(),
                'recipient_count' => count($event->message->getTo()) + count($event->message->getCc()) + count($event->message->getBcc()),
                'network_delivery' => false];
            file_put_contents($file, json_encode($record, JSON_UNESCAPED_UNICODE)."\n", FILE_APPEND | LOCK_EX);
            return false;
        });
    }
}
