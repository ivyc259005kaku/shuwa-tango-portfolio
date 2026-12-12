<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /** ロックするまでに許すログイン失敗回数 */
    private const MAX_LOGIN_ATTEMPTS = 5;

    /** ロックする秒数 */
    private const LOGIN_LOCKOUT_SECONDS = 60;

    /**
     * ログイン試行回数を数えるためのキー（メールアドレス＋IPアドレス）
     */
    private function loginThrottleKey(Request $request): string
    {
        return 'login|'.Str::transliterate(Str::lower((string) $request->input('email'))).'|'.$request->ip();
    }

    /**
     * ログイン画面表示
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * ログイン処理
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // ブルートフォース対策：同じ「メールアドレス＋IP」で失敗が続いたら一定時間ロックする
        $throttleKey = $this->loginThrottleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "ログインの試行回数が多すぎます。{$seconds}秒後にもう一度お試しください。",
            ]);
        }

        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($throttleKey, self::LOGIN_LOCKOUT_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'メールアドレスまたはパスワードが正しくありません。',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        // role に応じて遷移先を振り分け
        if (Auth::user()->role === 'admin') {
            return redirect()->route('admin.words');
        }

        return redirect()->route('home');
    }

    /**
     * ユーザー登録画面表示
     */
    public function showRegister()
    {
        return view('auth.register');
    }

    /**
     * ユーザー登録処理（新規登録画面からは role=user のみ作成可能）
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);
        $user->role = 'user'; // 新規登録画面からは常に一般ユーザーとして作成（role は $fillable に含めていない）
        $user->save();

        Auth::login($user);

        return redirect()->route('home');
    }

    /**
     * ログアウト処理
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }


    /**
     * パスワード再設定：メールアドレス入力画面
     */
    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    /**
     * パスワード再設定：再設定リンクのメール送信
     */
    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // 登録の有無・再送信制限のどの結果でも同じ文を返す
        // （結果ごとに文を変えると、他人のメールアドレスが登録済みか調べられてしまうため）
        Password::sendResetLink($request->only('email'));

        return back()->with('status', 'ご入力のメールアドレスが登録されている場合は、パスワード再設定用のリンクを送信しました。');
    }

    /**
     * パスワード再設定：新パスワード入力画面（メールのリンクから開く）
     */
    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    /**
     * パスワード再設定：新パスワードの保存
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password, // hashedキャストで自動的にハッシュ化される
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'パスワードを変更しました。新しいパスワードでログインしてください。');
        }

        return back()->withErrors(['email' => 'リンクが無効か、有効期限が切れています。']);
    }
}