composer create-project laravel/laravel="11.0.*" my-project
php artisan make:model Student -mcr
composer require yajra/laravel-datatables-oracle
Optional: php artisan vendor:publish --provider="Yajra\DataTables\DataTablesServiceProvider"