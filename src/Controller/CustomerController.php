<?php

namespace App\Controller;

use App\Entity\Customer;
use App\Repository\CustomerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/customers')]
final class CustomerController extends AbstractController
{
    #[Route('', name: 'customers_index')]
    public function index(CustomerRepository $customerRepository): Response
    {
        return $this->render('customer/index.html.twig', [
            'customers' => $customerRepository->findAllOrderedByName(),
        ]);
    }

    #[Route('/new', name: 'customers_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
    ): Response {
        $customer = new Customer();

        if ($request->isMethod('POST')) {
            $this->hydrateFromRequest($customer, $request);
            $errors = $validator->validate($customer);

            if (\count($errors) === 0) {
                $entityManager->persist($customer);
                $entityManager->flush();
                $this->addFlash('success', 'Customer created.');

                return $this->redirectToRoute('customers_index');
            }

            $this->addFlash('error', 'Please fix validation errors.');
        }

        return $this->render('customer/form.html.twig', [
            'customer' => $customer,
            'title' => 'New Customer',
        ]);
    }

    private function hydrateFromRequest(Customer $customer, Request $request): void
    {
        $customer
            ->setName((string) $request->request->get('name'))
            ->setEmail((string) $request->request->get('email'))
            ->setPhone($request->request->get('phone') ?: null)
            ->setAddressLine1($request->request->get('addressLine1') ?: null)
            ->setAddressLine2($request->request->get('addressLine2') ?: null)
            ->setCity($request->request->get('city') ?: null)
            ->setPostalCode($request->request->get('postalCode') ?: null)
            ->setCountry($request->request->get('country') ?: null);
    }
}
