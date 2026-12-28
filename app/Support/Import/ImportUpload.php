<?php

namespace App\Support\Import;

/**
 * A file staged for import: its stored id and the name it was uploaded with.
 */
final readonly class ImportUpload
{
    public function __construct(public string $id, public string $fileName) {}
}
