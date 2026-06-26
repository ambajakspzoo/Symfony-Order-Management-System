<?php

namespace App\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\ConstraintViolationListInterface;

abstract class AbstractApiController extends AbstractController
{
    /** @return array<string, mixed> */
    protected function decodeJson(Request $request): array
    {
        if ($request->getContentTypeFormat() !== 'json' && $request->getContent() === '') {
            return $request->request->all();
        }

        $data = json_decode($request->getContent(), true);

        if (!\is_array($data)) {
            throw new \InvalidArgumentException('Invalid JSON payload.');
        }

        return $data;
    }

    protected function jsonOk(mixed $data, int $status = 200): JsonResponse
    {
        return $this->json(['success' => true, 'data' => $data], $status);
    }

    protected function jsonError(string $message, int $status = 400, ?array $errors = null): JsonResponse
    {
        $payload = ['success' => false, 'error' => $message];
        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return $this->json($payload, $status);
    }

    /** @return array<string, string> */
    protected function formatValidationErrors(ConstraintViolationListInterface $violations): array
    {
        $errors = [];
        foreach ($violations as $violation) {
            $errors[$violation->getPropertyPath()] = $violation->getMessage();
        }

        return $errors;
    }
}
