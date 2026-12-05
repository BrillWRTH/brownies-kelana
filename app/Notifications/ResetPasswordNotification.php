<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword implements ShouldQueue
{
    use Queueable;

    /**
     * Menyusun email atur ulang kata sandi berbrand Brownies Kelana yang dikirim lewat antrean.
     */
    public function toMail($notifiable): MailMessage
    {
        if (static::$toMailCallback) {
            return call_user_func(static::$toMailCallback, $notifiable, $this->token);
        }

        return (new MailMessage)
            ->subject('Atur Ulang Kata Sandi — '.config('app.name'))
            ->greeting('Halo, '.($notifiable->name ?: 'Kak').'!')
            ->line('Kami menerima permintaan atur ulang kata sandi untuk akun Anda.')
            ->action('Atur Ulang Kata Sandi', $this->resetUrl($notifiable))
            ->line('Tautan ini berlaku selama '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire').' menit.')
            ->line('Jika Anda tidak meminta atur ulang kata sandi, abaikan email ini.')
            ->salutation('Salam hangat, Dapur '.config('app.name'));
    }
}
