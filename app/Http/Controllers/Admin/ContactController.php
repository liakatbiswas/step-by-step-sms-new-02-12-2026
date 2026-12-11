<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ContactRequest;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactController extends Controller
{
    /** The site has a single contact record, edited like a settings page. */
    public function edit(): View
    {
        return view('admin.contacts.edit', [
            'contact' => Contact::query()->first() ?? new Contact([
                'is_published' => true,
                'sort_order' => 0,
            ]),
        ]);
    }

    public function update(ContactRequest $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $contact = Contact::query()->first();

        if ($contact) {
            $data['updated_by'] = $request->user()->id;
            $contact->update($data);
        } else {
            Contact::create(array_merge($data, ['created_by' => $request->user()->id]));
        }

        return redirect()->route('admin.contact.edit')
            ->with('status', __('Contact details saved.'));
    }

    /** @return array<string, mixed> */
    private function validatedData(ContactRequest $request): array
    {
        $data = $request->validated();
        $data['is_published'] = (bool) ($data['is_published'] ?? false);

        return $data;
    }
}
