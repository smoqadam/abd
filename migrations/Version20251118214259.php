<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251118214259 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE scraper_states (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, site_name VARCHAR(255) NOT NULL, last_scraped_page INTEGER NOT NULL, last_scraped_at DATETIME NOT NULL, total_books_scraped INTEGER NOT NULL, scraping_enabled BOOLEAN NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_F6F2977465B9C3FF ON scraper_states (site_name)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE scraper_states');
    }
}
