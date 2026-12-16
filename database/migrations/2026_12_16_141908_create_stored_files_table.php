<?php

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
    Schema::create('stored_files', function (Blueprint $table) {
        $table->id();
        $table->foreignId('bucket_id')->constrained()->cascadeOnDelete();
        $table->foreignId('folder_id')->nullable()->constrained()->cascadeOnDelete();
        $table->string('original_name');
        $table->string('stored_path');
        $table->string('extension', 10);
        $table->unsignedBigInteger('size');
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stored_files');
    }
};
