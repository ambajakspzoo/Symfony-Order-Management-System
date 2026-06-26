<?php

namespace App\Controller\Api;

use App\Enum\OrderStatus;
use App\Repository\CustomerRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/dashboard')]
final class DashboardApiController extends AbstractApiController
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly CustomerRepository $customerRepository,
        private readonly ProductRepository $productRepository,
    ) {
    }

    #[Route('', name: 'api_dashboard', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $statusCounts = $this->orderRepository->countByStatus();
        $recentOrders = $this->orderRepository->findRecent(10);

        $lowStock = $this->productRepository->createQueryBuilder('p')
            ->andWhere('p.active = :active')
            ->andWhere('p.stockQuantity <= :threshold')
            ->setParameter('active', true)
            ->setParameter('threshold', 10)
            ->orderBy('p.stockQuantity', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult();

        return $this->jsonOk([
            'totals' => [
                'orders' => array_sum($statusCounts),
                'customers' => $this->customerRepository->count([]),
                'products' => $this->productRepository->count(['active' => true]),
            ],
            'ordersByStatus' => $statusCounts,
            'recentOrders' => array_map(fn ($order) => [
                'id' => $order->getId(),
                'orderNumber' => $order->getOrderNumber(),
                'customerName' => $order->getCustomer()?->getName(),
                'status' => $order->getStatus()->value,
                'totalAmount' => $order->getTotalAmount(),
                'createdAt' => $order->getCreatedAt()->format(\DateTimeInterface::ATOM),
            ], $recentOrders),
            'lowStockProducts' => array_map(fn ($product) => [
                'id' => $product->getId(),
                'sku' => $product->getSku(),
                'name' => $product->getName(),
                'stockQuantity' => $product->getStockQuantity(),
            ], $lowStock),
            'statuses' => array_map(fn (OrderStatus $s) => [
                'value' => $s->value,
                'label' => $s->label(),
            ], OrderStatus::cases()),
        ]);
    }
}
