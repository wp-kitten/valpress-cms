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
        Schema::create( 'categories', function ( Blueprint $table ) {
            $table->id();
            $table->string( 'name' );
            $table->string( 'slug' );
            $table->text( 'description' )->nullable();
            $table->foreignId( 'parent_id' )->nullable()->constrained( 'categories' )->onDelete( 'cascade' );
            $table->foreignId( 'post_type_id' )->nullable()->constrained( 'post_types' )->onDelete( 'cascade' );
            $table->timestamps();

            $table->unique( [ 'slug', 'post_type_id' ] );
        } );

        Schema::create( 'tags', function ( Blueprint $table ) {
            $table->id();
            $table->string( 'name' );
            $table->string( 'slug' );
            $table->foreignId( 'post_type_id' )->nullable()->constrained( 'post_types' )->onDelete( 'cascade' );
            $table->timestamps();

            $table->unique( [ 'slug', 'post_type_id' ] );
        } );

        Schema::create( 'category_post', function ( Blueprint $table ) {
            $table->id();
            $table->foreignId( 'category_id' )->constrained()->onDelete( 'cascade' );
            $table->foreignId( 'post_id' )->constrained()->onDelete( 'cascade' );
        } );

        Schema::create( 'post_tag', function ( Blueprint $table ) {
            $table->id();
            $table->foreignId( 'tag_id' )->constrained()->onDelete( 'cascade' );
            $table->foreignId( 'post_id' )->constrained()->onDelete( 'cascade' );
        } );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists( 'post_tag' );
        Schema::dropIfExists( 'category_post' );
        Schema::dropIfExists( 'tags' );
        Schema::dropIfExists( 'categories' );
    }
};
