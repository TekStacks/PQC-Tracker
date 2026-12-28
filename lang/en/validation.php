<?php

return [

    'uploaded' => 'The file failed to upload. Try again.',

    // Livewire validates every temporary upload under the attribute files.*, before the component sees the file.
    // The max message is keyed by type and listed before file, since a wildcard file key also matches files.0.max.file.
    'custom' => [
        'files.*' => [
            'required' => 'Choose a file to upload.',
            'max' => ['file' => 'The file is over 20 MB.'],
            'file' => 'The file failed to upload. Try again.',
        ],
    ],

];
