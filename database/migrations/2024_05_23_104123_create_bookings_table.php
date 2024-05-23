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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('phone')->nullable();
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('year')->nullable();
            $table->foreignId("brand_id")->nullable()->constrained('car_brands')->onDelete('cascade');
            $table->foreignId("model_id")->nullable()->constrained('car_models')->onDelete('cascade');
            $table->foreignId("category_id")->nullable()->constrained('car_categories')->onDelete('cascade');
            $table->foreignId("car_id")->nullable()->constrained('cars')->onDelete('cascade');
            $table->tinyInteger('active')->default(0);
            $table->string('status')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('bookings');
    }
};
