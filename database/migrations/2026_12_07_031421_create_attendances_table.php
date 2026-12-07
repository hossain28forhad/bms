<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->constrained()
                ->restrictOnDelete();

            $table->date('attendance_date');

            $table->string('status', 20);

            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();

            $table->text('remarks')->nullable();

            $table->foreignId('marked_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // One attendance record per employee per day.
            $table->unique(
                ['employee_id', 'attendance_date'],
                'employee_attendance_unique'
            );

            $table->index(['attendance_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
