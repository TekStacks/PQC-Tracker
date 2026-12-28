<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\Item;
use App\Models\Vendor;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Import\ImportOutcome;
use App\Support\Import\ImportPlanner;
use App\Support\Import\ImportPreview;
use App\Support\Import\ImportRow;
use App\Support\Import\ImportUpload;
use App\Support\Import\ImportUploads;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Applies a previewed import in one transaction: creates the new vendors, flagged for checking, creates the new items,
 * updates the matched ones, and records an entry for each new vendor, each changed item and one for the import. The
 * staged file is removed once it commits.
 */
class CommitImport extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  string  $fingerprint  the fingerprint of the preview the person saw
     * @param  bool  $createVendors  whether the person confirmed creating the vendors the preview lists
     * @return ImportPreview what was applied
     *
     * @throws AuthorizationException without inventory.import
     * @throws ActionRefused when the upload is gone, the inventory changed since the preview, new vendors are not
     *                       confirmed, or a host and port is taken
     */
    public function handle(Actor $actor, ImportUpload $upload, string $fingerprint, bool $createVendors = false): ImportPreview
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'inventory.import'));

        $text = ImportUploads::contents($actor, $upload);

        $preview = $this->transaction(function () use ($actor, $upload, $fingerprint, $createVendors, $text): ImportPreview {
            $preview = (new ImportPlanner)->plan($text);

            if (! hash_equals($preview->fingerprint, $fingerprint)) {
                throw new ActionRefused('The inventory changed since the preview. Check the new preview and commit again.');
            }

            if ($preview->newVendors !== [] && ! $createVendors) {
                throw new ActionRefused('Confirm creating the new vendors to commit this import.');
            }

            $vendors = [];

            foreach ($preview->newVendors as $name) {
                $vendors[$name] = $this->createVendor($actor, $name, $upload->fileName)->id;
            }

            foreach ($preview->rows as $row) {
                $values = $row->newVendor === null ? $row->values : [...$row->values, 'vendor_id' => $vendors[$row->newVendor]];

                match ($row->outcome) {
                    ImportOutcome::New => $this->create($actor, $row, $values, $upload->fileName),
                    ImportOutcome::Update => $this->update($actor, $row, $values, $upload->fileName),
                    ImportOutcome::Skip => null,
                };
            }

            $counts = [
                'new' => $preview->count(ImportOutcome::New),
                'updated' => $preview->count(ImportOutcome::Update),
                'skipped' => $preview->count(ImportOutcome::Skip),
            ];

            $this->record($actor, null, 'import.committed',
                "Imported {$upload->fileName}: {$counts['new']} new, {$counts['updated']} updated, {$counts['skipped']} skipped",
                [], ['file' => $upload->fileName, ...$counts]);

            return $preview;
        });

        ImportUploads::delete($actor, $upload);

        return $preview;
    }

    private function createVendor(Actor $actor, string $name, string $file): Vendor
    {
        $vendor = new Vendor;
        $vendor->forceFill(['name' => $name, 'needs_check' => true])->save();

        $this->record($actor, $vendor, 'vendor.created', "Created vendor {$name} by importing {$file}", [],
            ['name' => $name, 'needs_check' => true]);

        return $vendor;
    }

    /**
     * @param  array<string, mixed>  $values  the row's fields with its vendor placed
     */
    private function create(Actor $actor, ImportRow $row, array $values, string $file): void
    {
        KeepsHostPortUnique::check($values['host'], $values['port']);

        $item = new Item;
        $item->forceFill([...$values, 'first_seen_on' => $values['last_scan_on'] ?? now()->toDateString()])->save();

        $this->record($actor, $item, 'item.imported', "Created by importing {$file}", [],
            array_filter($item->auditValues(), fn (mixed $value): bool => $value !== null));
    }

    /**
     * @param  array<string, mixed>  $values  the changed fields with the vendor placed
     */
    private function update(Actor $actor, ImportRow $row, array $values, string $file): void
    {
        $item = Item::query()->findOrFail($row->itemId);
        $before = $item->auditValues();

        $item->forceFill($values);
        KeepsHostPortUnique::check($item->host, $item->port, $item);
        $item->forceFill(['version' => $item->version + 1])->save();

        $only = array_flip(array_keys($row->changes));
        $this->record($actor, $item, 'item.imported', "Changed by importing {$file}",
            array_intersect_key($before, $only), array_intersect_key($item->auditValues(), $only));
    }
}
