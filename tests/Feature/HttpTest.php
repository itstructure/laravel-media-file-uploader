<?php

namespace Itstructure\MFU\Tests\Feature;

use Itstructure\MFU\Models\Mediafile;
use Itstructure\MFU\Tests\TestCase;

/**
 * @package Itstructure\MFU\Tests\Feature
 */
class HttpTest extends TestCase
{
    public function test_upload_by_route(): void
    {
        $response = $this->post(route('uploader_file_upload'), [
            'data' => ['title' => 'From route'],
            'file' => $this->textFile(),
        ]);

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame('From route', Mediafile::findOrFail($response->json('id'))->title);
    }

    public function test_error_text_is_hidden_without_debug(): void
    {
        $this->app['config']->set('app.debug', false);

        // Not existing file: an internal error happens
        $response = $this->post(route('uploader_file_update'), ['id' => 999999, 'data' => []]);

        $response->assertStatus(400);
        $this->assertStringNotContainsString('Mediafile', $response->getContent());
        $this->assertStringNotContainsString('null given', $response->getContent());
    }

    public function test_download(): void
    {
        $mediafile = $this->upload($this->textFile('notes.txt', 'Hello'));

        $response = $this->get(route('uploader_file_download', ['id' => $mediafile->id]));
        $response->assertStatus(200);
        $this->assertSame('Hello', $response->streamedContent());

        $this->get(route('uploader_file_download', ['id' => 999999]))->assertStatus(404);
    }
}
