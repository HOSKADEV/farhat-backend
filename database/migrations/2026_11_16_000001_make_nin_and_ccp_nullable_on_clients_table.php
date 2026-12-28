<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('nin')->nullable()->change();
            $table->string('ccp_number')->nullable()->change();
            $table->string('ccp_key')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('nin')->nullable(false)->change();
            $table->string('ccp_number')->nullable(false)->change();
            $table->string('ccp_key')->nullable(false)->change();
        });
    }
};
