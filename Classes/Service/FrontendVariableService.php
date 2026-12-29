<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Variables.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendVariables\Service;

use Doctrine\DBAL\Exception;
use Error;
use InvalidArgumentException;
use JsonException;
use PSBits\Foundation\Service\ExtensionInformationService;
use PSBits\FrontendVariables\Data\ExtensionInformation;
use PSBits\FrontendVariables\Domain\Model\FrontendVariable;
use PSBits\FrontendVariables\Domain\Repository\FrontendVariableRepository;
use Psr\Container\ContainerExceptionInterface;
use ReflectionException;
use RuntimeException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Exception\Page\BrokenRootLineException;
use TYPO3\CMS\Core\Exception\Page\CircularRootLineException;
use TYPO3\CMS\Core\Exception\Page\PageNotFoundException;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\RootlineUtility;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;

class FrontendVariableService
{
    public function __construct(
        protected readonly ExtensionInformation        $extensionInformation,
        protected readonly ExtensionInformationService $extensionInformationService,
        protected readonly FrontendVariableRepository  $frontendVariableRepository,
    ) {
    }

    /**
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     * @throws ExtensionConfigurationPathDoesNotExistException
     * @throws InvalidArgumentException
     */
    public function getMarkerBegin(): string
    {
        return $this->getSettings()['markerBegin'];
    }

    /**
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     * @throws ExtensionConfigurationPathDoesNotExistException
     * @throws InvalidArgumentException
     */
    public function getMarkerEnd(): string
    {
        return $this->getSettings()['markerEnd'];
    }

    /**
     * @param array<string, FrontendVariable> $variables
     * @return array<string, string>
     * @throws ContainerExceptionInterface
     * @throws Error
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     * @throws ExtensionConfigurationPathDoesNotExistException
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws NoServerRequestGivenException // t3:14
     * @throws ReflectionException
     * @throws RuntimeException
     */
    public function getReplacementArray(array $variables): array
    {
        $replacementArray = [];

        foreach ($variables as $variable) {
            $maskedName                    = $this->getMarkerBegin() . $variable->getName() . $this->getMarkerEnd();
            $replacementArray[$maskedName] = $variable->getValue();
        }

        return $replacementArray;
    }

    /**
     * @return array<string, FrontendVariable>
     * @throws BrokenRootLineException
     * @throws CircularRootLineException
     * @throws Exception
     * @throws InvalidArgumentException
     * @throws PageNotFoundException
     */
    public function getVariablesForRootline(int $pid): array
    {
        $frontendVariables = [];
        $variables         = $this->frontendVariableRepository->findByPid(0);

        /** @var FrontendVariable $variable */
        foreach ($variables as $variable) {
            $frontendVariables[$variable->getName()] = $variable;
        }

        $rootLine = array_reverse(
            GeneralUtility::makeInstance(RootlineUtility::class, $pid)
                ->get(),
        );

        foreach ($rootLine as $page) {
            $variables = $this->frontendVariableRepository->findByPid($page['uid']);

            /** @var FrontendVariable $variable */
            foreach ($variables as $variable) {
                $frontendVariables[$variable->getName()] = $variable;
            }
        }

        return $frontendVariables;
    }

    /**
     * @return array<string, mixed>
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     * @throws ExtensionConfigurationPathDoesNotExistException
     * @throws InvalidArgumentException
     */
    private function getSettings(): array
    {
        return $this->extensionInformationService->getConfiguration(
            $this->extensionInformation,
            'features.frontendVariables',
        );
    }
}
