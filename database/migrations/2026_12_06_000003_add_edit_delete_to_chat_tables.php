<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_threads', function (Blueprint $table) {
            $table->unsignedInteger('sync_version')->default(0)->after('last_message_at');
        });

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->timestamp('edited_at')->nullable()->after('dibaca_at');
            $table->timestamp('deleted_at')->nullable()->after('edited_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropIndex(['deleted_at']);
            $table->dropColumn(['edited_at', 'deleted_at']);
        });

        Schema::table('chat_threads', function (Blueprint $table) {
            $table->dropColumn('sync_version');
        });
    }
};
