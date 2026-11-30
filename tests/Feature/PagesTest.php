<?php

namespace Itstructure\MFU\Tests\Feature;

use Itstructure\MFU\Models\Albums\{AlbumTyped, ImageAlbum};
use Itstructure\MFU\Tests\TestCase;

/**
 * File manager and album pages.
 *
 * @package Itstructure\MFU\Tests\Feature
 */
class PagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app['view']->addNamespace('mfutest', __DIR__ . '/../views');
        $this->app['config']->set('uploader.albums.layout', 'mfutest::layout');
        $this->app['view']->share('albumsLayout', 'mfutest::layout');
    }

    public function test_file_manager_pages(): void
    {
        $mediafile = $this->upload($this->textFile('notes.txt'), ['title' => 'My notes']);

        $this->get(route('uploader_file_list_manager'))->assertStatus(200)->assertSee('My notes');
        $this->get(route('uploader_file_upload_manager'))->assertStatus(200);
        $this->get(route('uploader_file_edit_manager', ['id' => $mediafile->id]))->assertStatus(200)->assertSee('My notes');
    }

    public function test_album_pages_and_crud(): void
    {
        $prefix = 'uploader_' . AlbumTyped::ALBUM_TYPE_IMAGE;

        $this->get(route($prefix . '_list'))->assertStatus(200);
        $this->get(route($prefix . '_create'))->assertStatus(200)->assertDontSee('name="type"', false);

        // The form does not send the type: the type of the controller is used
        $this->post(route($prefix . '_store'), ['title' => 'Summer', 'description' => 'Summer photos'])->assertStatus(302);
        $album = ImageAlbum::query()->where('title', 'Summer')->firstOrFail();
        $this->assertSame(AlbumTyped::ALBUM_TYPE_IMAGE, $album->type);

        // A type from a changed request is ignored too
        $this->post(route($prefix . '_store'), ['title' => 'Spring', 'description' => 'Spring photos', 'type' => AlbumTyped::ALBUM_TYPE_VIDEO])->assertStatus(302);
        $this->assertSame(AlbumTyped::ALBUM_TYPE_IMAGE, ImageAlbum::query()->where('title', 'Spring')->firstOrFail()->type);

        $this->get(route($prefix . '_list'))->assertStatus(200)->assertSee('Summer');
        $this->get(route($prefix . '_view', ['id' => $album->id]))->assertStatus(200)->assertSee('Summer');
        $this->get(route($prefix . '_edit', ['id' => $album->id]))->assertStatus(200)->assertDontSee('name="type"', false);

        $this->post(route($prefix . '_update', ['id' => $album->id]), ['title' => 'Winter', 'description' => 'Winter photos', 'type' => AlbumTyped::ALBUM_TYPE_VIDEO])->assertStatus(302);
        $this->assertSame('Winter', $album->fresh()->title);
        $this->assertSame(AlbumTyped::ALBUM_TYPE_IMAGE, $album->fresh()->type);

        $this->post(route($prefix . '_delete'), ['items' => [$album->id]])->assertStatus(302);
        $this->assertNull(ImageAlbum::find($album->id));
    }

    public function test_album_validation(): void
    {
        $this->post(route('uploader_' . AlbumTyped::ALBUM_TYPE_IMAGE . '_store'), ['title' => '', 'description' => ''])
            ->assertSessionHasErrors(['title', 'description']);
    }
}
