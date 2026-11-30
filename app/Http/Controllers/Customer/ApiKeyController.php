<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BusinessApiKey;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Business panel → Account → API Access: create / revoke keys for the read-only Business API. */
class ApiKeyController extends Controller
{
    private const MAX_KEYS = 10;

    public function index()
    {
        $account = current_business();

        return view('customer.api-keys', [
            'keys' => BusinessApiKey::where('business_account_id', $account->id)->with('creator')->latest()->get(),
            'campaigns' => $account->campaigns()->with('profile')->oldest()->get(),
            'newKey' => session('new_api_key'),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $data = $request->validate(['name' => 'required|string|max:100']);
        $account = current_business();
        if (BusinessApiKey::where('business_account_id', $account->id)->whereNull('revoked_at')->count() >= self::MAX_KEYS) {
            throw ValidationException::withMessages(['name' => 'You can have up to '.self::MAX_KEYS.' active API keys. Revoke one first.']);
        }
        [$key, $plain] = BusinessApiKey::issue($account, $data['name'], $request->user('web'));
        $audit->log('api_key.created', $key, null, ['name' => $key->name, 'prefix' => $key->prefix]);

        // Flashed once; never stored in plain text.
        return redirect()->route('api-keys.index')->with('new_api_key', $plain)->with('status', 'API key created. Copy it now — it will not be shown again.');
    }

    public function destroy(BusinessApiKey $apiKey, AuditLogger $audit)
    {
        abort_unless($apiKey->business_account_id === current_business()->id, 404);
        if (! $apiKey->revoked_at) {
            $apiKey->forceFill(['revoked_at' => now()])->save();
            $audit->log('api_key.revoked', $apiKey, null, ['name' => $apiKey->name, 'prefix' => $apiKey->prefix]);
        }

        return back()->with('status', 'API key revoked. Requests using it now get 401.');
    }
}
