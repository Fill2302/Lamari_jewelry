<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CORRECT_URL = 'https://www.instagram.com/lamari_jewelry/';

    public function up(): void
    {
        DB::table('homepage_settings')->update(['instagram_url' => self::CORRECT_URL]);
        DB::table('site_settings')
            ->where('key', 'instagram')
            ->update(['value' => self::CORRECT_URL]);
    }

    public function down(): void
    {
        DB::table('homepage_settings')->update(['instagram_url' => 'https://www.instagram.com/lamari.jewelry/']);
    }
};
