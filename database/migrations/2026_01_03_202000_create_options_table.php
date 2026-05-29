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
        Schema::create( 'options', function ( Blueprint $table ) {
            $table->id();
            $table->string( 'option_name' )->unique();
            $table->longText( 'option_value' )->nullable();
            $table->string( 'autoload' )->default( 'yes' );
            $table->timestamps();
        } );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists( 'options' );
    }
};
