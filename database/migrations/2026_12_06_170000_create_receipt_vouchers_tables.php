<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_counters', function (Blueprint $table) {
            $table->id();
            $table->string('type', 1);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['type', 'year']);
        });

        Schema::create('receipt_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('due_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method', 20);
            $table->date('paid_on');
            $table->foreignId('received_by')->constrained('users');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['paid_on', 'cancelled_at']);
            $table->index(['due_id', 'cancelled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_vouchers');
        Schema::dropIfExists('voucher_counters');
    }
};
