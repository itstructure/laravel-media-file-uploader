<?php

namespace Itstructure\MFU\Tests;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Artisan, Storage};
use Itstructure\GridView\GridViewServiceProvider;
use Itstructure\MFU\Facades\Uploader;
use Itstructure\MFU\Models\Mediafile;
use Itstructure\MFU\UploadServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

/**
 * Base test case.
 *
 * The package supports PHP 7.3+ and Laravel 8.37+, so the tests must run there too:
 * no syntax newer than PHP 7.3 and only PHPUnit features, which exist in PHPUnit 9.5 ... 12.
 *
 * @package Itstructure\MFU\Tests
 */
abstract class TestCase extends OrchestraTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A fake disk in a temporary folder: real files are not touched
        Storage::fake('local');

        if (getenv('UPLOADER_TEST_DB')) {
            $this->app['db']->connection()->getSchemaBuilder()->dropAllTables();
        }

        Artisan::call('migrate');
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     * @return array
     */
    protected function getPackageProviders($app)
    {
        return [GridViewServiceProvider::class, UploadServiceProvider::class];
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     * @return void
     */
    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('a', 32)));
        $app['config']->set('filesystems.default', 'local');
        $app['config']->set('database.default', 'uploader');

        // By default SQLite in memory. To run all tests on a real server, set environment variables:
        // UPLOADER_TEST_DB=pgsql (or mysql), UPLOADER_TEST_DB_HOST, UPLOADER_TEST_DB_PORT, UPLOADER_TEST_DB_DATABASE,
        // UPLOADER_TEST_DB_USERNAME, UPLOADER_TEST_DB_PASSWORD.
        if (getenv('UPLOADER_TEST_DB')) {
            $app['config']->set('database.connections.uploader', [
                'driver' => getenv('UPLOADER_TEST_DB'),
                'host' => getenv('UPLOADER_TEST_DB_HOST') ?: '127.0.0.1',
                'port' => getenv('UPLOADER_TEST_DB_PORT') ?: (getenv('UPLOADER_TEST_DB') === 'pgsql' ? '5432' : '3306'),
                'database' => getenv('UPLOADER_TEST_DB_DATABASE') ?: 'uploader_test',
                'username' => getenv('UPLOADER_TEST_DB_USERNAME') ?: 'root',
                'password' => getenv('UPLOADER_TEST_DB_PASSWORD') ?: '',
                'charset' => getenv('UPLOADER_TEST_DB') === 'pgsql' ? 'utf8' : 'utf8mb4',
                'collation' => getenv('UPLOADER_TEST_DB') === 'pgsql' ? null : 'utf8mb4_unicode_ci',
                'prefix' => '',
                'schema' => 'public',
            ]);
        } else {
            $app['config']->set('database.connections.uploader', [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);
        }
    }

    /**
     * @return bool
     */
    protected function hasGd(): bool
    {
        return function_exists('imagecreatetruecolor');
    }

    /**
     * @param UploadedFile $file
     * @param array $data
     * @return Mediafile
     */
    protected function upload(UploadedFile $file, array $data = []): Mediafile
    {
        $this->assertTrue(Uploader::upload($data, $file), 'Upload failed: ' . json_encode(Uploader::hasErrors() ? Uploader::getErrors()->getMessages() : []));

        return Mediafile::findOrFail(Uploader::getId());
    }

    /**
     * @param string $name
     * @param string $content
     * @return UploadedFile
     */
    protected function textFile(string $name = 'notes.txt', string $content = 'Hello'): UploadedFile
    {
        // UploadedFile::fake()->createWithContent() does not exist in Laravel 6, so a temporary file is used
        $path = tempnam(sys_get_temp_dir(), 'mfu');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }
}
