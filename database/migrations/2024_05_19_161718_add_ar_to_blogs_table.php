<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->text('title_ar')->nullable()->after('id');
            $table->text('title_en')->nullable()->after('title_ar');
            $table->text('cover_ar')->nullable()->after('title_en');
            $table->text('cover_en')->nullable()->after('cover_ar');
            $table->text('short_content_ar')->nullable()->after('cover_en');
            $table->text('short_content_en')->nullable()->after('short_content_ar');
            $table->text('content_ar')->nullable()->after('short_content_en');
            $table->text('content_en')->nullable()->after('content_ar');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('blogs', function (Blueprint $table) {
            //
        });
    }
};
