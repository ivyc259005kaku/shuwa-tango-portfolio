<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function index()
    {
        return view('account.index');
    }

    public function updatePassword(Request $request)
    {
        $request->validateWithBag('updatePassword', [
            'current_password' => ['required'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => '現在のパスワードが正しくありません。',
            ])->errorBag('updatePassword');
        }

        // パスワードが変わると、ほかの端末のセッションは auth.session ミドルウェアで無効になる
        // （bootstrap/app.php の authenticateSessions()）。「ログイン状態を保存」用のトークンも作り直す。
        $user->forceFill([
            'password' => $request->password, // hashed キャストで自動的にハッシュ化される
            'remember_token' => Str::random(60),
        ])->save();

        // この端末はログインしたまま、セッションIDだけ新しくする
        $request->session()->regenerate();

        return redirect()->route('account.index')->with('status', 'パスワードを変更しました。');
    }

    public function destroy(Request $request)
    {
        $request->validateWithBag('deleteAccount', [
            'password' => ['required'],
        ]);

        $user = $request->user();

        if (! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'パスワードが正しくありません。',
            ])->errorBag('deleteAccount');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', '退会処理が完了しました。ご利用ありがとうございました。');
    }
}
