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
        Schema::create( 'post_types', function ( Blueprint $table ) {
            $table->id();
            $table->string( 'name' );
            $table->string( 'singular_name' )->nullable();
            $table->string( 'slug' )->unique();
            $table->text( 'description' )->nullable();
            $table->boolean( 'is_core' )->default( false );
            $table->boolean( 'enabled' )->default( true );
            $table->string( 'menu_icon' )->default( 'bi-pin-angle' );
            $table->integer( 'menu_order' )->default( 5 );
            $table->json( 'supports' )->nullable();
            $table->timestamps();
        } );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists( 'post_types' );
    }
};
