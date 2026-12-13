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
        public string $url,
        public string $type = 'info'
    ) {
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        $mailer = config('mail.default');
        $mailUser = config('mail.mailers.smtp.username');
        $mailPass = config('mail.mailers.smtp.password');

        if (
            in_array($mailer, ['log', 'array'], true)
            || (! empty($mailUser) && $mailUser !== 'emailanda@gmail.com' && ! empty($mailPass))
        ) {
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
            ->action('Lihat Detail', url($this->relativeUrl()))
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
            'url' => $this->relativeUrl(),
            'type' => $this->type,
        ];
    }

    private function relativeUrl(): string
    {
        if ($this->url === '' || $this->url === '#') {
            return '#';
        }

        $path = parse_url($this->url, PHP_URL_PATH) ?: '/';
        $query = parse_url($this->url, PHP_URL_QUERY);

        return $query ? "{$path}?{$query}" : $path;
    }
}