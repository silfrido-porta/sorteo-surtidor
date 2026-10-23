<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entries', function (Blueprint $table) {
            $table->id();
            // Código público que recibe el participante (ej. SRT-7K2M9Q).
            $table->string('code', 16)->unique();

            // Participante
            $table->string('full_name', 120);
            $table->string('document_number', 15)->index(); // cédula, solo dígitos
            $table->date('birth_date');
            $table->string('phone', 20);
            $table->string('email', 150);

            // Factura
            $table->foreignId('station_id')->constrained()->restrictOnDelete();
            $table->string('invoice_number', 15); // normalizado: 001-001-0000123
            $table->date('invoice_date');
            $table->unsignedBigInteger('amount'); // guaraníes, sin decimales
            $table->string('receipt_path');
            $table->char('receipt_hash', 64)->index(); // SHA-256 de la foto original

            // Revisión
            $table->string('status', 10)->default('pending')->index(); // pending | approved | rejected
            $table->string('rejection_reason', 255)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            // Trazabilidad
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('terms_accepted_at');
            $table->timestamps();

            // La misma factura no puede cargarse dos veces en la misma estación.
            // Este índice es la última barrera: funciona aunque dos personas
            // envíen la misma factura en el mismo segundo.
            $table->unique(['station_id', 'invoice_number']);
            $table->index('invoice_number');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entries');
    }
};
