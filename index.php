<?php

use Kirby\Cms\App;
use Kirby\Filesystem\F;

F::loadClasses([
    'Plain\FilesFromUrl\FilesFromUrlField' => __DIR__ . '/classes/FilesFromUrlField.php',
]);

App::plugin('plain/filesfromurl', [
    'api' => require __DIR__ . '/config/api.php',
    'fields' => require __DIR__ . '/config/fields.php',
]);
