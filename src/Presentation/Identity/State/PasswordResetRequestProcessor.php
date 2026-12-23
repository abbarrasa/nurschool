<?php

namespace Nurschool\Presentation\Identity\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Nurschool\Application\Identity\PasswordReset\{RequestPasswordResetHandler, RequestPasswordResetCommand};
use Symfony\Component\HttpFoundation\{JsonResponse, RequestStack};
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;

/** @implements ProcessorInterface<mixed, JsonResponse> */
final readonly class PasswordResetRequestProcessor implements ProcessorInterface
{
    public function __construct(private RequestPasswordResetHandler $reset, private RequestStack $requests, private TranslatorInterface $translator)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        $request = $this->requests->getCurrentRequest() ?? throw new \LogicException('An HTTP request is required.');
        if ($request->getContentTypeFormat() !== 'json') {
            throw new UnsupportedMediaTypeHttpException('JSON is required.');
        }

        $payload = $request->toArray();
        $this->reset->handle(new RequestPasswordResetCommand($payload['email'] ?? null, $request->getLocale()));

        return new JsonResponse(['message' => $this->translator->trans('password_reset.requested')], 202, ['Cache-Control' => 'no-store, private']);
    }
}
