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

namespace Austral\EntityBundle\Tests\Fixtures;

use Austral\EntityBundle\Repository\EntityRepository;

/**
 * Concrete repository used to test the abstract EntityRepository.
 *
 * @extends EntityRepository<Note>
 */
final class NoteRepository extends EntityRepository
{
}
