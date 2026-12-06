<?php

namespace App\Http\Middleware;

use App\Livewire\Certificates\CertificateTemplateSettings;
use App\Livewire\Finance\ExpenseCategories;
use App\Livewire\Settings\InstituteSettings;
use App\Livewire\Settings\Profile;
use App\Livewire\Settings\Security;
use App\Livewire\Users\UserForm;
use Closure;
use Flux\Flux;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

use function Livewire\on;

/**
 * Keeps the public demo usable for the next visitor. Plain requests are
 * stopped here; Livewire actions all arrive on one endpoint, so they are
 * stopped by component and method in watchLivewire().
 */
class BlockInDemo
{
    /** Route names that write files or sign-in details. */
    private const ROUTES = [
        'livewire.upload-file',
        'passkey.store',
        'passkey.destroy',
        'two-factor.enable',
        'two-factor.disable',
        'two-factor.confirm',
        'two-factor.regenerate-recovery-codes',
    ];

    /** @var array<class-string, list<string>> */
    private const CALLS = [
        InstituteSettings::class => ['save'],
        CertificateTemplateSettings::class => ['save', 'removeBackground'],
        ExpenseCategories::class => ['save'],
        UserForm::class => ['save'],
        Profile::class => ['updateProfileInformation'],
        Security::class => ['updatePassword', 'deletePasskey', 'enable', 'confirmTwoFactor', 'disable'],
    ];

    public static function active(): bool
    {
        return (bool) config('tadreeb.demo');
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (self::active() && in_array($request->route()?->getName(), self::ROUTES, true)) {
            abort(403, __('This is turned off in the demo.'));
        }

        return $next($request);
    }

    public static function watchLivewire(): void
    {
        on('call', function ($component, string $method, $params, $context, Closure $returnEarly) {
            if (! self::active() || ! in_array($method, self::CALLS[$component::class] ?? [], true)) {
                return;
            }

            Flux::toast(variant: 'warning', text: __('This is turned off in the demo.'));
            $returnEarly();
        });
    }
}
