<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Modules\IdentityAccess\Providers\IdentityAccessServiceProvider::class,
    App\Modules\Customer\Providers\CustomerServiceProvider::class,
    App\Modules\WasteSorting\Providers\WasteSortingServiceProvider::class,
    App\Modules\WasteBank\Providers\WasteBankServiceProvider::class,
    App\Modules\OrganicMaggot\Providers\OrganicMaggotServiceProvider::class,
    App\Modules\Residue\Providers\ResidueServiceProvider::class,
    App\Modules\Catfish\Providers\CatfishServiceProvider::class,
    App\Modules\Finance\Providers\FinanceServiceProvider::class,
    App\Modules\Partnership\Providers\PartnershipServiceProvider::class,
    App\Modules\Inventory\Providers\InventoryServiceProvider::class,
    App\Modules\Archive\Providers\ArchiveServiceProvider::class,
    App\Modules\Operations\Providers\OperationsServiceProvider::class,
    App\Modules\Tickets\Providers\TicketsServiceProvider::class,
    App\Modules\Help\Providers\HelpServiceProvider::class,
    App\Modules\Facilities\Providers\FacilitiesServiceProvider::class,
    App\Modules\Reviews\Providers\ReviewsServiceProvider::class,
    App\Modules\Notifications\Providers\NotificationsServiceProvider::class,
    App\Modules\Search\Providers\SearchServiceProvider::class,
    App\Modules\Reports\Providers\ReportsServiceProvider::class,
];
