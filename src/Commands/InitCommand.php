<?php

namespace EQ\Laravel\Ecommerce\Checkout\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class InitCommand extends Command
{
    protected $signature = 'ecommerce:checkout-init';

    protected $description = 'Publish the checkout config and copy the checkout pages, components and routes';

    public function handle(): int
    {
        $this->call('vendor:publish', ['--tag' => 'ecommerce-checkout-config']);

        $this->installCheckout();

        $this->components->info('Checkout initialized. Run npm install and npm run build for the checkout pages.');

        return self::SUCCESS;
    }

    /**
     * Checkout pages, components and routes. The pages use the Inertia, Vue
     * and shadcn-vue setup written by laravel-auth:install vue --typescript.
     */
    protected function installCheckout(): void
    {
        $this->copyStubs(realpath(__DIR__ . '/../../stubs/checkout'));

        $web = base_path('routes/web.php');

        if (! file_exists($web)) {
            $this->components->warn('routes/web.php not found; routes/checkout.php is not required.');
        } else {
            $routes = file_get_contents($web);

            if (! str_contains($routes, "require __DIR__.'/checkout.php';")) {
                file_put_contents($web, rtrim($routes) . PHP_EOL . PHP_EOL . "require __DIR__.'/checkout.php';" . PHP_EOL);
            }
        }

        $this->addNodePackages([
            '@googlemaps/js-api-loader' => '^2.1.3',
            '@types/google.maps' => '^3.67.0',
            'vue3-google-map' => '^0.27.2',
        ]);

        if (! file_exists(base_path('components.json'))) {
            $this->components->warn('components.json not found; the checkout pages need laravel-auth:install vue --typescript.');
        }
    }

    /**
     * Copy every file under $stubs to the same path in the application; existing files are skipped.
     */
    protected function copyStubs(string $stubs): void
    {
        foreach ($this->filesIn($stubs) as $source) {
            $relative = substr($source, strlen($stubs) + 1);
            $target = base_path($relative);

            if (file_exists($target)) {
                $this->components->warn("{$relative} already exists; skipped.");

                continue;
            }

            (new Filesystem)->ensureDirectoryExists(dirname($target));

            copy($source, $target);
        }
    }

    /**
     * Add packages to devDependencies in package.json. Packages already listed
     * in dependencies or devDependencies keep their version.
     *
     * @param  array<string, string>  $packages
     */
    protected function addNodePackages(array $packages): void
    {
        $path = base_path('package.json');

        if (! file_exists($path)) {
            $this->components->warn('package.json not found; ' . implode(', ', array_keys($packages)) . ' not added.');

            return;
        }

        $json = json_decode(file_get_contents($path), true);
        $existing = ($json['dependencies'] ?? []) + ($json['devDependencies'] ?? []);

        $json['devDependencies'] = ($json['devDependencies'] ?? []) + array_diff_key($packages, $existing);

        ksort($json['devDependencies']);

        file_put_contents($path, json_encode($json, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . PHP_EOL);
    }

    protected function filesIn(string $directory): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $files = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $files[] = $file->getPathname();
        }

        sort($files);

        return $files;
    }
}
