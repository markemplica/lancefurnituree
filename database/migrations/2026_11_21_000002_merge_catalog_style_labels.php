<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('furniture_products')->where('style', 'Contemporary')->update(['style' => 'Modern']);
            DB::table('furniture_products')->where('style', 'Practical')->update(['style' => 'Classic']);
            DB::table('customer_preferences')->where('style', 'Contemporary')->update(['style' => 'Modern']);
            DB::table('customer_preferences')->where('style', 'Practical')->update(['style' => 'Classic']);
        });
    }

    public function down(): void
    {
        // Keep the merged labels: splitting them again would require guessing which old label each record had.
    }
};
