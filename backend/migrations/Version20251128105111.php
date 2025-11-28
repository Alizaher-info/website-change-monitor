<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251128105111 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE change_detection (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, url_id INTEGER NOT NULL, old_crawl_id INTEGER NOT NULL, new_crawl_id INTEGER NOT NULL, ai_description CLOB NOT NULL, detected_at DATETIME NOT NULL --(DC2Type:datetime_immutable)
        , status VARCHAR(50) NOT NULL, CONSTRAINT FK_4D28C4A581CFDAE7 FOREIGN KEY (url_id) REFERENCES url (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_4D28C4A54B03C9A7 FOREIGN KEY (old_crawl_id) REFERENCES crawl_result (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_4D28C4A5677281A6 FOREIGN KEY (new_crawl_id) REFERENCES crawl_result (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_4D28C4A581CFDAE7 ON change_detection (url_id)');
        $this->addSql('CREATE INDEX IDX_4D28C4A54B03C9A7 ON change_detection (old_crawl_id)');
        $this->addSql('CREATE INDEX IDX_4D28C4A5677281A6 ON change_detection (new_crawl_id)');
        $this->addSql('CREATE TABLE crawl_result (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, url_id INTEGER NOT NULL, content CLOB NOT NULL, crawled_at DATETIME NOT NULL --(DC2Type:datetime_immutable)
        , status VARCHAR(50) NOT NULL, error_message CLOB DEFAULT NULL, http_status_code INTEGER DEFAULT NULL, CONSTRAINT FK_D8C11EED81CFDAE7 FOREIGN KEY (url_id) REFERENCES url (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_D8C11EED81CFDAE7 ON crawl_result (url_id)');
        $this->addSql('CREATE TABLE url (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, url VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, active BOOLEAN NOT NULL, created_at DATETIME NOT NULL --(DC2Type:datetime_immutable)
        , last_crawled_at DATETIME DEFAULT NULL --(DC2Type:datetime_immutable)
        )');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE change_detection');
        $this->addSql('DROP TABLE crawl_result');
        $this->addSql('DROP TABLE url');
    }
}
