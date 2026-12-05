<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Accounts\ResolveAccount;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\ContactGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactController extends Controller
{
    public function index(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = Contact::query()->where('user_id', $context->userId)->with('addresses');
        if (($data['q'] ?? '') !== '') {
            $term = '%'.addcslashes($data['q'], '%_\\').'%';
            $query->where(fn ($query) => $query->where('display_name', 'like', $term)->orWhereHas('addresses', fn ($addresses) => $addresses->where('normalized_address', 'like', $term)));
        }
        $contacts = $query->orderBy('display_name')->paginate(25);

        return response()->json(['data' => $contacts->map(fn (Contact $contact): array => ['id' => $contact->id, 'name' => $contact->display_name, 'emails' => $contact->addresses->pluck('address')->all()]), 'meta' => ['page' => $contacts->currentPage(), 'has_more' => $contacts->hasMorePages(), 'total' => $contacts->total()]]);
    }

    public function store(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        return $this->save($request, $account, null, $resolve);
    }

    public function update(Request $request, string $account, string $contact, ResolveAccount $resolve): JsonResponse
    {
        return $this->save($request, $account, $contact, $resolve);
    }

    private function save(Request $request, string $account, ?string $id, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $contact = $id ? Contact::query()->where('user_id', $context->userId)->whereKey($id)->firstOrFail() : new Contact;
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'emails' => ['required', 'array', 'min:1', 'max:10'], 'emails.*' => ['required', 'email:rfc', 'max:254', 'distinct']]);
        DB::transaction(function () use ($contact, $context, $data): void {
            $contact->user_id = $context->userId;
            $contact->fill(['display_name' => $data['name']])->save();
            $contact->addresses()->delete();
            foreach ($data['emails'] as $email) {
                $contact->addresses()->create(['address' => $email, 'normalized_address' => strtolower($email), 'type' => 'email']);
            }
        });

        return response()->json(['data' => ['id' => $contact->id]]);
    }

    public function destroy(Request $request, string $account, string $contact, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $request->validate(['confirmed' => ['required', 'accepted']]);
        Contact::query()->where('user_id', $context->userId)->whereKey($contact)->firstOrFail()->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    public function export(Request $request, string $account, ResolveAccount $resolve): StreamedResponse
    {
        $context = $resolve->handle($request->user('web'), $account);

        return response()->streamDownload(function () use ($context): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['name', 'email'], escape: '');
            foreach (Contact::query()->where('user_id', $context->userId)->with('addresses')->lazyById(100) as $contact) {
                $name = preg_match('/^[\s=+@\-]/', $contact->display_name) ? "'".$contact->display_name : $contact->display_name;
                foreach ($contact->addresses as $address) {
                    $email = preg_match('/^[\s=+@\-]/', $address->address) ? "'".$address->address : $address->address;
                    fputcsv($output, [$name, $email], escape: '');
                }
            }
            fclose($output);
        }, 'kmail-contacts.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private']);
    }

    public function import(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $request->validate(['file' => ['required', 'file', 'max:1024']]);
        $file = fopen($request->file('file')->getRealPath(), 'r');
        try {
            $headers = fgetcsv($file, escape: '');
            abort_unless(is_array($headers) && array_map(fn ($header): string => strtolower(trim(ltrim($header, "\xEF\xBB\xBF"))), $headers) === ['name', 'email'], 422, 'CSV columns must be name,email.');
            $rows = [];
            while (($row = fgetcsv($file, escape: '')) !== false) {
                if ($row === [null]) {
                    continue;
                }
                abort_if(count($rows) >= 1000 || count($row) !== 2, 422, 'Import at most 1,000 rows with name,email columns.');
                $rows[] = ['name' => $row[0], 'email' => $row[1]];
            }
        } finally {
            fclose($file);
        }
        Validator::make(['rows' => $rows], ['rows.*.name' => ['required', 'string', 'max:255'], 'rows.*.email' => ['required', 'email:rfc', 'max:254']])->validate();
        DB::transaction(function () use ($rows, $context): void {
            foreach ($rows as $row) {
                $existing = Contact::query()->where('user_id', $context->userId)->whereHas('addresses', fn ($query) => $query->where('normalized_address', strtolower($row['email'])))->exists();
                if ($existing) {
                    continue;
                }
                $contact = new Contact(['display_name' => $row['name']]);
                $contact->user_id = $context->userId;
                $contact->save();
                $contact->addresses()->create(['type' => 'email', 'address' => $row['email'], 'normalized_address' => strtolower($row['email'])]);
            }
        });

        return response()->json(['data' => ['processed' => count($rows)]]);
    }

    public function groups(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);

        return response()->json(['data' => ContactGroup::query()->where('user_id', $context->userId)->with('contacts:id')->orderBy('name')->get()->map(fn (ContactGroup $group): array => ['id' => $group->id, 'name' => $group->name, 'contacts' => $group->contacts->pluck('id')])]);
    }

    public function saveGroup(Request $request, string $account, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $data = $request->validate(['id' => ['nullable', 'uuid'], 'name' => ['required', 'string', 'max:128'], 'contacts' => ['present', 'array', 'max:500'], 'contacts.*' => ['uuid', 'distinct']]);
        $group = ($data['id'] ?? null) ? ContactGroup::query()->where('user_id', $context->userId)->whereKey($data['id'])->firstOrFail() : new ContactGroup;
        Validator::make($data, ['name' => [Rule::unique('contact_groups', 'name')->where('user_id', $context->userId)->ignore($group->id)]])->validate();
        abort_unless(Contact::query()->where('user_id', $context->userId)->whereIn('id', $data['contacts'])->count() === count($data['contacts']), 422);
        DB::transaction(function () use ($group, $context, $data): void {
            $group->user_id = $context->userId;
            $group->fill(['name' => $data['name']])->save();
            $group->contacts()->sync(array_fill_keys($data['contacts'], ['user_id' => $context->userId]));
        });

        return response()->json(['data' => ['id' => $group->id]]);
    }

    public function deleteGroup(Request $request, string $account, string $group, ResolveAccount $resolve): JsonResponse
    {
        $context = $resolve->handle($request->user('web'), $account);
        $request->validate(['confirmed' => ['required', 'accepted']]);
        ContactGroup::query()->where('user_id', $context->userId)->whereKey($group)->firstOrFail()->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }
}
