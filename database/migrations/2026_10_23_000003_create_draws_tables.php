<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draws', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->unsignedInteger('prizes');
            $table->unsignedInteger('alternates');

            // Padrón congelado al momento del sorteo: IDs de las
            // participaciones aprobadas, su cantidad y un hash SHA-256
            // que prueba que la lista no se modificó después.
            $table->unsignedInteger('pool_size');
            $table->longText('pool_ids');
            $table->char('pool_hash', 64);

            // Semilla aleatoria (32 bytes del generador seguro del sistema).
            // Con la semilla y el padrón, el resultado se puede reproducir.
            $table->char('seed', 64);

            $table->string('status', 10)->default('valid')->index(); // valid | voided
            $table->string('void_reason', 255)->nullable();
            $table->boolean('published')->default(false);
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('performed_at');
            $table->timestamps();
        });

        Schema::create('draw_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draw_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entry_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('position');
            $table->string('type', 10); // winner | alternate
            $table->timestamps();

            $table->unique(['draw_id', 'entry_id']);
            $table->unique(['draw_id', 'type', 'position']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('subject_type', 60)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('draw_results');
        Schema::dropIfExists('draws');
    }
};
