<?php

namespace EQ\Laravel\Ecommerce\Checkout\Tests\Feature\Commands;

use EQ\Laravel\Ecommerce\Checkout\Tests\Fixtures\Commands\InstallCheckoutCommand;
use EQ\Laravel\Ecommerce\Checkout\Tests\TestCase;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\Test;

/**
 * InitCommand::installCheckout() against a temporary application directory.
 */
class InitCommandInstallCheckoutTest extends TestCase
{
    private string $directory;

    private string $basePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/ecommerce-install-' . bin2hex(random_bytes(6));
        $this->basePath = $this->app->basePath();

        (new Filesystem)->ensureDirectoryExists($this->directory . '/routes');

        file_put_contents($this->directory . '/routes/web.php', "<?php\n\nrequire __DIR__.'/auth.php';\n");
        file_put_contents($this->directory . '/components.json', "{}\n");
        file_put_contents($this->directory . '/package.json', json_encode([
            'private' => true,
            'devDependencies' => ['vite' => '^8.0.0', 'vue3-google-map' => '^0.20.0'],
        ], JSON_PRETTY_PRINT) . "\n");

        $this->app->setBasePath($this->directory);
        $this->app->make(Kernel::class)->registerCommand(new InstallCheckoutCommand);
    }

    protected function tearDown(): void
    {
        $this->app->setBasePath($this->basePath);
        (new Filesystem)->deleteDirectory($this->directory);

        parent::tearDown();
    }

    private function stub(string $path): string
    {
        return __DIR__ . '/../../../stubs/checkout/' . $path;
    }

    #[Test]
    public function copies_every_checkout_stub(): void
    {
        $this->artisan('ecommerce:test-install-checkout')->assertSuccessful();

        $stubs = realpath($this->stub(''));

        foreach ((new Filesystem)->allFiles($stubs) as $file) {
            $relative = $file->getRelativePathname();

            $this->assertFileEquals($file->getPathname(), $this->directory . '/' . $relative, $relative);
        }

        $this->assertFileExists($this->directory . '/routes/checkout.php');
        $this->assertFileExists($this->directory . '/resources/js/Pages/Checkout/Show.vue');
        $this->assertFileExists($this->directory . '/resources/js/Components/ui/select/index.ts');
        $this->assertFileExists($this->directory . '/resources/js/Components/ui/stepper/index.ts');
        $this->assertFileExists($this->directory . '/resources/js/Components/ui/spinner/index.ts');
    }

    #[Test]
    public function requires_the_checkout_routes_once_at_the_end_of_web_php(): void
    {
        $this->artisan('ecommerce:test-install-checkout')->assertSuccessful();
        $this->artisan('ecommerce:test-install-checkout')->assertSuccessful();

        $web = file_get_contents($this->directory . '/routes/web.php');

        $this->assertSame(1, substr_count($web, "require __DIR__.'/checkout.php';"));
        $this->assertStringEndsWith("require __DIR__.'/auth.php';\n\nrequire __DIR__.'/checkout.php';\n", $web);
    }

    #[Test]
    public function existing_files_are_kept(): void
    {
        (new Filesystem)->ensureDirectoryExists($this->directory . '/resources/js/Pages/Checkout');
        file_put_contents($this->directory . '/resources/js/Pages/Checkout/Show.vue', 'custom');

        $this->artisan('ecommerce:test-install-checkout')
            ->expectsOutputToContain('resources/js/Pages/Checkout/Show.vue already exists; skipped.')
            ->assertSuccessful();

        $this->assertSame('custom', file_get_contents($this->directory . '/resources/js/Pages/Checkout/Show.vue'));
    }

    #[Test]
    public function adds_missing_node_packages_and_keeps_existing_versions(): void
    {
        $this->artisan('ecommerce:test-install-checkout')->assertSuccessful();

        $package = json_decode(file_get_contents($this->directory . '/package.json'), true);

        $this->assertSame('^2.1.3', $package['devDependencies']['@googlemaps/js-api-loader']);
        $this->assertSame('^3.67.0', $package['devDependencies']['@types/google.maps']);
        $this->assertSame('^0.20.0', $package['devDependencies']['vue3-google-map']);
        $this->assertSame('^8.0.0', $package['devDependencies']['vite']);
        $this->assertSame(
            ['@googlemaps/js-api-loader', '@types/google.maps', 'vite', 'vue3-google-map'],
            array_keys($package['devDependencies']),
        );
    }

    #[Test]
    public function warns_when_components_json_is_missing(): void
    {
        unlink($this->directory . '/components.json');

        $this->artisan('ecommerce:test-install-checkout')
            ->expectsOutputToContain('components.json not found')
            ->assertSuccessful();
    }

    #[Test]
    public function warns_when_web_php_is_missing(): void
    {
        unlink($this->directory . '/routes/web.php');

        $this->artisan('ecommerce:test-install-checkout')
            ->expectsOutputToContain('routes/web.php not found; routes/checkout.php is not required.')
            ->assertSuccessful();

        $this->assertFileDoesNotExist($this->directory . '/routes/web.php');
    }
}
