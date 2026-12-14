<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ManagementController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

// Công khai (Tìm phòng trọ)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/phong/{id}', [HomeController::class, 'show'])->whereNumber('id')->name('rooms.show');

// Xác thực
Route::get('/dang-nhap', [AuthController::class, 'showLogin'])->name('login');
Route::post('/dang-nhap', [AuthController::class, 'login'])->name('login.post');
Route::get('/dang-ky', [AuthController::class, 'showRegister'])->name('register');
Route::post('/dang-ky', [AuthController::class, 'register'])->name('register.post');
Route::get('/quen-mat-khau', [AuthController::class, 'showForgotPassword'])->name('password.forgot');
Route::post('/quen-mat-khau', [AuthController::class, 'sendResetOtp'])->middleware('throttle:10,1')->name('password.forgot.post');
Route::get('/dat-lai-mat-khau', [AuthController::class, 'showResetPassword'])->name('password.reset.form');
Route::post('/dat-lai-mat-khau', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.reset.post');
Route::post('/dang-xuat', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/doi-mat-khau', [AuthController::class, 'showChangePassword'])->name('password.form');
    Route::post('/doi-mat-khau', [AuthController::class, 'changePassword'])->name('password.update');
});

// Phân hệ Sinh viên / Người thuê
Route::middleware(['role:sinh_vien'])->group(function () {
    Route::get('/sinh-vien', [StudentController::class, 'dashboard'])->name('student.dashboard');
    Route::post('/dat-lich', [StudentController::class, 'bookAppointment'])->name('appointments.book');
    Route::post('/sinh-vien/lich-hen/{id}/huy', [StudentController::class, 'cancelAppointment'])->whereNumber('id')->name('student.appointments.cancel');
    Route::post('/sinh-vien/su-co', [StudentController::class, 'storeIncident'])->name('student.incidents.store');
    Route::post('/sinh-vien/danh-gia', [StudentController::class, 'storeReview'])->name('student.reviews.store');

    // VNPay Sandbox (Mở rộng - Mục 3 dòng 15)
    Route::post('/thanh-toan/vnpay/{invoiceId}', [PaymentController::class, 'createVnpay'])->whereNumber('invoiceId')->name('vnpay.create');
    Route::get('/thanh-toan/vnpay/return', [PaymentController::class, 'vnpayReturn'])->name('vnpay.return');
});

// VNPay IPN Webhook (công khai cho cổng VNPay gọi vào)
Route::get('/thanh-toan/vnpay/ipn', [PaymentController::class, 'vnpayIpn'])->name('vnpay.ipn');

// Xem/In hợp đồng & hóa đơn (dùng chung cho Sinh viên sở hữu hoặc Chủ trọ/Quản lý/Admin)
Route::middleware(['role:sinh_vien,quan_ly,chu_tro,admin'])->group(function () {
    Route::get('/hop-dong/{id}', [ManagementController::class, 'showContract'])->whereNumber('id')->name('contracts.show');
    Route::get('/hoa-don/{id}', [InvoiceController::class, 'show'])->whereNumber('id')->name('invoices.show');
});

// Phân hệ Chủ trọ & Quản lý khu trọ (Quyền theo khu trọ)
Route::middleware(['role:chu_tro'])->group(function () {
    Route::get('/chu-tro', [ManagementController::class, 'dashboard'])->name('landlord.dashboard');
    Route::post('/chu-tro/quan-ly', [ManagementController::class, 'storeManager'])->name('landlord.managers.store');
    Route::post('/chu-tro/quan-ly/{id}/toggle', [ManagementController::class, 'toggleManager'])->whereNumber('id')->name('landlord.managers.toggle');
    Route::post('/chu-tro/khu-tro/{motelId}/phan-quyen', [ManagementController::class, 'assignManager'])->whereNumber('motelId')->name('landlord.motels.assign');
});

Route::middleware(['role:quan_ly,chu_tro,admin'])->prefix('quan-ly')->group(function () {
    Route::get('/', [ManagementController::class, 'dashboard'])->name('manager.dashboard');
    Route::post('/khu-tro', [ManagementController::class, 'storeMotel'])->name('manager.motels.store');

    Route::get('/khu-tro/{motelId}/phong', [ManagementController::class, 'rooms'])->whereNumber('motelId')->name('manager.rooms');
    Route::post('/khu-tro/{motelId}/phong', [ManagementController::class, 'storeRoom'])->whereNumber('motelId')->name('manager.rooms.store');
    Route::post('/phong/{roomId}/cap-nhat', [ManagementController::class, 'updateRoom'])->whereNumber('roomId')->name('manager.rooms.update');
    Route::post('/phong/{roomId}/xoa', [ManagementController::class, 'destroyRoom'])->whereNumber('roomId')->name('manager.rooms.destroy');

    Route::post('/phong/{roomId}/hop-dong', [ManagementController::class, 'createContract'])->whereNumber('roomId')->name('manager.contracts.store');
    Route::post('/hop-dong/{id}/ket-thuc', [ManagementController::class, 'endContract'])->whereNumber('id')->name('manager.contracts.end');

    Route::get('/lich-hen', [ManagementController::class, 'appointments'])->name('manager.appointments');
    Route::post('/lich-hen/{id}', [ManagementController::class, 'updateAppointment'])->whereNumber('id')->name('manager.appointments.update');

    Route::get('/su-co', [ManagementController::class, 'incidents'])->name('manager.incidents');
    Route::post('/su-co/{id}', [ManagementController::class, 'updateIncident'])->whereNumber('id')->name('manager.incidents.update');

    Route::get('/hoa-don', [InvoiceController::class, 'index'])->name('manager.invoices');
    Route::post('/hoa-don/lap-hang-loat', [InvoiceController::class, 'generateBatch'])->name('manager.invoices.batch');
    Route::post('/hoa-don/{id}/thu-tien', [InvoiceController::class, 'markCollected'])->whereNumber('id')->name('manager.invoices.collect');
    Route::post('/hoa-don/{id}/gui-email', [InvoiceController::class, 'sendEmail'])->whereNumber('id')->name('manager.invoices.email');
    Route::post('/hoa-don/{id}/xoa', [InvoiceController::class, 'destroy'])->whereNumber('id')->name('manager.invoices.destroy');
});

// Phân hệ Quản trị viên
Route::middleware(['role:admin'])->prefix('quan-tri')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::post('/chu-tro/{id}/duyet', [AdminController::class, 'approveLandlord'])->whereNumber('id')->name('admin.landlords.approve');
    Route::post('/phong/{id}/duyet', [AdminController::class, 'approveRoom'])->whereNumber('id')->name('admin.rooms.approve');
    Route::post('/nguoi-dung/{id}/toggle', [AdminController::class, 'toggleUser'])->whereNumber('id')->name('admin.users.toggle');
    Route::post('/khu-vuc', [AdminController::class, 'storeArea'])->name('admin.areas.store');
    Route::post('/khu-vuc/{id}/xoa', [AdminController::class, 'destroyArea'])->whereNumber('id')->name('admin.areas.destroy');
    Route::post('/tien-ich', [AdminController::class, 'storeUtility'])->name('admin.utilities.store');
    Route::post('/tien-ich/{id}/xoa', [AdminController::class, 'destroyUtility'])->whereNumber('id')->name('admin.utilities.destroy');
});
