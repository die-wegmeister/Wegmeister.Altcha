<?php

namespace Wegmeister\Altcha\FormElements;

/*
 * This file is part of the Wegmeister.Altcha package.
 */

use Neos\Form\Core\Model\AbstractFormElement;
use Neos\Form\Core\Runtime\FormRuntime;

/**
 * Captcha form element for Neos.Form and Neos.Form.Builder.
 *
 * The check is done by a validator and not in onSubmit(), because onSubmit() is not called
 * at all if the field is missing in the request. Bots could simply omit the field.
 */
class Captcha extends AbstractFormElement
{
    protected SubmittedPayloadValidator $payloadValidator;

    /**
     * @return void
     */
    public function initializeFormElement()
    {
        $this->payloadValidator = new SubmittedPayloadValidator();
        $this->addValidator($this->payloadValidator);
    }

    /**
     * Hand the payload over to the validator and keep it out of the form state,
     * so it does not show up in mails or in the database.
     *
     * @param FormRuntime $formRuntime
     * @param mixed $elementValue
     * @return void
     */
    public function onSubmit(FormRuntime $formRuntime, &$elementValue)
    {
        $this->payloadValidator->setPayload($elementValue);
        $elementValue = null;
    }

    /**
     * @return boolean
     */
    public function isRequired()
    {
        return true;
    }
}
