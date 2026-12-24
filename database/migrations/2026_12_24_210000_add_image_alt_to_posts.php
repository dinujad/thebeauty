<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('posts', fn (Blueprint $t) => $t->string('image_alt')->nullable()); }
    public function down(): void { Schema::table('posts', fn (Blueprint $t) => $t->dropColumn('image_alt')); }
};
