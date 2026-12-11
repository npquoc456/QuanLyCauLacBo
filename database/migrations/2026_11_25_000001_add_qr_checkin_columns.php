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
        Schema::table('su_kiens', function (Blueprint $table) {
            $table->string('QRCheckInSecret', 64)->nullable()->after('DaDanhDau');
            $table->boolean('TrangThaiCheckIn')->default(false)->after('QRCheckInSecret');
        });

        Schema::table('dang_kies', function (Blueprint $table) {
            $table->dateTime('ThoiGianCheckIn')->nullable()->change();
            $table->string('PhuongThucCheckIn', 30)->nullable()->after('MaQRToken');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('su_kiens', function (Blueprint $table) {
            $table->dropColumn(['QRCheckInSecret', 'TrangThaiCheckIn']);
        });

        Schema::table('dang_kies', function (Blueprint $table) {
            $table->dropColumn('PhuongThucCheckIn');
        });
    }
};
