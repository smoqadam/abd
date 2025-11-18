<?php

namespace App\Controller;

use App\Repository\BookRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'home')]
    public function index(Request $request, BookRepository $bookRepository): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 50; // Books per page

        $totalBooks = $bookRepository->count([]);
        $books = $bookRepository->findBy([], ['scrapedAt' => 'DESC'], $limit, ($page - 1) * $limit);

        $totalPages = (int) ceil($totalBooks / $limit);

        return $this->render('home/index.html.twig', [
            'books' => $books,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalBooks' => $totalBooks,
        ]);
    }
}
