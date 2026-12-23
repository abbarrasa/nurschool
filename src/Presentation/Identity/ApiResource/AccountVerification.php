<?php

namespace Nurschool\Presentation\Identity\ApiResource;

use ApiPlatform\Metadata\{ApiResource, Post};
use Nurschool\Presentation\Identity\State\VerificationProcessor;

#[ApiResource(operations: [new Post(
    uriTemplate: '/account-verifications', formats: ['json' => ['application/json']],
    read: false, deserialize: false, validate: false, output: false,
    processor: VerificationProcessor::class, name: 'api_verification',
)])]
final class AccountVerification
{
    public string $token = '';
}
