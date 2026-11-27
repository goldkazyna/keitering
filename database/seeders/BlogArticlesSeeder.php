<?php

namespace Database\Seeders;

use App\Models\News;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Загружает SEO-статьи блога из database/seeders/data/blog/*.php.
 *
 * Без консоли: кнопка «Загрузить SEO-статьи» в админке (Новости и блог).
 * С консолью: php artisan db:seed --class=BlogArticlesSeeder --force
 *
 * Повторный запуск безопасен: уже существующие статьи (по slug) пропускаются,
 * поэтому правки и фото, сделанные через админку, не затираются.
 */
class BlogArticlesSeeder extends Seeder
{
    public int $created = 0;

    public int $skipped = 0;

    public function run(): void
    {
        $author = User::where('is_admin', true)->orderBy('id')->first() ?? User::orderBy('id')->first();

        if (!$author) {
            $this->command?->error('Нет ни одного пользователя — сначала создайте администратора.');
            return;
        }

        $files = glob(database_path('seeders/data/blog/*.php'));
        sort($files);

        foreach ($files as $file) {
            foreach (require $file as $article) {
                $slug = Str::slug($article['title']);

                if (News::where('slug', $slug)->exists()) {
                    $this->skipped++;
                    continue;
                }

                News::create([
                    'slug' => $slug,
                    'title' => $article['title'],
                    'excerpt' => $article['excerpt'],
                    'content' => trim($article['content']),
                    'image' => $this->prepareImage($article['image'] ?? null),
                    'is_published' => true,
                    'published_at' => Carbon::parse($article['published_at'])->setTime(9, 0),
                    'user_id' => $author->id,
                ]);

                $this->created++;
            }
        }

        $this->command?->info("Добавлено статей: {$this->created}, пропущено (уже есть): {$this->skipped}");
    }

    /**
     * Копирует фото из public/img в хранилище новостей (оба места — для хостинга без симлинков).
     */
    private function prepareImage(?string $name): ?string
    {
        if (!$name) {
            return null;
        }

        $source = public_path('img/' . $name);

        if (!file_exists($source)) {
            return null;
        }

        $path = 'news/seo-' . $name;

        foreach ([storage_path('app/public/' . $path), public_path('storage/' . $path)] as $target) {
            if (!is_dir(dirname($target))) {
                mkdir(dirname($target), 0755, true);
            }

            if (!file_exists($target)) {
                copy($source, $target);
            }
        }

        return $path;
    }
}
