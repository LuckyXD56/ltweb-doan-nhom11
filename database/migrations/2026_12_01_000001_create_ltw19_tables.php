<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('khu_vuc', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('khu_tro', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chu_tro_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('quan_ly_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('khu_vuc_id')->constrained('khu_vuc')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('address', 255);
            $table->string('search_text', 450)->index();
            $table->decimal('latitude', 10, 7)->default(16.0609000);
            $table->decimal('longitude', 10, 7)->default(108.1583000);
            $table->decimal('distance_to_school_km', 5, 2)->default(1.00);
            $table->text('description')->nullable();
            $table->boolean('is_approved')->default(true);
            $table->timestamps();

            $table->index(['chu_tro_id', 'quan_ly_id']);
        });

        Schema::create('tien_ich', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->string('icon', 30)->default('✓');
            $table->timestamps();
        });

        Schema::create('phong_tro', function (Blueprint $table) {
            $table->id();
            $table->foreignId('khu_tro_id')->constrained('khu_tro')->cascadeOnDelete();
            $table->string('room_name', 80);
            $table->string('search_text', 255)->index();
            $table->unsignedInteger('price');
            $table->decimal('area', 6, 2);
            $table->unsignedTinyInteger('max_occupants')->default(2);
            $table->unsignedInteger('electric_price')->default(3500);
            $table->unsignedInteger('water_price')->default(15000);
            $table->string('water_calc_type', 20)->default('theo_khoi'); // theo_khoi | theo_nguoi
            $table->unsignedInteger('service_fee')->default(100000);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('trong'); // trong | da_thue | bao_tri
            $table->boolean('is_approved')->default(true);
            $table->timestamps();

            $table->unique(['khu_tro_id', 'room_name']);
            $table->index(['status', 'is_approved', 'price']);
        });

        Schema::create('phong_tien_ich', function (Blueprint $table) {
            $table->foreignId('phong_tro_id')->constrained('phong_tro')->cascadeOnDelete();
            $table->foreignId('tien_ich_id')->constrained('tien_ich')->cascadeOnDelete();
            $table->primary(['phong_tro_id', 'tien_ich_id']);
        });

        Schema::create('anh_phong', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phong_tro_id')->constrained('phong_tro')->cascadeOnDelete();
            $table->string('image_url', 255);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('lich_xem_phong', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phong_tro_id')->constrained('phong_tro')->cascadeOnDelete();
            $table->foreignId('sinh_vien_id')->constrained('users')->cascadeOnDelete();
            $table->date('appointment_date');
            $table->string('appointment_time', 10);
            $table->text('note')->nullable();
            $table->string('status', 20)->default('cho_duyet'); // cho_duyet | da_duyet | huy | hoan_thanh
            $table->timestamps();

            $table->index(['phong_tro_id', 'status']);
        });

        Schema::create('hop_dong', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phong_tro_id')->constrained('phong_tro')->cascadeOnDelete();
            $table->foreignId('sinh_vien_id')->constrained('users')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->unsignedInteger('deposit')->default(0);
            $table->unsignedInteger('monthly_rent');
            $table->unsignedInteger('electric_price')->default(3500);
            $table->unsignedInteger('water_price')->default(15000);
            $table->string('water_calc_type', 20)->default('theo_khoi');
            $table->unsignedInteger('service_fee')->default(100000);
            $table->unsignedTinyInteger('num_occupants')->default(1);
            $table->unsignedInteger('initial_electric_index')->default(0);
            $table->unsignedInteger('initial_water_index')->default(0);
            $table->string('student_cccd', 30)->nullable();
            $table->text('note')->nullable();
            $table->string('status', 20)->default('active'); // active | ended
            $table->unsignedTinyInteger('active_flag')->nullable(); // 1 while active, NULL when ended
            $table->timestamps();

            $table->unique(['phong_tro_id', 'active_flag']);
            $table->index(['sinh_vien_id', 'status']);
        });

        Schema::create('chi_so_dien_nuoc', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phong_tro_id')->constrained('phong_tro')->cascadeOnDelete();
            $table->foreignId('hop_dong_id')->constrained('hop_dong')->cascadeOnDelete();
            $table->unsignedTinyInteger('thang');
            $table->unsignedSmallInteger('nam');
            $table->unsignedInteger('electric_old')->default(0);
            $table->unsignedInteger('electric_new')->default(0);
            $table->unsignedInteger('water_old')->default(0);
            $table->unsignedInteger('water_new')->default(0);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['phong_tro_id', 'thang', 'nam']);
        });

        Schema::create('hoa_don', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hop_dong_id')->constrained('hop_dong')->cascadeOnDelete();
            $table->foreignId('phong_tro_id')->constrained('phong_tro')->cascadeOnDelete();
            $table->foreignId('khu_tro_id')->constrained('khu_tro')->cascadeOnDelete();
            $table->foreignId('sinh_vien_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('thang');
            $table->unsignedSmallInteger('nam');
            $table->unsignedInteger('total_amount')->default(0);
            $table->string('status', 20)->default('chua_thu'); // chua_thu | da_thu
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method', 30)->nullable(); // tien_mat | vnpay_sandbox
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['phong_tro_id', 'thang', 'nam']);
            $table->index(['khu_tro_id', 'nam', 'thang']);
        });

        Schema::create('chi_tiet_hoa_don', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hoa_don_id')->constrained('hoa_don')->cascadeOnDelete();
            $table->string('item_type', 30); // tien_phong | tien_dien | tien_nuoc | phi_dich_vu | phi_khac
            $table->string('description', 200);
            $table->integer('quantity')->default(1);
            $table->unsignedInteger('unit_price')->default(0);
            $table->unsignedInteger('amount')->default(0);
            $table->timestamps();
        });

        Schema::create('su_co', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phong_tro_id')->constrained('phong_tro')->cascadeOnDelete();
            $table->foreignId('khu_tro_id')->constrained('khu_tro')->cascadeOnDelete();
            $table->foreignId('sinh_vien_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('description');
            $table->string('image_path', 255)->nullable();
            $table->string('priority', 20)->default('binh_thuong'); // binh_thuong | khan_cap
            $table->string('status', 20)->default('cho_xu_ly'); // cho_xu_ly | dang_xu_ly | hoan_thanh
            $table->text('manager_note')->nullable();
            $table->timestamps();

            $table->index(['khu_tro_id', 'status']);
        });

        Schema::create('danh_gia_khu_tro', function (Blueprint $table) {
            $table->id();
            $table->foreignId('khu_tro_id')->constrained('khu_tro')->cascadeOnDelete();
            $table->foreignId('hop_dong_id')->constrained('hop_dong')->cascadeOnDelete();
            $table->foreignId('sinh_vien_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['hop_dong_id', 'sinh_vien_id']);
        });

        Schema::create('giao_dich_thanh_toan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hoa_don_id')->constrained('hoa_don')->cascadeOnDelete();
            $table->string('txn_ref', 64)->unique();
            $table->string('provider', 30)->default('vnpay');
            $table->unsignedInteger('amount');
            $table->string('bank_code', 30)->nullable();
            $table->string('provider_txn_no', 64)->nullable();
            $table->string('response_code', 20)->nullable();
            $table->string('status', 20)->default('pending'); // pending | success | failed
            $table->text('raw_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('dang_nhap_sai', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20);
            $table->string('ip_address', 45);
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamps();

            $table->unique(['phone', 'ip_address']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dang_nhap_sai');
        Schema::dropIfExists('giao_dich_thanh_toan');
        Schema::dropIfExists('danh_gia_khu_tro');
        Schema::dropIfExists('su_co');
        Schema::dropIfExists('chi_tiet_hoa_don');
        Schema::dropIfExists('hoa_don');
        Schema::dropIfExists('chi_so_dien_nuoc');
        Schema::dropIfExists('hop_dong');
        Schema::dropIfExists('lich_xem_phong');
        Schema::dropIfExists('anh_phong');
        Schema::dropIfExists('phong_tien_ich');
        Schema::dropIfExists('phong_tro');
        Schema::dropIfExists('tien_ich');
        Schema::dropIfExists('khu_tro');
        Schema::dropIfExists('khu_vuc');
    }
};
