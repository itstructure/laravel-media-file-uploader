<?php

namespace Itstructure\MFU\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Itstructure\MFU\Facades\Uploader;
use Itstructure\MFU\Models\Mediafile;
use Itstructure\MFU\Tests\TestCase;

/**
 * @package Itstructure\MFU\Tests\Feature
 */
class UploaderTest extends TestCase
{
    public function test_upload_text_file(): void
    {
        $mediafile = $this->upload($this->textFile(), ['title' => 'My notes', 'alt' => 'Notes']);

        $this->assertTrue(Storage::disk('local')->exists($mediafile->path));
        $this->assertSame('Hello', Storage::disk('local')->get($mediafile->path));
        $this->assertSame(0, strpos($mediafile->path, 'text/'), $mediafile->path);
        $this->assertSame('My notes', $mediafile->title);
        $this->assertSame('local', $mediafile->disk);
        $this->assertSame([], $mediafile->getThumbs());
    }

    public function test_upload_image_creates_thumbs(): void
    {
        if (!$this->hasGd()) {
            $this->markTestSkipped('GD extension is needed for images.');
        }

        $mediafile = $this->upload(UploadedFile::fake()->image('photo.jpg', 600, 400));

        $this->assertTrue(Storage::disk('local')->exists($mediafile->path));
        $this->assertSame(0, strpos($mediafile->path, 'images/'), $mediafile->path);

        $thumbs = $mediafile->getThumbs();
        $aliases = array_keys($thumbs);
        sort($aliases);
        $this->assertSame(['default', 'large', 'medium', 'small'], $aliases);
        foreach ($thumbs as $alias => $thumbPath) {
            $this->assertTrue(Storage::disk('local')->exists($thumbPath), $alias);
        }
    }

    public function test_sub_dir(): void
    {
        $mediafile = $this->upload($this->textFile(), ['sub_dir' => '/products/2024/']);

        $this->assertSame(0, strpos($mediafile->path, 'text/products/2024/'), $mediafile->path);
    }

    public function test_sub_dir_can_not_go_up(): void
    {
        $mediafile = $this->upload($this->textFile(), ['sub_dir' => '../../secret/..\\x']);

        $this->assertStringNotContainsString('..', $mediafile->path);
        $this->assertSame(0, strpos($mediafile->path, 'text/secret/x/'), $mediafile->path);
    }

    public function test_update_meta_data_and_file(): void
    {
        $mediafile = $this->upload($this->textFile('a.txt', 'First'));
        $oldPath = $mediafile->path;

        $this->assertTrue(Uploader::update($mediafile->id, ['title' => 'New title'], $this->textFile('b.txt', 'Second')));

        $mediafile = $mediafile->fresh();
        $this->assertSame('New title', $mediafile->title);
        $this->assertSame('Second', Storage::disk('local')->get($mediafile->path));
        $this->assertFalse(Storage::disk('local')->exists($oldPath));
    }

    public function test_delete_removes_files_record_and_empty_folders(): void
    {
        $mediafile = $this->upload($this->textFile());
        $firstLevelDir = dirname(dirname($mediafile->path));

        $this->assertTrue(Uploader::delete($mediafile->id));

        $this->assertNull(Mediafile::find($mediafile->id));
        $this->assertFalse(Storage::disk('local')->exists($mediafile->path));
        $this->assertSame([], Storage::disk('local')->directories($firstLevelDir));
    }

    /**
     * Two files in the same folder (the folder name is random: 4 symbols of md5, so it can repeat on a big site).
     * Deleting one file must not delete the other one.
     */
    public function test_delete_keeps_other_files_in_the_same_folder(): void
    {
        $first = $this->upload($this->textFile('a.txt', 'First'));
        $second = $this->upload($this->textFile('b.txt', 'Second'));

        // Move the second file into the folder of the first one
        $newPath = dirname($first->path) . '/' . basename($second->path);
        Storage::disk('local')->move($second->path, $newPath);
        $second->path = $newPath;
        $second->save();

        $this->assertTrue(Uploader::delete($first->id));

        $this->assertFalse(Storage::disk('local')->exists($first->path));
        $this->assertTrue(Storage::disk('local')->exists($second->path), 'The file of another record was deleted');
        $this->assertSame('Second', Storage::disk('local')->get($second->path));
    }
}
