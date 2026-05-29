<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create( 'settings', function ( Blueprint $table ) {
            $table->id();
            $table->string( 'setting_key' )->unique();
            $table->longText( 'setting_value' )->nullable();
            $table->string( 'setting_group' )->default( 'general' );
            $table->timestamps();
        } );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists( 'settings' );
    }
};
