<?php

use App\Enums\SuKienKiemDuyet;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('su_kiens', function (Blueprint $table): void {
            $table->string('TrangThaiKiemDuyet', 30)
                ->default(SuKienKiemDuyet::DA_DUYET->value)
                ->after('TrangThaiCheckIn');
            $table->text('LyDoKiemDuyet')->nullable()->after('TrangThaiKiemDuyet');
            $table->unsignedInteger('MaNguoiKiemDuyet')->nullable()->after('LyDoKiemDuyet');
            $table->dateTime('NgayKiemDuyet')->nullable()->after('MaNguoiKiemDuyet');
        });
    }

    public function down(): void
    {
        Schema::table('su_kiens', function (Blueprint $table): void {
            $table->dropColumn([
                'TrangThaiKiemDuyet',
                'LyDoKiemDuyet',
                'MaNguoiKiemDuyet',
                'NgayKiemDuyet',
            ]);
        });
    }
};
