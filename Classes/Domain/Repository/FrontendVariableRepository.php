<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Variables.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendVariables\Domain\Repository;

use PSBits\FrontendVariables\Domain\Model\FrontendVariable;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * @extends Repository<FrontendVariable>
 */
class FrontendVariableRepository extends Repository
{
    /**
     * @return QueryResultInterface<int, FrontendVariable>
     */
    public function findByPid(int $pid): QueryResultInterface
    {
        $query = $this->createQuery();
        $query->getQuerySettings()
            ->setRespectStoragePage(false);
        $query->matching($query->equals('pid', $pid));
        $query->setOrderings([
            'pid' => QueryInterface::ORDER_ASCENDING,
        ]);

        return $query->execute();
    }
}
