<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('database_name')->nullable()->index();
            $table->string('provisioning_status')->default('pending')->index();
            $table->timestamp('provisioned_at')->nullable();
            $table->text('provisioning_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['database_name', 'provisioning_status', 'provisioned_at', 'provisioning_error']);
        });
    }
};
