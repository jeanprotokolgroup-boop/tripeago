<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('description', 240)->default('');
            $table->timestampsTz();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('description', 240)->default('');
            $table->timestampsTz();
        });

        Schema::create('user_roles', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'role_id']);
            $table->timestampTz('assigned_at')->useCurrent();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('policy_versions', function (Blueprint $table) {
            $table->id();
            $table->string('policy_key', 80);
            $table->string('version', 40);
            $table->string('title', 180);
            $table->longText('body');
            $table->char('checksum', 64);
            $table->boolean('published')->default(false);
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();
            $table->unique(['policy_key', 'version']);
            $table->index(['policy_key', 'published', 'published_at']);
        });

        Schema::create('policy_acceptances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreignId('policy_version_id')->constrained('policy_versions')->restrictOnDelete();
            $table->char('document_checksum', 64);
            $table->timestampTz('accepted_at');
            $table->unique(['user_id', 'policy_version_id']);
            $table->index(['user_id', 'accepted_at']);
        });

        Schema::create('audit_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 120);
            $table->string('resource_type', 80);
            $table->string('resource_id', 120);
            $table->uuid('request_id');
            $table->string('outcome', 32);
            $table->char('ip_digest', 64)->nullable();
            $table->timestampTz('occurred_at');
            $table->index(['resource_type', 'resource_id', 'occurred_at']);
            $table->index(['actor_id', 'occurred_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION projecttrip_reject_audit_mutation() RETURNS trigger AS $$
                BEGIN
                    RAISE EXCEPTION 'audit_events is append-only';
                END;
                $$ LANGUAGE plpgsql;
                CREATE TRIGGER audit_events_append_only
                    BEFORE UPDATE OR DELETE ON audit_events
                    FOR EACH ROW EXECUTE FUNCTION projecttrip_reject_audit_mutation();
                CREATE TRIGGER policy_acceptances_append_only
                    BEFORE UPDATE OR DELETE ON policy_acceptances
                    FOR EACH ROW EXECUTE FUNCTION projecttrip_reject_audit_mutation();
                SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS policy_acceptances_append_only ON policy_acceptances; DROP TRIGGER IF EXISTS audit_events_append_only ON audit_events; DROP FUNCTION IF EXISTS projecttrip_reject_audit_mutation();');
        }
        Schema::dropIfExists('audit_events');
        Schema::dropIfExists('policy_acceptances');
        Schema::dropIfExists('policy_versions');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
