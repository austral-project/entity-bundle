<?php

/*
 * This file is part of the Austral Entity Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Austral\EntityBundle\Command;

use Austral\EntityBundle\Services\TextDecoder;
use Austral\ToolsBundle\Command\Base\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Austral Decode Text Command.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class DecodeTextCommand extends Command
{
  /**
   * @var string
   */
  protected string $titleCommande = 'Convert the texts saved as HTML to plain text';

  /**
   * DecodeTextCommand constructor
   *
   * @param TextDecoder $textDecoder
   */
  public function __construct(private readonly TextDecoder $textDecoder)
  {
    parent::__construct();
  }

  /**
   * {@inheritDoc}
   */
  protected function configure(): void
  {
    $this
      ->setDefinition([
        new InputOption('dry-run', null, InputOption::VALUE_NONE, 'Count the values without changing them'),
      ])
      ->setDescription($this->titleCommande)
      ->setHelp(
        <<<'EOF'
          The <info>%command.name%</info> command converts the properties with <info>#[AustralEntitySanitize('text')]</info> saved
          as HTML before Austral 4 ("L&#039;été" becomes "L'été"). Run it once, after a backup of the database.

            <info>php %command.full_name% --dry-run</info>
            <info>php %command.full_name%</info>
          EOF
      )
    ;
  }

  /**
   * {@inheritDoc}
   */
  protected function executeCommand(InputInterface $input, OutputInterface $output): void
  {
    $counts = $this->textDecoder->decode((bool) $input->getOption('dry-run'));
    foreach ($counts as $property => $count)
    {
      $output->writeln("{$property}: {$count}");
    }
    $this->viewMessage(\sprintf($input->getOption('dry-run') ? '%d values to convert' : '%d values converted', array_sum($counts)), self::MESSAGE_TYPE_SUCCESS);
  }
}
