<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE cau_lac_bos MODIFY COLUMN TrangThai ENUM('CHO_DUYET', 'DANG_HOAT_DONG', 'HOAT_DONG', 'SAP_DIEN_RA', 'TAM_DUNG', 'BI_KHOA', 'NGUNG_HOAT_DONG', 'TU_CHOI') NULL");
        }

        Schema::table('cau_lac_bos', function (Blueprint $table): void {
            $table->text('LyDoTrangThai')->nullable()->after('TrangThai');
            $table->dateTime('NgayDuyet')->nullable()->after('NgayTao');
            $table->unsignedInteger('MaNguoiDuyet')->nullable()->after('NgayDuyet');
        });
    }

    public function down(): void
    {
        Schema::table('cau_lac_bos', function (Blueprint $table): void {
            $table->dropColumn(['LyDoTrangThai', 'NgayDuyet', 'MaNguoiDuyet']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE cau_lac_bos MODIFY COLUMN TrangThai ENUM('DANG_HOAT_DONG', 'HOAT_DONG', 'SAP_DIEN_RA', 'TAM_DUNG') NULL");
        }
    }
};
