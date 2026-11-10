<?php

namespace Plain\FilesFromUrl;

/**
 * @package   Files From Url
 * @author    Roman Gsponer <kirby@plain-solutions.net>
 * @link      https://github.com/plain-solutions-gmbh/
 * @copyright Roman Gsponer
 * @license   MIT
 */

use Kirby\Cms\File;
use Kirby\Exception\Exception;
use Kirby\Filesystem\F;
use Kirby\Form\Field\FilePickerField;
use Kirby\Toolkit\I18n;
use Kirby\Toolkit\Str;
use Kirby\Toolkit\V;
use Kirby\Uuid\Uuid;

/**
 * Extends the core filepicker field (`type: files`)
 * with an upload from a remote url
 */
class FilesFromUrlField extends FilePickerField
{
    public function api(): array
    {
        $field  = $this;
        $routes = [];

        foreach (parent::api() as $route) {
            // replace the core upload to write the uuid into the content files
            if (($route['pattern'] ?? null) === 'upload') {
                $route['action'] = function () use ($field) {
                    return $field->upload(
                        $this,
                        $field->uploads(),
                        fn (File $file) => $field->toItem($field->writeUuidMetadata($file))
                    );
                };
            }

            $routes[] = $route;
        }

        $routes[] = [
            'pattern' => 'uploadfromurl',
            'method'  => 'GET',
            'action'  => function () use ($field) {
                return $field->uploadFromUrl((string)$this->requestQuery('url'));
            }
        ];

        return $routes;
    }

    /**
     * Downloads the file from the given url and
     * creates it in the upload parent of the field
     */
    public function uploadFromUrl(string $url): array
    {
        $params = $this->uploads();

        if ($params === false) {
            throw new Exception(
                message: 'Uploads are disabled for this field'
            );
        }

        $parent = $this->uploadParent($params['parent'] ?? null);

        // Validate the Url
        if (V::url($url) === false) {
            throw new Exception(I18n::translate('error.validation.url'));
        }

        // Try to get the filename
        $path      = parse_url($url, PHP_URL_PATH) ?? '';
        $filename  = pathinfo($path, PATHINFO_FILENAME) ?: Str::random(8);
        $temp_file = sys_get_temp_dir() . '/' . $filename;

        // Get data
        try {
            F::write($temp_file, file_get_contents($url));
        } catch (\Throwable $th) {
            throw new Exception(Str::after($th->getMessage(), ': '));
        }

        // Set file extension
        $mime      = F::mime($temp_file);
        $filename .= '.' . F::mimeToExtension($mime);

        $file = $parent->createFile([
            'source'   => $temp_file,
            'template' => $params['template'] ?? null,
            'filename' => $filename,
            'content'  => [
                'uuid' => Uuid::generate()
            ]
        ], true);

        if ($file instanceof File === false) {
            throw new Exception(
                message: 'The file could not be uploaded'
            );
        }

        return $this->toItem($this->writeUuidMetadata($file));
    }

    /**
     * Makes sure the content file of every language
     * contains the uuid of the file
     */
    public function writeUuidMetadata(File $file): File
    {
        $app       = $this->kirby();
        $uuid      = $file->content('default')->get('uuid')->value() ?: Uuid::generate();
        $extension = $app->contentExtension();

        $write = function (string $path) use ($uuid) {
            if (F::exists($path) === false) {
                F::write($path, 'Uuid: ' . $uuid);
            }
        };

        if ($app->multilang() === true) {
            foreach ($app->languages() as $language) {
                $write($file->root() . '.' . $language->code() . '.' . $extension);
            }
        } else {
            $write($file->root() . '.' . $extension);
        }

        return $file->parent()->file($file->filename()) ?? $file;
    }
}
