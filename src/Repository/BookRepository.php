<?php

namespace App\Repository;

use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    public function save(Book $book): void
    {
        $this->getEntityManager()->persist($book);
        $this->getEntityManager()->flush();
    }

    public function findAll(): array
    {
        return $this->createQueryBuilder('b')
            ->orderBy('b.scrapedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function bookExists(string $bookUrl): bool
    {
        return $this->count(['bookUrl' => $bookUrl]) > 0;
    }
}
