<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;


class ResetPasswordNotification extends Notification
{
    use Queueable;

    /**
     * @var User
     */
    protected $token;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($token)
    {
        $this->token = $token;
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
    public function toMail($notifiable){
        
        // $email = EmailTemplate::where(['name' => 'Activation',
        //                                 'status' => 1 ])->first();
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        // if($email){
            return (new MailMessage)                            
                            ->subject('Reset Your ' . config('app.name') . ' Password')
                            ->view(['html' => 'mail.reset_html', 'text' => 'mail.reset_text'], [
                                'url' => $url,
                                'productName' => config('app.name'),
                            ]);
        // }
        // return '';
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
