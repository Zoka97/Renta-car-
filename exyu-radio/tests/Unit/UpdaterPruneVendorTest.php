<?php

namespace Tests\Unit;

use App\Services\Updater;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class UpdaterPruneVendorTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/exyu-prune-'.bin2hex(random_bytes(4));
        foreach (['vendor/autoload.php', 'vendor/composer/installed.json', 'vendor/livewire/livewire/src/New.php',
            'vendor/livewire/livewire/src/Old.php', 'vendor/old-package/x/src/A.php'] as $f) {
            File::ensureDirectoryExists(dirname($this->root.'/'.$f));
            file_put_contents($this->root.'/'.$f, '<?php');
        }
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    public function test_files_not_shipped_in_full_vendor_are_removed(): void
    {
        $shipped = array_fill_keys(['vendor/autoload.php', 'vendor/composer/installed.json', 'vendor/livewire/livewire/src/New.php'], true);

        $this->assertSame(2, app(Updater::class)->pruneVendor($shipped, $this->root));
        $this->assertFileExists($this->root.'/vendor/livewire/livewire/src/New.php');
        $this->assertFileDoesNotExist($this->root.'/vendor/livewire/livewire/src/Old.php');
        $this->assertDirectoryDoesNotExist($this->root.'/vendor/old-package', 'Empty directories are removed too.');
    }

    public function test_vendor_is_untouched_when_package_has_no_complete_vendor(): void
    {
        $this->assertSame(0, app(Updater::class)->pruneVendor(['vendor/livewire/livewire/src/New.php' => true], $this->root));
        $this->assertFileExists($this->root.'/vendor/livewire/livewire/src/Old.php');
        $this->assertFileExists($this->root.'/vendor/old-package/x/src/A.php');
    }
}
