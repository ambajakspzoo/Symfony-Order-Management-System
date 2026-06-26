<?php

namespace App\Controller\Api;

use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Serializer\EntityNormalizer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/products')]
final class ProductApiController extends AbstractApiController
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly EntityNormalizer $normalizer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'api_products_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $products = $this->productRepository->findBy([], ['name' => 'ASC']);

        return $this->jsonOk(array_map(
            fn (Product $product) => $this->normalizer->normalizeProduct($product),
            $products,
        ));
    }

    #[Route('/{id}', name: 'api_products_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $product = $this->productRepository->find($id);
        if (!$product instanceof Product) {
            return $this->jsonError('Product not found.', 404);
        }

        return $this->jsonOk($this->normalizer->normalizeProduct($product));
    }

    #[Route('', name: 'api_products_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $payload = $this->decodeJson($request);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage());
        }

        $product = $this->hydrateProduct(new Product(), $payload);
        $violations = $this->validator->validate($product);
        if (\count($violations) > 0) {
            return $this->jsonError('Validation failed.', 422, $this->formatValidationErrors($violations));
        }

        $this->entityManager->persist($product);
        $this->entityManager->flush();

        return $this->jsonOk($this->normalizer->normalizeProduct($product), 201);
    }

    #[Route('/{id}', name: 'api_products_update', methods: ['PUT', 'PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $product = $this->productRepository->find($id);
        if (!$product instanceof Product) {
            return $this->jsonError('Product not found.', 404);
        }

        try {
            $payload = $this->decodeJson($request);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage());
        }

        $product = $this->hydrateProduct($product, $payload);
        $violations = $this->validator->validate($product);
        if (\count($violations) > 0) {
            return $this->jsonError('Validation failed.', 422, $this->formatValidationErrors($violations));
        }

        $this->entityManager->flush();

        return $this->jsonOk($this->normalizer->normalizeProduct($product));
    }

    /** @param array<string, mixed> $payload */
    private function hydrateProduct(Product $product, array $payload): Product
    {
        if (isset($payload['sku'])) {
            $product->setSku((string) $payload['sku']);
        }
        if (isset($payload['name'])) {
            $product->setName((string) $payload['name']);
        }
        if (\array_key_exists('description', $payload)) {
            $product->setDescription($payload['description'] !== null ? (string) $payload['description'] : null);
        }
        if (isset($payload['price'])) {
            $product->setPrice((string) $payload['price']);
        }
        if (isset($payload['stockQuantity'])) {
            $product->setStockQuantity((int) $payload['stockQuantity']);
        }
        if (isset($payload['active'])) {
            $product->setActive((bool) $payload['active']);
        }

        return $product;
    }
}
