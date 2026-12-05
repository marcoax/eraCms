<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Merges duplicate Cart lines into the oldest one, summing quantities,
     * then makes (cart, product, variant) unique. NULL variants are distinct in a unique index,
     * so the index uses a generated column that maps them to 0.
     */
    public function up(): void
    {
        $variantKey = 'coalesce(product_variant_id, 0)';

        $duplicateGroups = DB::table('cart_items')
            ->selectRaw("cart_id, product_id, {$variantKey} as variant_key, min(id) as kept_id, sum(quantity) as total_quantity")
            ->groupBy('cart_id', 'product_id', DB::raw($variantKey))
            ->havingRaw('count(*) > 1')
            ->get();

        foreach ($duplicateGroups as $group) {
            DB::table('cart_items')->where('id', $group->kept_id)->update(['quantity' => $group->total_quantity]);
            DB::table('cart_items')
                ->where('cart_id', $group->cart_id)
                ->where('product_id', $group->product_id)
                ->whereRaw("{$variantKey} = ?", [$group->variant_key])
                ->where('id', '!=', $group->kept_id)
                ->delete();
        }

        Schema::table('cart_items', function (Blueprint $table) use ($variantKey) {
            $table->bigInteger('product_variant_key')->virtualAs($variantKey)->after('product_variant_id');
            $table->unique(['cart_id', 'product_id', 'product_variant_key'], 'cart_items_line_unique');
        });
    }
};
