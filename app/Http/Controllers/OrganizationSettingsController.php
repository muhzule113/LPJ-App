<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLogger;
use App\Domain\Documents\FileStorageService;
use App\Domain\Organization\OrganizationContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationSettingsController extends Controller
{
    public function edit(Request $request, OrganizationContext $context): View
    {
        abort_unless($request->user()->hasPermission('settings.manage'), 403);

        return view('settings.organization', ['organization' => $context->current()]);
    }

    public function update(Request $request, OrganizationContext $context, FileStorageService $files, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('settings.manage'), 403);
        $organization = $context->current();
        $data = $request->validate(['name' => ['required', 'string', 'max:180'], 'short_name' => ['nullable', 'string', 'max:50'], 'legal_identifier' => ['nullable', 'string', 'max:100'], 'address' => ['nullable', 'string'], 'phone' => ['nullable', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:180'], 'website' => ['nullable', 'url', 'max:255'], 'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'secondary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'timezone' => ['required', 'timezone'], 'locale' => ['required', 'string', 'max:10'], 'currency_code' => ['required', 'string', 'size:3', 'uppercase'], 'document_footer' => ['nullable', 'string'], 'mail_from_name' => ['nullable', 'string', 'max:180'], 'logo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'], 'letterhead_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240']]);
        $before = ['name' => $organization->name, 'short_name' => $organization->short_name, 'primary_color' => $organization->settings?->primary_color, 'secondary_color' => $organization->settings?->secondary_color, 'timezone' => $organization->settings?->timezone];
        $organization->update(collect($data)->only(['name', 'short_name', 'legal_identifier', 'address', 'phone', 'email', 'website'])->all());
        $settings = collect($data)->only(['primary_color', 'secondary_color', 'timezone', 'locale', 'currency_code', 'document_footer', 'mail_from_name'])->all();
        $organization->settings()->updateOrCreate([], $settings);
        if ($request->hasFile('logo_file')) {
            $logo = $files->store($request->file('logo_file'), $request->user()->id, 'organization/'.$organization->public_id.'/branding');
            $organization->update(['logo_file_id' => $logo->id]);
        }
        if ($request->hasFile('letterhead_file')) {
            $letterhead = $files->store($request->file('letterhead_file'), $request->user()->id, 'organization/'.$organization->public_id.'/branding');
            $organization->update(['letterhead_file_id' => $letterhead->id]);
        }
        $audit->record('organization.settings_updated', $organization, $before, ['name' => $organization->name, 'short_name' => $organization->short_name, 'primary_color' => $organization->settings?->primary_color, 'secondary_color' => $organization->settings?->secondary_color, 'timezone' => $organization->settings?->timezone], $request->user()->id);

        return back()->with('success', 'Pengaturan instansi tersimpan.');
    }
}
