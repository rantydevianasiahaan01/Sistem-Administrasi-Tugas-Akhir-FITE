<?php

declare(strict_types=1);

namespace App\Shared\Console;

use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Pengganti perintah Artisan yang mengubah skema (migrate*, db:wipe, schema:dump).
 * Menolak SEBELUM argumen/opsi dibaca, jadi opsi apa pun (mis. --database) tidak
 * sempat dijalankan. Skema hanya dikelola lewat schema/ (Sequelize).
 */
final class BlockedSchemaCommand extends Command
{
    public function __construct(string $name)
    {
        parent::__construct($name);
        $this->setDescription('Diblokir: skema database hanya dikelola lewat schema/ (Sequelize).');
        $this->ignoreValidationErrors();
    }

    public function run(InputInterface $input, OutputInterface $output): int
    {
        throw new RuntimeException(sprintf(
            "Perintah '%s' diblokir. Skema database hanya dikelola lewat schema/ (Sequelize). Lihat docs/SCHEMA.md.",
            $this->getName(),
        ));
    }
}
