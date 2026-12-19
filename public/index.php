<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\App;
use App\Core\Router;
use App\Modules\CashBankAccounts\CashBankAccountsRoutes;
use App\Modules\CashTransfers\CashTransfersRoutes;
use App\Modules\CatalogAuth\CatalogAuthRoutes;
use App\Modules\CatalogBootstrap\CatalogBootstrapRoutes;
use App\Modules\CatalogProducts\CatalogProductsRoutes;
use App\Modules\CatalogSections\CatalogSectionsRoutes;
use App\Modules\CatalogSettings\CatalogSettingsRoutes;
use App\Modules\Categories\CategoriesRoutes;
use App\Modules\Customers\CustomersRoutes;
use App\Modules\Dashboard\DashboardRoutes;
use App\Modules\DeliveryChallans\DeliveryChallansRoutes;
use App\Modules\Email\EmailRoutes;
use App\Modules\EmailTemplates\EmailTemplatesRoutes;
use App\Modules\Estimates\EstimatesRoutes;
use App\Modules\Expenses\ExpensesRoutes;
use App\Modules\Investments\InvestmentsRoutes;
use App\Modules\Notes\NotesRoutes;
use App\Modules\OtherIncome\OtherIncomeRoutes;
use App\Modules\Payments\PaymentsRoutes;
use App\Modules\Products\ProductsRoutes;
use App\Modules\Purchases\PurchasesRoutes;
use App\Modules\Repairs\RepairsRoutes;
use App\Modules\Reports\ReportsRoutes;
use App\Modules\Sales\SalesRoutes;
use App\Modules\SalesOrders\SalesOrdersRoutes;
use App\Modules\Settings\SettingsRoutes;
use App\Modules\Seo\SeoRoutes;
use App\Modules\Suppliers\SuppliersRoutes;
use App\Modules\Uploads\UploadsRoutes;

$router = new Router();

CategoriesRoutes::register($router);
SuppliersRoutes::register($router);
CustomersRoutes::register($router);
ProductsRoutes::register($router);
PurchasesRoutes::register($router);
SalesRoutes::register($router);
PaymentsRoutes::register($router);
RepairsRoutes::register($router);
EstimatesRoutes::register($router);
SalesOrdersRoutes::register($router);
DeliveryChallansRoutes::register($router);
ExpensesRoutes::register($router);
InvestmentsRoutes::register($router);
NotesRoutes::register($router);
OtherIncomeRoutes::register($router);
CashBankAccountsRoutes::register($router);
CashTransfersRoutes::register($router);
EmailTemplatesRoutes::register($router);
EmailRoutes::register($router);
DashboardRoutes::register($router);
ReportsRoutes::register($router);
SettingsRoutes::register($router);

CatalogBootstrapRoutes::register($router);
CatalogAuthRoutes::register($router);
CatalogSettingsRoutes::register($router);
CatalogSectionsRoutes::register($router);
CatalogProductsRoutes::register($router);

UploadsRoutes::register($router);
SeoRoutes::register($router);

(new App($router))->run();
