<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260603200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store only the last four card digits and remove CVV from payment details.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE payment_details ADD card_last_four VARCHAR(4) DEFAULT NULL');
        $this->addSql('UPDATE payment_details SET card_last_four = RIGHT(REPLACE(card_number, "*", ""), 4)');
        $this->addSql('ALTER TABLE payment_details DROP card_number, DROP cvv');
        $this->addSql('ALTER TABLE payment_details CHANGE card_last_four card_last_four VARCHAR(4) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE payment_details ADD card_number VARCHAR(255) DEFAULT NULL, ADD cvv VARCHAR(10) NOT NULL DEFAULT ""');
        $this->addSql('UPDATE payment_details SET card_number = CONCAT("************", card_last_four)');
        $this->addSql('ALTER TABLE payment_details DROP card_last_four');
        $this->addSql('ALTER TABLE payment_details CHANGE card_number card_number VARCHAR(255) NOT NULL');
    }
}
