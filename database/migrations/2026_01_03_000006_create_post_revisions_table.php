<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("post_revisions", function (Blueprint $table) {
            $table->id();
            $table->foreignId("post_id")->constrained()->onDelete("cascade");
            $table->foreignId("author_id")->constrained("users")->onDelete("cascade");
            $table->longText("post_content");
            $table->string("post_title");
            $table->string("post_excerpt")->nullable();
            $table->timestamps();

            $table->index("post_id");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("post_revisions");
    }
};
