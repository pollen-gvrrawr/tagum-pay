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
        Schema::create('members', function (Blueprint $table) {
            $table->id("member_id");
            // not all members are users, so user_id can be null
            $table->foreignId("user_id")->nullable()->unique()->constrained("users", "user_id")->nullOnDelete();
            $table->string("first_name");
            $table->string("middle_name")->nullable();
            $table->string("last_name");
            $table->string("contact_no");
            $table->string("house_no");
            $table->string("street");
            $table->string("barangay");
            $table->string("city");
            $table->string("province");
            $table->string("zip_code", 4);
            $table->string("acc_status");
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
