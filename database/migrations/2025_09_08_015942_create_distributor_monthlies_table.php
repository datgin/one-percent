<?php

use App\Models\Distributor;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('distributor_monthlies', function (Blueprint $table) {
            $table->id();

            $table->foreignIdFor(Distributor::class)->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');

            $table->boolean('is_eligible')->default(false);

            $table->timestamps();

            $table->unique(['distributor_id', 'month', 'year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('distributor_monthlies');
    }
};
