<?php

namespace App\Controller;

use App\Enum\OrderStatus;
use App\Repository\CustomerRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/', name: 'dashboard')]
    public function index(
        OrderRepository $orderRepository,
        CustomerRepository $customerRepository,
        ProductRepository $productRepository,
    ): Response {
        $statusCounts = $orderRepository->countByStatus();
        $recentOrders = $orderRepository->findRecent(10);

        $lowStock = $productRepository->createQueryBuilder('p')
            ->andWhere('p.active = :active')
            ->andWhere('p.stockQuantity <= :threshold')
            ->setParameter('active', true)
            ->setParameter('threshold', 10)
            ->orderBy('p.stockQuantity', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult();

        return $this->render('dashboard/index.html.twig', [
            'statusCounts' => $statusCounts,
            'recentOrders' => $recentOrders,
            'lowStock' => $lowStock,
            'totalOrders' => array_sum($statusCounts),
            'totalCustomers' => $customerRepository->count([]),
            'totalProducts' => $productRepository->count(['active' => true]),
            'statuses' => OrderStatus::cases(),
        ]);
    }
}
