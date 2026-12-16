<?php

namespace Wegmeister\Altcha\Tests\Unit\FormElements;

/*
 * This file is part of the Wegmeister.Altcha package.
 */

use Neos\Flow\I18n\Translator;
use Neos\Flow\Tests\UnitTestCase;
use Neos\Form\Core\Runtime\FormRuntime;
use PHPUnit\Framework\Attributes\Test;
use Wegmeister\Altcha\FormElements\Captcha;
use Wegmeister\Altcha\FormElements\SubmittedPayloadValidator;
use Wegmeister\Altcha\Service\AltchaService;

class CaptchaTest extends UnitTestCase
{
    protected SubmittedPayloadValidator $validator;

    protected Captcha $captcha;

    protected function setUp(): void
    {
        $altchaService = $this->createMock(AltchaService::class);
        $altchaService->method('verify')->willReturnCallback(fn (string $payload) => $payload === 'valid');

        $this->validator = new SubmittedPayloadValidator();
        $this->inject($this->validator, 'altchaService', $altchaService);
        $this->inject($this->validator, 'translator', $this->createMock(Translator::class));

        $this->captcha = new Captcha('captcha', 'Wegmeister.Altcha:Captcha');
        $this->inject($this->captcha, 'payloadValidator', $this->validator);
    }

    #[Test]
    public function validPayloadIsAcceptedAndKeptOutOfTheFormState(): void
    {
        $value = $this->submit('valid');

        self::assertNull($value);
        self::assertFalse($this->validator->validate($value)->hasErrors());
    }

    #[Test]
    public function invalidPayloadIsRejected(): void
    {
        foreach (['invalid', ['valid']] as $payload) {
            self::assertTrue($this->validator->validate($this->submit($payload))->hasErrors());
        }
    }

    /**
     * Neos.Form does not call onSubmit() if the field is missing in the request,
     * but validates the value from the form state.
     */
    #[Test]
    public function missingFieldIsRejectedWhateverTheFormStateContains(): void
    {
        foreach ([null, '', 'valid'] as $formStateValue) {
            $result = $this->validator->validate($formStateValue);
            self::assertSame(1221560910, $result->getFirstError()->getCode());
        }
    }

    protected function submit(mixed $value): mixed
    {
        $this->captcha->onSubmit($this->createMock(FormRuntime::class), $value);

        return $value;
    }
}
