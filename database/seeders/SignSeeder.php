<?php

namespace Database\Seeders;

use App\Models\QuizOption;
use App\Models\QuizResult;
use App\Models\Sign;
use App\Models\SignWord;
use App\Models\UserProgress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * 手話イラストと単語・クイズの選択肢を登録する。
 *
 * - database/seeders/data/signs.json を読み、"checked": true（作者が手話として確認済み）のものだけを登録する
 * - 画像は data/images/NN.png（tools/add_arrows.py で仕上げたもの）を public ディスクの signs/NN.png にコピーする
 * - 何度実行しても同じ結果になる（同じ画像パスの単語は更新する。重複して登録しない）
 * - 単語・選択肢は、signs.json と違うときだけ作り直す（回答の記録の「あなたの答え」＝quiz_option_id を消さないため）
 * - 登録済みの画像の単語を別の単語に入れかえる場合、その単語に回答の記録があれば止める
 *   （古い単語の記録が新しい単語の記録に見えてしまうため。先に管理画面などで古い単語を削除する）
 */
class SignSeeder extends Seeder
{
    public const SOURCE = 'オリジナル（Gemini生成・作者監修）';

    /** signs.json と画像があるフォルダ（テストで差し替えられるようにしている） */
    public static string $dataDir = __DIR__.'/data';

    public function run(): void
    {
        $entries = $this->loadEntries();
        $this->assertNoWordReplacedWithHistory($entries);

        DB::transaction(function () use ($entries) {
            foreach ($entries as $entry) {
                $this->seedSign($entry);
            }
        });

        $this->command?->info(count($entries).'語の手話イラストを登録しました');
    }

    /**
     * signs.json を読み、確認済みのものだけを返す。内容に誤りがあれば、DBを変更する前に止める
     */
    private function loadEntries(): array
    {
        $path = self::$dataDir.'/signs.json';
        $data = json_decode((string) @file_get_contents($path), true);

        if (! is_array($data)) {
            throw new RuntimeException("{$path} が読めないか、JSONの形式が正しくありません。");
        }

        $entries = array_values(array_filter($data, fn ($e) => ($e['checked'] ?? false) === true));

        foreach ($entries as $entry) {
            $this->validateEntry($entry);
        }

        return $entries;
    }

    private function validateEntry(array $entry): void
    {
        $id = $entry['id'] ?? '(idなし)';

        if (! preg_match('/^\d{2}$/', (string) ($entry['id'] ?? ''))) {
            throw new RuntimeException("signs.json: id は2桁の数字にしてください（{$id}）。");
        }
        if (empty($entry['words']) || ! is_array($entry['words'])) {
            throw new RuntimeException("signs.json {$id}: words（単語の意味）が空です。");
        }
        $options = $entry['options'] ?? null;
        if (! is_array($options) || count($options) !== 4 || count(array_unique($options)) !== 4) {
            throw new RuntimeException("signs.json {$id}: options（選択肢）は重複のない4つにしてください。");
        }
        if (! in_array($entry['correct'] ?? null, [0, 1, 2, 3], true)) {
            throw new RuntimeException("signs.json {$id}: correct（正解の番号）は 0〜3 にしてください。");
        }
        if (! is_file($this->imagePath($id))) {
            throw new RuntimeException("signs.json {$id}: 画像 data/images/{$id}.png がありません。先に tools/add_arrows.py を実行してください。");
        }
    }

    private function imagePath(string $id): string
    {
        return self::$dataDir."/images/{$id}.png";
    }

    private function seedSign(array $entry): void
    {
        $storagePath = "signs/{$entry['id']}.png";
        Storage::disk('public')->put($storagePath, file_get_contents($this->imagePath($entry['id'])));

        $sign = Sign::updateOrCreate(
            ['image_path' => $storagePath],
            ['source' => self::SOURCE],
        );

        // 単語と選択肢は、signs.json と違うときだけ作り直す
        if ($this->currentWords($sign) !== array_values($entry['words'])) {
            $sign->words()->delete();
            foreach ($entry['words'] as $word) {
                SignWord::create(['sign_id' => $sign->id, 'word' => $word]);
            }
        }

        if ($this->currentOptions($sign) !== $this->expectedOptions($entry)) {
            $sign->quizOptions()->delete();
            foreach ($this->expectedOptions($entry) as [$word, $isCorrect]) {
                QuizOption::create(['sign_id' => $sign->id, 'word' => $word, 'is_correct' => $isCorrect]);
            }
        }
    }

    /**
     * 登録済みの画像の単語が signs.json で別の単語に変わっていて、その単語に回答の記録があれば止める（DBを変更する前に確認する）
     */
    private function assertNoWordReplacedWithHistory(array $entries): void
    {
        foreach ($entries as $entry) {
            $sign = Sign::where('image_path', "signs/{$entry['id']}.png")->first();

            if ($sign === null || $this->currentWords($sign) === array_values($entry['words'])) {
                continue;
            }

            if (QuizResult::where('sign_id', $sign->id)->exists() || UserProgress::where('sign_id', $sign->id)->exists()) {
                $old = implode('、', $this->currentWords($sign));
                $new = implode('、', $entry['words']);
                throw new RuntimeException(
                    "signs.json {$entry['id']}: 登録済みの「{$old}」が「{$new}」に変わっていますが、「{$old}」には回答の記録があります。"
                    .'そのまま入れかえると、古い記録が新しい単語の記録に見えてしまいます。先に「'.$old.'」を削除してから実行してください。'
                );
            }
        }
    }

    /** @return list<string> */
    private function currentWords(Sign $sign): array
    {
        return $sign->words()->orderBy('id')->pluck('word')->all();
    }

    /** @return list<array{0: string, 1: bool}> */
    private function currentOptions(Sign $sign): array
    {
        return $sign->quizOptions()->orderBy('id')->get()
            ->map(fn ($option) => [$option->word, (bool) $option->is_correct])
            ->all();
    }

    /** @return list<array{0: string, 1: bool}> */
    private function expectedOptions(array $entry): array
    {
        return array_map(
            fn ($word, $index) => [$word, $index === $entry['correct']],
            array_values($entry['options']),
            array_keys(array_values($entry['options'])),
        );
    }
}
