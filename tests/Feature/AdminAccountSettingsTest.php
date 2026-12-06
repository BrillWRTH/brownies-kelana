<?php

namespace Tests\Feature;

use App\Models\AdminEmailChange;
use App\Models\AdminInvitation;
use App\Models\User;
use App\Notifications\AdminVerificationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AdminAccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Admin dapat memperbarui nama akunnya dan pelanggan biasa ditolak mengakses endpoint pengaturan admin.
     */
    public function test_admin_can_update_profile_name_and_customer_is_forbidden(): void
    {
        $customer = User::query()->where('email', 'sinta@example.com')->firstOrFail();
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($customer)
            ->put(route('admin.settings.account.profile.update'), ['name' => 'Penyusup'])
            ->assertRedirect(route('admin.login'));

        $this->actingAs($admin)
            ->put(route('admin.settings.account.profile.update'), ['name' => 'Owner Dapur Kelana'])
            ->assertRedirect();

        $this->assertSame('Owner Dapur Kelana', $admin->fresh()->name);
    }

    /**
     * Perubahan email admin wajib verifikasi lewat email baru dan tidak mengubah email sebelum tautan diklik.
     */
    public function test_admin_email_change_requires_password_and_email_verification(): void
    {
        Notification::fake();

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $originalEmail = $admin->email;

        // 1. Password salah ditolak
        $this->actingAs($admin)
            ->put(route('admin.settings.account.email.request'), [
                'new_email' => 'kelana.baru@gmail.com',
                'email_current_password' => 'salah-total',
            ])
            ->assertSessionHasErrors('email_current_password');

        Notification::assertNothingSent();
        $this->assertSame($originalEmail, $admin->fresh()->email);

        // 2. Pengajuan valid mengirim verifikasi ke email baru dan belum mengubah email aktif
        $this->actingAs($admin)
            ->put(route('admin.settings.account.email.request'), [
                'new_email' => 'kelana.baru@gmail.com',
                'email_current_password' => 'password',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame($originalEmail, $admin->fresh()->email);

        $pending = AdminEmailChange::query()->where('user_id', $admin->id)->firstOrFail();
        $this->assertNull($pending->verified_at);

        $verifyUrl = null;
        Notification::assertSentOnDemand(
            AdminVerificationNotification::class,
            function (AdminVerificationNotification $notification, array $channels, object $notifiable) use (&$verifyUrl): bool {
                if (! $notifiable instanceof AnonymousNotifiable) {
                    return false;
                }
                if (($notifiable->routes['mail'] ?? null) !== 'kelana.baru@gmail.com') {
                    return false;
                }
                $verifyUrl = $notification->actionUrl;

                return true;
            }
        );

        $this->assertNotNull($verifyUrl);

        // 3. Tautan dengan token palsu tidak mengubah email
        $tamperedUrl = URL::temporarySignedRoute('admin.email-change.verify', now()->addMinutes(30), [
            'emailChange' => $pending->id,
            'token' => 'token-palsu',
        ]);
        $this->get($tamperedUrl)
            ->assertOk()
            ->assertSee('Verifikasi Gagal');
        $this->assertSame($originalEmail, $admin->fresh()->email);

        // 4. Klik tautan verifikasi asli memperbarui email admin dan bisa dipakai login
        $this->get($verifyUrl)
            ->assertOk()
            ->assertSee('Email Admin Berhasil Diperbarui');

        $this->assertSame('kelana.baru@gmail.com', $admin->fresh()->email);
        $this->assertNotNull($pending->fresh()->verified_at);

        $this->post(route('admin.logout'));
        $this->post(route('admin.login.attempt'), [
            'email' => 'kelana.baru@gmail.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    /**
     * Pembatalan permintaan ubah email menghapus token pending sehingga tautan lama tidak lagi berlaku.
     */
    public function test_admin_can_cancel_pending_email_change(): void
    {
        Notification::fake();
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.settings.account.email.request'), [
            'new_email' => 'batal.admin@gmail.com',
            'email_current_password' => 'password',
        ]);

        $pending = AdminEmailChange::query()->where('user_id', $admin->id)->firstOrFail();
        $verifyUrl = null;
        Notification::assertSentOnDemand(AdminVerificationNotification::class, function ($notification) use (&$verifyUrl): bool {
            $verifyUrl = $notification->actionUrl;

            return true;
        });

        $this->actingAs($admin)
            ->delete(route('admin.settings.account.email.cancel'))
            ->assertRedirect();

        $this->assertDatabaseMissing('admin_email_changes', ['id' => $pending->id]);
        $this->get($verifyUrl)->assertNotFound();
    }

    /**
     * Penambahan akun admin baru mengikuti alur verifikasi 2 tahap:
     * Tahap 1 ke email pembuat -> Tahap 2 ke email admin baru untuk set password & aktivasi akun.
     */
    public function test_add_new_admin_requires_two_step_email_verification_and_password_setup(): void
    {
        Notification::fake();

        $creator = User::query()->where('role', 'admin')->firstOrFail();
        $newAdminEmail = 'admin.dapur2@gmail.com';

        // 1. Pembuat mengirim undangan admin baru -> Tahap 1 dikirim ke email pembuat
        $this->actingAs($creator)
            ->post(route('admin.settings.account.invitations.store'), [
                'invite_name' => 'Admin Dapur Dua',
                'invite_email' => $newAdminEmail,
                'invite_current_password' => 'password',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $invitation = AdminInvitation::query()->where('email', $newAdminEmail)->firstOrFail();
        $this->assertSame(AdminInvitation::STATUS_PENDING_CREATOR, $invitation->status);
        $this->assertDatabaseMissing('users', ['email' => $newAdminEmail]);

        $creatorUrl = null;
        Notification::assertSentOnDemand(
            AdminVerificationNotification::class,
            function (AdminVerificationNotification $notification, array $channels, object $notifiable) use ($creator, &$creatorUrl): bool {
                if (($notifiable->routes['mail'] ?? null) !== $creator->email) {
                    return false;
                }
                $creatorUrl = $notification->actionUrl;

                return true;
            }
        );
        $this->assertNotNull($creatorUrl);

        // Pastikan baru 1 email verifikasi yang dikirim (hanya ke pembuat, belum ke admin baru)
        Notification::assertSentOnDemandTimes(AdminVerificationNotification::class, 1);

        // 2. Pembuat mengklik tautan Verifikasi Tahap 1 -> Tahap 2 dikirim ke email admin baru
        $this->get($creatorUrl)
            ->assertOk()
            ->assertSee('Verifikasi Tahap 1 Berhasil');

        $invitation->refresh();
        $this->assertSame(AdminInvitation::STATUS_PENDING_INVITEE, $invitation->status);
        $this->assertNotNull($invitation->creator_verified_at);
        $this->assertDatabaseMissing('users', ['email' => $newAdminEmail]);

        $inviteeUrl = null;
        Notification::assertSentOnDemand(
            AdminVerificationNotification::class,
            function (AdminVerificationNotification $notification, array $channels, object $notifiable) use ($newAdminEmail, &$inviteeUrl): bool {
                if (($notifiable->routes['mail'] ?? null) !== $newAdminEmail) {
                    return false;
                }
                $inviteeUrl = $notification->actionUrl;

                return true;
            }
        );
        $this->assertNotNull($inviteeUrl);

        // 3. Calon admin membuka tautan Tahap 2 dan melihat form set password
        $this->get($inviteeUrl)
            ->assertOk()
            ->assertSee('Buat Password Akun Admin')
            ->assertSee($newAdminEmail);

        // 4. Calon admin submit password -> akun admin aktif dan dapat login
        $this->post($inviteeUrl, [
            'password' => 'rahasia-kelana-123',
            'password_confirmation' => 'rahasia-kelana-123',
        ])->assertRedirect(route('admin.login'));

        $invitation->refresh();
        $this->assertSame(AdminInvitation::STATUS_COMPLETED, $invitation->status);
        $this->assertNotNull($invitation->invitee_verified_at);

        $newAdmin = User::query()->where('email', $newAdminEmail)->firstOrFail();
        $this->assertSame('admin', $newAdmin->role);
        $this->assertTrue($newAdmin->is_active);
        $this->assertNotNull($newAdmin->email_verified_at);
        $this->assertTrue(Hash::check('rahasia-kelana-123', $newAdmin->password));

        $this->post(route('admin.logout'));
        $this->post(route('admin.login.attempt'), [
            'email' => $newAdminEmail,
            'password' => 'rahasia-kelana-123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    /**
     * Undangan admin baru yang dibatalkan tidak dapat diselesaikan lewat tautan lama.
     */
    public function test_cancelled_admin_invitation_cannot_be_verified(): void
    {
        Notification::fake();

        $creator = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($creator)->post(route('admin.settings.account.invitations.store'), [
            'invite_name' => 'Calon Batal',
            'invite_email' => 'batal.invite@gmail.com',
            'invite_current_password' => 'password',
        ]);

        $invitation = AdminInvitation::query()->where('email', 'batal.invite@gmail.com')->firstOrFail();
        $creatorUrl = null;
        Notification::assertSentOnDemand(AdminVerificationNotification::class, function ($notification) use (&$creatorUrl): bool {
            $creatorUrl = $notification->actionUrl;

            return true;
        });

        $this->actingAs($creator)
            ->delete(route('admin.settings.account.invitations.cancel', $invitation))
            ->assertRedirect();

        $this->assertSame(AdminInvitation::STATUS_CANCELLED, $invitation->fresh()->status);

        $this->get($creatorUrl)
            ->assertOk()
            ->assertSee('Tautan Persetujuan Tidak Valid');
    }
}
