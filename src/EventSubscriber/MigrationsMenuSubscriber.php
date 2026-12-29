<?php

declare(strict_types=1);

namespace vardumper\IbexaAutomaticMigrationsBundle\EventSubscriber;

use Ibexa\AdminUi\Menu\Event\ConfigureMenuEvent;
use Ibexa\AdminUi\Menu\MainMenuBuilder;
use Ibexa\AdminUi\Menu\MenuItemFactory;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final class MigrationsMenuSubscriber implements EventSubscriberInterface
{
    private const ITEM_ADMIN__MIGRATIONS = 'main__admin__migrations';

    /** Routes under the Migrations item; the settings route must light it up too. */
    private const MIGRATIONS_ROUTES = ['migrations_list', 'migrations_settings'];

    private MenuItemFactory $menuItemFactory;

    private PermissionResolver $permissionResolver;

    private RequestStack $requestStack;

    public function __construct(
        MenuItemFactory $menuItemFactory,
        PermissionResolver $permissionResolver,
        ?RequestStack $requestStack = null
    ) {
        $this->menuItemFactory = $menuItemFactory;
        $this->permissionResolver = $permissionResolver;
        $this->requestStack = $requestStack ?? new RequestStack();
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ConfigureMenuEvent::MAIN_MENU => ['onMainMenuConfigure', 0],
        ];
    }

    public function onMainMenuConfigure(ConfigureMenuEvent $event): void
    {
        $menu = $event->getMenu();

        if (!$this->permissionResolver->hasAccess('setup', 'system_info')) {
            return;
        }

        $menu->getChild(MainMenuBuilder::ITEM_ADMIN)->addChild(
            $this->menuItemFactory->createItem(
                self::ITEM_ADMIN__MIGRATIONS,
                [
                    'label' => 'Migrations',
                    'route' => 'migrations_list',
                    'current' => $this->isMigrationsRoute(),
                    'attributes' => [
                        'class' => 'custom-menu-item',
                    ],
                    'linkAttributes' => [
                        'class' => 'custom-menu-item-link',
                    ],
                ]
            )
        );
    }

    private function isMigrationsRoute(): bool
    {
        $request = $this->requestStack->getCurrentRequest();

        if ($request === null) {
            return false;
        }

        return \in_array($request->attributes->get('_route'), self::MIGRATIONS_ROUTES, true);
    }
}
