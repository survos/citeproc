<?php

declare(strict_types=1);

namespace Survos\CiteProc\Locale;

use Survos\CiteProc\Style\Enum\TermForm;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Element;
use Survos\XmlMapper\Mapping\MixedContent;

#[Element('term')]
final class Term
{
    #[Attr] public private(set) string $name = '';
    #[Attr] public private(set) TermForm $form = TermForm::LONG;
    #[Attr] public private(set) ?string $gender = null;
    #[Attr('gender-form')] public private(set) ?string $genderForm = null;
    #[Attr] public private(set) ?string $match = null;
    /** @var list<string|Single|Multiple> either plain text, or cs:single and cs:multiple */
    #[MixedContent([Single::class, Multiple::class], preserveWhitespace: true)] public private(set) array $content = [];

    public string $single {
        get => $this->text(Single::class);
    }

    public string $multiple {
        get => $this->text(Multiple::class);
    }

    public function key(): string
    {
        return self::keyFor($this->name, $this->form, $this->genderForm);
    }

    public static function keyFor(string $name, TermForm $form, ?string $genderForm = null): string
    {
        return $name . '/' . $form->value . ($genderForm ? '/' . $genderForm : '');
    }

    /** @param class-string<Single|Multiple> $class */
    private function text(string $class): string
    {
        $elements = array_filter($this->content, is_object(...));

        if ($elements === []) {
            $text = implode('', $this->content);

            // <term name="x">\n</term> is an empty term; other surrounding space (" [et al.]") is significant
            return trim($text) === '' ? '' : $text;
        }

        return array_find($elements, static fn (object $c) => $c instanceof $class)->text ?? '';
    }
}
