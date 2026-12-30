<?php
declare(strict_types = 1);

namespace Gettext\Tests;

use Gettext\Generator\PoGenerator;
use Gettext\Loader\Loader;
use Gettext\Loader\PoLoader;
use Gettext\Loader\StrictPoLoader;
use Gettext\Translation;
use Gettext\Translations;
use PHPUnit\Framework\TestCase;

class PoGeneratorTest extends TestCase
{
    public function testPoLoader(): void
    {
        $generator = new PoGenerator();
        $translations = Translations::create('my-domain');
        $translations->getFlags()->add('fuzzy');
        $translations->setDescription(
            <<<'EOT'
SOME DESCRIPTIVE TITLE
Copyright (C) YEAR Free Software Foundation, Inc.
This file is distributed under the same license as the PACKAGE package.
FIRST AUTHOR <EMAIL@ADDRESS>, YEAR.
EOT
        );
        $translations->setLanguage('gl_ES');
        $translations->getHeaders()
            ->set('Content-Type', 'text/plain; charset=UTF-8')
            ->set('X-Generator', 'PHP-Gettext');

        $translation = Translation::create('context-1', 'Original');
        $translation->getComments()->add('This is a comment');
        $translation->getReferences()->add('/my/template.php', 45);
        $translations->add($translation);

        $translation = Translation::create('context-1', 'Other comment');
        $translation->translate('Outro comentario');
        $translation->translatePlural('Outros comentarios');
        $translation->getExtractedComments()->add('Not sure about this');
        $translation->getFlags()->add('c-code');
        $translations->add($translation);

        $translation = Translation::create(null, 'Disabled comment');
        $translation->disable();
        $translation->translate('Comentario deshabilitado');
        $translation->getComments()->add('This is a disabled comment');
        $translations->add($translation);

        // https://github.com/php-gettext/Gettext/issues/244
        $translation = Translation::create(null, "foo\nbar");
        $translation->translate("bar\nbaz");
        $translations->add($translation);

        $result = $generator->generateString($translations);

        $expected = <<<'EOT'
# SOME DESCRIPTIVE TITLE
# Copyright (C) YEAR Free Software Foundation, Inc.
# This file is distributed under the same license as the PACKAGE package.
# FIRST AUTHOR <EMAIL@ADDRESS>, YEAR.
#
#, fuzzy
msgid ""
msgstr ""
"Content-Type: text/plain; charset=UTF-8\n"
"Language: gl_ES\n"
"Plural-Forms: nplurals=2; plural=n != 1;\n"
"X-Domain: my-domain\n"
"X-Generator: PHP-Gettext\n"

# This is a comment
#: /my/template.php:45
msgctxt "context-1"
msgid "Original"
msgstr ""

#. Not sure about this
#, c-code
msgctxt "context-1"
msgid "Other comment"
msgstr "Outro comentario"

# This is a disabled comment
#~ msgid "Disabled comment"
#~ msgstr "Comentario deshabilitado"

msgid ""
"foo\n"
"bar"
msgstr ""
"bar\n"
"baz"

EOT;

        $this->assertSame($expected, $result);
    }

    public function stringEncodeProvider(): array
    {
        return [
            ['"test"', 'test'],
            ['"\'test\'"', "'test'"],
            ['"Special chars: \\n \\t \\\\ "', "Special chars: \n \t \\ "],
            ['"Newline\nSlash and n\\\\nend"', "Newline\nSlash and n\\nend"],
            ['"Quoted \\"string\\" with %s"', 'Quoted "string" with %s'],
        ];
    }

    /**
     * @dataProvider stringEncodeProvider
     */
    public function testStringEncode(string $encoded, string $decoded): void
    {
        $this->assertSame($encoded, PoGenerator::encode($decoded));
    }

    public function testDisabledMultilineTranslation(): void
    {
        $translations = Translations::create();

        $translation = Translation::create(null, "foo\nbar");
        $translation->translate("bar\nbaz");
        $translation->disable();
        $translations->add($translation);

        $result = (new PoGenerator())->generateString($translations);

        $expected = <<<'EOT'
msgid ""
msgstr ""

#~ msgid ""
#~ "foo\n"
#~ "bar"
#~ msgstr ""
#~ "bar\n"
#~ "baz"

EOT;

        $this->assertSame($expected, $result);

        $loaded = (new StrictPoLoader())->loadString($result)->find(null, "foo\nbar");
        $this->assertNotNull($loaded);
        $this->assertTrue($loaded->isDisabled());
        $this->assertSame("bar\nbaz", $loaded->getTranslation());
    }

