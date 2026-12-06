<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminEmailChange;
use App\Models\AdminInvitation;
use App\Models\User;
use App\Notifications\AdminVerificationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAccountVerificationController extends Controller
{
    /**
     * Memverifikasi tautan perubahan alamat email admin dari email baru (signed URL + token).
     */
    public function verifyEmailChange(Request $request, AdminEmailChange $emailChange): View
    {
        $plainToken = (string) $request->query('token', '');

        $outcome = DB::transaction(function () use ($emailChange, $plainToken): array {
            $locked = AdminEmailChange::query()
                ->whereKey($emailChange->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->verified_at !== null) {
                return [
                    'ok' => true,
                    'title' => 'Email Sudah Diverifikasi',
                    'message' => 'Alamat email '.$locked->new_email.' sudah berhasil diterapkan ke akun admin Anda sebelumnya.',
                ];
            }

            if ($locked->isExpired() || ! hash_equals($locked->token_hash, hash('sha256', $plainToken))) {
                return [
                    'ok' => false,
                    'title' => 'Tautan Tidak Valid atau Kedaluwarsa',
                    'message' => 'Tautan verifikasi perubahan email sudah kedaluwarsa atau tidak sah. Silakan ajukan ulang dari Pengaturan Admin.',
                ];
            }

            $adminUser = User::query()->whereKey($locked->user_id)->lockForUpdate()->first();
            if (! $adminUser || ! $adminUser->isAdmin() || ! $adminUser->is_active) {
                return [
                    'ok' => false,
                    'title' => 'Akun Admin Tidak Aktif',
                    'message' => 'Akun admin terkait tidak ditemukan atau sedang dinonaktifkan.',
                ];
            }

            $emailTaken = User::query()
                ->where('email', $locked->new_email)
                ->whereKeyNot($adminUser->id)
                ->exists();

            if ($emailTaken) {
                return [
                    'ok' => false,
                    'title' => 'Email Sudah Digunakan',
                    'message' => 'Alamat email '.$locked->new_email.' sudah digunakan oleh akun lain.',
                ];
            }

            $adminUser->update([
                'email' => $locked->new_email,
                'email_verified_at' => now(),
            ]);

            $locked->update(['verified_at' => now()]);

            return [
                'ok' => true,
                'title' => 'Email Admin Berhasil Diperbarui',
                'message' => 'Alamat email akun admin Anda kini telah diperbarui menjadi '.$locked->new_email.'. Gunakan email ini saat login berikutnya.',
            ];
        });

        return view('admin.auth.verification-result', [
            'ok' => $outcome['ok'],
            'title' => $outcome['title'],
            'message' => $outcome['message'],
            'isLoggedInAdmin' => (bool) $this->authenticatedUser()?->isAdmin(),
        ]);
    }

    /**
     * Verifikasi Tahap 1: Admin pembuat mengonfirmasi penambahan admin baru dari emailnya,
     * lalu sistem mengirim undangan Tahap 2 ke email calon admin baru.
     */
    public function verifyInvitationCreator(Request $request, AdminInvitation $invitation): View
    {
        $plainToken = (string) $request->query('token', '');

        $outcome = DB::transaction(function () use ($invitation, $plainToken): array {
            $locked = AdminInvitation::query()
                ->whereKey($invitation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === AdminInvitation::STATUS_PENDING_INVITEE) {
                return [
                    'ok' => true,
                    'title' => 'Verifikasi Tahap 1 Sudah Dikonfirmasi',
                    'message' => 'Anda sudah menyetujui undangan ini. Email verifikasi Tahap 2 telah dikirim ke '.$locked->email.'.',
                ];
            }

            if ($locked->status === AdminInvitation::STATUS_COMPLETED) {
                return [
                    'ok' => true,
                    'title' => 'Akun Admin Baru Sudah Aktif',
                    'message' => 'Undangan untuk '.$locked->email.' sudah selesai dan akun admin telah aktif.',
                ];
            }

            if (
                $locked->status !== AdminInvitation::STATUS_PENDING_CREATOR
                || $locked->isExpired()
                || ! hash_equals($locked->creator_token_hash, hash('sha256', $plainToken))
            ) {
                return [
                    'ok' => false,
                    'title' => 'Tautan Persetujuan Tidak Valid',
                    'message' => 'Tautan verifikasi tahap 1 sudah dibatalkan, kedaluwarsa, atau tidak sah.',
                ];
            }

            $creator = User::query()->whereKey($locked->invited_by)->first();
            if (! $creator || ! $creator->isAdmin() || ! $creator->is_active) {
                return [
                    'ok' => false,
                    'title' => 'Admin Pembuat Tidak Aktif',
                    'message' => 'Akun admin pembuat undangan sudah tidak aktif.',
                ];
            }

            if (User::query()->where('email', $locked->email)->exists()) {
                $locked->update(['status' => AdminInvitation::STATUS_CANCELLED]);

                return [
                    'ok' => false,
                    'title' => 'Email Sudah Terdaftar',
                    'message' => 'Alamat email '.$locked->email.' sudah terdaftar di sistem.',
                ];
            }

            $inviteePlainToken = Str::random(64);
            $expiresAt = now()->addHours(24);

            $locked->update([
                'status' => AdminInvitation::STATUS_PENDING_INVITEE,
                'creator_verified_at' => now(),
                'invitee_token_hash' => hash('sha256', $inviteePlainToken),
                'expires_at' => $expiresAt,
            ]);

            $acceptUrl = URL::temporarySignedRoute('admin.invitations.accept', $expiresAt, [
                'invitation' => $locked->id,
                'token' => $inviteePlainToken,
            ]);

            Notification::route('mail', $locked->email)->notify(
                (new AdminVerificationNotification(
                    'Aktivasi Akun Admin Baru (Tahap 2)',
                    $locked->name,
                    [
                        $creator->name.' ('.$creator->email.') mengundang Anda menjadi Admin '.config('app.name').' dan telah menyetujui verifikasi tahap 1.',
                        'Klik tombol di bawah untuk memverifikasi email Anda dan membuat password akun admin baru.',
                        'Tautan aktivasi berlaku selama 24 jam.',
                    ],
                    'Aktifkan Akun & Buat Password',
                    $acceptUrl
                ))->afterCommit()
            );

            return [
                'ok' => true,
                'title' => 'Verifikasi Tahap 1 Berhasil',
                'message' => 'Persetujuan Anda tercatat. Tautan verifikasi Tahap 2 telah dikirim ke '.$locked->email.' agar calon admin membuat password dan mengaktifkan akunnya.',
            ];
        });

        return view('admin.auth.verification-result', [
            'ok' => $outcome['ok'],
            'title' => $outcome['title'],
            'message' => $outcome['message'],
            'isLoggedInAdmin' => (bool) $this->authenticatedUser()?->isAdmin(),
        ]);
    }

    /**
     * Verifikasi Tahap 2 (GET): Menampilkan form buat password untuk calon admin baru.
     */
    public function showAcceptInvitation(Request $request, AdminInvitation $invitation): View
    {
        $plainToken = (string) $request->query('token', '');

        $invalidReason = $this->validateInviteeStage($invitation, $plainToken);
        if ($invalidReason !== null) {
            return view('admin.auth.verification-result', [
                'ok' => false,
                'title' => 'Undangan Admin Tidak Valid',
                'message' => $invalidReason,
                'isLoggedInAdmin' => (bool) $this->authenticatedUser()?->isAdmin(),
            ]);
        }

        $postActionUrl = URL::temporarySignedRoute('admin.invitations.complete', $invitation->expires_at, [
            'invitation' => $invitation->id,
            'token' => $plainToken,
        ]);

        return view('admin.auth.accept-invitation', [
            'invitation' => $invitation,
            'postActionUrl' => $postActionUrl,
        ]);
    }

    /**
     * Verifikasi Tahap 2 (POST): Memverifikasi email calon admin, menyimpan password, dan mengaktifkan akun admin.
     */
    public function completeInvitation(Request $request, AdminInvitation $invitation): RedirectResponse|View
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $plainToken = (string) $request->query('token', '');

        $result = DB::transaction(function () use ($invitation, $plainToken, $validated): array {
            $locked = AdminInvitation::query()
                ->whereKey($invitation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $invalidReason = $this->validateInviteeStage($locked, $plainToken);
            if ($invalidReason !== null) {
                return ['ok' => false, 'message' => $invalidReason];
            }

            User::create([
                'name' => $locked->name,
                'email' => $locked->email,
                'role' => 'admin',
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make($validated['password']),
            ]);

            $locked->update([
                'status' => AdminInvitation::STATUS_COMPLETED,
                'invitee_verified_at' => now(),
            ]);

            return ['ok' => true, 'email' => $locked->email];
        });

        if (! $result['ok']) {
            return view('admin.auth.verification-result', [
                'ok' => false,
                'title' => 'Aktivasi Admin Gagal',
                'message' => $result['message'],
                'isLoggedInAdmin' => (bool) $this->authenticatedUser()?->isAdmin(),
            ]);
        }

        return redirect()->route('admin.login')
            ->with('success', 'Akun admin untuk '.$result['email'].' berhasil diverifikasi dan diaktifkan. Silakan masuk.');
    }

    /**
     * Memvalidasi state undangan Tahap 2 agar belum kedaluwarsa, token cocok, dan email belum terpakai.
     */
    protected function validateInviteeStage(AdminInvitation $invitation, string $plainToken): ?string
    {
        if ($invitation->status === AdminInvitation::STATUS_COMPLETED) {
            return 'Undangan ini sudah selesai digunakan dan akun admin telah aktif.';
        }

        if (
            $invitation->status !== AdminInvitation::STATUS_PENDING_INVITEE
            || $invitation->isExpired()
            || ! $invitation->invitee_token_hash
            || ! hash_equals($invitation->invitee_token_hash, hash('sha256', $plainToken))
        ) {
            return 'Tautan undangan admin baru sudah kedaluwarsa, dibatalkan, atau tidak sah.';
        }

        if (User::query()->where('email', $invitation->email)->exists()) {
            return 'Alamat email '.$invitation->email.' sudah terdaftar di sistem.';
        }

        return null;
    }
}
