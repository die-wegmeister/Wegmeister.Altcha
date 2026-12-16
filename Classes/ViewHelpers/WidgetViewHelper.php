<?php

namespace Wegmeister\Altcha\ViewHelpers;

/*
 * This file is part of the Wegmeister.Altcha package.
 */

use Neos\FluidAdaptor\ViewHelpers\Form\AbstractFormFieldViewHelper;

/**
 * Renders the <altcha-widget> element with the correct field name for the surrounding form.
 * The widget itself adds a hidden input with that name as soon as the challenge is solved.
 */
class WidgetViewHelper extends AbstractFormFieldViewHelper
{
    /**
     * @var string
     */
    protected $tagName = 'altcha-widget';

    /**
     * @return void
     */
    public function initializeArguments()
    {
        parent::initializeArguments();
        $this->registerUniversalTagAttributes();
        $this->registerTagAttribute('challenge', 'string', 'URI that returns a new challenge', true);
        $this->registerTagAttribute('auto', 'string', 'Start of the verification: off, onfocus, onload, onsubmit');
        $this->registerTagAttribute('display', 'string', 'standard, bar, floating, overlay or invisible');
        $this->registerTagAttribute('type', 'string', 'checkbox or switch');
        $this->registerTagAttribute('language', 'string', 'Defaults to the language of the page');
    }

    public function render(): string
    {
        $name = $this->getName();
        $this->registerFieldNameForFormTokenGeneration($name);

        $this->tag->addAttribute('name', $name);
        $this->tag->forceClosingTag(true);

        return $this->tag->render();
    }
}
