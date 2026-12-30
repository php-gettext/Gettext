<?php
declare(strict_types = 1);

namespace Gettext\Tests;

use Gettext\Loader\Loader;
use Gettext\Translation;
use PHPUnit\Framework\TestCase;

abstract class BasePoLoaderTestCase extends TestCase
{
    abstract protected function createPoLoader(): Loader;

    public function testPoLoader(): void
    {
        $loader = $this->createPoLoader();
        $translations = $loader->loadFile(__DIR__.'/assets/translations.po');

        $description = $translations->getDescription();
        $this->assertSame(
            <<<'EOT'
SOME DESCRIPTIVE TITLE
Copyright (C) YEAR Free Software Foundation, Inc.
This file is distributed under the same license as the PACKAGE package.
FIRST AUTHOR <EMAIL@ADDRESS>, YEAR.
EOT
            ,
            $description
        );

        $this->assertSame(['fuzzy'], $translations->getFlags()->toArray());

        $this->assertCount(14, $translations);

        $array = $translations->getTranslations();

        $this->translation1(array_shift($array));
        $this->translation2(array_shift($array));
        $this->translation3(array_shift($array));
        $this->translation4(array_shift($array));
        $this->translation5(array_shift($array));
        $this->translation6(array_shift($array));
        $this->translation7(array_shift($array));
        $this->translation8(array_shift($array));
        $this->translation9(array_shift($array));
        $this->translation10(array_shift($array));
        $this->translation11(array_shift($array));
        $this->translation12(array_shift($array));
        $this->translation13(array_shift($array));
        $this->translation14(array_shift($array));

        $headers = $translations->getHeaders()->toArray();

        $this->assertCount(12, $headers);

        $this->assertSame('text/plain; charset=UTF-8', $headers['Content-Type']);
        $this->assertSame('8bit', $headers['Content-Transfer-Encoding']);
        $this->assertSame('', $headers['POT-Creation-Date']);
        $this->assertSame('', $headers['PO-Revision-Date']);
        $this->assertSame('', $headers['Last-Translator']);
        $this->assertSame('', $headers['Language-Team']);
        $this->assertSame('1.0', $headers['MIME-Version']);
        $this->assertSame('bs', $headers['Language']);
        $this->assertSame(
            'nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);',
            $headers['Plural-Forms']
        );
        $this->assertSame('Poedit 1.6.5', $headers['X-Generator']);
        $this->assertSame('gettext generator test', $headers['Project-Id-Version']);
        $this->assertSame('testingdomain', $headers['X-Domain']);

        $this->assertSame('testingdomain', $translations->getDomain());
        $this->assertSame('bs', $translations->getLanguage());
    }

    private function translation1(Translation $translation): void
    {
        $this->assertSame(
            'Ensure this value has at least %(limit_value)d character (it has %sd).',
            $translation->getOriginal()
        );
        $this->assertSame(
            'Ensure this value has at least %(limit_value)d characters (it has %sd).',
            $translation->getPlural()
        );
        $this->assertSame('', $translation->getTranslation());
        $this->assertSame(['', ''], $translation->getPluralTranslations());
    }

    private function translation2(Translation $translation): void
    {
        $this->assertSame(
            'Ensure this value has at most %(limit_value)d character (it has %sd).',
            $translation->getOriginal()
        );
        $this->assertSame(
            'Ensure this value has at most %(limit_value)d characters (it has %sd).',
            $translation->getPlural()
        );
        $this->assertSame('', $translation->getTranslation());
        $this->assertSame(['', ''], $translation->getPluralTranslations());
    }

    private function translation3(Translation $translation): void
    {
        $this->assertSame('%ss must be unique for %ss %ss.', $translation->getOriginal());
        $this->assertNull($translation->getPlural());
        $this->assertSame('%ss mora da bude jedinstven za %ss %ss.', $translation->getTranslation());
        $this->assertCount(0, $translation->getPluralTranslations());
    }

    private function translation4(Translation $translation): void
    {
        $this->assertSame('and', $translation->getOriginal());
        $this->assertNull($translation->getPlural());
        $this->assertSame('i', $translation->getTranslation());
        $this->assertCount(0, $translation->getPluralTranslations());
        $this->assertSame(['c-format'], $translation->getFlags()->toArray());
    }

