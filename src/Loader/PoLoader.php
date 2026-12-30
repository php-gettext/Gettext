<?php
declare(strict_types = 1);

namespace Gettext\Loader;

use Gettext\Translation;
use Gettext\Translations;

/**
 * Class to load a PO file.
 */
final class PoLoader extends Loader
{
    public function loadString(string $string, ?Translations $translations = null): Translations
    {
        $translations = parent::loadString($string, $translations);

        $lines = explode("\n", $string);
        $line = current($lines);
        $translation = $this->createTranslation(null, '');
        $hasMsgstr = false;
        $checkedComments = false;

        while ($line !== false) {
            $line = trim($line);
            $nextLine = next($lines);

            // Treat empty comments as empty lines https://github.com/php-gettext/Gettext/pull/296
            // but only after an entry: before it, `#` is part of its comments (the header
            // description is followed by one)
            if ($line === '#') {
                if (self::isEmpty($translation)) {
                    $line = $nextLine;
                    continue;
                }
                $line = '';
            }

            //Multiline
            //The next line can start with #~ (disabled), #| (previous string) or #~| (both)
            while (substr($line, -1, 1) === '"'
                && $nextLine !== false
                && preg_match('/^(?:(?:#~|#\||#~\||#~ #\|)\s+)?"/', trim($nextLine), $matches)
            ) {
                $line = substr($line, 0, -1).substr(trim($nextLine), strlen($matches[0]));
                $nextLine = next($lines);
            }

            //End of translation
            if ($line === '') {
                if (!self::isEmpty($translation)) {
                    $translations->add($translation);
                }

                $translation = $this->createTranslation(null, '');
                $hasMsgstr = false;
                $checkedComments = false;
                $line = $nextLine;
                continue;
            }

            $splitLine = preg_split('/\s+/', $line, 2);
            $key = $splitLine[0];
            $data = $splitLine[1] ?? '';

            $disabled = $key === '#~' || $key === '#~|';

            if ($key === '#~') {
                $splitLine = preg_split('/\s+/', $data, 2);
                $key = $splitLine[0];
                $data = $splitLine[1] ?? '';
            } elseif ($key === '#~|') { // GNU gettext writes the previous strings of a disabled entry like this
                $key = '#|';
            }

            $isComment = strpos($key, '#') === 0;
            if ($hasMsgstr && ($key === 'msgid' || $key === 'msgctxt'
                || ($isComment && !$checkedComments && self::commentsPrecedeEntry($lines, key($lines))))
            ) {
                if (!self::isEmpty($translation)) {
                    $translations->add($translation);
                }

                $translation = $this->createTranslation(null, '');
                $hasMsgstr = false;
            }

            // Only look ahead once per run of comments.
            $checkedComments = $hasMsgstr && $isComment;

            if ($disabled) {
                $translation->disable();
            }

            if ($key === '#|') {
                $splitLine = preg_split('/\s+/', $data, 2);
                $key = '#| '.$splitLine[0];
                $data = $splitLine[1] ?? '';
            }

            if ($data === '') {
                $line = $nextLine;
                continue;
            }

            if ($key === 'msgstr' || strpos($key, 'msgstr[') === 0) {
                $hasMsgstr = true;
            }

            switch ($key) {
                case '#':
                    $translation->getComments()->add($data);
                    break;
                case '#.':
                    $translation->getExtractedComments()->add($data);
                    break;
                case '#,':
                    foreach (array_map('trim', explode(',', trim($data))) as $value) {
                        $translation->getFlags()->add($value);
                    }
                    break;
                case '#:':
                    foreach (preg_split('/\s+/', trim($data)) as $value) {
                        if (preg_match('/^(.+)(:(\d*))?$/U', $value, $matches)) {
                            $line = isset($matches[3]) ? intval($matches[3]) : null;
                            $translation->getReferences()->add($matches[1], $line);
                        }
                    }
                    break;
                case '#| msgctxt':
                    $translation->setPreviousContext(self::decode($data));
                    break;
                case '#| msgid':
                    $translation->setPreviousOriginal(self::decode($data));
                    break;
                case '#| msgid_plural':
                    $translation->setPreviousPlural(self::decode($data));
                    break;
                case 'msgctxt':
                    $translation = $translation->withContext(self::decode($data));
                    break;
                case 'msgid':
                    $translation = $translation->withOriginal(self::decode($data));
                    break;
                case 'msgid_plural':
                    $translation->setPlural(self::decode($data));
                    break;
                case 'msgstr':
                case 'msgstr[0]':
                    $translation->translate(self::decode($data));
                    break;
                case 'msgstr[1]':
                    $translation->translatePlural(self::decode($data));
                    break;
                default:
                    if (strpos($key, 'msgstr[') === 0) {
                        $p = $translation->getPluralTranslations();
                        $p[] = self::decode($data);

                        $translation->translatePlural(...$p);
                        break;
                    }
                    break;
            }

            $line = $nextLine;
        }

        if (!self::isEmpty($translation)) {
            $translations->add($translation);
        }

        //Headers
        $translation = $translations->find(null, '');

        if (!$translation) {
            return $translations;
        }

        $translations->remove($translation);

        $description = $translation->getComments()->toArray();

        if (!empty($description)) {
            $translations->setDescription(implode("\n", $description));
        }

        $flags = $translation->getFlags()->toArray();

        if (!empty($flags)) {
            $translations->getFlags()->add(...$flags);
        }

        $headers = $translations->getHeaders();

        foreach (self::parseHeaders($translation->getTranslation()) as $name => $value) {
            $headers->set($name, $value);
        }

        return $translations;
    }

    private static function commentsPrecedeEntry(array $lines, ?int $index): bool
    {
        for (; $index !== null && isset($lines[$index]); ++$index) {
            $line = trim($lines[$index]);
            if ($line === '#') {
                break;
            }

            $line = preg_replace('/^#~(?:\s+|$)/', '', $line);
            if (strpos($line, '#') !== 0) {
                return preg_match('/^(?:msgid|msgctxt)(?:\s|$)/', $line) === 1;
            }
        }

        return false;
    }

    private static function parseHeaders(?string $string): array
    {
        if (empty($string)) {
            return [];
        }

        $headers = [];
        $lines = explode("\n", $string);
        $name = null;

        foreach ($lines as $line) {
            if ($line === '') {
                continue;
            }

            // Checks if it is a header definition line.
            // Useful for distinguishing between header definitions and possible continuations of a header entry.
            if (preg_match('/^[\w-]+:/', $line)) {
                $pieces = array_map('trim', explode(':', $line, 2));
                [$name, $value] = $pieces;

                $headers[$name] = $value;
                continue;
            }

            $value = $headers[$name] ?? '';
            $headers[$name] = $value.$line;
        }

        return $headers;
    }

    /**
     * Convert a string from its PO representation.
     */
    public static function decode(string $value): string
    {
        if (!$value) {
            return '';
        }

        if ($value[0] === '"') {
            $value = substr($value, 1, -1);
        }

        return strtr(
            $value,
            [
                '\\\\' => '\\',
                '\\a' => "\x07",
                '\\b' => "\x08",
                '\\t' => "\t",
                '\\n' => "\n",
                '\\v' => "\x0b",
                '\\f' => "\x0c",
                '\\r' => "\r",
                '\\"' => '"',
            ]
        );
    }

    private static function isEmpty(Translation $translation): bool
    {
        if ($translation->getOriginal() !== '') {
            return false;
        }

        return !$translation->isTranslated();
    }
}
