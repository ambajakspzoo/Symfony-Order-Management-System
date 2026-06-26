<?php

namespace App\Service;

use App\Entity\Order;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;

final class OrderNumberGenerator
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function generate(): string
    {
        do {
            $number = sprintf('ORD-%s-%04d', date('Ymd'), random_int(1, 9999));
            $existing = $this->orderRepository->findOneByOrderNumber($number);
        } while ($existing !== null);

        return $number;
    }
}
