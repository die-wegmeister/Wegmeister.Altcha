<?php

namespace Wegmeister\Altcha\FormElements;

/*
 * This file is part of the Wegmeister.Altcha package.
 */

use Wegmeister\Altcha\Validation\Validator\IsValidValidator;

/**
 * Validates the payload of the current request instead of the value from the form state.
 *
 * @internal Only used by the captcha form element
 */
class SubmittedPayloadValidator extends IsValidValidator
{
    /**
     * Same code as the NotEmptyValidator, so templates treat it like any other missing required value.
     */
    protected const CODE_MISSING = 1221560910;

    protected mixed $payload = null;

    public function setPayload(mixed $payload): void
    {
        $this->payload = $payload;
    }

    /**
     * @param mixed $value
     * @return void
     */
    protected function isValid($value)
    {
        parent::isValid($this->payload);
    }
}
