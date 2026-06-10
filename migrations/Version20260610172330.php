<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260610172330 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Set a false default for shared soft-delete columns and align Messenger indexes with the current schema.';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE customer CHANGE is_deleted is_deleted TINYINT(1) DEFAULT 0');
        $this->addSql('ALTER TABLE employee CHANGE is_deleted is_deleted TINYINT(1) DEFAULT 0');
        $this->addSql('ALTER TABLE invoice CHANGE is_deleted is_deleted TINYINT(1) DEFAULT 0');
        $this->addSql('ALTER TABLE provider CHANGE is_deleted is_deleted TINYINT(1) DEFAULT 0');
        $this->addSql('ALTER TABLE reservation CHANGE is_deleted is_deleted TINYINT(1) DEFAULT 0');
        $this->addSql('ALTER TABLE vehicle CHANGE is_deleted is_deleted TINYINT(1) DEFAULT 0');
        $this->addSql('DROP INDEX IDX_75EA56E0FB7336F0 ON messenger_messages');
        $this->addSql('DROP INDEX IDX_75EA56E0E3BD61CE ON messenger_messages');
        $this->addSql('DROP INDEX IDX_75EA56E016BA31DB ON messenger_messages');
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 ON messenger_messages (queue_name, available_at, delivered_at, id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE reservation CHANGE is_deleted is_deleted TINYINT(1) DEFAULT NULL');
        $this->addSql('ALTER TABLE vehicle CHANGE is_deleted is_deleted TINYINT(1) DEFAULT NULL');
        $this->addSql('DROP INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 ON messenger_messages');
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0 ON messenger_messages (queue_name)');
        $this->addSql('CREATE INDEX IDX_75EA56E0E3BD61CE ON messenger_messages (available_at)');
        $this->addSql('CREATE INDEX IDX_75EA56E016BA31DB ON messenger_messages (delivered_at)');
        $this->addSql('ALTER TABLE invoice CHANGE is_deleted is_deleted TINYINT(1) DEFAULT NULL');
        $this->addSql('ALTER TABLE provider CHANGE is_deleted is_deleted TINYINT(1) DEFAULT NULL');
        $this->addSql('ALTER TABLE customer CHANGE is_deleted is_deleted TINYINT(1) DEFAULT NULL');
        $this->addSql('ALTER TABLE employee CHANGE is_deleted is_deleted TINYINT(1) DEFAULT NULL');
    }
}
