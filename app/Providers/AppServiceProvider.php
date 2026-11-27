<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Services\ImageService::class);
    }

    public function boot(): void
    {
        $this->importBlogArticlesOnce();
    }

    /**
     * Загружает подготовленные SEO-статьи блога при первом открытии сайта после деплоя.
     * На хостинге нет консоли, поэтому вместо artisan — флаг-файл в storage:
     * пока его нет, статьи загружаются один раз, дальше проверка стоит одного file_exists.
     * Чтобы загрузить новую пачку статей, поменяйте номер версии в имени флага.
     */
    private function importBlogArticlesOnce(): void
    {
        if ($this->app->runningInConsole()) {
            return;
        }

        $flag = storage_path('app/blog-articles-v1.imported');

        if (file_exists($flag)) {
            return;
        }

        // Режим 'x' не даст двум одновременным запросам запустить загрузку дважды
        $handle = @fopen($flag, 'x');

        if ($handle === false) {
            return;
        }

        fclose($handle);

        try {
            (new \Database\Seeders\BlogArticlesSeeder())->run();
        } catch (\Throwable $e) {
            @unlink($flag);
            report($e);
        }
    }
}