    private function translation5(Translation $translation): void
    {
        $this->assertSame('Value %sr is not a valid choice.', $translation->getOriginal());
        $this->assertNull($translation->getPlural());
        $this->assertSame('', $translation->getTranslation());
        $this->assertCount(0, $translation->getPluralTranslations());
        $this->assertSame(['This is a extracted comment'], $translation->getExtractedComments()->toArray());
    }

    private function translation6(Translation $translation): void
    {
        $this->assertSame('This field cannot be null.', $translation->getOriginal());
        $this->assertNull($translation->getPlural());
        $this->assertSame('Ovo polje ne može ostati prazno.', $translation->getTranslation());
        $this->assertCount(0, $translation->getPluralTranslations());
        $this->assertCount(1, $translation->getReferences());
        $this->assertSame(['C:/Users/Me/Documents/foo2.php' => [1]], $translation->getReferences()->toArray());
    }

    private function translation7(Translation $translation): void
    {
        $this->assertSame('This field cannot be blank.', $translation->getOriginal());
        $this->assertNull($translation->getPlural());
        $this->assertSame('Ovo polje ne može biti prazno.', $translation->getTranslation());
        $this->assertCount(0, $translation->getPluralTranslations());
        $this->assertCount(1, $translation->getReferences());
        $this->assertSame(['C:/Users/Me/Documents/foo1.php' => []], $translation->getReferences()->toArray());
    }

    private function translation8(Translation $translation): void
    {
        $this->assertSame('Field of type: %ss', $translation->getOriginal());
        $this->assertNull($translation->getPlural());
        $this->assertSame('Polje tipa: %ss', $translation->getTranslation());
        $this->assertCount(0, $translation->getPluralTranslations());
        $this->assertCount(2, $translation->getReferences());
        $this->assertSame(
            [
                'attributes/address/composer.php' => [8],
                'attributes/address/form.php' => [7],
            ],
            $translation->getReferences()->toArray()
        );
    }

    private function translation9(Translation $translation): void
    {
        $this->assertSame('Integer', $translation->getOriginal());
        $this->assertNull($translation->getPlural());
        $this->assertSame('Cijeo broj', $translation->getTranslation());
        $this->assertCount(0, $translation->getPluralTranslations());
        $this->assertCount(0, $translation->getReferences());
        $this->assertCount(1, $translation->getComments());
        $this->assertSame(['a simple line comment is above'], $translation->getComments()->toArray());
    }

    private function translation10(Translation $translation): void
    {
        $this->assertSame('{test1}', $translation->getOriginal());
        $this->assertNull($translation->getPlural());
        $this->assertSame("test1\n<div>\n test2\n</div>\ntest3", $translation->getTranslation());
        $this->assertCount(0, $translation->getPluralTranslations());
        $this->assertCount(0, $translation->getComments());
        $this->assertCount(3, $translation->getReferences());
        $this->assertSame(
            [
                '/var/www/test/test.php' => [96, 97],
                '/var/www/test/test2.php' => [98],
            ],
            $translation->getReferences()->toArray()
        );
    }

    private function translation11(Translation $translation): void
    {
        $this->assertSame('{test2}', $translation->getOriginal());
        $this->assertNull($translation->getPlural());
        $this->assertSame("test1\n<div>\n test2\n</div>\ntest3", $translation->getTranslation());
        $this->assertCount(0, $translation->getPluralTranslations());
        $this->assertCount(0, $translation->getComments());
        $this->assertCount(1, $translation->getReferences());
        $this->assertSame(
            ['/var/www/test/test.php' => [96]],
            $translation->getReferences()->toArray()
        );
    }

    private function translation12(Translation $translation): void
    {
        $this->assertSame('Multibyte test', $translation->getOriginal());
        $this->assertNull($translation->getPlural());
        $this->assertSame('日本人は日本で話される言語です！', $translation->getTranslation());
        $this->assertCount(0, $translation->getPluralTranslations());
        $this->assertCount(0, $translation->getComments());
        $this->assertCount(0, $translation->getReferences());
    }

