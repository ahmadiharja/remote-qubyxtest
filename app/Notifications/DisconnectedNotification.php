<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class DisconnectedNotification extends Notification
{
    use Queueable;

    private $list;
    private $daysNotConnected;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($list, $daysNotConnected = 15)
    {
        $this->list = $list;
        $this->daysNotConnected = $daysNotConnected;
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
            ->subject('Connectivity Alert: ' . count($this->list) . ' workstation' . (count($this->list) === 1 ? '' : 's') . ' offline for ' . $this->daysNotConnected . '+ days')
            ->view(['html' => 'mail.disconnected_html', 'text' => 'mail._auto_text'], ['autoTextHtmlView' => 'mail.disconnected_html', 
                'workstations' => $this->list,
                'daysNotConnected' => $this->daysNotConnected,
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
