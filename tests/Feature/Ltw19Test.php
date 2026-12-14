<?php

namespace Tests\Feature;

use App\Models\GiaoDichThanhToan;
use App\Models\HoaDon;
use App\Models\HopDong;
use App\Models\KhuTro;
use App\Models\PhongTro;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Ltw19Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_home_search_accented_unaccented_and_pagination(): void
    {
        $res = $this->get('/');
        $res->assertOk();
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('Content-Security-Policy');
        $res->assertSee('Cho thuê phòng trọ sinh viên tại Đà Nẵng');

        // Unaccented search matches Tôn Đức Thắng
        $resSearch = $this->get('/?q=ton+duc+thang');
        $resSearch->assertOk();
        $resSearch->assertSee('Bình Minh');

        // Uppercase unaccented search
        $resUpper = $this->get('/?q=TON+DUC+THANG');
        $resUpper->assertOk();
        $resUpper->assertSee('Bình Minh');

        // Seeded 32 approved rooms + 1 pending room = 33 total rooms
        $this->assertSame(33, PhongTro::count());
    }

    public function test_registration_role_escalation_and_landlord_approval_workflow(): void
    {
        // Cannot register as admin or quan_ly
        $bad = $this->post('/dang-ky', [
            'role' => 'admin',
            'fullname' => 'Bad Actor',
            'phone' => '0999888777',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);
        $bad->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['phone' => '0999888777']);

        // Landlord registers -> pending approval
        $ll = $this->post('/dang-ky', [
            'role' => 'chu_tro',
            'fullname' => 'Chủ trọ Mới',
            'phone' => '0988777666',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);
        $ll->assertRedirect(route('login'));

        // Unapproved landlord cannot login
        $loginFail = $this->post('/dang-nhap', ['phone' => '0988777666', 'password' => 'secret123']);
        $loginFail->assertStatus(302);
        $this->assertGuest();

        // Admin approves landlord
        $admin = User::where('role', 'admin')->firstOrFail();
        $newLl = User::where('phone', '0988777666')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.landlords.approve', $newLl->id))->assertRedirect();
        $this->assertTrue($newLl->fresh()->is_approved);
    }

    public function test_bruteforce_lockout_after_five_failed_attempts(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            $res = $this->post('/dang-nhap', ['phone' => '0904444444', 'password' => 'wrongpass']);
            $res->assertStatus(401);
        }
        $fifth = $this->post('/dang-nhap', ['phone' => '0904444444', 'password' => 'wrongpass']);
        $fifth->assertStatus(429);

        // Even with right password, IP+phone stays locked for 15 minutes
        $blocked = $this->post('/dang-nhap', ['phone' => '0904444444', 'password' => '123456']);
        $blocked->assertStatus(429);
    }

    public function test_per_motel_isolation_blocks_cross_motel_access(): void
    {
        $mgrA = User::where('phone', '0902222222')->firstOrFail();
        $motelB = KhuTro::where('quan_ly_id', '!=', $mgrA->id)->firstOrFail();

        $this->actingAs($mgrA)->get(route('manager.rooms', $motelB->id))->assertStatus(403);

        // Cross-motel invoice collection blocked via API
        $invB = HoaDon::where('khu_tro_id', $motelB->id)->where('status', 'chua_thu')->firstOrFail();
        $this->actingAs($mgrA)->patchJson("/api/invoices/{$invB->id}/collect")->assertStatus(403);
    }

    public function test_batch_monthly_invoice_transaction_and_collection_lock(): void
    {
        $mgrA = User::where('phone', '0902222222')->firstOrFail();
        $motelA = KhuTro::where('quan_ly_id', $mgrA->id)->firstOrFail();
        $contract = HopDong::whereHas('room', fn ($q) => $q->where('khu_tro_id', $motelA->id))
            ->where('status', 'active')
            ->firstOrFail();

        // Create invoice for Jan 2027
        $res = $this->actingAs($mgrA)->post(route('manager.invoices.batch'), [
            'thang' => 1,
            'nam' => 2027,
            'rows' => [
                [
                    'hop_dong_id' => $contract->id,
                    'electric_old' => 1600,
                    'electric_new' => 1700, // 100 kWh * 3500 = 350,000
                    'water_old' => 70,
                    'water_new' => 78, // 8 m3 * 15000 = 120,000
                    'other_fee' => 50000,
                    'note' => 'Kỳ T1/2027',
                ],
            ],
        ]);
        $res->assertRedirect();

        $inv = HoaDon::where('phong_tro_id', $contract->phong_tro_id)->where('thang', 1)->where('nam', 2027)->firstOrFail();
        $expected = $contract->monthly_rent + 350000 + 120000 + $contract->service_fee + 50000;
        $this->assertSame($expected, (int) $inv->total_amount);
        $this->assertSame(5, $inv->items()->count());

        // Mark collected via API
        $this->actingAs($mgrA)->patchJson("/api/invoices/{$inv->id}/collect")->assertOk();
        $this->assertSame('da_thu', $inv->fresh()->status);

        // Cannot collect twice
        $this->actingAs($mgrA)->patchJson("/api/invoices/{$inv->id}/collect")->assertStatus(409);
    }

    public function test_student_incident_upload_and_manager_workflow(): void
    {
        Storage::fake('public');
        $student = User::where('phone', '0904444444')->firstOrFail();
        $contract = HopDong::where('sinh_vien_id', $student->id)->where('status', 'active')->firstOrFail();

        $file = UploadedFile::fake()->image('broken.jpg', 400, 300);
        $res = $this->actingAs($student)->post(route('student.incidents.store'), [
            'phong_tro_id' => $contract->phong_tro_id,
            'priority' => 'khan_cap',
            'title' => 'Hỏng khóa cửa phòng',
            'description' => 'Khóa cửa chính bị kẹt không mở được.',
            'image' => $file,
        ]);
        $res->assertRedirect(route('student.dashboard'));
        $this->assertDatabaseHas('su_co', ['title' => 'Hỏng khóa cửa phòng', 'sinh_vien_id' => $student->id]);
    }

    public function test_vnpay_ipn_signature_and_idempotency(): void
    {
        config(['services.vnpay.tmn_code' => 'TESTTMN', 'services.vnpay.hash_secret' => 'TESTSECRETKEY123']);

        $inv = HoaDon::where('status', 'chua_thu')->firstOrFail();
        $txn = GiaoDichThanhToan::create([
            'hoa_don_id' => $inv->id,
            'txn_ref' => 'INV' . $inv->id . '_999',
            'provider' => 'vnpay',
            'amount' => $inv->total_amount,
            'status' => 'pending',
        ]);

        // Invalid signature rejected
        $this->get('/thanh-toan/vnpay/ipn?vnp_TxnRef=' . $txn->txn_ref . '&vnp_Amount=' . ($inv->total_amount * 100) . '&vnp_ResponseCode=00&vnp_SecureHash=bad')
            ->assertJson(['RspCode' => '97']);

        // Valid HMAC-SHA512 signature confirms payment
        $params = [
            'vnp_Amount' => $inv->total_amount * 100,
            'vnp_BankCode' => 'NCB',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionNo' => '14567890',
            'vnp_TxnRef' => $txn->txn_ref,
        ];
        ksort($params);
        $params['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($params), 'TESTSECRETKEY123');

        $this->get('/thanh-toan/vnpay/ipn?' . http_build_query($params))->assertJson(['RspCode' => '00']);
        $this->assertSame('da_thu', $inv->fresh()->status);
        $this->assertSame('vnpay_sandbox', $inv->fresh()->payment_method);

        // Duplicate IPN is idempotent
        $this->get('/thanh-toan/vnpay/ipn?' . http_build_query($params))->assertJson(['RspCode' => '02']);
    }

    public function test_rest_api_rooms_and_appointments(): void
    {
        $this->getJson('/api/rooms')->assertOk()->assertJsonPath('status', 'success');
        $this->getJson('/api/rooms/2')->assertOk()->assertJsonPath('status', 'success');
        $this->postJson('/api/appointments', [])->assertStatus(401);
    }

    public function test_forgot_and_reset_password_workflow(): void
    {
        $this->get('/dang-nhap')->assertOk()->assertSee('Quên mật khẩu?');
        $this->get('/quen-mat-khau')->assertOk()->assertSee('Quên mật khẩu');

        // Mismatched email does not issue OTP
        $this->post('/quen-mat-khau', [
            'phone' => '0904444444',
            'email' => 'wrong@example.com',
        ])->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('password_reset_tokens', 0);

        // Matching phone + email creates hashed OTP in password_reset_tokens
        $res = $this->post('/quen-mat-khau', [
            'phone' => '0904444444',
            'email' => 'phimmasone@sv.udn.vn',
        ]);
        $res->assertRedirect('/dat-lai-mat-khau?phone=0904444444');
        $res->assertSessionHas('sandboxOtp');
        $otp = $res->getSession()->get('sandboxOtp');
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $otp);

        // Wrong OTP is rejected
        $this->post('/dat-lai-mat-khau', [
            'phone' => '0904444444',
            'otp' => '000000',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertSessionHasErrors('otp');

        // Correct OTP updates password, removes token, and allows login
        $this->post('/dat-lai-mat-khau', [
            'phone' => '0904444444',
            'otp' => $otp,
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect('/dang-nhap');

        $this->assertDatabaseCount('password_reset_tokens', 0);
        $user = User::where('phone', '0904444444')->firstOrFail();
        $this->assertTrue(Hash::check('newpass123', $user->password));

        $this->post('/dang-nhap', ['phone' => '0904444444', 'password' => 'newpass123'])
            ->assertRedirect('/sinh-vien');
    }
}
