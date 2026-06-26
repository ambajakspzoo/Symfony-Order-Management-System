<?php

namespace App\Command;

use App\Entity\Customer;
use App\Entity\Product;
use App\Enum\OrderStatus;
use App\Service\OrderService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed',
    description: 'Seed the database with sample OMS data',
)]
final class SeedCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly OrderService $orderService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $existing = $this->entityManager->getRepository(Customer::class)->count([]);
        if ($existing > 0) {
            $io->warning('Database already has data. Skipping seed.');

            return Command::SUCCESS;
        }

        $customers = [
            (new Customer())
                ->setName('Acme Corp')
                ->setEmail('orders@acme.example')
                ->setPhone('+1 555-0100')
                ->setAddressLine1('123 Industrial Blvd')
                ->setCity('San Francisco')
                ->setPostalCode('94107')
                ->setCountry('USA'),
            (new Customer())
                ->setName('Globex Ltd')
                ->setEmail('procurement@globex.example')
                ->setPhone('+44 20 7946 0958')
                ->setAddressLine1('42 Market Street')
                ->setCity('London')
                ->setPostalCode('EC1A 1BB')
                ->setCountry('UK'),
            (new Customer())
                ->setName('Initech')
                ->setEmail('buying@initech.example')
                ->setPhone('+1 555-0199')
                ->setAddressLine1('789 Office Park')
                ->setCity('Austin')
                ->setPostalCode('73301')
                ->setCountry('USA'),
        ];

        foreach ($customers as $customer) {
            $this->entityManager->persist($customer);
        }

        $products = [
            (new Product())->setSku('SKU-001')->setName('Wireless Mouse')->setDescription('Ergonomic wireless mouse')->setPrice('29.99')->setStockQuantity(150),
            (new Product())->setSku('SKU-002')->setName('Mechanical Keyboard')->setDescription('RGB mechanical keyboard')->setPrice('89.99')->setStockQuantity(75),
            (new Product())->setSku('SKU-003')->setName('USB-C Hub')->setDescription('7-in-1 USB-C hub')->setPrice('49.99')->setStockQuantity(200),
            (new Product())->setSku('SKU-004')->setName('Monitor Stand')->setDescription('Adjustable monitor stand')->setPrice('39.99')->setStockQuantity(8),
            (new Product())->setSku('SKU-005')->setName('Webcam HD')->setDescription('1080p webcam with mic')->setPrice('59.99')->setStockQuantity(45),
        ];

        foreach ($products as $product) {
            $this->entityManager->persist($product);
        }

        $this->entityManager->flush();

        $order1 = $this->orderService->createOrder($customers[0]->getId(), 'Rush delivery requested');
        $this->orderService->addItem($order1, $products[0]->getId(), 10);
        $this->orderService->addItem($order1, $products[2]->getId(), 5);
        $this->orderService->setShippingAndTax($order1, '15.00', '12.50');
        $this->orderService->submitOrder($order1);
        $this->orderService->updateStatus($order1, OrderStatus::Confirmed);

        $order2 = $this->orderService->createOrder($customers[1]->getId());
        $this->orderService->addItem($order2, $products[1]->getId(), 3);
        $this->orderService->addItem($order2, $products[4]->getId(), 2);
        $this->orderService->submitOrder($order2);

        $order3 = $this->orderService->createOrder($customers[2]->getId(), 'Draft order for review');
        $this->orderService->addItem($order3, $products[3]->getId(), 2);

        $io->success('Seeded 3 customers, 5 products, and 3 sample orders.');

        return Command::SUCCESS;
    }
}
