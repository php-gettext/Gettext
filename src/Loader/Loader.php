<?php
declare(strict_types = 1);

namespace Gettext\Loader;

use Exception;
use Gettext\Translation;
use Gettext\Translations;

/**
 * Base class with common functions for all loaders.
 */
abstract class Loader implements LoaderInterface
{
    public function loadFile(string $filename, ?Translations $translations = null): Translations
    {
        $string = static::readFile($filename);

        return $this->loadString($string, $translations);
    }

    public function loadString(string $string, ?Translations $translations = null): Translations
    {
        return $translations ?: $this->createTranslations();
    }

    protected function createTranslations(): Translations
    {
        return Translations::create();
    }

    protected function createTranslation(?string $context, string $original, ?string $plural = null): ?Translation
    {
        $translation = Translation::create($context, $original);

        if (isset($plural)) {
            $translation->setPlural($plural);
        }

        return $translation;
    }

    /**
     * Adds the references of a "#:" comment to a translation.
     * GNU gettext surrounds the file names that contain spaces with U+2068 and U+2069.
     */
    protected static function addReferences(Translation $translation, string $references): void
    {
        // A surrounded name with its line number, or any text without spaces.
        // Both characters start with the byte E2, so only that byte needs the lookahead.
        // The possessive quantifiers (++) never retry a shorter match: without them, long lines can be very slow
        preg_match_all("/\u{2068}(?:[^\xE2]++|(?!\u{2068}|\u{2069})\xE2)++\u{2069}\S*|\S+/", $references, $values);

        foreach ($values[0] as $value) {
            if (preg_match('/^(.+)(:(\d*))?$/U', $value, $matches)) {
                $filename = preg_replace("/^\u{2068}(.+)\u{2069}$/", '$1', $matches[1]);
                $line = isset($matches[3]) ? intval($matches[3]) : null;
                $translation->getReferences()->add($filename, $line);
            }
        }
    }

    /**
     * Reads and returns the content of a file.
     */
    protected static function readFile(string $file): string
    {
        $content = @file_get_contents($file);

        if (false === $content) {
            throw new Exception("Cannot read the file '$file', probably permissions");
        }

        return $content;
    }
}
