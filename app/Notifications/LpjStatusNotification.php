<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LpjStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $title, private readonly string $message, private readonly string $lpjPublicId) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title)->line($this->message)->action('Buka LPJ', url('/lpj/'.$this->lpjPublicId));
    }

    public function toDatabase(object $notifiable): array
    {
        return ['title' => $this->title, 'message' => $this->message, 'lpj_public_id' => $this->lpjPublicId, 'url' => '/lpj/'.$this->lpjPublicId];
    }
}
