<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopping_lists', function (Blueprint $table) {
            $table->boolean('is_shared')->default(false)->after('is_completed');
        });

        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->foreignUlid('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('checked_by')->nullable()->constrained('users')->nullOnDelete();
        });

        // Lists of people already in a family become the family's. Someone on
        // their own keeps theirs private, also if they join a family later.
        DB::table('shopping_lists')
            ->whereIn('user_id', DB::table('users')->whereNotNull('family_id')->select('id'))
            ->update(['is_shared' => true]);
    }

    public function down(): void
    {
        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('added_by');
            $table->dropConstrainedForeignId('checked_by');
        });
        Schema::table('shopping_lists', fn (Blueprint $table) => $table->dropColumn('is_shared'));
    }
};
