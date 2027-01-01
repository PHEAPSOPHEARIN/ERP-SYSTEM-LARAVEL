<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('name');
            $t->string('position', 100)->nullable();
            $t->string('department', 100)->nullable();
            $t->string('phone', 50)->nullable();
            $t->decimal('salary', 14, 2)->default(0);
            $t->date('hired_at')->nullable();
            $t->string('status', 20)->default('active'); // active | inactive
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