    private function translation13(Translation $translation): void
    {
        $this->assertSame('Tabulation test', $translation->getOriginal());
        $this->assertNull($translation->getPlural());
        $this->assertSame("FIELD\tFIELD", $translation->getTranslation());
        $this->assertCount(0, $translation->getPluralTranslations());
        $this->assertCount(0, $translation->getComments());
        $this->assertCount(0, $translation->getReferences());
    }

    private function translation14(Translation $translation): void
    {
        $this->assertSame('%s has been added to your cart.', $translation->getOriginal());
        $this->assertSame('%s have been added to your cart.', $translation->getPlural());
        $this->assertSame('%s has been added to your cart.', $translation->getTranslation());
        $this->assertSame(['%s have been added to your cart.'], $translation->getPluralTranslations());
        $this->assertCount(1, $translation->getComments());
        $this->assertCount(0, $translation->getReferences());
    }

    public function stringDecodeProvider()
    {
        return [
            ['"test"', 'test'],
            ['"\'test\'"', "'test'"],
            ['"Special chars: \\n \\t \\\\ "', "Special chars: \n \t \\ "],
            ['"Newline\nSlash and n\\\\nend"', "Newline\nSlash and n\\nend"],
            ['"Quoted \\"string\\" with %s"', 'Quoted "string" with %s'],
            ['"\\\\x07 - aka \\\\a: \\a"', "\\x07 - aka \\a: \x07"],
            ['"\\\\x08 - aka \\\\b: \\b"', "\\x08 - aka \\b: \x08"],
            ['"\\\\x09 - aka \\\\t: \\t"', "\\x09 - aka \\t: \t"],
            ['"\\\\x0a - aka \\\\n: \\n "', "\\x0a - aka \\n: \n "],
            ['"\\\\x0b - aka \\\\v: \\v"', "\\x0b - aka \\v: \x0b"],
            ['"\\\\x0c - aka \\\\f: \\f"', "\\x0c - aka \\f: \x0c"],
            ['"\\\\x0d - aka \\\\r: \\r "', "\\x0d - aka \\r: \r "],
            ['"\\\\x22 - aka \\": \\""', '\x22 - aka ": "'],
            ['"\\\\x5c - aka \\\\: \\\\"', '\\x5c - aka \\: \\'],
        ];
    }

    /**
     * @dataProvider stringDecodeProvider
     */
    public function testStringDecode(string $source, string $decoded): void
    {
        $po = <<<EOT
msgid "source"
msgstr {$source}
EOT;
        $translations = $this->createPoLoader()->loadString($po);
        $this->assertSame($decoded, $translations->find(null, 'source')->getTranslation());
    }

    public function testMultilineDisabledTranslations(): void
    {
        $po = <<<'EOT'
#~ msgid "Last agent hours-description"
#~ msgstr ""
#~ "How many hours in the past can system look at finding the last agent? "
#~ "This parameter is only used if 'Call Last Agent' is set to 'YES'."
EOT;
        $loader = $this->createPoLoader();
        $translations = $loader->loadString($po);
        $translation = $translations->find(null, 'Last agent hours-description');

        $this->assertTrue($translation->isDisabled());
        $this->assertEquals(
            "How many hours in the past can system look at finding the last agent? This parameter is only used if 'Call Last Agent' is set to 'YES'.",
            $translation->getTranslation()
        );
    }

    public function referencesProvider(): array
    {
        return [
            ["\u{2068}My Theme/header.php\u{2069}:12", ['My Theme/header.php' => [12]]],
            ["\u{2068}My Theme/header.php\u{2069}", ['My Theme/header.php' => []]],
            ["\u{2068}C:/My Theme/a.php\u{2069}:10\r", ['C:/My Theme/a.php' => [10]]],
            [
                "a.php:1 \u{2068}b c.php\u{2069}:2 \u{2068}b c.php\u{2069}:3 \u{2068}d  e.php\u{2069} f.php",
                ['a.php' => [1], 'b c.php' => [2, 3], 'd  e.php' => [], 'f.php' => []],
            ],
            ["\u{2068}€ “b”.php\u{2069}:1", ['€ “b”.php' => [1]]],
            // Not closed
            ["\u{2068}a b.php:1 c.php:2", ["\u{2068}a" => [], 'b.php' => [1], 'c.php' => [2]]],
            [
                "\u{2068}a.php:1 c.php:2 \u{2068}d e.php\u{2069}:3",
                ["\u{2068}a.php" => [1], 'c.php' => [2], 'd e.php' => [3]],
            ],
            // Empty
            [
                "\u{2068}\u{2069}:3 c.php:2 \u{2068}d e.php\u{2069}:4",
                ["\u{2068}\u{2069}" => [3], 'c.php' => [2], 'd e.php' => [4]],
            ],
        ];
    }

