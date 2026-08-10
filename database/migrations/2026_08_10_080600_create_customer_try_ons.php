<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->boolean('virtual_try_on_enabled')->default(false)->after('size_guide_enabled');
            $table->string('virtual_try_on_type', 20)->nullable()->after('virtual_try_on_enabled');
            $table->text('virtual_try_on_instructions')->nullable()->after('virtual_try_on_type');
        });

        Schema::create('customer_try_ons', function (Blueprint $table): void {
            $table->id();
            $table->ulid('token')->unique();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('queued');
            $table->string('input_path');
            $table->string('output_path')->nullable();
            $table->text('message')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_try_ons');
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['virtual_try_on_enabled', 'virtual_try_on_type', 'virtual_try_on_instructions']);
        });
    }
};
