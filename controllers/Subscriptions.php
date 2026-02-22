<?php

declare(strict_types=1);

namespace Initbiz\CumulusSubscriptions\Controllers;

use BackendMenu;
use Backend\Classes\Controller;

/**
 * Subscriptions Back-end Controller
 */
class Subscriptions extends Controller
{
    public $implement = [
        'Backend.Behaviors.FormController',
        'Backend.Behaviors.ListController'
    ];

    /**
     * @var array Permissions required to view this page.
     */
    public $requiredPermissions = ['initbiz.cumulussubscriptions.access_subscriptions'];

    public $formConfig = 'config_form.yaml';
    public $listConfig = 'config_list.yaml';

    public function __construct()
    {
        parent::__construct();

        BackendMenu::setContext('Initbiz.CumulusCore', 'cumulus-main-menu', 'cumulus-side-menu-subscriptions');
    }
}
