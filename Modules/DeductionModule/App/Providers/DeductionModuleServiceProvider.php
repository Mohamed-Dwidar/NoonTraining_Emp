<?php

namespace Modules\DeductionModule\App\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\View;
use Modules\DeductionModule\Services\DeductionService;

class DeductionModuleServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'DeductionModule';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'deductionmodules';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    // protected array $commands = [];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        // Badge on «خصوماتي» in the employee nav: deductions the employee has not opened yet.
        View::composer('layoutmodule::employee.nav', function ($view) {
            $user = auth()->guard('employee')->user();
            $view->with('unseenDeductions', $user
                ? app(DeductionService::class)->unseenCountForEmployee((int) $user->userable_id)
                : 0);
        });
    }

    /**
     * Define module schedules.
     *
     * @param $schedule
     */
    // protected function configureSchedules(Schedule $schedule): void
    // {
    //     $schedule->command('inspire')->hourly();
    // }
}
