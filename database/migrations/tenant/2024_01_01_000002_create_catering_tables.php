<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCateringTables extends Migration
{
    public function up(): void
    {
        // Clients Table
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id'); // Single database tenant FK
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
        });

        // Packages Table
        Schema::create('cater_packages', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id'); // Single database tenant FK
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price_per_head', 10, 2);
            $table->integer('min_guests')->default(1);
            $table->boolean('includes_staffing')->default(false);

            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
        });

        // Events / Bookings Table
        Schema::create('cater_events', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id'); // Single database tenant FK
            $table->foreignId('client_id')->constrained()->onDelete('cascade');
            $table->foreignId('package_id')->nullable()->constrained('cater_packages')->onDelete('set null');

            $table->string('title');
            $table->dateTime('event_date');
            $table->string('location');
            $table->integer('guest_count');

            $table->string('status')->default('Pending'); // Pending, Confirmed, Completed, Cancelled

            // Payment tracking
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('downpayment_amount', 12, 2)->default(0);
            $table->string('payment_status')->default('Unpaid'); // Unpaid, Partial, Fully Paid

            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cater_events');
        Schema::dropIfExists('cater_packages');
        Schema::dropIfExists('clients');
    }
}
