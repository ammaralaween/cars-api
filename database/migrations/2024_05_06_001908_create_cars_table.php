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
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->string('title_ar');
            $table->string('title_en');
            $table->integer('horse_power')->nullable();
            $table->integer('max_torque')->nullable();
            $table->integer('fuel_tank_capacity')->nullable();
            $table->string('fuel_type')->nullable();
            $table->integer('seating_capacity')->nullable();
            $table->integer('year_of_manufacture')->nullable();
            $table->integer('engine_capacity')->nullable();
            $table->integer('transmission_type')->nullable();
            $table->double('litre_100km')->nullable();
            $table->integer('max_speed')->nullable();
            $table->integer('number_of_cylinder')->nullable();
            $table->integer('trunk_size')->nullable();
            $table->double('price')->nullable();
            $table->text('images')->nullable();

            $table->foreignId("brand_id")->nullable()->constrained('car_brands')->onDelete('cascade');
            $table->foreignId("model_id")->nullable()->constrained('car_models')->onDelete('cascade');
            $table->foreignId("category_id")->nullable()->constrained('car_categories')->onDelete('cascade');

            $table->tinyInteger('active')->default(0);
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
        Schema::dropIfExists('cars');
    }
};
