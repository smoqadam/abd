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

    /**
     * Find existing book URLs from a list of URLs
     *
     * @param array $urls Array of book URLs to check
     * @return array Array of URLs that already exist in database
     */
    public function findExistingUrls(array $urls): array
    {
        if (empty($urls)) {
            return [];
        }

        $qb = $this->createQueryBuilder('b');
        $qb->select('b.bookUrl')
            ->where($qb->expr()->in('b.bookUrl', ':urls'))
            ->setParameter('urls', $urls);

        $result = $qb->getQuery()->getResult();

        return array_column($result, 'bookUrl');
    }
}
