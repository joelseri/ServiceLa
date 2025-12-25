<?php

namespace App\Controller;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/category', name: 'admin_category_')]
#[IsGranted('ROLE_ADMIN')]
class AdminCategoryController extends AbstractController
{
    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(Request $request, CategoryRepository $categoryRepository): Response
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, (int) $request->query->get('per_page', 10));
        $offset = ($page - 1) * $limit;

        $total = $categoryRepository->countAll();
        $categories = $categoryRepository->findPaginated($limit, $offset);
        $totalPages = (int) ceil(max(1, $total) / $limit);

        return $this->render('admin/category/index.html.twig', [
            'categories' => $categories,
            'pagination' => [
                'page' => $page,
                'total' => $total,
                'pages' => $totalPages,
                'limit' => $limit,
            ],
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Traiter les mots-clés
            $keywords = $form->get('searchKeywords')->getData();
            if ($keywords) {
                $keywordArray = array_map('trim', explode(',', $keywords));
                $keywordArray = array_filter($keywordArray);
                $category->setSearchKeywords($keywordArray);
            }

            $entityManager->persist($category);
            $entityManager->flush();

            $this->addFlash('success', 'Catégorie créée avec succès!');
            return $this->redirectToRoute('admin_category_index');
        }

        return $this->render('admin/category/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CategoryType::class, $category);
        
        // Pré-remplir les mots-clés
        $form->get('searchKeywords')->setData(implode(', ', $category->getSearchKeywords()));
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Traiter les mots-clés
            $keywords = $form->get('searchKeywords')->getData();
            if ($keywords) {
                $keywordArray = array_map('trim', explode(',', $keywords));
                $keywordArray = array_filter($keywordArray);
                $category->setSearchKeywords($keywordArray);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Catégorie mise à jour avec succès!');
            return $this->redirectToRoute('admin_category_index');
        }

        return $this->render('admin/category/edit.html.twig', [
            'form' => $form,
            'category' => $category,
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $category->getId(), $request->request->get('_token'))) {
            $entityManager->remove($category);
            $entityManager->flush();
            $this->addFlash('success', 'Catégorie supprimée avec succès!');
        }

        return $this->redirectToRoute('admin_category_index');
    }
}
