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
        Schema::create('appointment_bid_items', function (Blueprint $table) {
            $table->id();
            $table->double('price')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->foreignId("user_id")->nullable()->constrained('users')->onDelete('cascade');
            $table->foreignId("provider_id")->nullable()->constrained('users')->onDelete('cascade');
            $table->foreignId("bid_id")->nullable()->constrained('appointment_bids')->onDelete('cascade');
            $table->text('extra_field')->nullable();
            $table->text('notes')->nullable();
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
        Schema::dropIfExists('appointment_bid_items');
    }
};
