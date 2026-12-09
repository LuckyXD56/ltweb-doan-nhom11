<?php

namespace App\Http\Controllers;

use App\Models\GiaoDichThanhToan;
use App\Models\HoaDon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    /**
     * Khởi tạo thanh toán trực tuyến VNPay Sandbox thật (Mục 3 dòng 15).
     */
    public function createVnpay(Request $request, int $invoiceId)
    {
        $invoice = HoaDon::with('room')->findOrFail($invoiceId);
        if ((int) $invoice->sinh_vien_id !== (int) Auth::id()) {
            abort(403);
        }
        if ($invoice->status !== 'chua_thu') {
            return back()->with('error', 'Hóa đơn này đã được thanh toán.');
        }

        $tmnCode = (string) config('services.vnpay.tmn_code');
        $hashSecret = (string) config('services.vnpay.hash_secret');
        $vnpUrl = (string) config('services.vnpay.url');
        $returnUrl = (string) config('services.vnpay.return_url');

        if ($tmnCode === '' || $hashSecret === '') {
            return back()->with('error', 'Cổng VNPay Sandbox chưa được cấu hình VNPAY_TMN_CODE và VNPAY_HASH_SECRET trong tệp .env.');
        }

        $txnRef = 'INV' . $invoice->id . '_' . time() . '_' . random_int(100, 999);
        GiaoDichThanhToan::create([
            'hoa_don_id' => $invoice->id,
            'txn_ref' => $txnRef,
            'provider' => 'vnpay',
            'amount' => $invoice->total_amount,
            'status' => 'pending',
        ]);

        $inputData = [
            'vnp_Version' => '2.1.0',
            'vnp_TmnCode' => $tmnCode,
            'vnp_Amount' => $invoice->total_amount * 100,
            'vnp_Command' => 'pay',
            'vnp_CreateDate' => date('YmdHis'),
            'vnp_CurrCode' => 'VND',
            'vnp_IpAddr' => $request->ip() ?: '127.0.0.1',
            'vnp_Locale' => 'vn',
            'vnp_OrderInfo' => "Thanh toan hoa don tro #{$invoice->id} T{$invoice->thang}/{$invoice->nam}",
            'vnp_OrderType' => 'billpayment',
            'vnp_ReturnUrl' => $returnUrl,
            'vnp_TxnRef' => $txnRef,
        ];

        ksort($inputData);
        $hashData = http_build_query($inputData);
        $secureHash = hash_hmac('sha512', $hashData, $hashSecret);

        return redirect()->away($vnpUrl . '?' . $hashData . '&vnp_SecureHash=' . $secureHash);
    }

    public function vnpayReturn(Request $request)
    {
        $validSig = $this->verifyVnpaySignature($request->query());
        $txnRef = (string) $request->query('vnp_TxnRef', '');
        $respCode = (string) $request->query('vnp_ResponseCode', '');

        if (!$validSig) {
            return redirect()->route('student.dashboard')->with('error', 'Chữ ký phản hồi từ VNPay không hợp lệ.');
        }

        if ($respCode === '00') {
            return redirect()->route('student.dashboard')->with('success', "Giao dịch {$txnRef} đã hoàn tất trên cổng VNPay!");
        }

        return redirect()->route('student.dashboard')->with('error', "Thanh toán VNPay không thành công (mã {$respCode}).");
    }

    /**
     * IPN Webhook do VNPay gọi về máy chủ (Mục 3 dòng 15 & LTW04).
     */
    public function vnpayIpn(Request $request)
    {
        $params = $request->query();
        if (!$this->verifyVnpaySignature($params)) {
            return response()->json(['RspCode' => '97', 'Message' => 'Invalid signature']);
        }

        $txnRef = (string) ($params['vnp_TxnRef'] ?? '');
        $amount = (int) (($params['vnp_Amount'] ?? 0) / 100);
        $respCode = (string) ($params['vnp_ResponseCode'] ?? '');

        $txn = GiaoDichThanhToan::where('txn_ref', $txnRef)->first();
        if (!$txn) {
            return response()->json(['RspCode' => '01', 'Message' => 'Order not found']);
        }
        if ((int) $txn->amount !== $amount) {
            return response()->json(['RspCode' => '04', 'Message' => 'Invalid amount']);
        }
        if ($txn->status !== 'pending') {
            return response()->json(['RspCode' => '02', 'Message' => 'Order already confirmed']);
        }

        DB::transaction(function () use ($txn, $respCode, $params) {
            $lockedTxn = GiaoDichThanhToan::where('id', $txn->id)->lockForUpdate()->first();
            if ($lockedTxn->status !== 'pending') {
                return;
            }

            if ($respCode === '00') {
                $lockedTxn->update([
                    'status' => 'success',
                    'response_code' => $respCode,
                    'bank_code' => (string) ($params['vnp_BankCode'] ?? ''),
                    'provider_txn_no' => (string) ($params['vnp_TransactionNo'] ?? ''),
                    'raw_payload' => json_encode($params),
                ]);
                HoaDon::where('id', $lockedTxn->hoa_don_id)
                    ->where('status', 'chua_thu')
                    ->update([
                        'status' => 'da_thu',
                        'paid_at' => now(),
                        'payment_method' => 'vnpay_sandbox',
                    ]);
            } else {
                $lockedTxn->update([
                    'status' => 'failed',
                    'response_code' => $respCode,
                    'raw_payload' => json_encode($params),
                ]);
            }
        });

        return response()->json(['RspCode' => '00', 'Message' => 'Confirm Success']);
    }

    private function verifyVnpaySignature(array $params): bool
    {
        $hashSecret = (string) config('services.vnpay.hash_secret');
        if ($hashSecret === '') {
            return false;
        }
        $vnpSecureHash = (string) ($params['vnp_SecureHash'] ?? '');
        unset($params['vnp_SecureHash'], $params['vnp_SecureHashType']);
        ksort($params);
        $calcHash = hash_hmac('sha512', http_build_query($params), $hashSecret);

        return $vnpSecureHash !== '' && hash_equals($calcHash, $vnpSecureHash);
    }
}
