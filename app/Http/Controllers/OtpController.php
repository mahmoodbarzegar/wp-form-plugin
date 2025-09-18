<?php

namespace App\Http\Controllers;

use App\Models\Otp;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

class OtpController extends Controller
{
    public function otpForm()
    {
        return view('otp-form');
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'mobile' => 'required|size:11',
        ], ['mobile.*' => 'فرمت موبایل درست نیست']);

        $mobile = $request->mobile;
        // کلید Rate Limiter برای هر شماره موبایل
        $key = 'send-otp:' . $mobile;

        // بررسی محدودیت: حداکثر 3 بار در 10 دقیقه
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);
            $minutes = floor($seconds / 60);   // تعداد دقیقه کامل
            $remainingSeconds = $seconds % 60; // باقی‌مانده ثانیه

            return back()
                ->withErrors([
                    'message' => "شما بیش از حد مجاز درخواست کرده‌اید. لطفاً بعد از {$minutes} دقیقه و {$remainingSeconds} ثانیه دوباره تلاش کنید."
                ])->withInput($request->only('mobile'));
        }

        // ثبت یک تلاش
        RateLimiter::hit($key, 600); // 600 ثانیه = 10 دقیقه


        // ساخت کد رندوم ۶ رقمی
        $code = rand(100000, 999999);

        // ذخیره در دیتابیس
        $otp = Otp::create([
            'mobile' => $mobile,
            'code' => $code,
            'expired_at' => Carbon::now()->addMinutes(5),
        ]);

        // در حالت واقعی باید SMS ارسال شود
        // اینجا فقط لاگ یا ریترن می‌کنیم

        \Log::info("otp code for {$mobile} is: {$code}");

//        SmsServiceJob::dispath($mobile , $code);// •	استفاده از job و queue در صورت ارسال sms

        return redirect()->route('verifyOtpForm')->with([
            'mobile' => $mobile,
            'message' => 'کد تایید ارسال شد.',
            'code' => $code, // فقط برای تست نمایش داده می‌شود
        ]);
    }

    public function verifyOtpForm()
    {
        return view('otp-verify');
    }

    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobile' => 'required|size:11',
            'code' => 'required|size:6',
        ]);


        $mobile = $request->mobile;
        $code = $request->code;


        if ($validator->fails()) {
            $lastOtp = Otp::latest()->first(); // گرفتن کد در حالت آزمایش و تست برای نمایش

            return back()
                ->withErrors($validator)
                ->with([
                    'code' => $lastOtp?->code, // نمایش کد برای حالت آزمایش و تمرین
                    'mobile' => $mobile
                ]);
        }


        $otp = Otp::where('mobile', $mobile)
            ->where('code', $code)
            ->where('is_used', false)
            ->where('expired_at', '>=', now())
            ->first();

        if (!$otp) {
            return back()->with([
                'message' => 'کد وارد شده معتبر نیست یا منقضی شده است.',
                'mobile' => $mobile,
                'code' => $code,
            ]);
        }

        // تغییر وضعیت به استفاده‌شده
        $otp->update(['is_used' => true]);

        return back()->with([
            'message' => 'کد تایید شد. کاربر احراز هویت شد.'
        ]);
    }

}
