<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();

            $table->string('employee_code', 50)->unique();
            $table->string('name', 150);

            $table->foreignId('department_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('designation', 100);
            $table->string('phone', 25)->nullable();
            $table->string('email', 150)->nullable()->unique();

            $table->date('joining_date');

            $table->string('employment_status', 20)
                ->default('active');

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['department_id', 'employment_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
