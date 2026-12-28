<?php
declare(strict_types = 1);

namespace Gettext\Tests;

use Gettext\Translation;
use Gettext\Translations;
use PHPUnit\Framework\TestCase;

class TranslationsTest extends TestCase
{
    public function testFindById(): void
    {
        $withContext = Translation::create('comments', 'One comment');
        $withoutContext = Translation::create(null, 'One comment');
        $translations = Translations::create()->add($withContext)->add($withoutContext);

        $this->assertSame($withContext, $translations->findById($withContext->getId()));
        $this->assertSame($withoutContext, $translations->findById($withoutContext->getId()));
        $this->assertNull($translations->findById('One comment'));
    }

    public function testFindByCustomId(): void
    {
        $translation = new class('123') extends Translation {
            protected $original = 'One comment';

            public function __construct(string $id)
            {
                parent::__construct($id);
            }
        };
        $translations = Translations::create()->add($translation);

        $this->assertNull($translations->find(null, 'One comment'));
        $this->assertSame($translation, $translations->findById('123'));
    }
}
