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
        Schema::create( 'media', function ( Blueprint $table ) {
            $table->id();
            $table->string( 'filename' );
            $table->string( 'path' );
            $table->string( 'disk' )->default( 'public' );
            $table->unsignedBigInteger( 'size' );
            $table->string( 'mime_type' );
            $table->unsignedBigInteger( 'author_id' )->nullable();
            $table->unsignedBigInteger( 'post_id' )->nullable();
            $table->text( 'alt_text' )->nullable();
            $table->text( 'caption' )->nullable();
            $table->string( 'original_name' );
            $table->json( 'metadata' )->nullable();
            $table->timestamps();

            $table->foreign( 'author_id' )->references( 'id' )->on( 'users' )->onDelete( 'set null' );
            $table->foreign( 'post_id' )->references( 'id' )->on( 'posts' )->onDelete( 'set null' );
        } );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists( 'media' );
    }
};
