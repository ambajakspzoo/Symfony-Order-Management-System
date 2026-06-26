<?php

namespace App\Controller\Api;

use App\Entity\Customer;
use App\Repository\CustomerRepository;
use App\Serializer\EntityNormalizer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/customers')]
final class CustomerApiController extends AbstractApiController
{
    public function __construct(
        private readonly CustomerRepository $customerRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly EntityNormalizer $normalizer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'api_customers_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $customers = $this->customerRepository->findAllOrderedByName();

        return $this->jsonOk(array_map(
            fn (Customer $customer) => $this->normalizer->normalizeCustomer($customer),
            $customers,
        ));
    }

    #[Route('/{id}', name: 'api_customers_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $customer = $this->customerRepository->find($id);
        if (!$customer instanceof Customer) {
            return $this->jsonError('Customer not found.', 404);
        }

        return $this->jsonOk($this->normalizer->normalizeCustomer($customer, true));
    }

    #[Route('', name: 'api_customers_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $payload = $this->decodeJson($request);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage());
        }

        $customer = $this->hydrateCustomer(new Customer(), $payload);
        $violations = $this->validator->validate($customer);
        if (\count($violations) > 0) {
            return $this->jsonError('Validation failed.', 422, $this->formatValidationErrors($violations));
        }

        $this->entityManager->persist($customer);
        $this->entityManager->flush();

        return $this->jsonOk($this->normalizer->normalizeCustomer($customer), 201);
    }

    #[Route('/{id}', name: 'api_customers_update', methods: ['PUT', 'PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $customer = $this->customerRepository->find($id);
        if (!$customer instanceof Customer) {
            return $this->jsonError('Customer not found.', 404);
        }

        try {
            $payload = $this->decodeJson($request);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage());
        }

        $customer = $this->hydrateCustomer($customer, $payload);
        $violations = $this->validator->validate($customer);
        if (\count($violations) > 0) {
            return $this->jsonError('Validation failed.', 422, $this->formatValidationErrors($violations));
        }

        $this->entityManager->flush();

        return $this->jsonOk($this->normalizer->normalizeCustomer($customer));
    }

    /** @param array<string, mixed> $payload */
    private function hydrateCustomer(Customer $customer, array $payload): Customer
    {
        if (isset($payload['name'])) {
            $customer->setName((string) $payload['name']);
        }
        if (isset($payload['email'])) {
            $customer->setEmail((string) $payload['email']);
        }
        if (\array_key_exists('phone', $payload)) {
            $customer->setPhone($payload['phone'] !== null ? (string) $payload['phone'] : null);
        }

        $address = $payload['address'] ?? $payload;
        if (\is_array($address)) {
            if (\array_key_exists('line1', $address) || \array_key_exists('addressLine1', $address)) {
                $customer->setAddressLine1($address['line1'] ?? $address['addressLine1'] ?? null);
            }
            if (\array_key_exists('line2', $address) || \array_key_exists('addressLine2', $address)) {
                $customer->setAddressLine2($address['line2'] ?? $address['addressLine2'] ?? null);
            }
            if (\array_key_exists('city', $address)) {
                $customer->setCity($address['city'] !== null ? (string) $address['city'] : null);
            }
            if (\array_key_exists('postalCode', $address)) {
                $customer->setPostalCode($address['postalCode'] !== null ? (string) $address['postalCode'] : null);
            }
            if (\array_key_exists('country', $address)) {
                $customer->setCountry($address['country'] !== null ? (string) $address['country'] : null);
            }
        }

        return $customer;
    }
}