    public function testZeroStrings(): void
    {
        $translations = Translations::create();

        $translation = Translation::create('0', '1');
        $translation->translate('0');
        $translation->setPreviousContext('0');
        $translation->setPreviousOriginal('0');
        $translations->add($translation);

        $translation = Translation::create(null, 'One');
        $translation->setPlural('0');
        $translation->translate('0');
        $translation->translatePlural('0');
        $translations->add($translation);

        $expected = <<<'EOT'
msgid ""
msgstr ""

#| msgctxt "0"
#| msgid "0"
msgctxt "0"
msgid "1"
msgstr "0"

msgid "One"
msgid_plural "0"
msgstr[0] "0"
msgstr[1] "0"

EOT;

        $this->assertSame($expected, (new PoGenerator())->generateString($translations));
    }

    public function testMultilineComments(): void
    {
        $translations = Translations::create();

        $translation = Translation::create(null, 'Open');
        $translation->translate('Abrir');
        $translation->getComments()->add("Button label\nmsgid is a verb");
        $translation->getExtractedComments()->add("translators: menu\nor toolbar");
        $translations->add($translation);

        $result = (new PoGenerator())->generateString($translations);

        $expected = <<<'EOT'
msgid ""
msgstr ""

# Button label
# msgid is a verb
#. translators: menu
#. or toolbar
msgid "Open"
msgstr "Abrir"

EOT;

        $this->assertSame($expected, $result);

        $loaded = (new StrictPoLoader())->loadString($result)->find(null, 'Open');
        $this->assertNotNull($loaded);
        $this->assertSame(['Button label', 'msgid is a verb'], $loaded->getComments()->toArray());
    }

    /**
     * @dataProvider loaderProvider
     */
    public function testReferencesWithSpaces(Loader $loader): void
    {
        $translations = Translations::create();
        $translation = Translation::create(null, 'one');
        $translation->getReferences()
            ->add('header.php', 1)
            ->add('My Theme/header.php', 12)
            ->add('My Theme/header.php', 15)
            ->add('My Theme/footer.php')
            ->add('123');
        $translations->add($translation);

        $po = (new PoGenerator())->generateString($translations);

        $expected = <<<EOT
#: header.php:1
#: \u{2068}My Theme/header.php\u{2069}:12
#: \u{2068}My Theme/header.php\u{2069}:15
#: \u{2068}My Theme/footer.php\u{2069}
#: 123
msgid "one"
EOT;
        $this->assertStringContainsString($expected, $po);
        $this->assertSame(
            $translation->getReferences()->toArray(),
            $loader->loadString($po)->find(null, 'one')->getReferences()->toArray()
        );
    }

    public function testHeaderValuesAreEscaped(): void
    {
        $translations = Translations::create();
        $translations->getHeaders()->set('Last-Translator', '"Josep M. Ferrer" <txemaq@gmail.com>');

        $expected = <<<'EOT'
msgid ""
msgstr ""
"Last-Translator: \"Josep M. Ferrer\" <txemaq@gmail.com>\n"

EOT;

        $this->assertSame($expected, (new PoGenerator())->generateString($translations));
    }

    /**
     * @dataProvider loaderProvider
     */
    public function testHeaderValuesAreKept(Loader $loader): void
    {
        $headers = [
            'X-Poedit-Basepath' => 'C:\\temp\\new',
            'X-Quoted' => '"Josep" and \\"Maria\\"',
        ];
        $translations = Translations::create();
        foreach ($headers as $name => $value) {
            $translations->getHeaders()->set($name, $value);
        }

        $po = (new PoGenerator())->generateString($translations);

        $this->assertSame($headers, $loader->loadString($po)->getHeaders()->toArray());
    }

    public function loaderProvider(): array
    {
        return [[new PoLoader()], [new StrictPoLoader()]];
    }
}
