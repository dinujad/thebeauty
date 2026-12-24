<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * One-click server setup for hosting without a terminal (cPanel):
 * runs migrations, seeds the store on first run, creates the storage link and warms the caches.
 *
 * Visit /setup/{SETUP_TOKEN}. Add ?products=1 to re-import the product catalogue.
 * The URL returns 404 unless SETUP_TOKEN is set in .env and matches.
 */
class SetupController extends Controller
{
    /** @var list<string> */
    private array $log = [];

    public function __invoke(Request $request, string $token): Response
    {
        $expected = (string) config('app.setup_token');
        if ($expected === '' || ! hash_equals($expected, $token)) {
            return response('Not found', 404);
        }

        set_time_limit(600);

        $this->run('Clear config cache', 'config:clear');
        $this->run('Clear route cache', 'route:clear');
        $this->run('Clear view cache', 'view:clear');
        if (Schema::hasTable('cache')) {
            $this->run('Clear application cache', 'cache:clear');
        }
        $this->run('Run migrations', 'migrate', ['--force' => true]);

        if (! Schema::hasTable('categories') || Category::count() === 0) {
            $this->run('Seed store (settings, admin, categories, brands, products, banners)', 'db:seed', ['--force' => true]);
        } elseif ($request->boolean('products')) {
            $this->run('Re-import products', 'db:seed', ['--class' => 'ProductImportSeeder', '--force' => true]);
        } else {
            $this->log[] = '== Seed: skipped (store already has data). Add ?products=1 to re-import products.';
        }

        if (file_exists(public_path('storage'))) {
            $this->log[] = '== Storage link: already exists.';
        } else {
            $this->run('Create storage link', 'storage:link');
        }

        $this->run('Cache config', 'config:cache');
        $this->run('Cache views', 'view:cache');

        $this->log[] = '';
        $this->log[] = 'Done. Remove SETUP_TOKEN from .env (or change it) so this URL stops working.';

        return response(implode("\n", $this->log), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function run(string $label, string $command, array $parameters = []): void
    {
        try {
            $code = Artisan::call($command, $parameters);
            $this->log[] = "== {$label}: ".($code === 0 ? 'OK' : "exit code {$code}");
            $output = trim(Artisan::output());
            if ($output !== '') {
                $this->log[] = $output;
            }
        } catch (Throwable $e) {
            $this->log[] = "== {$label}: FAILED — {$e->getMessage()}";
        }
    }
}
