<?php

namespace Wegmeister\Altcha\Controller;

/*
 * This file is part of the Wegmeister.Altcha package.
 */

use Neos\Flow\Annotations as Flow;
use Neos\Flow\Mvc\Controller\ActionController;
use Wegmeister\Altcha\Service\AltchaService;

/**
 * Delivers a new challenge to the widget.
 */
class ChallengeController extends ActionController
{
    /**
     * @var AltchaService
     */
    #[Flow\Inject]
    protected $altchaService;

    public function indexAction(): string
    {
        $this->response->setContentType('application/json');
        $this->response->setHttpHeader('Cache-Control', 'no-store');

        return $this->altchaService->createChallenge()->toJson();
    }
}
