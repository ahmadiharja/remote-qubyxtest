<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class BuildVersionNotification extends Notification
{
    use Queueable;

    private $version, $comment;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($version, $comment)
    {
        $this->version = $version;
        $this->comment = $comment;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Release Ready: ' . config('app.name') . ' ' . $this->version . ' build completed')
            ->view(['html' => 'mail.build_version_html', 'text' => 'mail._auto_text'], ['autoTextHtmlView' => 'mail.build_version_html', 
                'version' => $this->version,
                'comment' => $this->comment,
                'productName' => config('app.name'),
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            //
        ];
    }
}
