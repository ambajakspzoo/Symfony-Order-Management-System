<?php

namespace App\Controller;

use App\Entity\Customer;
use App\Entity\Product;
use App\Enum\OrderStatus;
use App\Repository\CustomerRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Service\OrderService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/orders')]
final class OrderController extends AbstractController
{
    #[Route('', name: 'orders_index')]
    public function index(OrderRepository $orderRepository, Request $request): Response
    {
        $statusParam = $request->query->get('status');
        if (\is_string($statusParam) && $statusParam !== '') {
            $status = OrderStatus::tryFrom($statusParam);
            $orders = $status ? $orderRepository->findByStatus($status) : $orderRepository->findRecent(100);
        } else {
            $orders = $orderRepository->findRecent(100);
        }

        return $this->render('order/index.html.twig', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
            'currentStatus' => $statusParam,
        ]);
    }

    #[Route('/new', name: 'orders_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        CustomerRepository $customerRepository,
        OrderService $orderService,
    ): Response {
        $customers = $customerRepository->findAllOrderedByName();

        if ($request->isMethod('POST')) {
            $customerId = (int) $request->request->get('customerId');
            $notes = $request->request->get('notes');

            try {
                $order = $orderService->createOrder($customerId, $notes ?: null);
                $this->addFlash('success', sprintf('Order %s created.', $order->getOrderNumber()));

                return $this->redirectToRoute('orders_show', ['id' => $order->getId()]);
            } catch (\Throwable $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->render('order/new.html.twig', [
            'customers' => $customers,
        ]);
    }

    #[Route('/{id}', name: 'orders_show', requirements: ['id' => '\d+'])]
    public function show(int $id, OrderRepository $orderRepository, ProductRepository $productRepository): Response
    {
        $order = $orderRepository->find($id);
        if (!$order) {
            throw $this->createNotFoundException('Order not found.');
        }

        return $this->render('order/show.html.twig', [
            'order' => $order,
            'products' => $productRepository->findActiveOrderedByName(),
            'statuses' => $order->getStatus()->allowedTransitions(),
        ]);
    }

    #[Route('/{id}/add-item', name: 'orders_add_item', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function addItem(int $id, Request $request, OrderRepository $orderRepository, OrderService $orderService): Response
    {
        $order = $orderRepository->find($id);
        if (!$order) {
            throw $this->createNotFoundException('Order not found.');
        }

        try {
            $orderService->addItem(
                $order,
                (int) $request->request->get('productId'),
                (int) $request->request->get('quantity', 1),
            );
            $this->addFlash('success', 'Item added to order.');
        } catch (\Throwable $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('orders_show', ['id' => $id]);
    }

    #[Route('/{id}/submit', name: 'orders_submit', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function submit(int $id, OrderRepository $orderRepository, OrderService $orderService): Response
    {
        $order = $orderRepository->find($id);
        if (!$order) {
            throw $this->createNotFoundException('Order not found.');
        }

        try {
            $orderService->submitOrder($order);
            $this->addFlash('success', 'Order submitted for processing.');
        } catch (\Throwable $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('orders_show', ['id' => $id]);
    }

    #[Route('/{id}/status', name: 'orders_update_status', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function updateStatus(int $id, Request $request, OrderRepository $orderRepository, OrderService $orderService): Response
    {
        $order = $orderRepository->find($id);
        if (!$order) {
            throw $this->createNotFoundException('Order not found.');
        }

        $status = OrderStatus::tryFrom((string) $request->request->get('status'));
        if ($status === null) {
            $this->addFlash('error', 'Invalid status.');

            return $this->redirectToRoute('orders_show', ['id' => $id]);
        }

        try {
            $orderService->updateStatus($order, $status);
            $this->addFlash('success', sprintf('Order status updated to %s.', $status->label()));
        } catch (\Throwable $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('orders_show', ['id' => $id]);
    }
}
