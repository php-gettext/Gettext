<?php
declare(strict_types = 1);

namespace Gettext\Tests;

use Gettext\Loader\Loader;
use Gettext\Loader\PoLoader;

class PoLoaderTest extends BasePoLoaderTestCase
{
    protected function createPoLoader(): Loader
    {
        return new PoLoader();
    }

    /**
     * @dataProvider stringDecodeProvider
     * @param mixed $source
     * @param mixed $decoded
     */
    public function testStringDecode($source, $decoded): void
    {
        $this->assertSame($decoded, PoLoader::decode($source));
    }

    public function testMultilinePreviousStrings(): void
    {
        $po = <<<'EOT'
#, fuzzy
#| msgid ""
#| "Hello\n"
#| "World"
msgid "Hello, World"
msgstr "Hallo Welt"

#~| msgid ""
#~| "Good\n"
#~| "bye"
#~ msgid "Goodbye"
#~ msgstr "Tschüss"
EOT;
        $translations = $this->createPoLoader()->loadString($po);

        $translation = $translations->find(null, 'Hello, World');
        $this->assertSame("Hello\nWorld", $translation->getPreviousOriginal());
        $this->assertSame('Hallo Welt', $translation->getTranslation());
        $this->assertFalse($translation->isDisabled());

        $translation = $translations->find(null, 'Goodbye');
        $this->assertSame("Good\nbye", $translation->getPreviousOriginal());
        $this->assertTrue($translation->isDisabled());
    }

    public function testCommentBetweenPluralTranslations(): void
    {
        $po = <<<'EOT'
msgid "file"
msgid_plural "files"
msgstr[0] "archivo"
# Keep the plural forms together
msgstr[1] "archivos"
EOT;
        $translation = $this->createPoLoader()->loadString($po)->find(null, 'file');

        $this->assertSame('archivo', $translation->getTranslation());
        $this->assertSame(['archivos'], $translation->getPluralTranslations());
        $this->assertSame(['Keep the plural forms together'], $translation->getComments()->toArray());
    }

    public function testTrailingCommentsAndFlags(): void
    {
        $po = <<<'EOT'
msgid "one"
msgstr "uno"
# Before a blank line
#, fuzzy

msgid "two"
msgstr "dos"
#, php-format
# At the end of the file
EOT;
        $translations = $this->createPoLoader()->loadString($po);
        $one = $translations->find(null, 'one');
        $two = $translations->find(null, 'two');

        $this->assertSame(['Before a blank line'], $one->getComments()->toArray());
        $this->assertSame(['fuzzy'], $one->getFlags()->toArray());
        $this->assertSame(['At the end of the file'], $two->getComments()->toArray());
        $this->assertSame(['php-format'], $two->getFlags()->toArray());
    }

    public function testAdjacentEntryWithPreviousOriginal(): void
    {
        $po = <<<'EOT'
msgid "one"
msgstr "uno"
#| msgid "old "
#| "two"
#~ msgctxt "menu"
#~ msgid "two"
#~ msgstr "dos"
EOT;
        $translations = $this->createPoLoader()->loadString($po);

        $this->assertCount(2, $translations);
        $one = $translations->find(null, 'one');
        $two = $translations->find('menu', 'two');
        $this->assertNull($one->getPreviousOriginal());
        $this->assertFalse($one->isDisabled());
        $this->assertSame('old two', $two->getPreviousOriginal());
        $this->assertTrue($two->isDisabled());
    }

    public function testAdjacentDisabledEntryWithPreviousOriginal(): void
    {
        $po = <<<'EOT'
msgid "one"
msgstr "uno"
#~| msgid "old two"
#~ msgid "two"
#~ msgstr "dos"
EOT;
        $translations = $this->createPoLoader()->loadString($po);

        $this->assertCount(2, $translations);
        $one = $translations->find(null, 'one');
        $two = $translations->find(null, 'two');
        $this->assertFalse($one->isDisabled());
        $this->assertNull($one->getPreviousOriginal());
        $this->assertTrue($two->isDisabled());
        $this->assertSame('old two', $two->getPreviousOriginal());
    }

    public function testCommentsBeforeEmptyComment(): void
    {
        $po = <<<'EOT'
# German translation for myapp.
# Copyright (C) 2024 Example Inc.
#
#, fuzzy
msgid ""
msgstr ""
"Language: de\n"

msgid "Hello"
msgstr "Hallo"
#
# Reviewed by Max
#
#: src/home.php:12
msgid "Bye"
msgstr "Tschüss"
EOT;
        $translations = $this->createPoLoader()->loadString($po);

        $this->assertSame(
            "German translation for myapp.\nCopyright (C) 2024 Example Inc.",
            $translations->getDescription()
        );
        $this->assertTrue($translations->getFlags()->has('fuzzy'));
        $this->assertSame('Hallo', $translations->find(null, 'Hello')->getTranslation());
        $this->assertSame(['Reviewed by Max'], $translations->find(null, 'Bye')->getComments()->toArray());
    }
}
