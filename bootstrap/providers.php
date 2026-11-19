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
];
