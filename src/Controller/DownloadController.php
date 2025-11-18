<?php

namespace App\Controller;

use App\Message\DownloadBookMessage;
use App\Repository\BookRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;

class DownloadController extends AbstractController
{
    #[Route('/download/{id}', name: 'download')]
    public function download(int $id, BookRepository $bookRepository, MessageBusInterface $messageBus): Response
    {
        $book = $bookRepository->find($id);

        if (!$book) {
            throw $this->createNotFoundException('Book not found');
        }

        // Dispatch the message to the queue for background processing
        $messageBus->dispatch(new DownloadBookMessage($book->getId()));

        $this->addFlash('success', 'Download started in background for: ' . $book->getTitle());

        return $this->redirectToRoute('home');
    }
}
