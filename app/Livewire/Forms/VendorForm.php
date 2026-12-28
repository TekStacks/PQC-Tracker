<?php

namespace App\Livewire\Forms;

use App\Models\Vendor;
use BackedEnum;
use Carbon\CarbonInterface;
use Livewire\Form;

/**
 * The vendor fields as a person edits them. Every value is text here; the actions clean and type it.
 */
class VendorForm extends Form
{
    public string $name = '';

    public string $role = '';

    public string $contact_name = '';

    public string $contact_email = '';

    public string $contract_renews_on = '';

    public string $notes = '';

    /**
     * Sets every field from the vendor as saved.
     */
    public function fillFrom(Vendor $vendor): void
    {
        foreach (array_keys(Vendor::FIELDS) as $field) {
            $value = $vendor->getAttribute($field);

            $this->{$field} = match (true) {
                $value === null => '',
                $value instanceof BackedEnum => (string) $value->value,
                $value instanceof CarbonInterface => $value->toDateString(),
                default => (string) $value,
            };
        }
    }
}
