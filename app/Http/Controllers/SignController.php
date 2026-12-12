<?php

namespace App\Http\Controllers;

use App\Models\QuizOption;
use App\Models\Sign;
use App\Models\SignWord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SignController extends Controller
{
    /**
     * アップロード画像の検証ルール（登録・更新で共通）
     * - 拡張子とファイルの中身（MIMEタイプ）の両方を png / jpg / webp に限定する（SVGなどは不可）
     * - 5MB まで（nginx は 6MB、PHP は upload_max_filesize=6M に設定済み）
     * - 幅・高さは 4000px まで
     */
    private const IMAGE_RULES = [
        'image',
        'mimes:png,jpg,jpeg,webp',
        'mimetypes:image/png,image/jpeg,image/webp',
        'max:5120',
        'dimensions:max_width=4000,max_height=4000',
    ];

    /**
     * 単語一覧
     */
    public function index()
    {
        $signs = Sign::with(['words', 'quizOptions'])->oldest()->get();

        return view('admin.words', compact('signs'));
    }

    /**
     * 登録処理
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'image' => ['required', ...self::IMAGE_RULES],
            ...$this->textRules(),
        ]);

        $path = $request->file('image')->store('signs', 'public');

        // DBの登録はまとめて行い、途中で失敗したら全部取り消す。
        // そのときは保存した画像も消して、使われない画像が残らないようにする。
        try {
            DB::transaction(function () use ($validated, $path) {
                $sign = Sign::create([
                    'image_path' => $path,
                    'source' => $validated['source'] ?? null,
                ]);

                $this->saveWordsAndOptions($sign, $validated);
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        return redirect()->route('admin.words')->with('success', '単語を登録しました。');
    }

    /**
     * 更新処理
     */
    public function update(Request $request, Sign $sign)
    {
        $validated = $request->validate([
            'image' => ['nullable', ...self::IMAGE_RULES],
            ...$this->textRules(),
        ]);

        $oldPath = $sign->image_path;
        $newPath = $request->hasFile('image')
            ? $request->file('image')->store('signs', 'public')
            : null;

        try {
            DB::transaction(function () use ($sign, $validated, $newPath) {
                if ($newPath) {
                    $sign->image_path = $newPath;
                }
                $sign->source = $validated['source'] ?? null;
                $sign->save();

                // 単語と選択肢は、いったん削除して作り直す
                $sign->words()->delete();
                $sign->quizOptions()->delete();
                $this->saveWordsAndOptions($sign, $validated);
            });
        } catch (Throwable $e) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }
            throw $e;
        }

        // 古い画像は、DBの更新が成功してから消す
        if ($newPath && $oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()->route('admin.words')->with('success', '単語を更新しました。');
    }

    /**
     * 削除処理
     */
    public function destroy(Sign $sign)
    {
        $path = $sign->image_path;

        $sign->delete(); // sign_words / quiz_options はcascadeOnDeleteで自動削除される

        // 画像は、DBから消せたあとで消す
        if ($path) {
            Storage::disk('public')->delete($path);
        }

        return redirect()->route('admin.words')->with('success', '単語を削除しました。');
    }

    /**
     * 画像以外の入力の検証ルール（登録・更新で共通）
     */
    private function textRules(): array
    {
        return [
            'source' => ['nullable', 'string', 'max:255'],
            'words' => ['required', 'array', 'min:1'],
            'words.*' => ['required', 'string', 'max:255'],
            'options' => ['nullable', 'array'],
            'options.*' => ['nullable', 'string', 'max:255'],
            'correct_option' => ['nullable', 'integer', 'min:0', 'max:3'],
        ];
    }

    /**
     * 単語（意味）と、クイズの選択肢（4択）を保存する。選択肢の空欄は無視する
     */
    private function saveWordsAndOptions(Sign $sign, array $validated): void
    {
        foreach ($validated['words'] as $word) {
            SignWord::create([
                'sign_id' => $sign->id,
                'word' => $word,
            ]);
        }

        foreach ($validated['options'] ?? [] as $index => $optionWord) {
            if (trim((string) $optionWord) === '') {
                continue;
            }
            QuizOption::create([
                'sign_id' => $sign->id,
                'word' => $optionWord,
                'is_correct' => (int) ($validated['correct_option'] ?? -1) === $index,
            ]);
        }
    }
}
