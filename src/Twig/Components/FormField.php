<?php

namespace App\Twig\Components;

use Symfony\Component\Form\FormView;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent('form_field')]
final class FormField
{
    public FormView $field;
    public string $wrapperClass = 'mb-1';
    public string $inputClass = 'h-14 w-full rounded-[10px] border border-line bg-white px-4 focus:border-brand focus:ring-4 focus:ring-brand/10';
}
