<?php

namespace App\Services\Courses;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;

/** Validates summit-course documents. Errors come back as path => messages, e.g. "sections[2].items[1].title" => [...]. */
class CourseSchema
{
    public const FORMAT = 'summit-course';

    public const VERSION = '1.0.0';

    /** @return array<string, list<string>> empty when the document is valid */
    public function validate(mixed $document): array
    {
        if (! is_array($document)) {
            return ['(document)' => ['The file is not a JSON object.']];
        }

        if (($document['format'] ?? null) !== self::FORMAT) {
            return ['format' => ['This is not a Summit course export (format must be "'.self::FORMAT.'").']];
        }

        $major = (int) explode('.', (string) ($document['schema_version'] ?? '0'))[0];
        if ($major !== 1) {
            return ['schema_version' => ['Schema version '.($document['schema_version'] ?? '?').' is not supported by this portal (supports 1.x).']];
        }

        $validator = new Validator;
        $data = json_decode(json_encode($document));
        $result = $validator->validate($data, json_decode(file_get_contents(database_path('schemas/summit-course.v1.json'))));

        if ($result->isValid()) {
            return [];
        }

        $errors = [];
        foreach ((new ErrorFormatter)->formatKeyed($result->error()) as $pointer => $messages) {
            $errors[$this->path((string) $pointer)] = array_values((array) $messages);
        }

        return $errors;
    }

    /** "/sections/2/items/1/title" => "sections[2].items[1].title" */
    private function path(string $pointer): string
    {
        $path = '';
        foreach (array_filter(explode('/', $pointer), fn ($p) => $p !== '') as $part) {
            $path .= ctype_digit($part) ? "[{$part}]" : ($path === '' ? $part : ".{$part}");
        }

        return $path === '' ? '(document)' : $path;
    }
}
