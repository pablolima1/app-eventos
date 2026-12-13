<?php

namespace App\Providers;

use App\Enums\StatusUsuario;
use App\Models\Evento;
use App\Models\Local;
use App\Models\Presenca;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\LaravelTypeScriptTransformer\TypeScriptTransformerApplicationServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Gerador de tipos TS (pacote require-dev): ausente no pacote de produção.
        if (class_exists(TypeScriptTransformerApplicationServiceProvider::class)) {
            $this->app->register(TypeScriptTransformerServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Painel administrativo: só a equipe (admin e moderador) com conta ativa.
        // API do app: por usuário logado ou, sem login, por IP.
        RateLimiter::for('api', function (Request $request): Limit {
            $user = $request->user();

            return Limit::perMinute(120)->by($user instanceof User ? "user:{$user->id}" : 'ip:'.$request->ip());
        });

        // Login do app, por IP (os limites por telefone ficam no AuthService).
        RateLimiter::for('login-app', fn (Request $request): Limit => Limit::perMinute(10)->by('ip:'.$request->ip()));

        Gate::define('acessar-painel', fn (User $user): bool => $user->papel->acessaPainel()
            && $user->status === StatusUsuario::Ativo);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Em produção, todas as URLs geradas usam HTTPS (o .htaccess redireciona o HTTP).
        URL::forceHttps(app()->isProduction());

        $proxies = config('app.trusted_proxies');

        if (is_string($proxies) && $proxies !== '') {
            TrustProxies::at($proxies === '*' ? '*' : explode(',', $proxies));
        }

        // Em desenvolvimento, acusa lazy loading (N+1), atributos inexistentes etc.
        Model::shouldBeStrict(! app()->isProduction());

        // Tipos polimórficos (denúncias, tokens do Sanctum) gravados com nome curto, não com a classe.
        Relation::enforceMorphMap([
            'user' => User::class,
            'presenca' => Presenca::class,
            'evento' => Evento::class,
            'local' => Local::class,
        ]);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
