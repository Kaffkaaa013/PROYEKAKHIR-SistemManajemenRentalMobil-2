<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $message,
        public string $url = '/dashboard',
        public string $type = 'info'
    ) {
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        $mailer = (string) config('mail.default');
        $username = (string) config('mail.mailers.smtp.username');

        if ($mailer === 'smtp' && $username !== '' && $username !== 'emailanda@gmail.com') {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject($this->title . ' - RentCar')
            ->greeting('Halo ' . ($notifiable->name ?? 'Pelanggan') . ',')
            ->line($this->message)
            ->action('Lihat Detail', url($this->url))
            ->salutation('Terima kasih telah menggunakan layanan RentCar.');
    }

    /**
     * @return array<string, string>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'type' => $this->type,
        ];
    }
}