<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20270102152444 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE followed_lists (created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, user_id INT NOT NULL, list_id INT NOT NULL, PRIMARY KEY (user_id, list_id))');
        $this->addSql('CREATE INDEX IDX_9BB17217A76ED395 ON followed_lists (user_id)');
        $this->addSql('CREATE INDEX IDX_9BB172173DAE168B ON followed_lists (list_id)');
        $this->addSql('ALTER TABLE followed_lists ADD CONSTRAINT FK_9BB17217A76ED395 FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE followed_lists ADD CONSTRAINT FK_9BB172173DAE168B FOREIGN KEY (list_id) REFERENCES lists (list_id) ON DELETE CASCADE NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE followed_lists DROP CONSTRAINT FK_9BB17217A76ED395');
        $this->addSql('ALTER TABLE followed_lists DROP CONSTRAINT FK_9BB172173DAE168B');
        $this->addSql('DROP TABLE followed_lists');
    }
}
