<?php

namespace Itstructure\MFU\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Storage;
use Itstructure\MFU\Models\Albums\{AlbumTyped, ImageAlbum};
use Itstructure\MFU\Models\Mediafile;
use Itstructure\MFU\Models\Owners\{OwnerAlbum, OwnerMediafile};
use Itstructure\MFU\Tests\Models\Product;
use Itstructure\MFU\Tests\TestCase;

/**
 * Linking files and albums with an owner model (README 5.3.4).
 *
 * @package Itstructure\MFU\Tests\Feature
 */
class OwnersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app['db']->connection()->getSchemaBuilder()->create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('title');
            $table->integer('price')->default(0);
            $table->timestamps();
        });
    }

    /**
     * @param Product $product
     * @param string $attribute
     * @return array
     */
    private function linkedIds(Product $product, string $attribute): array
    {
        $ids = OwnerMediafile::getMediaFiles('products', $product->id, $attribute)->pluck('id')->toArray();
        sort($ids);

        return $ids;
    }

    public function test_link_on_create(): void
    {
        $thumb = $this->upload($this->textFile('thumb.txt'));
        $image1 = $this->upload($this->textFile('1.txt'));
        $image2 = $this->upload($this->textFile('2.txt'));

        $product = new Product();
        $product->fill(['title' => 'Phone', 'thumbnail' => $thumb->id, 'image' => [$image1->id, '', $image2->id]])->save();

        $this->assertSame($thumb->id, $product->getThumbnailModel()->id);
        $this->assertSame([$image1->id, $image2->id], $this->linkedIds($product, 'image'));
    }

    public function test_refresh_on_update_from_form(): void
    {
        $thumb = $this->upload($this->textFile('thumb.txt'));
        $newThumb = $this->upload($this->textFile('new-thumb.txt'));
        $image1 = $this->upload($this->textFile('1.txt'));
        $image2 = $this->upload($this->textFile('2.txt'));

        $product = new Product();
        $product->fill(['title' => 'Phone', 'thumbnail' => $thumb->id, 'image' => [$image1->id, $image2->id]])->save();

        // The form sends the whole state: a new thumbnail and only one image
        $product = Product::findOrFail($product->id);
        $product->fill(['title' => 'Phone 2', 'thumbnail' => $newThumb->id, 'image' => [$image2->id]])->save();

        $this->assertSame($newThumb->id, $product->getThumbnailModel()->id);
        $this->assertSame([$image2->id], $this->linkedIds($product, 'image'));
    }

    /**
     * The "Clear" button of FileSetter sends an empty value, Laravel turns it into null.
     */
    public function test_clear_thumbnail_from_form(): void
    {
        $thumb = $this->upload($this->textFile('thumb.txt'));

        $product = new Product();
        $product->fill(['title' => 'Phone', 'thumbnail' => $thumb->id])->save();

        $product = Product::findOrFail($product->id);
        $product->fill(['title' => 'Phone', 'thumbnail' => null, 'image' => [null]])->save();

        $this->assertNull($product->getThumbnailModel());
    }

    /**
     * Saving a model without file fields (for example from code: a price update) must not remove its files.
     */
    public function test_save_without_file_fields_keeps_links(): void
    {
        $thumb = $this->upload($this->textFile('thumb.txt'));
        $image = $this->upload($this->textFile('1.txt'));

        $product = new Product();
        $product->fill(['title' => 'Phone', 'thumbnail' => $thumb->id, 'image' => [$image->id]])->save();

        $product = Product::findOrFail($product->id);
        $product->update(['price' => 500]);

        $this->assertNotNull($product->getThumbnailModel(), 'The thumbnail link was removed');
        $this->assertSame([$image->id], $this->linkedIds($product, 'image'));
    }

    public function test_delete_owner_removes_links_and_keeps_files(): void
    {
        $thumb = $this->upload($this->textFile('thumb.txt'));

        $product = new Product();
        $product->fill(['title' => 'Phone', 'thumbnail' => $thumb->id])->save();
        $product->delete();

        $this->assertSame(0, OwnerMediafile::query()->where('owner_name', 'products')->count());
        $this->assertNotNull(Mediafile::find($thumb->id));
        $this->assertTrue(Storage::disk('local')->exists($thumb->path));
    }

    /**
     * With setRemoveDependencies(true) files are deleted too, but not files of other owners.
     */
    public function test_delete_owner_with_dependencies(): void
    {
        $own = $this->upload($this->textFile('own.txt'));
        $shared = $this->upload($this->textFile('shared.txt'));

        $product = new Product();
        $product->fill(['title' => 'Phone', 'image' => [$own->id, $shared->id]])->save();
        $other = new Product();
        $other->fill(['title' => 'Tablet', 'image' => [$shared->id]])->save();

        $product->setRemoveDependencies(true)->delete();

        $this->assertNull(Mediafile::find($own->id));
        $this->assertFalse(Storage::disk('local')->exists($own->path));
        $this->assertNotNull(Mediafile::find($shared->id), 'A file of another owner was deleted');
    }

    public function test_album_link_and_album_files(): void
    {
        $album = ImageAlbum::create(['title' => 'Summer', 'description' => '', 'type' => AlbumTyped::ALBUM_TYPE_IMAGE]);

        $product = new Product();
        $product->fill(['title' => 'Phone', 'image_album' => [$album->id]])->save();

        $this->assertSame(1, OwnerAlbum::query()->where([
            'album_id' => $album->id, 'owner_name' => 'products', 'owner_id' => $product->id, 'owner_attribute' => 'image_album',
        ])->count());
    }
}
