<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Settings;

use App\Enums\AdminPermission;
use App\Services\Settings\SettingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Shared base for System -> Settings forms. */
abstract class SettingsRequest extends FormRequest
{
    /** The settings group this form saves. */
    abstract public function group(): string;

    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can(AdminPermission::SettingsManage->value);
    }

    /**
     * Validated values for SettingService::update(): checkboxes as booleans, only known keys.
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $defaults = app(SettingService::class)->defaults($this->group());
        $validated = $this->validated();
        $values = [];

        foreach ($defaults as $key => $default) {
            if (is_bool($default)) {
                $values[$key] = $this->boolean($key);
            } elseif (array_key_exists($key, $validated)) {
                $values[$key] = is_string($validated[$key]) ? trim($validated[$key]) : $validated[$key];
                $values[$key] = $values[$key] === '' ? null : $values[$key];
            }
        }

        return $values;
    }

    /** @return list<string> credentials ticked "remove saved value" */
    public function clearSecrets(): array
    {
        return array_values(array_intersect((array) $this->input('clear_secrets', []), app(SettingService::class)->secrets($this->group())));
    }

    /** @return list<string> images ticked "remove" */
    public function removeImages(): array
    {
        return array_values(array_intersect((array) $this->input('remove_images', []), config('settings.images.'.$this->group(), [])));
    }

    /**
     * Fail when a credential is needed but neither typed now nor saved before (and not being removed).
     *
     * @param  list<string>  $keys
     */
    protected function requireSecrets(Validator $validator, array $keys): void
    {
        $saved = app(SettingService::class)->formData($this->group())['saved_secrets'];
        $clearing = $this->clearSecrets();

        foreach ($keys as $key) {
            $typed = filled($this->input($key));
            $kept = ($saved[$key] ?? false) && ! in_array($key, $clearing, true);

            if (! $typed && ! $kept) {
                $validator->errors()->add($key, __('Enter the :field.', ['field' => $this->attributes()[$key] ?? str_replace('_', ' ', $key)]));
            }
        }
    }

    /** @return array<string, string> booleans for every checkbox in this group */
    protected function booleanRules(): array
    {
        $rules = [];
        foreach (app(SettingService::class)->defaults($this->group()) as $key => $default) {
            if (is_bool($default)) {
                $rules[$key] = 'nullable|boolean';
            }
        }

        return $rules;
    }
}
