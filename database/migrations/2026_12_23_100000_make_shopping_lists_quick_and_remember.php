<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Writing something on a list takes a word; everything else (aisle, price,
 * note, barcode) can be filled in later and is remembered from then on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Only what someone chose. Left empty it is guessed from the name.
            $table->string('aisle', 30)->nullable()->after('category');
        });

        Schema::table('shopping_list_items', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->after('unit'); // per unit
            $table->string('note', 500)->nullable()->after('price');
        });

        // What one person means by a word: "milk" is this exact carton. Kept
        // per user because the catalogue itself is shared.
        Schema::create('product_names', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_key');
            $table->timestamps();

            $table->unique(['user_id', 'name_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_names');
        Schema::table('shopping_list_items', fn (Blueprint $table) => $table->dropColumn(['price', 'note']));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('aisle'));
    }
};
