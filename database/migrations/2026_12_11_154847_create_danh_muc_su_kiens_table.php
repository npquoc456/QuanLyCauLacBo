<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('danh_muc_su_kiens', function (Blueprint $table): void {
            $table->increments('MaDanhMucSuKien');
            $table->string('TenDanhMuc', 255);
            $table->text('MoTa')->nullable();
            $table->integer('ThuTu')->default(0);
            $table->boolean('DangHoatDong')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('danh_muc_su_kiens');
    }
};
