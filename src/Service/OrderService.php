<?php

namespace App\Service;

use App\Entity\Customer;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Enum\OrderStatus;
use App\Repository\CustomerRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;

class OrderService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CustomerRepository $customerRepository,
        private readonly ProductRepository $productRepository,
        private readonly OrderNumberGenerator $orderNumberGenerator,
    ) {
    }

    public function createOrder(int $customerId, ?string $notes = null): Order
    {
        $customer = $this->customerRepository->find($customerId);
        if (!$customer instanceof Customer) {
            throw new \InvalidArgumentException(sprintf('Customer #%d not found.', $customerId));
        }

        $order = (new Order())
            ->setOrderNumber($this->orderNumberGenerator->generate())
            ->setCustomer($customer)
            ->setStatus(OrderStatus::Draft)
            ->setNotes($notes);

        $this->entityManager->persist($order);
        $this->entityManager->flush();

        return $order;
    }

    public function addItem(Order $order, int $productId, int $quantity): OrderItem
    {
        $this->assertEditable($order);

        if ($quantity < 1) {
            throw new \InvalidArgumentException('Quantity must be at least 1.');
        }

        $product = $this->productRepository->find($productId);
        if (!$product instanceof Product) {
            throw new \InvalidArgumentException(sprintf('Product #%d not found.', $productId));
        }

        if (!$product->isActive()) {
            throw new \DomainException(sprintf('Product %s is not active.', $product->getSku()));
        }

        foreach ($order->getItems() as $existingItem) {
            if ($existingItem->getProduct()?->getId() === $product->getId()) {
                $existingItem->setQuantity($existingItem->getQuantity() + $quantity);
                $order->recalculateTotals();
                $this->entityManager->flush();

                return $existingItem;
            }
        }

        $item = (new OrderItem())
            ->setProduct($product)
            ->setQuantity($quantity);

        $order->addItem($item);
        $order->recalculateTotals();

        $this->entityManager->persist($item);
        $this->entityManager->flush();

        return $item;
    }

    public function removeItem(Order $order, int $itemId): void
    {
        $this->assertEditable($order);

        foreach ($order->getItems() as $item) {
            if ($item->getId() === $itemId) {
                $order->removeItem($item);
                $order->recalculateTotals();
                $this->entityManager->remove($item);
                $this->entityManager->flush();

                return;
            }
        }

        throw new \InvalidArgumentException(sprintf('Order item #%d not found on order %s.', $itemId, $order->getOrderNumber()));
    }

    public function submitOrder(Order $order): Order
    {
        $this->assertEditable($order);

        if ($order->getItems()->isEmpty()) {
            throw new \DomainException('Cannot submit an order without items.');
        }

        $order->setStatus(OrderStatus::Pending);
        $this->entityManager->flush();

        return $order;
    }

    public function updateStatus(Order $order, OrderStatus $newStatus): Order
    {
        if (!$order->getStatus()->canTransitionTo($newStatus)) {
            throw new \DomainException(sprintf(
                'Cannot transition order from %s to %s.',
                $order->getStatus()->label(),
                $newStatus->label(),
            ));
        }

        if ($newStatus === OrderStatus::Confirmed) {
            $this->reserveStock($order);
        }

        if ($newStatus === OrderStatus::Cancelled && $order->getStatus()->value !== OrderStatus::Draft->value) {
            $this->releaseStock($order);
        }

        $order->setStatus($newStatus);
        $this->entityManager->flush();

        return $order;
    }

    public function setShippingAndTax(Order $order, string $shippingAmount, string $taxAmount): Order
    {
        $this->assertEditable($order);

        $order->setShippingAmount($shippingAmount);
        $order->setTaxAmount($taxAmount);
        $this->entityManager->flush();

        return $order;
    }

    private function reserveStock(Order $order): void
    {
        foreach ($order->getItems() as $item) {
            $product = $item->getProduct();
            if ($product === null) {
                continue;
            }

            if (!$product->hasStock($item->getQuantity())) {
                throw new \DomainException(sprintf(
                    'Insufficient stock for %s. Available: %d, requested: %d.',
                    $product->getSku(),
                    $product->getStockQuantity(),
                    $item->getQuantity(),
                ));
            }

            $product->decreaseStock($item->getQuantity());
        }
    }

    private function releaseStock(Order $order): void
    {
        if (!\in_array($order->getStatus(), [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped], true)) {
            return;
        }

        foreach ($order->getItems() as $item) {
            $product = $item->getProduct();
            if ($product !== null) {
                $product->increaseStock($item->getQuantity());
            }
        }
    }

    private function assertEditable(Order $order): void
    {
        if (!$order->isEditable()) {
            throw new \DomainException(sprintf(
                'Order %s cannot be modified in status %s.',
                $order->getOrderNumber(),
                $order->getStatus()->label(),
            ));
        }
    }
}
