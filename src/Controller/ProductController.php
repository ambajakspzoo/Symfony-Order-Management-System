<?php

namespace App\Controller;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/products')]
final class ProductController extends AbstractController
{
    #[Route('', name: 'products_index')]
    public function index(ProductRepository $productRepository): Response
    {
        return $this->render('product/index.html.twig', [
            'products' => $productRepository->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'products_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
    ): Response {
        $product = new Product();

        if ($request->isMethod('POST')) {
            $this->hydrateFromRequest($product, $request);
            $errors = $validator->validate($product);

            if (\count($errors) === 0) {
                $entityManager->persist($product);
                $entityManager->flush();
                $this->addFlash('success', 'Product created.');

                return $this->redirectToRoute('products_index');
            }

            $this->addFlash('error', 'Please fix validation errors.');
        }

        return $this->render('product/form.html.twig', [
            'product' => $product,
            'title' => 'New Product',
        ]);
    }

    private function hydrateFromRequest(Product $product, Request $request): void
    {
        $product
            ->setSku((string) $request->request->get('sku'))
            ->setName((string) $request->request->get('name'))
            ->setDescription($request->request->get('description') ?: null)
            ->setPrice((string) $request->request->get('price', '0'))
            ->setStockQuantity((int) $request->request->get('stockQuantity', 0))
            ->setActive($request->request->getBoolean('active', true));
    }
}
