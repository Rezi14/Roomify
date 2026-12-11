<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Pesan Kontak / Inbox Admin
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id('id_message');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('subject');
            $table->text('message');
            $table->string('status', 20)->default('unread'); // unread, read, replied
            $table->text('admin_reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        // 2. Kode Promo / Voucher
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id('id_voucher');
            $table->string('kode', 50)->unique();
            $table->string('nama_voucher');
            $table->string('tipe_diskon', 20)->default('percentage'); // percentage, fixed
            $table->decimal('nilai_diskon', 12, 2);
            $table->decimal('min_transaksi', 12, 2)->default(0);
            $table->decimal('max_diskon', 12, 2)->nullable();
            $table->unsignedInteger('kuota')->nullable();
            $table->unsignedInteger('terpakai')->default(0);
            $table->date('berlaku_mulai')->nullable();
            $table->date('berlaku_sampai')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. Tambah kolom voucher_id & diskon pada pemesanans
        Schema::table('pemesanans', function (Blueprint $table) {
            $table->unsignedBigInteger('voucher_id')->nullable()->after('kamar_id');
            $table->decimal('diskon', 12, 2)->default(0)->after('total_harga');

            $table->foreign('voucher_id')
                ->references('id_voucher')
                ->on('vouchers')
                ->nullOnDelete();
        });

        // 4. Ulasan & Rating Kamar
        Schema::create('reviews', function (Blueprint $table) {
            $table->id('id_review');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('id_pemesanan')->unique();
            $table->unsignedBigInteger('id_tipe_kamar');
            $table->unsignedTinyInteger('rating'); // 1 - 5
            $table->text('komentar')->nullable();
            $table->timestamps();

            $table->foreign('id_pemesanan')->references('id_pemesanan')->on('pemesanans')->cascadeOnDelete();
            $table->foreign('id_tipe_kamar')->references('id_tipe_kamar')->on('tipe_kamars')->cascadeOnDelete();
            $table->index(['id_tipe_kamar', 'rating']);
        });

        // 5. Galeri Multi-Foto Tipe Kamar
        Schema::create('tipe_kamar_fotos', function (Blueprint $table) {
            $table->id('id_foto');
            $table->unsignedBigInteger('id_tipe_kamar');
            $table->string('foto_url');
            $table->string('caption')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->foreign('id_tipe_kamar')->references('id_tipe_kamar')->on('tipe_kamars')->cascadeOnDelete();
        });

        // 6. Audit Log Aktivitas
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100);
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('description');
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['action', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('tipe_kamar_fotos');
        Schema::dropIfExists('reviews');

        Schema::table('pemesanans', function (Blueprint $table) {
            $table->dropForeign(['voucher_id']);
            $table->dropColumn(['voucher_id', 'diskon']);
        });

        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('contact_messages');
    }
};
