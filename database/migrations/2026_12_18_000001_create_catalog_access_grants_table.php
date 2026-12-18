<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_access_grants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('granted_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('source', 32)->default('manual');
            $table->string('reason', 255);
            $table->timestampsTz();
            $table->index(['user_id', 'ends_at']);
        });

        DB::statement('ALTER TABLE catalog_access_grants ADD CONSTRAINT access_grant_period_check CHECK (ends_at > starts_at)');
        DB::statement('ALTER TABLE catalog_access_grants ADD CONSTRAINT access_grant_revocation_check CHECK ((revoked_at IS NULL) = (revoked_by IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_access_grants');
    }
};
