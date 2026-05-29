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
        Schema::create( 'posts', function ( Blueprint $table ) {
            $table->id();
            $table->foreignId( 'author_id' )->constrained( 'users' )->onDelete( 'cascade' );
            $table->foreignId( 'post_type_id' )->nullable()->constrained( 'post_types' )->onDelete( 'cascade' );
            $table->longText( 'post_content' );
            $table->text( 'post_title' );
            $table->text( 'post_excerpt' )->nullable();
            $table->string( 'post_status', 20 )->default( 'publish' );
            $table->timestamp( 'published_at' )->nullable();
            $table->string( 'comment_status', 20 )->default( 'open' );
            $table->string( 'post_slug', 200 )->index();
            $table->string( 'post_type', 20 )->default( 'post' )->index();
            $table->string( 'post_mime_type', 100 )->nullable();
            $table->bigInteger( 'comment_count' )->default( 0 );
            $table->timestamps();
            $table->softDeletes();

            $table->unique( [ 'post_slug', 'post_type_id' ] );
        } );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists( 'posts' );
    }
};
