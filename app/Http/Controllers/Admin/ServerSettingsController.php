<?php

namespace App\Http\Controllers\Admin;

use App\Application\Admin\NotificationSettings;
use App\Application\Admin\SaveServerSettings;
use App\Application\Mobile\MobileInstallation;
use App\Domain\Mail\ServerEndpoint;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateServerSettingsRequest;
use App\Infrastructure\Mail\ProtocolProbe;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class ServerSettingsController extends Controller
{
    public function edit(NotificationSettings $settings): View
    {
        $notification = $settings->saved();
        $saved = is_file(config('webmail.setup.deployment_path')) ? json_decode(file_get_contents(config('webmail.setup.deployment_path')), true) : [];

        return view('admin.settings', ['notifications' => ['enabled' => $notification['enabled'] ?? config('services.firebase.push_enabled', false), 'configured' => ! empty($notification['credentials']), 'unreadable' => $notification['unreadable'] ?? false, 'mode' => $notification['mode'] ?? (config('push-relay.host_enabled') ? 'direct' : 'relay'), 'relay_url' => $notification['relay_url'] ?? config('push-relay.client_url'), 'relay_configured' => filled($notification['relay_token'] ?? config('push-relay.client_token')), 'installation_id' => app(MobileInstallation::class)->id()], 'deployment' => ['mail_preset' => $saved['mail_preset'] ?? 'custom',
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
