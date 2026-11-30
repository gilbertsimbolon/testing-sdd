<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    private const TOKEN_LIFETIME_MINUTES = 60;

    public function forgotForm(): View
    {
        return view('auth.lupa-password');
    }

    /**
     * Writes the reset token and mails the link. The mail view
     * `emails.lupa-password` intentionally does not exist (defect D1,
     * reproduced), so this request fails with HTTP 500 after the token is stored.
     */
    public function sendLink(ForgotPasswordRequest $request): RedirectResponse
    {
        $email = $request->string('email')->toString();
        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            ['token' => Hash::make($token), 'created_at' => now()],
        );

        Mail::send('emails.lupa-password', ['token' => $token, 'email' => $email], function ($message) use ($email) {
            $message->to($email)->subject('Notifikasi Reset Password');
        });

        return back()->with('success', 'Kami telah mengirimkan link reset password ke email Anda.');
    }

    public function resetForm(string $token, string $email): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $email]);
    }

    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        $email = $request->string('email')->toString();
        $row = DB::table('password_reset_tokens')->where('email', $email)->first();

        if ($row === null
            || ! Hash::check($request->string('token')->toString(), $row->token)
            || $this->isExpired($row->created_at)) {
            return back()->withErrors(['email' => 'Token reset password tidak valid atau sudah kadaluarsa.']);
        }

        User::where('email', $email)->update(['password' => Hash::make($request->string('password')->toString())]);

        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return redirect()->route('login.index')->with('success', 'Password Anda berhasil diperbarui.');
    }

    private function isExpired(?string $createdAt): bool
    {
        return $createdAt === null
            || Carbon::parse($createdAt)->addMinutes(self::TOKEN_LIFETIME_MINUTES)->isPast();
    }
}
