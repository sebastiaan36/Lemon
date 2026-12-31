<?php

namespace App\Filament\Concerns;

use Livewire\Attributes\Locked;

/**
 * For EditRecord pages: saves only the fields the editor changed since opening
 * the form. Without this, saving a form that was opened earlier writes back
 * every field and silently undoes what someone else saved in the meantime.
 *
 * A field is compared as a whole, so a repeater counts as one field.
 */
trait SavesOnlyChangedFields
{
    /**
     * Hash of every form field as it was when the form was opened (or last saved).
     *
     * @var array<string, string>
     */
    #[Locked]
    public array $openedFieldHashes = [];

    /** @var list<string> */
    protected array $savedFields = [];

    protected function afterFill(): void
    {
        $this->openedFieldHashes = $this->hashFields($this->data ?? []);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $changed = $this->onlyChangedFields($data, $this->data ?? [], $this->openedFieldHashes);

        $this->savedFields = array_keys($changed);

        return $changed;
    }

    protected function afterSave(): void
    {
        $this->openedFieldHashes = [
            ...$this->openedFieldHashes,
            ...array_intersect_key($this->hashFields($this->data ?? []), array_flip($this->savedFields)),
        ];
    }

    /**
     * Fields without a known opening value are kept, so nothing an editor typed gets lost.
     *
     * @param  array<string, mixed>  $data  values ready to be saved
     * @param  array<string, mixed>  $state  current form state of the same fields
     * @param  array<string, string>  $openedHashes
     * @return array<string, mixed>
     */
    protected function onlyChangedFields(array $data, array $state, array $openedHashes): array
    {
        $currentHashes = $this->hashFields($state);

        return array_filter(
            $data,
            fn (string $field): bool => ! isset($openedHashes[$field], $currentHashes[$field])
                || $openedHashes[$field] !== $currentHashes[$field],
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, string>
     */
    protected function hashFields(array $fields): array
    {
        return array_map(fn (mixed $value): string => md5((string) json_encode($value)), $fields);
    }
}
