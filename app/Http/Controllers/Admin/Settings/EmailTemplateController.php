<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\UpdateEmailTemplateRequest;
use App\Models\EmailTemplate;
use App\Services\Mail\EmailTemplateDefaults;
use App\Services\Mail\EmailTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailTemplateController extends Controller
{
    public function __construct(private readonly EmailTemplateService $templates) {}

    public function index(): View
    {
        return view('admin.settings.email-templates.index', ['templates' => $this->templates->paginate()]);
    }

    public function edit(EmailTemplate $emailTemplate): View
    {
        return view('admin.settings.email-templates.edit', [
            'template' => $emailTemplate->load('editor:id,name'),
            'hasDefault' => array_key_exists($emailTemplate->key, EmailTemplateDefaults::all()),
        ]);
    }

    public function update(UpdateEmailTemplateRequest $request, EmailTemplate $emailTemplate): RedirectResponse
    {
        $this->templates->update($emailTemplate, $request->templateData(), $request->user('admin'));

        return to_route('admin.settings.email-templates.edit', $emailTemplate)->with('status', 'Template saved.');
    }

    public function restore(Request $request, EmailTemplate $emailTemplate): RedirectResponse
    {
        $this->templates->restoreDefault($emailTemplate, $request->user('admin'));

        return to_route('admin.settings.email-templates.edit', $emailTemplate)->with('status', 'Default text restored.');
    }
}
