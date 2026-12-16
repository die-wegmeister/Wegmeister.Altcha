<?php

namespace Wegmeister\Altcha\Validation\Validator;

/*
 * This file is part of the Wegmeister.Altcha package.
 */

use Neos\Flow\Annotations as Flow;
use Neos\Flow\I18n\Translator;
use Neos\Flow\Validation\Validator\AbstractValidator;
use Wegmeister\Altcha\Service\AltchaService;

/**
 * Validator for the payload submitted by the ALTCHA widget.
 *
 * A payload is used up by the validation. Validating it again fails.
 */
class IsValidValidator extends AbstractValidator
{
    protected const CODE_MISSING = 1797494400;
    protected const CODE_INVALID = 1797494401;

    /**
     * A missing payload has to be rejected, too.
     * @var boolean
     */
    protected $acceptsEmptyValues = false;

    /**
     * @var array
     */
    protected $supportedOptions = [
        'errorMessage' => ['', 'A custom error message if the check fails', 'string', false],
    ];

    /**
     * @var AltchaService
     */
    #[Flow\Inject]
    protected $altchaService;

    /**
     * @var Translator
     */
    #[Flow\Inject]
    protected $translator;

    /**
     * @param mixed $value
     * @return void
     */
    protected function isValid($value)
    {
        if ($value === null || $value === '') {
            $this->addTranslatedError('Please confirm that you are not a robot.', static::CODE_MISSING);
        } elseif (!is_string($value) || !$this->altchaService->verify($value)) {
            $this->addTranslatedError(
                'The captcha verification failed or has expired. Please try again.',
                static::CODE_INVALID
            );
        }
    }

    protected function addTranslatedError(string $message, int $code): void
    {
        if (!empty($this->options['errorMessage'])) {
            $this->addError($this->options['errorMessage'], self::CODE_INVALID);
            return;
        }

        $translation = $this->translator->translateById(
            (string)$code,
            [],
            null,
            null,
            'ValidationErrors',
            'Wegmeister.Altcha'
        );
        $this->addError($translation ?: $message, $code);
    }
}
