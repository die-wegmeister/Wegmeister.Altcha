<?php

namespace Wegmeister\Altcha\Tests\Unit\Service;

/*
 * This file is part of the Wegmeister.Altcha package.
 */

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\Challenge;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\SolveChallengeOptions;
use Neos\Cache\Backend\TransientMemoryBackend;
use Neos\Cache\EnvironmentConfiguration;
use Neos\Cache\Frontend\StringFrontend;
use Neos\Flow\Security\Cryptography\HashService;
use Neos\Flow\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Test;
use Wegmeister\Altcha\Service\AltchaService;

class AltchaServiceTest extends UnitTestCase
{
    #[Test]
    public function solvedChallengeIsAcceptedOnlyOnce(): void
    {
        $service = $this->createService();
        $payload = $this->solve($service->createChallenge())->toBase64();

        self::assertTrue($service->verify($payload));
        self::assertFalse($service->verify($payload));
    }

    #[Test]
    public function differentlyEncodedPayloadOfTheSameChallengeIsRejected(): void
    {
        $service = $this->createService();
        $payload = $this->solve($service->createChallenge());

        self::assertTrue($service->verify($payload->toBase64()));
        self::assertFalse($service->verify(base64_encode(json_encode($payload->toArray(), JSON_PRETTY_PRINT))));
    }

    #[Test]
    public function expiredChallengeIsRejected(): void
    {
        $service = $this->createService(['expiresAfterSeconds' => -1]);

        self::assertFalse($service->verify($this->solve($service->createChallenge())->toBase64()));
    }

    #[Test]
    public function challengeSignedWithAnotherSecretIsRejected(): void
    {
        $challenge = $this->createService([], 'other secret')->createChallenge();

        self::assertFalse($this->createService()->verify($this->solve($challenge)->toBase64()));
    }

    #[Test]
    public function wrongSolutionIsRejected(): void
    {
        $service = $this->createService();
        $data = $this->solve($service->createChallenge())->toArray();
        $data['solution']['derivedKey'] = str_repeat('00', 32);

        self::assertFalse($service->verify(base64_encode(json_encode($data))));
    }

    #[Test]
    public function malformedPayloadIsRejected(): void
    {
        $service = $this->createService();

        foreach (['', 'abc', base64_encode('[]'), base64_encode('{"challenge":null,"solution":null}')] as $payload) {
            self::assertFalse($service->verify($payload));
        }
    }

    #[Test]
    public function secretIsDerivedFromTheEncryptionKeyByDefault(): void
    {
        $hashService = $this->createMock(HashService::class);
        $hashService->expects(self::exactly(2))->method('generateHmac')->willReturn('derived');

        $service = $this->createService([], '');
        $this->inject($service, 'hashService', $hashService);

        self::assertTrue($service->verify($this->solve($service->createChallenge())->toBase64()));
    }

    protected function createService(array $challengeSettings = [], string $secret = 'secret'): AltchaService
    {
        $backend = new TransientMemoryBackend(new EnvironmentConfiguration('Test', '/tmp', 255));
        $cache = new StringFrontend('Wegmeister_Altcha_UsedChallenges', $backend);
        $backend->setCache($cache);

        $service = new AltchaService();
        $this->inject($service, 'hmacSecret', $secret);
        $this->inject($service, 'usedChallengesCache', $cache);
        $this->inject($service, 'challengeSettings', $challengeSettings + [
            'expiresAfterSeconds' => 60,
            'cost' => 1,
            'minCounter' => 1,
            'maxCounter' => 20,
        ]);

        return $service;
    }

    protected function solve(Challenge $challenge): Payload
    {
        $solution = (new Altcha())->solveChallenge(new SolveChallengeOptions(
            algorithm: new Pbkdf2(),
            challenge: $challenge,
        ));
        self::assertNotNull($solution);

        return new Payload($challenge, $solution);
    }
}
