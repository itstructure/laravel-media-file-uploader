<?php

namespace Itstructure\MFU\Processors;

use Illuminate\Support\Facades\Storage;

/**
 * Class DeleteProcessor
 * @package Itstructure\MFU\Processors
 * @author Andrey Girnik <girnikandrey@gmail.com>
 */
class DeleteProcessor extends BaseProcessor
{
    /********************** PROCESS INTERNAL METHODS *********************/
    protected function setProcessParams(): void
    {
        $this->currentDisk = $this->mediafileModel->getDisk();
        $this->processDirectory = pathinfo($this->mediafileModel->getPath())['dirname'];
    }

    protected function process(): bool
    {
        // Only the files of this record: the original and all its thumbs.
        // Files of other records can be in the same folder, so the folder is not deleted as a whole.
        Storage::disk($this->currentDisk)->delete(
            array_merge([$this->mediafileModel->getPath()], array_values($this->mediafileModel->getThumbs()))
        );

        // Then the folder of the file and its parent folder, if they are empty now.
        $this->deleteDirectoryIfEmpty($this->processDirectory);
        $this->deleteDirectoryIfEmpty(substr($this->processDirectory, 0, -(SaveProcessor::DIR_LENGTH_SECOND + 1)));

        $deleted = $this->mediafileModel->delete();

        if (empty($deleted)) {
            throw new \Exception('Error delete file data from database.');
        }

        return $deleted;
    }

    protected function afterProcess(): void
    {
        return;
    }
}