    /**
     * @dataProvider referencesProvider
     */
    public function testReferencesWithSpaces(string $references, array $expected): void
    {
        $po = "#: $references\nmsgid \"one\"\nmsgstr \"uno\"\n";
        $translation = $this->createPoLoader()->loadString($po)->find(null, 'one');

        $this->assertSame($expected, $translation->getReferences()->toArray());
    }

    public function testLongReferences(): void
    {
        $name = str_repeat('a b.', 25000);
        $this->testReferencesWithSpaces("\u{2068}$name\u{2069}:3 c.php:4", [$name => [3], 'c.php' => [4]]);

        // The limit is very high on purpose: this takes much less than a second unless the time is quadratic
        $start = microtime(true);
        $this->testReferencesWithSpaces(str_repeat("\u{2068}a ", 100000).'c.php:4', ["\u{2068}a" => [], 'c.php' => [4]]);
        $this->assertLessThan(10, microtime(true) - $start);
    }

    public function testZeroStrings(): void
    {
        $po = <<<'EOT'
msgid ""
msgstr ""
"Language: gl\n"

msgid "0"
msgstr ""

msgctxt "start of week"
msgid "1"
msgstr "0"

msgctxt "0"
msgid "Zero context"
msgstr "Translated"
EOT;
        $translations = $this->createPoLoader()->loadString($po);

        $this->assertCount(3, $translations);

        $translation = $translations->find(null, '0');
        $this->assertNotNull($translation);
        $this->assertFalse($translation->isTranslated());

        $translation = $translations->find('start of week', '1');
        $this->assertNotNull($translation);
        $this->assertSame('0', $translation->getTranslation());

        $this->assertNotNull($translations->find('0', 'Zero context'));
    }

    public function testPreviousTranslation(): void
    {
        $po = '#| msgctxt "previous ctx"
        #| msgid "previous original"
        #| msgid_plural "previous plural"
        msgctxt "ctx"
        msgid "original"
        msgid_plural "plural"
        msgstr[0] "translation"';
        $translations = $this->createPoLoader()->loadString($po);

        $translation = $translations->find('ctx', 'original');
        $this->assertNotNull($translation);
        $this->assertEquals($translation->getContext(), 'ctx');
        $this->assertEquals($translation->getOriginal(), 'original');
        $this->assertEquals($translation->getPlural(), 'plural');
        $this->assertEquals($translation->getTranslation(), 'translation');

        $this->assertEquals($translation->getPreviousContext(), 'previous ctx');
        $this->assertEquals($translation->getPreviousOriginal(), 'previous original');
        $this->assertEquals($translation->getPreviousPlural(), 'previous plural');
    }

    public function testDisabledWithPreviousTranslation(): void
    {
        $po = '#~ #| msgctxt "previous ctx"
        #~ #| msgid "previous original"
        #~ #| msgid_plural "previous plural"
        #~ msgctxt "ctx"
        #~ msgid "original"
        #~ msgid_plural "plural"
        #~ msgstr[0] "translation"';
        $translations = $this->createPoLoader()->loadString($po);

        $translation = $translations->find('ctx', 'original');
        $this->assertNotNull($translation);
        $this->assertTrue($translation->isDisabled());
        $this->assertEquals($translation->getContext(), 'ctx');
        $this->assertEquals($translation->getOriginal(), 'original');
        $this->assertEquals($translation->getPlural(), 'plural');
        $this->assertEquals($translation->getTranslation(), 'translation');

        $this->assertEquals($translation->getPreviousContext(), 'previous ctx');
        $this->assertEquals($translation->getPreviousOriginal(), 'previous original');
        $this->assertEquals($translation->getPreviousPlural(), 'previous plural');
    }
}
