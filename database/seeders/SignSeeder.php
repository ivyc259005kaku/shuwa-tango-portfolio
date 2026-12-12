<?php

namespace Database\Seeders;

use App\Models\QuizOption;
use App\Models\Sign;
use App\Models\SignWord;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * 手話イラストと単語・クイズの選択肢を登録する。
 *
 * - database/seeders/data/signs.json を読み、"checked": true（作者が手話として確認済み）のものだけを登録する
 * - 画像は data/images/NN.png（tools/add_arrows.py で仕上げたもの）を public ディスクの signs/NN.png にコピーする
 * - 何度実行しても同じ結果になる（同じ画像パスの単語は作り直す）
 */
class SignSeeder extends Seeder
{
    public const SOURCE = 'オリジナル（Gemini生成・作者監修）';

    /** signs.json と画像があるフォルダ（テストで差し替えられるようにしている） */
    public static string $dataDir = __DIR__.'/data';

    public function run(): void
    {
        $entries = $this->loadEntries();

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

        // 単語と選択肢は作り直す（signs.json を直して再実行したときに反映されるように）
        $sign->words()->delete();
        $sign->quizOptions()->delete();

        foreach ($entry['words'] as $word) {
            SignWord::create(['sign_id' => $sign->id, 'word' => $word]);
        }

        foreach (array_values($entry['options']) as $index => $word) {
            QuizOption::create([
                'sign_id' => $sign->id,
                'word' => $word,
                'is_correct' => $index === $entry['correct'],
            ]);
        }
    }
}
