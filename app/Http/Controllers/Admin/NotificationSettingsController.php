<?php

namespace App\Http\Controllers\Admin;

use App\Application\Admin\NotificationSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateNotificationSettingsRequest;
use Illuminate\Http\RedirectResponse;

class NotificationSettingsController extends Controller
{
    public function update(UpdateNotificationSettingsRequest $request, NotificationSettings $settings): RedirectResponse
    {
        try {
            $settings->save($request->boolean('enabled'), $request->credential(), $request->boolean('remove_credentials'), $request->input('mode', 'direct'), $request->input('relay_url'), $request->input('relay_token'));
        } catch (\RuntimeException) {
            return back()->withErrors(['notification_settings' => 'Notification settings could not be saved. Check that the server .env and its directory are writable, then try again.']);
        }

        return redirect()->route('admin.settings.edit')->with('notification_status', 'Mobile notification settings saved. The mail scheduler must be running to deliver alerts.');
    }
}
