<?php

namespace Itstructure\MFU\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Itstructure\MFU\Behaviors\Owner\{BehaviorMediafile, BehaviorAlbum};
use Itstructure\MFU\Interfaces\BeingOwnerInterface;
use Itstructure\MFU\Models\Albums\AlbumTyped;
use Itstructure\MFU\Processors\SaveProcessor;
use Itstructure\MFU\Traits\{OwnerBehavior, Thumbnailable};

/**
 * Test owner model, made exactly as described in README (5.3.4).
 *
 * @package Itstructure\MFU\Tests\Models
 */
class Product extends Model implements BeingOwnerInterface
{
    use Thumbnailable, OwnerBehavior;

    protected $table = 'products';

    protected $fillable = ['title', 'price'];

    public function getItsName(): string
    {
        return $this->getTable();
    }

    public function getPrimaryKey()
    {
        return $this->getKey();
    }

    public static function getBehaviorMadiafileAttributes(): array
    {
        return [SaveProcessor::FILE_TYPE_THUMB, SaveProcessor::FILE_TYPE_IMAGE];
    }

    public static function getBehaviorAlbumAttributes(): array
    {
        return [AlbumTyped::ALBUM_TYPE_IMAGE];
    }

    public static function getBehaviorAttributes(): array
    {
        return array_merge(static::getBehaviorMadiafileAttributes(), static::getBehaviorAlbumAttributes());
    }

    protected static function booted(): void
    {
        $behaviorMediafile = BehaviorMediafile::getInstance(static::getBehaviorMadiafileAttributes());
        $behaviorAlbum = BehaviorAlbum::getInstance(static::getBehaviorAlbumAttributes());

        static::saved(function (Model $ownerModel) use ($behaviorMediafile, $behaviorAlbum) {
            if ($ownerModel->wasRecentlyCreated) {
                $behaviorMediafile->link($ownerModel);
                $behaviorAlbum->link($ownerModel);
            } else {
                $behaviorMediafile->refresh($ownerModel);
                $behaviorAlbum->refresh($ownerModel);
            }
        });

        static::deleted(function (Model $ownerModel) use ($behaviorMediafile, $behaviorAlbum) {
            $behaviorMediafile->clear($ownerModel);
            $behaviorAlbum->clear($ownerModel);
        });
    }
}
