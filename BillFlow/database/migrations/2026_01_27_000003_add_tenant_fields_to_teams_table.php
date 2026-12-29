<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->string('logo_path')->nullable()->after('is_personal');
            $table->string('currency', 3)->default('NGN')->after('logo_path');
            $table->timestamp('trial_ends_at')->nullable()->after('currency');
        });
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn(['logo_path', 'currency', 'trial_ends_at']);
        });
    }
};
