<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminVerificationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Menyusun notifikasi email verifikasi akun admin (ubah email & undangan 2 tahap).
     *
     * @param  list<string>  $lines
     */
    public function __construct(
        public string $mailSubject,
        public string $greetingName,
        public array $lines,
        public string $actionLabel,
        public string $actionUrl
    ) {}

    /**
     * Kanal pengiriman standar melalui email.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Menyusun isi email verifikasi berbrand Brownies Kelana.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->mailSubject.' — '.config('app.name'))
            ->greeting('Halo, '.$this->greetingName.'!');

        foreach ($this->lines as $line) {
            $mail->line($line);
        }

        return $mail
            ->action($this->actionLabel, $this->actionUrl)
            ->line('Jika Anda tidak mengenali permintaan ini, abaikan email ini atau segera ubah password akun admin Anda.')
            ->salutation('Salam hangat, '.config('app.name'));
    }
}
