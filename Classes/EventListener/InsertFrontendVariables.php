<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Variables.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendVariables\EventListener;

use Doctrine\DBAL\Exception;
use Error;
use InvalidArgumentException;
use JsonException;
use PSBits\Foundation\Utility\Typo3VersionUtility;
use PSBits\FrontendVariables\Service\FrontendVariableService;
use Psr\Container\ContainerExceptionInterface;
use ReflectionException;
use RuntimeException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Exception\Page\BrokenRootLineException;
use TYPO3\CMS\Core\Exception\Page\CircularRootLineException;
use TYPO3\CMS\Core\Exception\Page\PageNotFoundException;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;
use TYPO3\CMS\Frontend\Event\AfterCacheableContentIsGeneratedEvent;

use function array_keys;
use function array_values;
use function str_replace;

class InsertFrontendVariables
{
    public function __construct(
        protected readonly FrontendVariableService $frontendVariableService,
    ) {
    }

    /**
     * @throws BrokenRootLineException
     * @throws CircularRootLineException
     * @throws ContainerExceptionInterface
     * @throws Error
     * @throws Exception
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     * @throws ExtensionConfigurationPathDoesNotExistException
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws NoServerRequestGivenException // t3:14
     * @throws PageNotFoundException
     * @throws ReflectionException
     * @throws RuntimeException
     */
    public function __invoke(AfterCacheableContentIsGeneratedEvent $event): void
    {
        $frontendVariables = $this->frontendVariableService->getVariablesForRootline(
            $event->getRequest()
                ->getAttribute('routing')
                ->getPageId(),
        );
        $markerReplacements = $this->frontendVariableService->getReplacementArray($frontendVariables);

        if (Typo3VersionUtility::isAtLeast('14.0')) {
            $event->setContent(
                str_replace(
                    array_keys($markerReplacements),
                    array_values($markerReplacements),
                    $event->getContent(),
                ),
            );
        } else {
            // Up to TYPO3 v13 the generated content lives on the TypoScriptFrontendController.
            $event->getController()->content = str_replace(
                array_keys($markerReplacements),
                array_values($markerReplacements),
                $event->getController()->content,
            );
        }
    }
}
