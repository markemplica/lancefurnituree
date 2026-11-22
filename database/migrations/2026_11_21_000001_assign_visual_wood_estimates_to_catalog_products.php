<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const WOOD_ESTIMATES = [
        'yakap-cream-cushion-dining-set' => 'Gmelina',
        'guhit-gold-inlay-dining-set' => 'Mahogany',
        'hagdan-classic-dining-set' => 'Gmelina',
        'arko-curved-back-dining-set' => 'Gmelina',
        'arko-dark-glass-dining-set' => 'Tanguile',
        'haligi-black-slat-dining-set' => 'Tanguile',
        'sinag-vertical-slat-dining-set' => 'Gmelina',
        'guhit-amber-and-black-dining-set' => 'Gmelina',
        'hagdan-black-accent-dining-set' => 'Gmelina',
        'tahanan-rounded-edge-dining-set' => 'Mahogany',
        'haligi-dark-accent-dining-set' => 'Mahogany',
        'dalisay-white-two-tone-dining-set' => 'Gmelina',
        'hiraya-ladder-back-dining-set' => 'Gmelina',
        'hiraya-classic-dining-set' => 'Gmelina',
        'piging-gloss-dining-set' => 'Mahogany',
        'salo-rounded-corner-dining-set' => 'Mahogany',
        'silahis-gold-panel-dining-set' => 'Tanguile',
        'dapit-black-and-amber-dining-set' => 'Tanguile',
        'royal-flora-curving-dining-set' => 'Gmelina',
        'linyang-cream-inlay-dining-set' => 'Mahogany',
        'sampaguita-floral-curving-bed-frame' => 'Gmelina',
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::WOOD_ESTIMATES as $slug => $woodType) {
                DB::table('furniture_products')
                    ->where('slug', $slug)
                    ->where('wood_type', 'To be confirmed')
                    ->update(['wood_type' => $woodType]);
            }

            DB::table('furniture_products')
                ->where('description', 'like', '%Wood species, actual varnish, chair count, and included pieces must be confirmed with Lance Furniture Shop.%')
                ->update([
                    'description' => DB::raw("REPLACE(description, 'Wood species, actual varnish, chair count, and included pieces must be confirmed with Lance Furniture Shop.', 'Wood type is a visual estimate based on the product image; confirm actual wood, varnish, chair count, and included pieces with Lance Furniture Shop.')"),
                ]);
        });
    }

    public function down(): void
    {
        // Keep the visual estimates; reverting them to "To be confirmed" would lose the catalog edits.
    }
};
