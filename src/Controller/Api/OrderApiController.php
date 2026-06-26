<?php

namespace App\Controller\Api;

use App\Entity\Order;
use App\Enum\OrderStatus;
use App\Repository\OrderRepository;
use App\Serializer\EntityNormalizer;
use App\Service\OrderService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/orders')]
final class OrderApiController extends AbstractApiController
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly OrderService $orderService,
        private readonly EntityNormalizer $normalizer,
    ) {
    }

    #[Route('', name: 'api_orders_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $statusParam = $request->query->get('status');
        if (\is_string($statusParam) && $statusParam !== '') {
            $status = OrderStatus::tryFrom($statusParam);
            if ($status === null) {
                return $this->jsonError('Invalid status filter.');
            }
            $orders = $this->orderRepository->findByStatus($status);
        } else {
            $orders = $this->orderRepository->findRecent(100);
        }

        return $this->jsonOk(array_map(
            fn (Order $order) => $this->normalizer->normalizeOrder($order, false),
            $orders,
        ));
    }

    #[Route('/{id}', name: 'api_orders_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id): JsonResponse
    {
        $order = $this->orderRepository->find($id);
        if (!$order instanceof Order) {
            return $this->jsonError('Order not found.', 404);
        }

        return $this->jsonOk($this->normalizer->normalizeOrder($order));
    }

    #[Route('', name: 'api_orders_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $payload = $this->decodeJson($request);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage());
        }

        if (!isset($payload['customerId'])) {
            return $this->jsonError('customerId is required.');
        }

        try {
            $order = $this->orderService->createOrder(
                (int) $payload['customerId'],
                isset($payload['notes']) ? (string) $payload['notes'] : null,
            );
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 404);
        }

        return $this->jsonOk($this->normalizer->normalizeOrder($order), 201);
    }

    #[Route('/{id}/items', name: 'api_orders_add_item', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function addItem(int $id, Request $request): JsonResponse
    {
        $order = $this->orderRepository->find($id);
        if (!$order instanceof Order) {
            return $this->jsonError('Order not found.', 404);
        }

        try {
            $payload = $this->decodeJson($request);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage());
        }

        if (!isset($payload['productId'], $payload['quantity'])) {
            return $this->jsonError('productId and quantity are required.');
        }

        try {
            $this->orderService->addItem($order, (int) $payload['productId'], (int) $payload['quantity']);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 404);
        } catch (\DomainException $e) {
            return $this->jsonError($e->getMessage(), 409);
        }

        return $this->jsonOk($this->normalizer->normalizeOrder($order));
    }

    #[Route('/{id}/items/{itemId}', name: 'api_orders_remove_item', methods: ['DELETE'], requirements: ['id' => '\d+', 'itemId' => '\d+'])]
    public function removeItem(int $id, int $itemId): JsonResponse
    {
        $order = $this->orderRepository->find($id);
        if (!$order instanceof Order) {
            return $this->jsonError('Order not found.', 404);
        }

        try {
            $this->orderService->removeItem($order, $itemId);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 404);
        } catch (\DomainException $e) {
            return $this->jsonError($e->getMessage(), 409);
        }

        return $this->jsonOk($this->normalizer->normalizeOrder($order));
    }

    #[Route('/{id}/submit', name: 'api_orders_submit', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function submit(int $id): JsonResponse
    {
        $order = $this->orderRepository->find($id);
        if (!$order instanceof Order) {
            return $this->jsonError('Order not found.', 404);
        }

        try {
            $this->orderService->submitOrder($order);
        } catch (\DomainException $e) {
            return $this->jsonError($e->getMessage(), 409);
        }

        return $this->jsonOk($this->normalizer->normalizeOrder($order));
    }

    #[Route('/{id}/status', name: 'api_orders_update_status', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function updateStatus(int $id, Request $request): JsonResponse
    {
        $order = $this->orderRepository->find($id);
        if (!$order instanceof Order) {
            return $this->jsonError('Order not found.', 404);
        }

        try {
            $payload = $this->decodeJson($request);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage());
        }

        if (!isset($payload['status'])) {
            return $this->jsonError('status is required.');
        }

        $status = OrderStatus::tryFrom((string) $payload['status']);
        if ($status === null) {
            return $this->jsonError('Invalid status value.');
        }

        try {
            $this->orderService->updateStatus($order, $status);
        } catch (\DomainException $e) {
            return $this->jsonError($e->getMessage(), 409);
        }

        return $this->jsonOk($this->normalizer->normalizeOrder($order));
    }

    #[Route('/{id}/pricing', name: 'api_orders_update_pricing', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function updatePricing(int $id, Request $request): JsonResponse
    {
        $order = $this->orderRepository->find($id);
        if (!$order instanceof Order) {
            return $this->jsonError('Order not found.', 404);
        }

        try {
            $payload = $this->decodeJson($request);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage());
        }

        $shipping = (string) ($payload['shippingAmount'] ?? $order->getShippingAmount());
        $tax = (string) ($payload['taxAmount'] ?? $order->getTaxAmount());

        try {
            $this->orderService->setShippingAndTax($order, $shipping, $tax);
        } catch (\DomainException $e) {
            return $this->jsonError($e->getMessage(), 409);
        }

        return $this->jsonOk($this->normalizer->normalizeOrder($order));
    }
}
