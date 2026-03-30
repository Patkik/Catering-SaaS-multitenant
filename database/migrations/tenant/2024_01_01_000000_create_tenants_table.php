<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table): void {
            $table->string('id')->primary();

            // Custom fields specific to CaterPro
            $table->string('company_name');
            $table->string('plan')->default('free'); // free, basic, premium
            $table->integer('max_users')->default(5);
            $table->string('logo_url')->nullable();
            $table->string('theme_color')->default('#000000');
            $table->json('data')->nullable(); // Required by stancl/tenancy

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
