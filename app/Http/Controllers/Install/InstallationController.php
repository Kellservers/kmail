<?php

namespace App\Http\Controllers\Install;

use App\Application\Installation\CheckRequirements;
use App\Application\Installation\FinalizeInstallation;
use App\Application\Installation\SaveDatabaseSettings;
use App\Application\Installation\TestDatabase;
use App\Domain\Mail\ServerEndpoint;
use App\Http\Controllers\Controller;
use App\Http\Requests\Install\StoreInstallationRequest;
use App\Http\Requests\Install\TestDatabaseRequest;
use App\Infrastructure\Mail\ProtocolProbe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class InstallationController extends Controller
{
    public function show(Request $request, CheckRequirements $requirements): View
    {
        $step = min(7, max(1, $request->integer('step', 1)));
        if ($step > 1 && ! $request->session()->get('installation.requirements')) {
            $step = 2;
        }
        if ($step > 3 && ! $request->session()->get('installation.database')) {
            $step = 3;
        }
        if ($step > 4 && ! $request->session()->has('installation.deployment')) {
            $step = 4;
        }
        if ($step === 7) {
            $step = 6;
        }

        return view('install.wizard', ['step' => $step, 'checks' => $requirements->handle(),
            'deployment' => $request->session()->get('installation.deployment', []),
            'databaseSettings' => $this->databaseSettings(),
            'connectionResults' => $request->session()->get('installation.connections', [])]);
    }

    public function requirements(Request $request, CheckRequirements $requirements): RedirectResponse
    {
        if (in_array(false, $requirements->handle(), true)) {
            return back()->withErrors(['installation' => 'Resolve the failed system checks before continuing.']);
        }
        $request->session()->put('installation.requirements', true);

        return redirect()->route('install.show', ['step' => 3])->with('success', 'System requirements verified.');
    }

    public function database(TestDatabaseRequest $request, TestDatabase $database, SaveDatabaseSettings $save): RedirectResponse
    {
        try {
            $settings = $request->validated();
            if ($request->input('db_action', 'test') === 'test') {
                $database->handle($settings);
            }
            $save->handle($settings);
        } catch (RuntimeException $exception) {
            return back()->withInput($request->except('db_password'))->withErrors(['installation' => $exception->getMessage()]);
        }
        if ($request->input('db_action') === 'save') {
            return redirect()->route('install.show', ['step' => 3])->with('database_status', 'Database settings saved. Test the connection to continue.');
        }
        $request->session()->put('installation.database', true);

        return redirect()->route('install.show', ['step' => 4])->with('database_status', 'Database connection verified and saved.');
    }

    public function configure(StoreInstallationRequest $request, ProtocolProbe $probe): RedirectResponse
    {
        $request->session()->put('installation.deployment', $request->deployment());
        $request->session()->forget('installation.connections');
        if ($request->input('intent') === 'test') {
            return $this->connections($request, $probe);
        }

        return redirect()->route('install.show', ['step' => 5])->with('success', 'Mail server settings saved.');
    }

    public function connections(Request $request, ProtocolProbe $probe): RedirectResponse
    {
        $deployment = $request->session()->get('installation.deployment');
        abort_unless(is_array($deployment), 409);
        $profile = $deployment['profiles']['default'];
        $results = [];
        foreach (['imap', 'smtp'] as $protocol) {
            $results[$protocol] = $probe->connectivity(ServerEndpoint::fromArray($profile[$protocol]));
        }
        $request->session()->put('installation.connections', $results);
        $request->session()->flash('connection_results', $results);

        return redirect()->route('install.show', ['step' => 5]);
    }

    public function finalize(Request $request, FinalizeInstallation $finalize): View|RedirectResponse
    {
        abort_unless($request->session()->get('installation.requirements') && $request->session()->get('installation.database'), 409);
        $deployment = $request->session()->get('installation.deployment');
        abort_unless(is_array($deployment), 409);
        $admin = $request->validate(['confirm' => ['accepted'], 'admin_name' => ['required', 'string', 'max:80'], 'admin_email' => ['required', 'email', 'max:255'], 'admin_password' => ['required', 'string', 'min:12', 'confirmed']]);
        try {
            $finalize->handle($deployment, ['name' => $admin['admin_name'], 'email' => $admin['admin_email'], 'password' => $admin['admin_password']]);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['installation' => $exception->getMessage()]);
        }
        $request->session()->forget('installation');
        $request->session()->flash('success', 'Kmail installation is complete. Browser setup is now locked.');
        $request->session()->regenerateToken();

        if ($request->header('X-Kmail-Form') === 'true') {
            $request->session()->put('installation_completed', true);

            return redirect()->route('install.complete');
        }

        return view('install.complete');
    }

    public function complete(Request $request): View
    {
        abort_unless($request->session()->get('installation_completed'), 404);

        return view('install.complete');
    }

    /** @return array<string, mixed> */
    private function databaseSettings(): array
    {
        $driver = config('database.default', 'mysql');
        $connection = config('database.connections.'.$driver, []);

        return [
            'db_connection' => $driver, 'db_host' => $connection['host'] ?? '127.0.0.1',
            'db_port' => $connection['port'] ?? 3306, 'db_database' => $connection['database'] ?? 'kmail',
            'db_username' => $connection['username'] ?? 'root', 'db_password' => $connection['password'] ?? '',
        ];
    }
}
