<?php

namespace App\Http\Controllers\Admin;

use App\Application\Admin\SaveServerSettings;
use App\Domain\Mail\ServerEndpoint;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateServerSettingsRequest;
use App\Infrastructure\Mail\ProtocolProbe;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class ServerSettingsController extends Controller
{
    public function edit(): View
    {
        $saved = is_file(config('webmail.setup.deployment_path')) ? json_decode(file_get_contents(config('webmail.setup.deployment_path')), true) : [];

        return view('admin.settings', ['deployment' => ['mail_preset' => $saved['mail_preset'] ?? 'custom',
            'name' => config('app.name'), 'theme' => config('webmail.default_theme'),
            'max_attachment_bytes' => config('webmail.max_attachment_bytes'),
            'default_profile' => config('mailservers.default'), 'profiles' => config('mailservers.profiles')]]);
    }

    public function update(UpdateServerSettingsRequest $request, SaveServerSettings $save, ProtocolProbe $probe): RedirectResponse
    {
        $deployment = $request->deployment();
        if ($request->input('intent') === 'test') {
            $results = [];
            foreach (['imap', 'smtp'] as $protocol) {
                $results[$protocol] = $probe->connectivity(ServerEndpoint::fromArray($deployment['profiles']['default'][$protocol]));
            }

            return back()->withInput($request->safe()->except('current_password'))->with('connection_results', $results);
        }
        try {
            $save->handle($deployment);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['settings' => $exception->getMessage()]);
        }

        return redirect()->route('admin.settings.edit')->with('status', 'Server settings saved. Mailbox users must sign in again when their server or access policy changes.');
    }
}
