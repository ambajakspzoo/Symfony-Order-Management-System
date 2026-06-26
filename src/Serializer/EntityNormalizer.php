<?php

namespace App\Serializer;

use App\Entity\Customer;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Enum\OrderStatus;

final class EntityNormalizer
{
    /** @return array<string, mixed> */
    public function normalizeCustomer(Customer $customer, bool $includeOrders = false): array
    {
        $data = [
            'id' => $customer->getId(),
            'name' => $customer->getName(),
            'email' => $customer->getEmail(),
            'phone' => $customer->getPhone(),
            'address' => [
                'line1' => $customer->getAddressLine1(),
                'line2' => $customer->getAddressLine2(),
                'city' => $customer->getCity(),
                'postalCode' => $customer->getPostalCode(),
                'country' => $customer->getCountry(),
            ],
            'createdAt' => $customer->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];

        if ($includeOrders) {
            $data['orderCount'] = $customer->getOrders()->count();
        }

        return $data;
    }

    /** @return array<string, mixed> */
    public function normalizeProduct(Product $product): array
    {
        return [
            'id' => $product->getId(),
            'sku' => $product->getSku(),
            'name' => $product->getName(),
            'description' => $product->getDescription(),
            'price' => $product->getPrice(),
            'stockQuantity' => $product->getStockQuantity(),
            'active' => $product->isActive(),
            'createdAt' => $product->getCreatedAt()->format(\DateTimeInterface::ATOM),
            'updatedAt' => $product->getUpdatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }

    /** @return array<string, mixed> */
    public function normalizeOrderItem(OrderItem $item): array
    {
        $product = $item->getProduct();

        return [
            'id' => $item->getId(),
            'productId' => $product?->getId(),
            'sku' => $product?->getSku(),
            'productName' => $product?->getName(),
            'quantity' => $item->getQuantity(),
            'unitPrice' => $item->getUnitPrice(),
            'subtotal' => $item->getSubtotal(),
        ];
    }

    /** @return array<string, mixed> */
    public function normalizeOrder(Order $order, bool $detailed = true): array
    {
        $data = [
            'id' => $order->getId(),
            'orderNumber' => $order->getOrderNumber(),
            'status' => $order->getStatus()->value,
            'statusLabel' => $order->getStatus()->label(),
            'customerId' => $order->getCustomer()?->getId(),
            'customerName' => $order->getCustomer()?->getName(),
            'subtotal' => $order->getSubtotal(),
            'taxAmount' => $order->getTaxAmount(),
            'shippingAmount' => $order->getShippingAmount(),
            'totalAmount' => $order->getTotalAmount(),
            'notes' => $order->getNotes(),
            'createdAt' => $order->getCreatedAt()->format(\DateTimeInterface::ATOM),
            'updatedAt' => $order->getUpdatedAt()->format(\DateTimeInterface::ATOM),
            'editable' => $order->isEditable(),
        ];

        if ($detailed) {
            $data['items'] = array_map(
                fn (OrderItem $item) => $this->normalizeOrderItem($item),
                $order->getItems()->toArray(),
            );
            $data['allowedTransitions'] = array_map(
                fn (OrderStatus $status) => $status->value,
                $order->getStatus()->allowedTransitions(),
            );
        }

        return $data;
    }
}
