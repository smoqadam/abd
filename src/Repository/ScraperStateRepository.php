<?php

namespace App\Repository;

use App\Entity\ScraperState;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ScraperStateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ScraperState::class);
    }

    public function save(ScraperState $scraperState, bool $flush = true): void
    {
        $this->getEntityManager()->persist($scraperState);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findOrCreateForSite(string $siteName): ScraperState
    {
        $state = $this->findOneBy(['siteName' => $siteName]);

        if (!$state) {
            $state = new ScraperState();
            $state->setSiteName($siteName);
            $state->setLastScrapedPage(0);
            $state->setLastScrapedAt(new \DateTime());
            $state->setTotalBooksScraped(0);
            $state->setScrapingEnabled(true);
            $this->save($state);
        }

        return $state;
    }

    public function resetSite(string $siteName): void
    {
        $state = $this->findOrCreateForSite($siteName);
        $state->setLastScrapedPage(0);
        $state->setLastScrapedAt(new \DateTime());
        $this->save($state);
    }

    public function resetAll(): void
    {
        $states = $this->findAll();
        foreach ($states as $state) {
            $state->setLastScrapedPage(0);
            $state->setLastScrapedAt(new \DateTime());
            $this->save($state, false);
        }
        $this->getEntityManager()->flush();
    }
}
