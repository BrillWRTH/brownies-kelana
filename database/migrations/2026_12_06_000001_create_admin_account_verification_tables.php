<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel permintaan perubahan email admin dan undangan admin baru (2 tahap verifikasi).
     */
    public function up(): void
    {
        Schema::create('admin_email_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('new_email');
            $table->string('token_hash', 64);
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'verified_at']);
        });

        Schema::create('admin_invitations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invited_by')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('email');
            $table->string('status', 30)->default('pending_creator');
            $table->string('creator_token_hash', 64);
            $table->timestamp('creator_verified_at')->nullable();
            $table->string('invitee_token_hash', 64)->nullable();
            $table->timestamp('invitee_verified_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['email', 'status']);
        });
    }

    /**
     * Menghapus tabel verifikasi akun admin.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_invitations');
        Schema::dropIfExists('admin_email_changes');
    }
};
