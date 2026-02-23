<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->string('venue')->after('description');
            $table->dateTime('event_date')->after('venue');
            $table->decimal('price', 10, 2)->default(0)->after('event_date');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['description', 'venue', 'event_date', 'price']);
        });
    }
};

