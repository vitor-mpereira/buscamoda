<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('city');
            $table->char('state', 2);
            $table->string('neighborhood')->nullable();
            $table->string('contact_type')->nullable();
            $table->string('official_contact')->nullable();
            $table->string('status')->default('draft');
            $table->string('authorization_status')->default('pending');
            $table->text('authorization_reference')->nullable();
            $table->timestampTz('authorized_at')->nullable();
            $table->timestampTz('authorization_expires_at')->nullable();
            $table->timestampTz('verified_at')->nullable();
            $table->timestampsTz();
            $table->index(['state', 'city', 'status']);
        });

        DB::statement("ALTER TABLE suppliers ADD CONSTRAINT suppliers_status_check CHECK (status IN ('draft', 'active', 'suspended', 'archived'))");
        DB::statement("ALTER TABLE suppliers ADD CONSTRAINT suppliers_authorization_check CHECK (authorization_status IN ('pending', 'authorized', 'revoked'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
